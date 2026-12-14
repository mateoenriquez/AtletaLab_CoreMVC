<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\ProfilePhoto;
use DomainException;
use GdImage;
use Laminas\Diactoros\Stream;
use Laminas\Diactoros\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProfilePhotoTest extends TestCase
{
    public function testFormatsReflectInstalledGdSupport(): void
    {
        $formats = ProfilePhoto::supportedFormats();
        if (!extension_loaded('gd') || (imagetypes() & IMG_PNG) === 0) {
            self::assertSame([], $formats);
            $this->expectException(DomainException::class);
            $this->expectExceptionMessage('La carga de fotos no está disponible');
            ProfilePhoto::normalize($this->upload('photo', 5));

            return;
        }

        self::assertSame('PNG', $formats['image/png']);
        self::assertSame((imagetypes() & IMG_JPEG) !== 0, isset($formats['image/jpeg']));
        self::assertSame((imagetypes() & IMG_WEBP) !== 0, isset($formats['image/webp']));
    }

    public static function uploadErrors(): array
    {
        return [
            [UPLOAD_ERR_NO_FILE, 'Selecciona una foto'],
            [UPLOAD_ERR_INI_SIZE, '2 MiB'],
            [UPLOAD_ERR_FORM_SIZE, '2 MiB'],
            [UPLOAD_ERR_PARTIAL, 'recibió incompleta'],
            [UPLOAD_ERR_NO_TMP_DIR, 'No se pudo recibir'],
            [UPLOAD_ERR_CANT_WRITE, 'No se pudo recibir'],
            [UPLOAD_ERR_EXTENSION, 'No se pudo recibir'],
        ];
    }

    #[DataProvider('uploadErrors')]
    public function testUploadErrorsAreExplained(int $error, string $expectedMessage): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage($expectedMessage);
        ProfilePhoto::normalize(new UploadedFile(null, null, $error));
    }

    public function testMissingUploadIsRejected(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Selecciona una foto');
        ProfilePhoto::normalize(null);
    }

    public function testCenterCropPreservesAlphaAndDiscardsMetadata(): void
    {
        $this->requireFormat('image/png');
        $image = imagecreatetruecolor(160, 100);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        $red = imagecolorallocate($image, 255, 0, 0);
        imagefilledrectangle($image, 0, 0, 24, 99, $red);
        imagefilledrectangle($image, 65, 35, 95, 65, $red);
        $original = $this->encode($image, 'imagepng');
        $metadata = "Comment\0metadata-original";
        $chunk = 'tEXt' . $metadata;
        $original = substr($original, 0, -12) . pack('N', strlen($metadata)) . $chunk . pack('N', crc32($chunk)) . substr($original, -12);

        // El tipo y nombre declarados no determinan el formato aceptado.
        $result = ProfilePhoto::normalize($this->upload($original, null, 'foto.jpeg', 'image/jpeg'));
        self::assertStringNotContainsString('metadata-original', $result);
        $size = array_slice(getimagesizefromstring($result), 0, 3);
        self::assertSame([ProfilePhoto::SIZE, ProfilePhoto::SIZE, IMAGETYPE_PNG], $size);
        $cropped = imagecreatefromstring($result);
        self::assertSame(127, imagecolorsforindex($cropped, imagecolorat($cropped, 0, 0))['alpha']);
        self::assertSame(['red' => 255, 'green' => 0, 'blue' => 0, 'alpha' => 0], imagecolorsforindex($cropped, imagecolorat($cropped, 128, 128)));
    }

    public static function lossyFormats(): array
    {
        return [
            ['image/jpeg', 'imagejpeg'],
            ['image/webp', 'imagewebp'],
        ];
    }

    #[DataProvider('lossyFormats')]
    public function testSupportedInputFormatsAreConvertedToPng(string $mime, string $encoder): void
    {
        $this->requireFormat($mime);
        $source = $this->encode(imagecreatetruecolor(96, 96), $encoder);
        $output = ProfilePhoto::normalize($this->upload($source, strlen($source)));
        self::assertSame([ProfilePhoto::SIZE, ProfilePhoto::SIZE, IMAGETYPE_PNG], array_slice(getimagesizefromstring($output), 0, 3));
    }

    public static function invalidDimensions(): array
    {
        return [[95, 96], [96, 2049]];
    }

    #[DataProvider('invalidDimensions')]
    public function testDimensionsAreCheckedBeforeResizing(int $width, int $height): void
    {
        $this->requireFormat('image/png');
        $source = $this->encode(imagecreatetruecolor($width, $height), 'imagepng');
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('entre 96 y 2048 píxeles');
        ProfilePhoto::normalize($this->upload($source, strlen($source)));
    }

    public function testNonImageIsRejectedEvenWithAnImageNameAndType(): void
    {
        $this->requireFormat('image/png');
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Elige una foto válida');
        ProfilePhoto::normalize($this->upload('texto sin imagen', null, 'foto.png', 'image/png'));
    }

    #[DataProvider('lossyFormats')]
    public function testRejectsAnImageWithTruncatedBytes(string $mime, string $encoder): void
    {
        $this->requireFormat($mime);
        $source = substr($this->encode(imagecreatetruecolor(96, 96), $encoder), 0, -2);
        $this->expectException(DomainException::class);
        ProfilePhoto::normalize($this->upload($source, strlen($source)));
    }

    public static function reportedSizes(): array
    {
        return [[null], [1]];
    }

    #[DataProvider('reportedSizes')]
    public function testReadStopsAfterOneByteBeyondLimit(?int $declaredSize): void
    {
        $this->requireFormat('image/png');
        $stream = $this->stream(str_repeat('x', ProfilePhoto::MAX_BYTES + 64));
        try {
            ProfilePhoto::normalize(new UploadedFile($stream, $declaredSize, UPLOAD_ERR_OK));
            self::fail('Se esperaba un error de tamaño de foto.');
        } catch (DomainException $error) {
            self::assertStringContainsString('2 MiB', $error->getMessage());
            self::assertSame(ProfilePhoto::MAX_BYTES + 1, $stream->tell());
        }
    }

    public function testSizeMismatchIsRejectedEvenIfBytesLookLikeACompleteImage(): void
    {
        $this->requireFormat('image/png');
        $source = $this->encode(imagecreatetruecolor(96, 96), 'imagepng');
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('leer la foto completa');
        ProfilePhoto::normalize($this->upload($source, strlen($source) + 1));
    }

    private function requireFormat(string $mime): void
    {
        if (!isset(ProfilePhoto::supportedFormats()[$mime])) {
            self::markTestSkipped('GD no está disponible con soporte para ' . $mime . '.');
        }
    }

    private function encode(GdImage $image, callable $encoder): string
    {
        ob_start();
        try {
            $saved = $encoder($image);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        self::assertTrue($saved);
        self::assertIsString($bytes);

        return $bytes;
    }

    private function upload(string $bytes, ?int $size, ?string $name = null, ?string $mime = null): UploadedFile
    {
        return new UploadedFile($this->stream($bytes), $size, UPLOAD_ERR_OK, $name, $mime);
    }

    private function stream(string $bytes): Stream
    {
        $stream = new Stream('php://memory', 'wb+');
        $stream->write($bytes);

        return $stream;
    }
}
