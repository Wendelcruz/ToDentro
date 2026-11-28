<?php

namespace Tests\Feature\Site;

use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use App\Notifications\TicketsByEmail;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use ZipArchive;

class PriveExtrasTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->buyer = User::factory()->adult()->create(['name' => 'Lucas Ferreira']);
    }

    private function adultType(string $kind = 'solteiro', array $event = []): TicketType
    {
        return TicketType::factory()->kind($kind)->create([
            'event_id' => Event::factory()->adult()->create($event),
            'price_cents' => 0,
        ]);
    }

    private function buy(TicketType $type, array $data = [])
    {
        return $this->actingAs($this->buyer)->withSession(['adult_until' => time() + 600])
            ->post(route('orders.store', $type->event_id), array_merge(['accept_terms' => true, 'ticket_type_id' => $type->id], $data));
    }

    public function test_prive_requires_holder_name_and_uses_it_on_ticket(): void
    {
        $type = $this->adultType();
        $this->buy($type)->assertSessionHasErrors('holder_name');
        $this->buy($type, ['holder_name' => 'Mateus'])->assertSessionHasErrors('holder_name'); // nome completo

        $this->buy($type, ['holder_name' => 'Mateus Rocha'])->assertSessionHasNoErrors();
        $this->assertSame('Mateus Rocha', Order::firstOrFail()->tickets()->value('holder_name'));
    }

    public function test_couple_ticket_has_both_names(): void
    {
        $type = $this->adultType('casal');
        $this->buy($type, [
            'holder_name' => 'Lucas Ferreira',
            'partner_name' => 'Camila Reis',
            'partner_cpf' => UserFactory::cpf(),
            'partner_adult' => true,
        ])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['Lucas Ferreira', 'Camila Reis'], Order::firstOrFail()->tickets()->pluck('holder_name')->all());
    }

    public function test_crs_required_optional_and_off(): void
    {
        $required = $this->adultType('solteiro', ['crs_mode' => 'required']);
        $this->buy($required, ['holder_name' => 'Lucas Ferreira'])->assertSessionHasErrors('crs');
        $this->buy($required, ['holder_name' => 'Lucas Ferreira', 'crs' => 'abc'])->assertSessionHasErrors('crs');
        $this->buy($required, ['holder_name' => 'Lucas Ferreira', 'crs' => '12.345'])->assertSessionHasNoErrors();
        $this->assertSame('12345', Order::firstOrFail()->crs);

        $optional = $this->adultType('solteiro', ['crs_mode' => 'optional']);
        $this->buy($optional, ['holder_name' => 'Lucas Ferreira'])->assertSessionHasNoErrors();

        // evento geral ignora CRS mesmo que configurado
        $general = TicketType::factory()->create(['price_cents' => 0, 'event_id' => Event::factory()->create(['crs_mode' => 'required'])]);
        $this->actingAs($this->buyer)->post(route('orders.store', $general->event_id), ['accept_terms' => true, 'ticket_type_id' => $general->id, 'crs' => '999'])
            ->assertSessionHasNoErrors();
        $this->assertNull(Order::where('event_id', $general->event_id)->value('crs'));
    }

    public function test_crs_shows_in_checkin_and_participants(): void
    {
        $type = $this->adultType('solteiro', ['crs_mode' => 'optional']);
        $this->buy($type, ['holder_name' => 'Lucas Ferreira', 'crs' => '777']);
        $code = Order::firstOrFail()->tickets()->value('code');
        $producer = $type->event->producer;

        $this->actingAs($producer)->postJson(route('checkin.scan', $type->event_id), ['code' => $code])
            ->assertJson(['result' => 'ok', 'ticket' => ['crs' => '777']]);
        $this->get(route('producer.events.show', $type->event_id))
            ->assertInertia(fn (Assert $p) => $p->where('participants.0.crs', '777'));
    }

    public function test_ticket_email_is_sent_when_informed(): void
    {
        $type = $this->adultType();
        $this->buy($type, ['holder_name' => 'Lucas Ferreira', 'ticket_email' => 'Amigo@Exemplo.com']);

        Notification::assertSentOnDemand(TicketsByEmail::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'amigo@exemplo.com');
        $mail = (new TicketsByEmail(Order::firstOrFail()))->toMail(new \stdClass);
        $this->assertSame('Seus ingressos', $mail->subject); // discreto no Privê
        $this->assertCount(1, $mail->rawAttachments);

        $this->buy($type, ['holder_name' => 'Lucas Ferreira', 'ticket_email' => 'nao-e-email'])->assertSessionHasErrors('ticket_email');
    }

    public function test_whatsapp_group_only_after_purchase(): void
    {
        $type = TicketType::factory()->create(['price_cents' => 0, 'event_id' => Event::factory()->create(['whatsapp_group_url' => 'https://chat.whatsapp.com/AbC123'])]);
        $url = route('events.show', $type->event->ref());

        $this->actingAs($this->buyer)->get($url)
            ->assertInertia(fn (Assert $p) => $p->where('event.has_group', true)->where('event.group_url', null));
        $this->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);
        $this->get($url)->assertInertia(fn (Assert $p) => $p->where('event.group_url', 'https://chat.whatsapp.com/AbC123'));
        $this->get(route('tickets.index'))->assertInertia(fn (Assert $p) => $p->where('orders.0.event.group_url', 'https://chat.whatsapp.com/AbC123'));
    }

    public function test_producer_sets_group_link_and_crs_mode(): void
    {
        $ev = Event::factory()->adult()->create();
        $payload = [
            'title' => $ev->title, 'city_id' => $ev->city_id, 'address' => $ev->address,
            'starts_at' => $ev->starts_at->format('Y-m-d\TH:i'), 'ends_at' => $ev->ends_at->format('Y-m-d\TH:i'),
            'fee_payer' => 'buyer', 'min_age' => 18, 'adult' => true, 'crs_mode' => 'required',
        ];
        $this->actingAs($ev->producer);
        $this->post(route('producer.events.update', $ev), $payload + ['whatsapp_group_url' => 'https://golpe.com/grupo'])
            ->assertSessionHasErrors('whatsapp_group_url');
        $this->post(route('producer.events.update', $ev), $payload + ['whatsapp_group_url' => 'https://chat.whatsapp.com/Xyz789?mode=ac_t'])
            ->assertSessionHasNoErrors();

        $ev->refresh();
        $this->assertSame('required', $ev->crs_mode);
        $this->assertSame('https://chat.whatsapp.com/Xyz789?mode=ac_t', $ev->whatsapp_group_url);
    }

    public function test_wallet_routes_hidden_until_configured(): void
    {
        $type = TicketType::factory()->create(['price_cents' => 0]);
        $this->actingAs($this->buyer)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);
        $code = Order::firstOrFail()->tickets()->value('code');

        $this->get(route('tickets.show', $code))->assertInertia(fn (Assert $p) => $p->where('wallet.apple', false)->where('wallet.google', false));
        $this->get(route('tickets.apple', $code))->assertNotFound();
        $this->get(route('tickets.google', $code))->assertNotFound();
    }

    public function test_google_wallet_link_is_signed_jwt(): void
    {
        $key = @openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        if (! $key) {
            $this->markTestSkipped('OpenSSL sem suporte a gerar chave neste ambiente.');
        }
        openssl_pkey_export($key, $pem);
        $sa = tempnam(sys_get_temp_dir(), 'sa');
        file_put_contents($sa, json_encode(['client_email' => 'wallet@teste.iam.gserviceaccount.com', 'private_key' => $pem]));
        config(['todentro.wallet.google' => ['issuer_id' => '3388000000012345678', 'service_account_path' => $sa]]);

        $type = $this->adultType();
        $this->buy($type, ['holder_name' => 'Lucas Ferreira']);
        $code = Order::firstOrFail()->tickets()->value('code');

        $res = $this->get(route('tickets.google', $code));
        $res->assertRedirect();
        $this->assertStringStartsWith('https://pay.google.com/gp/v/save/', $res->headers->get('Location'));
        [, $body] = explode('.', substr($res->headers->get('Location'), strlen('https://pay.google.com/gp/v/save/')));
        $payload = json_decode(base64_decode(strtr($body, '-_', '+/')), true);
        $this->assertSame($code, $payload['payload']['eventTicketObjects'][0]['barcode']['value']);
        $this->assertSame('Tô Dentro Privê', $payload['payload']['eventTicketClasses'][0]['eventName']['defaultValue']['value']);
        @unlink($sa);
    }

    public function test_apple_wallet_pkpass_is_signed_zip(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('Extensão zip ausente.');
        }
        $key = @openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $csr = $key ? @openssl_csr_new(['commonName' => 'Pass Type ID: pass.teste'], $key) : false;
        $cert = $csr ? @openssl_csr_sign($csr, null, $key, 30) : false;
        if (! $cert) {
            $this->markTestSkipped('OpenSSL sem suporte a gerar certificado neste ambiente.');
        }
        openssl_x509_export($cert, $certPem);
        openssl_pkey_export($key, $keyPem);
        $pem = tempnam(sys_get_temp_dir(), 'crt');
        file_put_contents($pem, $certPem.$keyPem);
        $wwdr = tempnam(sys_get_temp_dir(), 'wwdr');
        file_put_contents($wwdr, $certPem);
        config(['todentro.wallet.apple' => ['pass_type_id' => 'pass.teste', 'team_id' => 'ABCDE12345', 'cert_path' => $pem, 'cert_password' => '', 'wwdr_path' => $wwdr]]);

        $type = $this->adultType();
        $this->buy($type, ['holder_name' => 'Lucas Ferreira']);
        $code = Order::firstOrFail()->tickets()->value('code');

        $res = $this->get(route('tickets.apple', $code));
        $res->assertOk()->assertHeader('Content-Type', 'application/vnd.apple.pkpass');
        $zipFile = tempnam(sys_get_temp_dir(), 'pk');
        file_put_contents($zipFile, $res->getContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipFile) === true);
        $pass = json_decode($zip->getFromName('pass.json'), true);
        $manifest = json_decode($zip->getFromName('manifest.json'), true);
        $this->assertSame($code, $pass['barcodes'][0]['message']);
        $this->assertSame('Ingresso Tô Dentro Privê', $pass['description']); // sem nome do evento
        $this->assertSame(sha1($zip->getFromName('pass.json')), $manifest['pass.json']);
        $this->assertNotEmpty($zip->getFromName('signature'));
        $zip->close();
        @unlink($zipFile);
        @unlink($pem);
        @unlink($wwdr);
    }
}
