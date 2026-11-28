<?php

namespace App\Notifications;

use App\Models\Announcement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventAnnouncement extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Announcement $announcement) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ev = $this->announcement->event;
        $mail = (new MailMessage)->greeting("Olá, {$notifiable->name}!");

        if ($ev->adult) {
            // discrição: sem nome do evento nem o texto do aviso
            return $mail->subject('Novo aviso sobre seu ingresso')
                ->line('Você tem um novo aviso do produtor.')
                ->action('Ver em Meus ingressos', route('tickets.index'));
        }

        return $mail->subject('Aviso: '.$ev->title)
            ->line($this->announcement->body)
            ->action('Ver o evento', $ev->publicUrl());
    }
}
