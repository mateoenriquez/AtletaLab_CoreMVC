<?php
declare(strict_types=1);

namespace App\Service;

use DomainException;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

final class ProfilePhoto
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    public const MIN_SIDE = 96;
    public const MAX_SIDE = 2048;
    public const SIZE = 256;

    /** @return array<string, string> */
    public static function supportedFormats(): array
    {
        if (!extension_loaded('gd') || !function_exists('imagepng')) {
            return [];
        }

        $types = imagetypes();
        if (($types & IMG_PNG) === 0) {
            return [];
        }

        $formats = [];
        if (($types & IMG_JPEG) !== 0) {
            $formats['image/jpeg'] = 'JPEG';
        }
        $formats['image/png'] = 'PNG';
        if (($types & IMG_WEBP) !== 0) {
            $formats['image/webp'] = 'WebP';
        }

        return $formats;
    }

    public static function normalize(mixed $file): string
    {
        if (!$file instanceof UploadedFileInterface) {
            throw new DomainException('Selecciona una foto para subir.');
        }
        $uploadError = match ($file->getError()) {
            UPLOAD_ERR_OK => null,
            UPLOAD_ERR_NO_FILE => 'Selecciona una foto para subir.',
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La foto debe pesar como máximo 2 MiB.',
            UPLOAD_ERR_PARTIAL => 'La foto se recibió incompleta. Intenta subirla de nuevo.',
            default => 'No se pudo recibir la foto. Intenta subirla de nuevo.',
        };
        if ($uploadError !== null) {
            throw new DomainException($uploadError);
        }

        $formats = self::supportedFormats();
        if (!$formats) {
            throw new DomainException('La carga de fotos no está disponible en esta instalación.');
        }
        $bytes = self::readUpload($file);
        $info = @getimagesizefromstring($bytes);
        if ($info === false || !isset($formats[$info['mime']])) {
            throw new DomainException('Elige una foto válida en formato ' . implode(', ', $formats) . '.');
        }
        [$width, $height] = $info;
        if (min($width, $height) < self::MIN_SIDE || max($width, $height) > self::MAX_SIDE) {
            throw new DomainException('Cada lado de la foto debe medir entre ' . self::MIN_SIDE . ' y ' . self::MAX_SIDE . ' píxeles.');
        }
        // GD puede decodificar parcialmente un JPEG que perdió su marcador final.
        if ($info['mime'] === 'image/jpeg' && !str_ends_with($bytes, "\xff\xd9")) {
            throw new DomainException('La foto está dañada o incompleta.');
        }
        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            throw new DomainException('La foto está dañada o incompleta.');
        }

        $photo = imagecreatetruecolor(self::SIZE, self::SIZE);
        if ($photo === false) {
            throw new RuntimeException('No se pudo crear la miniatura de perfil.');
        }
        imagealphablending($photo, false);
        imagesavealpha($photo, true);
        $side = min($width, $height);
        if (!imagecopyresampled(
            $photo, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2),
            self::SIZE, self::SIZE, $side, $side,
        )) {
            throw new RuntimeException('No se pudo recortar la foto de perfil.');
        }

        ob_start();
        try {
            $encoded = imagepng($photo);
            $result = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (!$encoded || $result === false || $result === '') {
            throw new RuntimeException('No se pudo guardar la miniatura de perfil.');
        }

        return $result;
    }

    private static function readUpload(UploadedFileInterface $file): string
    {
        $declaredSize = $file->getSize();
        if ($declaredSize !== null && $declaredSize > self::MAX_BYTES) {
            throw new DomainException('La foto debe pesar como máximo 2 MiB.');
        }

        $bytes = '';
        try {
            $stream = $file->getStream();
            if ($stream->isSeekable()) {
                $stream->rewind();
            }
            while (strlen($bytes) <= self::MAX_BYTES && !$stream->eof()) {
                $chunk = $stream->read(min(8192, self::MAX_BYTES + 1 - strlen($bytes)));
                if ($chunk === '') {
                    if ($stream->eof()) {
                        break;
                    }
                    throw new RuntimeException('La lectura del archivo se interrumpió.');
                }
                $bytes .= $chunk;
            }
        } catch (RuntimeException) {
            throw new DomainException('No se pudo leer la foto completa. Intenta subirla de nuevo.');
        }

        $size = strlen($bytes);
        if ($size > self::MAX_BYTES) {
            throw new DomainException('La foto debe pesar como máximo 2 MiB.');
        }
        if ($size === 0 || ($declaredSize !== null && $size !== $declaredSize)) {
            throw new DomainException('No se pudo leer la foto completa. Intenta subirla de nuevo.');
        }

        return $bytes;
    }
}
