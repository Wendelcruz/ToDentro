<?php

namespace App\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** QR Code em PNG (para e-mail e carteira digital). */
final class QrImage
{
    public static function png(string $data, int $scale = 10): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => false,
            'scale' => $scale,
            'quietzoneSize' => 2,
            'eccLevel' => EccLevel::M,
        ]);

        return (new QRCode($options))->render($data);
    }
}
