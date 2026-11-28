<?php

namespace App\Services\Wallet;

use App\Models\Ticket;
use RuntimeException;
use ZipArchive;

/**
 * Apple Wallet (.pkpass): pass.json + imagens + manifest.json (SHA-1 de cada arquivo)
 * + signature (PKCS#7 destacado do manifest, assinado com o certificado do Pass Type ID).
 */
class AppleWallet
{
    public static function enabled(): bool
    {
        $c = config('todentro.wallet.apple');

        return ! empty($c['pass_type_id']) && ! empty($c['team_id'])
            && ! empty($c['cert_path']) && is_readable($c['cert_path'])
            && ! empty($c['wwdr_path']) && is_readable($c['wwdr_path']);
    }

    /** @return string conteúdo binário do .pkpass */
    public function pkpass(Ticket $ticket): string
    {
        $c = config('todentro.wallet.apple');
        $ticket->loadMissing('event');
        $ev = $ticket->event;

        $pass = [
            'formatVersion' => 1,
            'passTypeIdentifier' => $c['pass_type_id'],
            'teamIdentifier' => $c['team_id'],
            'serialNumber' => $ticket->code,
            'organizationName' => 'Tô Dentro',
            // discrição: no Privê o nome do evento e o endereço não vão para a carteira
            'description' => $ev->adult ? 'Ingresso Tô Dentro Privê' : 'Ingresso: '.$ev->title,
            'logoText' => $ev->adult ? 'Tô Dentro Privê' : 'Tô Dentro',
            'foregroundColor' => 'rgb(243, 239, 247)',
            'backgroundColor' => 'rgb(14, 12, 18)',
            'labelColor' => 'rgb(245, 196, 81)',
            'relevantDate' => $ev->starts_at->toIso8601String(),
            'voided' => $ticket->status !== 'valid',
            'barcodes' => [['format' => 'PKBarcodeFormatQR', 'message' => $ticket->code, 'messageEncoding' => 'iso-8859-1', 'altText' => $ticket->code]],
            'eventTicket' => [
                'primaryFields' => [['key' => 'type', 'label' => 'INGRESSO', 'value' => $ticket->label]],
                'secondaryFields' => [
                    ['key' => 'holder', 'label' => 'TITULAR', 'value' => $ticket->holder_name],
                ],
                'auxiliaryFields' => [
                    ['key' => 'date', 'label' => 'QUANDO', 'value' => $ev->starts_at->toIso8601String(), 'dateStyle' => 'PKDateStyleMedium', 'timeStyle' => 'PKDateStyleShort'],
                ],
                'backFields' => array_values(array_filter([
                    $ev->adult ? null : ['key' => 'event', 'label' => 'Evento', 'value' => $ev->title],
                    $ev->adult ? null : ['key' => 'address', 'label' => 'Local', 'value' => $ev->address],
                    ['key' => 'code', 'label' => 'Código', 'value' => $ticket->code],
                ])),
            ],
        ];

        $files = [
            'pass.json' => json_encode($pass, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'icon.png' => self::icon(29),
            'icon@2x.png' => self::icon(58),
            'logo.png' => self::icon(50),
            'logo@2x.png' => self::icon(100),
        ];
        $manifest = json_encode(array_map('sha1', $files), JSON_UNESCAPED_SLASHES);
        $files['manifest.json'] = $manifest;
        $files['signature'] = $this->sign($manifest, $c);

        $tmp = tempnam(sys_get_temp_dir(), 'pkpass');
        $zip = new ZipArchive;
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não foi possível montar o .pkpass.');
        }
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        $bin = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $bin;
    }

    /** @param array<string, mixed> $c */
    private function sign(string $manifest, array $c): string
    {
        $p12 = (string) file_get_contents($c['cert_path']);
        $certs = [];
        // aceita .p12 (padrão da Apple) ou PEM com certificado + chave
        if (! openssl_pkcs12_read($p12, $certs, (string) $c['cert_password'])) {
            $certs = ['cert' => $p12, 'pkey' => openssl_pkey_get_private($p12, (string) $c['cert_password'])];
            if (! $certs['pkey']) {
                throw new RuntimeException('Certificado do Apple Wallet inválido.');
            }
        }

        $dir = sys_get_temp_dir();
        $in = tempnam($dir, 'mf');
        $out = tempnam($dir, 'sg');
        file_put_contents($in, $manifest);
        $ok = openssl_pkcs7_sign($in, $out, $certs['cert'], $certs['pkey'], [], PKCS7_BINARY | PKCS7_DETACHED, $c['wwdr_path']);
        $smime = (string) file_get_contents($out);
        @unlink($in);
        @unlink($out);
        if (! $ok) {
            throw new RuntimeException('Falha ao assinar o .pkpass.');
        }

        // S/MIME -> DER: pega o bloco base64 da assinatura
        if (! preg_match('/filename="smime\.p7s"\s+(.+?)\s+------/s', $smime, $m)) {
            throw new RuntimeException('Assinatura do .pkpass em formato inesperado.');
        }

        return base64_decode(preg_replace('/\s+/', '', $m[1]));
    }

    /** Ícone simples com as cores da marca (dois círculos e um ponto dourado). */
    private static function icon(int $size): string
    {
        $im = imagecreatetruecolor($size, $size);
        imagefill($im, 0, 0, imagecolorallocate($im, 14, 12, 18));
        $r = (int) round($size * 0.38);
        imagefilledellipse($im, (int) ($size * 0.38), (int) ($size / 2), $r, $r, imagecolorallocate($im, 139, 92, 246));
        imagefilledellipse($im, (int) ($size * 0.62), (int) ($size / 2), $r, $r, imagecolorallocatealpha($im, 236, 72, 153, 20));
        $d = (int) max(2, round($size * 0.16));
        imagefilledellipse($im, (int) ($size / 2), (int) ($size / 2), $d, $d, imagecolorallocate($im, 245, 196, 81));
        ob_start();
        imagepng($im);
        imagedestroy($im);

        return (string) ob_get_clean();
    }
}
