<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Invite;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ImageStore;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Remove os dados de demonstração antes do lançamento: a "Produtora Demonstração"
 * (eventos, ingressos, pedidos simulados, convites) e eventos de teste sem venda real.
 * Pedidos pagos de verdade nunca são apagados.
 */
class RemoveDemo extends Command
{
    protected $signature = 'todentro:remover-demo {--evento=* : IDs de eventos de teste para apagar (só se não tiverem venda real)} {--force : executa sem perguntar}';

    protected $description = 'Apaga os dados de demonstração e eventos de teste';

    public function handle(): int
    {
        $producer = User::where('email', DemoSeeder::PRODUCER_EMAIL)->first();
        $events = Event::query()
            ->when($producer, fn ($q) => $q->where('producer_id', $producer->id))
            ->when(! $producer, fn ($q) => $q->whereRaw('1 = 0'))
            ->get()
            ->merge(Event::whereKey((array) $this->option('evento'))->get())
            ->load('photos');

        // segurança: só apaga evento sem pedido real (gateway diferente de "simulado") pago ou com estorno pendente
        foreach ($events as $ev) {
            $real = $ev->orders()->where('gateway', '<>', 'simulado')->where('total_cents', '>', 0)->whereIn('status', ['paid', 'refunded'])->exists();
            if ($real) {
                $this->error("Evento #{$ev->id} ({$ev->title}) tem pagamento real: não será apagado.");

                return self::FAILURE;
            }
        }

        $ids = $events->pluck('id');
        $this->table(['Item', 'Quantidade'], [
            ['Eventos', $ids->count()],
            ['Pedidos (simulados/grátis)', Order::whereIn('event_id', $ids)->count()],
            ['Ingressos', Ticket::whereIn('event_id', $ids)->count()],
            ['Convites da produtora demo', $producer ? Invite::where('created_by', $producer->id)->count() : 0],
            ['Usuário produtora demo', $producer ? 1 : 0],
        ]);
        $this->line('Eventos: '.$events->map(fn ($e) => "#{$e->id} {$e->title}")->implode(', '));

        if (! $this->option('force') && ! $this->confirm('Apagar tudo isso?')) {
            return self::SUCCESS;
        }

        DB::transaction(function () use ($ids, $events, $producer) {
            $orderIds = Order::whereIn('event_id', $ids)->pluck('id');
            Ticket::whereIn('order_id', $orderIds)->orWhereIn('event_id', $ids)->delete();
            Order::whereIn('id', $orderIds)->delete();
            DB::table('announcements')->whereIn('event_id', $ids)->delete();
            DB::table('payouts')->whereIn('event_id', $ids)->delete();
            foreach ($events as $ev) {
                foreach ($ev->photos as $p) {
                    ImageStore::delete($p->path);
                }
                ImageStore::delete($ev->cover);
            }
            DB::table('event_photos')->whereIn('event_id', $ids)->delete();
            DB::table('ticket_types')->whereIn('event_id', $ids)->delete();
            Event::whereIn('id', $ids)->delete();
            if ($producer) {
                Invite::where('created_by', $producer->id)->delete();
                User::where('invited_by', $producer->id)->update(['invited_by' => null]);
                $producer->delete();
            }
        });

        $this->info('Dados de demonstração removidos.');

        return self::SUCCESS;
    }
}
