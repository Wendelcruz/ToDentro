<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ev = $this->order->event;
        $mail = (new MailMessage)->greeting("Olá, {$notifiable->name}!");

        if ($ev->adult) {
            // discrição: e-mail sem o nome do evento
            return $mail->subject('Seu ingresso está confirmado')
                ->line('Pagamento confirmado. Seu ingresso está na sua conta, em Meus ingressos.')
                ->action('Meus ingressos', route('tickets.index'));
        }

        return $mail->subject('Seu ingresso está garantido: '.$ev->title)
            ->line("Pagamento confirmado. Seu ingresso para {$ev->title} (".$ev->starts_at->translatedFormat('D, d M · H\hi').') já está em Meus ingressos.')
            ->action('Meus ingressos', route('tickets.index'))
            ->line('Apresente o QR Code na entrada.');
    }
}
