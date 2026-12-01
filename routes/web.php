<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdultController;
use App\Http\Controllers\AsaasWebhookController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InfinitePayWebhookController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProducerLeadController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TestPaymentController;
use App\Http\Controllers\TicketController;
use App\Support\BrTimezones;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::post('webhook/asaas', AsaasWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhook.asaas');
Route::post('webhook/infinitepay/{token}', InfinitePayWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhook.infinitepay');

// Pré-lançamento: o site inteiro fica atrás do middleware Prelaunch; quem abre
// o link secreto /previa/{token} navega normalmente nesta sessão.
Route::get('previa/{token}', function (string $token) {
    $expected = (string) config('todentro.preview_token');
    abort_unless($expected !== '' && hash_equals($expected, $token), 404);
    session(['preview' => true]);

    return redirect('/');
})->middleware('throttle:10,1')->name('preview');

/* ---------- público ---------- */

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('evento/{ref}', [EventController::class, 'show'])->name('events.show');
Route::get('termos', fn () => Inertia::render('legal/Terms'))->name('legal.terms');
Route::get('privacidade', fn () => Inertia::render('legal/Privacy'))->name('legal.privacy');
Route::get('para-produtores', [ProducerLeadController::class, 'show'])->name('producers');
Route::post('para-produtores', [ProducerLeadController::class, 'store'])
    ->middleware('throttle:5,1')->name('producers.lead');

/* ---------- convite +18 (aberto: guarda o convite e leva à ativação) ---------- */

Route::get('convite/{code}', [AdultController::class, 'invite'])->name('adult.invite');
Route::get('privado/entrar', [AdultController::class, 'gate'])->name('adult.gate');

/* ---------- participante ---------- */

Route::middleware('auth')->group(function () {
    Route::redirect('painel', '/meus-ingressos')->name('dashboard');

    Route::post('evento/{event}/comprar', [OrderController::class, 'store'])
        ->middleware('throttle:10,1')->name('orders.store');
    Route::get('pedido/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('pedido/{order}/cancelar', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('pagamento-teste/{order}', [TestPaymentController::class, 'show'])->name('payments.test');
    Route::post('pagamento-teste/{order}', [TestPaymentController::class, 'confirm'])->name('payments.test.confirm');

    Route::get('meus-ingressos', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('ingresso/{code}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('ingresso/{code}/apple-wallet', [TicketController::class, 'apple'])->name('tickets.apple');
    Route::get('ingresso/{code}/google-wallet', [TicketController::class, 'google'])->name('tickets.google');

    Route::get('conta', [AccountController::class, 'edit'])->name('account.edit');
    Route::patch('conta', [AccountController::class, 'update'])->name('account.update');
    Route::put('conta/senha', [AccountController::class, 'password'])
        ->middleware('throttle:6,1')->name('account.password');
    Route::delete('conta', [AccountController::class, 'destroy'])
        ->middleware('throttle:6,1')->name('account.destroy');

    Route::get('suporte', [SupportController::class, 'index'])->name('support.index');
    Route::post('suporte', [SupportController::class, 'store'])
        ->middleware('throttle:10,1')->name('support.store');
    Route::get('suporte/{thread}', [SupportController::class, 'show'])->name('support.show');
    Route::post('suporte/{thread}', [SupportController::class, 'reply'])
        ->middleware('throttle:20,1')->name('support.reply');

    /* ---------- área +18 ---------- */

    Route::post('privado/ativar', [AdultController::class, 'activate'])
        ->middleware('throttle:10,1')->name('adult.activate');
    Route::post('privado/pin', [AdultController::class, 'pin'])
        ->middleware('throttle:10,1')->name('adult.pin');
    Route::post('privado/bloquear', [AdultController::class, 'lock'])->name('adult.lock');
    Route::post('privado/trocar-pin', [AdultController::class, 'changePin'])
        ->middleware('throttle:6,1')->name('adult.change-pin');
    Route::post('privado/sair-da-area', [AdultController::class, 'leave'])->name('adult.leave');

    Route::get('privado', [AdultController::class, 'index'])->middleware('adult')->name('adult.index');
    // dono do evento (produtor/admin) vê o próprio evento +18 sem PIN; a checagem fica no controller
    Route::get('privado/evento/{ref}', [EventController::class, 'showAdult'])->name('adult.event');
});

require __DIR__.'/panel.php';
require __DIR__.'/auth.php';

/* ---------- cidades (todas as rotas acima têm prioridade) ---------- */

Route::get('cidades/buscar', [CityController::class, 'search'])
    ->middleware('throttle:120,1')->name('cities.search');
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('{uf}/{slug}', [CityController::class, 'show'])
    ->where(['uf' => '(?i)'.implode('|', BrTimezones::STATES), 'slug' => '[a-z0-9-]+'])
    ->name('city.show');
