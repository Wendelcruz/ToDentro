<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Br;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Avisa o comprador que o estorno foi feito (gateway sem estorno automático). */
class RefundCompleted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order->loadMissing('event');
        $method = match ($o->capture_method) {
            'pix' => 'para a conta de origem do Pix',
            'credit_card' => 'no seu cartão de crédito (pode levar até 2 faturas para aparecer, conforme o banco)',
            default => 'pela mesma forma de pagamento',
        };
        $mail = (new MailMessage)->subject('Estorno realizado')->greeting("Olá, {$notifiable->name}!");
        // discrição: no Privê o e-mail não cita o evento
        $mail->line($o->event->adult
            ? 'O estorno de '.Br::money($o->total_cents)." do seu pedido #{$o->id} foi realizado."
            : 'O estorno de '.Br::money($o->total_cents)." do seu pedido #{$o->id} ({$o->event->title}) foi realizado.");

        return $mail->line("O valor foi devolvido {$method}.")
            ->action('Ver pedido', route('orders.show', $o));
    }
}
