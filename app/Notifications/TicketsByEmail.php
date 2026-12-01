<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\QrImage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Ingressos (QR Code em anexo) para o e-mail que o comprador escolheu na compra. */
class TicketsByEmail extends Notification implements ShouldQueue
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
        $o = $this->order->loadMissing(['event', 'tickets']);
        $ev = $o->event;
        $tickets = $o->tickets->where('status', 'valid');

        $mail = new MailMessage;
        if ($ev->adult) {
            // discrição: sem nome do evento, sem endereço
            $mail->subject('Seus ingressos')
                ->greeting('Olá!')
                ->line('Seguem em anexo os QR Codes dos seus ingressos. Apresente um por pessoa na entrada.');
        } else {
            $mail->subject('Seus ingressos: '.$ev->title)
                ->greeting('Olá!')
                ->line("Seguem em anexo os QR Codes dos ingressos para **{$ev->title}**.")
                ->line($ev->localFormat('l, d \d\e F \à\s H\hi').' · '.$ev->address)
                ->line('[Como chegar (Google Maps)]('.$ev->directions()['maps'].')')
                ->line('Apresente um QR Code por pessoa na entrada.');
        }
        foreach ($tickets->values() as $i => $t) {
            $mail->line(($i + 1).'. '.$t->label.' · '.$t->holder_name.' · código '.$t->code);
            $mail->attachData(QrImage::png($t->code), 'ingresso-'.($i + 1).'-'.$t->code.'.png', ['mime' => 'image/png']);
        }

        return $mail->line('Os ingressos também ficam na conta de quem comprou, em Meus ingressos.');
    }
}
