<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Regrava imagens enviadas com GD: remove metadados/EXIF (incluindo GPS)
 * e qualquer conteúdo escondido. Salva no disco "public".
 */
class ImageStore
{
    public static function save(UploadedFile $file, string $folder, int $maxW = 1600): string
    {
        $info = @getimagesize($file->getRealPath());
        $readers = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
        if (! $info || ! isset($readers[$info[2]])) {
            throw new RuntimeException('Envie uma imagem JPG, PNG ou WEBP.');
        }
        $src = @$readers[$info[2]]($file->getRealPath());
        if (! $src) {
            throw new RuntimeException('Não foi possível ler a imagem.');
        }
        [$w, $h] = [$info[0], $info[1]];
        $scale = min(1, $maxW / $w);
        $nw = (int) round($w * $scale);
        $nh = (int) round($h * $scale);
        $dst = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($dst, null, 85);
        $bytes = ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        $path = $folder.'/'.Str::random(24).'.jpg';
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
