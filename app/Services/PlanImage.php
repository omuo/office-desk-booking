<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Guarda la imagen del plano en almacenamiento privado tras volver a codificarla con GD:
 * así se descarta cualquier contenido incrustado (metadatos, código) y se limita el tamaño.
 */
class PlanImage
{
    public const MAX_SIDE = 4000;

    /** @return array{path: string, width: int, height: int} */
    public function store(UploadedFile|string $file): array
    {
        $src = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $info = @getimagesize($src);
        if (! $info || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            throw new RuntimeException(__('La imagen debe ser PNG o JPG.'));
        }
        $img = $info[2] === IMAGETYPE_PNG ? imagecreatefrompng($src) : imagecreatefromjpeg($src);
        if (! $img) {
            throw new RuntimeException(__('No se ha podido leer la imagen.'));
        }

        [$w, $h] = [imagesx($img), imagesy($img)];
        if (max($w, $h) > self::MAX_SIDE) {
            $r = self::MAX_SIDE / max($w, $h);
            $scaled = imagescale($img, (int) round($w * $r), (int) round($h * $r));
            imagedestroy($img);
            $img = $scaled;
            [$w, $h] = [imagesx($img), imagesy($img)];
        }

        $path = 'plans/plan-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4)).'.png';
        ob_start();
        imagepng($img, null, 6);
        $png = ob_get_clean();
        imagedestroy($img);
        Storage::disk('local')->put($path, $png);

        return ['path' => $path, 'width' => $w, 'height' => $h];
    }
}
