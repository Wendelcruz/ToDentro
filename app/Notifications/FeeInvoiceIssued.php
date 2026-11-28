<?php

namespace App\Notifications;

use App\Models\FeeInvoice;
use App\Support\Br;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FeeInvoiceIssued extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public FeeInvoice $invoice) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $i = $this->invoice;

        return (new MailMessage)
            ->subject('Fatura da taxa Tô Dentro: '.Br::money($i->amount_cents))
            ->greeting("Olá, {$notifiable->name}!")
            ->line("A fatura #{$i->id} da taxa do Tô Dentro está disponível: ".Br::money($i->amount_cents)." ({$i->orders_count} pedido(s) recebidos direto na sua InfinitePay).")
            ->line('Vencimento: '.$i->due_at->format('d/m/Y').'. Depois do vencimento, as vendas dos seus eventos ficam pausadas até o pagamento.')
            ->action('Ver e pagar a fatura', route('producer.fees'));
    }
}
