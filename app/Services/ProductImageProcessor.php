<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ProductImageProcessor
{
    private const MAX_BYTES = 2 * 1024 * 1024;
    private const MAX_PIXELS = 12_000_000;
    private const MAX_DIMENSION = 1600;

    /** Decode, kompres, lalu simpan file pada disk privat. */
    public function store(UploadedFile $file, int $productId, string $errorKey = 'image'): string
    {
        $contents = @file_get_contents($file->getRealPath());

        if ($contents === false || strlen($contents) > self::MAX_BYTES) {
            $this->invalidImage($errorKey, 'Ukuran gambar maksimal 2 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);
        $imageInfo = @getimagesizefromstring($contents);
        $formats = [
            'image/jpeg' => ['extension' => 'jpg', 'type' => IMAGETYPE_JPEG],
            'image/png' => ['extension' => 'png', 'type' => IMAGETYPE_PNG],
            'image/webp' => ['extension' => 'webp', 'type' => IMAGETYPE_WEBP],
        ];

        if (!isset($formats[$mime]) || $imageInfo === false || $imageInfo['mime'] !== $mime) {
            $this->invalidImage($errorKey, 'File harus berupa gambar JPEG, PNG, atau WebP yang valid.');
        }

        [$width, $height] = [$imageInfo[0], $imageInfo[1]];

        if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
            $this->invalidImage($errorKey, 'Dimensi gambar melebihi batas pemrosesan.');
        }

        if ($mime === 'image/webp' && !function_exists('imagewebp')) {
            throw new RuntimeException('GD tidak mendukung encoding WebP pada environment ini.');
        }

        $source = @imagecreatefromstring($contents);

        if (!$source instanceof \GdImage) {
            $this->invalidImage($errorKey, 'Gambar tidak dapat diproses.');
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'fjb-product-image-');

        if ($temporaryPath === false) {
            imagedestroy($source);
            throw new RuntimeException('Tidak dapat menyiapkan file sementara gambar.');
        }

        $destination = null;
        $storagePath = null;

        try {
            [$targetWidth, $targetHeight] = $this->targetDimensions($width, $height);
            $destination = imagecreatetruecolor($targetWidth, $targetHeight);

            if (!$destination instanceof \GdImage) {
                throw new RuntimeException('Tidak dapat membuat kanvas gambar.');
            }

            if ($mime !== 'image/jpeg') {
                imagealphablending($destination, false);
                imagesavealpha($destination, true);
                $transparent = imagecolorallocatealpha($destination, 0, 0, 0, 127);
                imagefilledrectangle($destination, 0, 0, $targetWidth, $targetHeight, $transparent);
            }

            if (!imagecopyresampled(
                $destination,
                $source,
                0,
                0,
                0,
                0,
                $targetWidth,
                $targetHeight,
                $width,
                $height,
            )) {
                throw new RuntimeException('Tidak dapat mengubah ukuran gambar.');
            }

            $encoded = match ($mime) {
                'image/jpeg' => imagejpeg($destination, $temporaryPath, 82),
                'image/png' => imagepng($destination, $temporaryPath, 6),
                'image/webp' => imagewebp($destination, $temporaryPath, 82),
            };

            $encodedSize = filesize($temporaryPath);

            if (!$encoded || $encodedSize === false || $encodedSize < 1 || $encodedSize > self::MAX_BYTES) {
                $this->invalidImage($errorKey, 'Hasil pemrosesan gambar melebihi batas 2 MB.');
            }

            $encodedContents = file_get_contents($temporaryPath);

            if ($encodedContents === false) {
                throw new RuntimeException('Tidak dapat membaca hasil pemrosesan gambar.');
            }

            $storagePath = sprintf(
                'products/%d/%s.%s',
                $productId,
                bin2hex(random_bytes(16)),
                $formats[$mime]['extension'],
            );

            if (!Storage::disk('local')->put($storagePath, $encodedContents)) {
                throw new RuntimeException('Tidak dapat menyimpan gambar pada disk privat.');
            }

            return $storagePath;
        } catch (Throwable $exception) {
            if ($storagePath !== null && !$this->delete($storagePath, $productId)) {
                Log::warning('File gambar yatim setelah kegagalan penyimpanan.', [
                    'product_id' => $productId,
                    'path' => $storagePath,
                ]);
            }

            throw $exception;
        } finally {
            if ($destination instanceof \GdImage) {
                imagedestroy($destination);
            }

            imagedestroy($source);

            if (is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
        }
    }

    /** Hapus path gambar privat; file yang sudah tidak ada dianggap bersih. */
    public function delete(string $path, int $productId): bool
    {
        if (!$this->isManagedPath($path, $productId)) {
            return false;
        }

        $disk = Storage::disk('local');

        try {
            if (!$disk->exists($path)) {
                return true;
            }

            return $disk->delete($path) && !$disk->exists($path);
        } catch (Throwable) {
            return false;
        }
    }

    /** Hapus file gambar setelah row produk dihapus permanen dari database. */
    public function deleteAfterProductForceDelete(array $paths, int $productId): void
    {
        foreach (array_unique($paths) as $path) {
            if (!$this->delete($path, $productId)) {
                Log::warning('Cleanup file gambar gagal; file dicatat sebagai yatim.', [
                    'product_id' => $productId,
                    'path' => $path,
                    'disk' => 'local',
                ]);
            }
        }
    }

    /** Ambil stream file setelah memastikan path berasal dari direktori produk. */
    public function readStream(string $path, int $productId)
    {
        if (!$this->isManagedPath($path, $productId) || !Storage::disk('local')->exists($path)) {
            return false;
        }

        return Storage::disk('local')->readStream($path);
    }

    /** Tentukan MIME dari file privat, bukan dari nama file pengguna. */
    public function mimeType(string $path, int $productId): ?string
    {
        if (!$this->isManagedPath($path, $productId) || !Storage::disk('local')->exists($path)) {
            return null;
        }

        $mime = Storage::disk('local')->mimeType($path);

        return in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) ? $mime : null;
    }

    private function targetDimensions(int $width, int $height): array
    {
        $scale = min(1, self::MAX_DIMENSION / max($width, $height));

        return [
            max(1, (int) round($width * $scale)),
            max(1, (int) round($height * $scale)),
        ];
    }

    private function isManagedPath(string $path, int $productId): bool
    {
        return str_starts_with($path, 'products/'.$productId.'/')
            && !str_contains($path, '..')
            && !str_contains($path, '\\');
    }

    private function invalidImage(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
