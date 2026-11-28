<?php

namespace App\Services\Wallet;

use App\Models\Ticket;
use RuntimeException;

/**
 * "Salvar no Google Wallet": gera o link com um JWT assinado pela conta de serviço,
 * contendo a classe (o evento) e o objeto (o ingresso). Não precisa chamar a API antes.
 */
class GoogleWallet
{
    public static function enabled(): bool
    {
        $c = config('todentro.wallet.google');

        return ! empty($c['issuer_id']) && ! empty($c['service_account_path']) && is_readable($c['service_account_path']);
    }

    public function saveUrl(Ticket $ticket): string
    {
        $c = config('todentro.wallet.google');
        $sa = json_decode((string) file_get_contents($c['service_account_path']), true);
        if (empty($sa['client_email']) || empty($sa['private_key'])) {
            throw new RuntimeException('Conta de serviço do Google Wallet inválida.');
        }

        $ticket->loadMissing('event');
        $ev = $ticket->event;
        $issuer = $c['issuer_id'];
        $classId = "{$issuer}.todentro_evento_{$ev->id}";
        // discrição: no Privê o nome do evento não vai para a carteira
        $eventName = $ev->adult ? 'Tô Dentro Privê' : $ev->title;

        $payload = [
            'iss' => $sa['client_email'],
            'aud' => 'google',
            'typ' => 'savetowallet',
            'iat' => time(),
            'origins' => [config('app.url')],
            'payload' => [
                'eventTicketClasses' => [[
                    'id' => $classId,
                    'issuerName' => 'Tô Dentro',
                    'reviewStatus' => 'UNDER_REVIEW',
                    'eventName' => ['defaultValue' => ['language' => 'pt-BR', 'value' => $eventName]],
                    'dateTime' => ['start' => $ev->starts_at->toIso8601String(), 'end' => $ev->ends_at->toIso8601String()],
                    'hexBackgroundColor' => '#0e0c12',
                ]],
                'eventTicketObjects' => [[
                    'id' => "{$issuer}.{$ticket->code}",
                    'classId' => $classId,
                    'state' => $ticket->status === 'valid' ? 'ACTIVE' : 'INACTIVE',
                    'ticketHolderName' => $ticket->holder_name,
                    'ticketType' => ['defaultValue' => ['language' => 'pt-BR', 'value' => $ticket->label]],
                    'barcode' => ['type' => 'QR_CODE', 'value' => $ticket->code, 'alternateText' => $ticket->code],
                    'hexBackgroundColor' => $ticket->color,
                ]],
            ],
        ];

        return 'https://pay.google.com/gp/v/save/'.self::jwt($payload, $sa['private_key']);
    }

    /** @param array<string, mixed> $payload */
    public static function jwt(array $payload, string $privateKeyPem): string
    {
        $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $input = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$b64(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        if (! openssl_sign($input, $sig, $privateKeyPem, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Não foi possível assinar o ingresso do Google Wallet.');
        }

        return $input.'.'.$b64($sig);
    }
}
