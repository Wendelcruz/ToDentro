<?php

namespace App\Notifications;

use App\Models\ProducerLead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso ao admin: chegou um produtor interessado (responder rápido converte mais). */
class NewProducerLead extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ProducerLead $lead) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $l = $this->lead->loadMissing('city:id,name,state,timezone');
        $phone = preg_replace('/\D/', '', $l->phone);

        $mail = (new MailMessage)
            ->subject('Novo produtor interessado: '.$l->name)
            ->greeting('Novo contato pela página de produtores')
            ->line("**{$l->name}**".($l->city ? " · {$l->city->name}/{$l->city->state}" : ''))
            ->line(ProducerLead::EVENT_TYPES[$l->event_type].' · '.ProducerLead::FREQUENCIES[$l->frequency])
            ->line("E-mail: {$l->email} · WhatsApp: {$l->phone}".($l->instagram ? " · Instagram: @{$l->instagram}" : ''));
        if ($l->message) {
            $mail->line('Mensagem: '.$l->message);
        }
        if ($l->utm_source) {
            $mail->line("Veio de: {$l->utm_source}".($l->utm_campaign ? " / {$l->utm_campaign}" : ''));
        }

        return $mail->action('Chamar no WhatsApp', 'https://wa.me/55'.$phone)
            ->line('A lista completa fica em Admin → Contatos.');
    }
}
