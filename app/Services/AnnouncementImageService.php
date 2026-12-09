<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class AnnouncementImageService
{
    private const MAX_WIDTH = 1200;
    private const DISK = 'local';
    private const FOLDER = 'announcements';

    public function storeOptimized(UploadedFile $file): string
    {
        $mime = (string) $file->getMimeType();
        $optimized = $this->optimize($file, $mime);

        if ($optimized !== null) {
            [$binary, $ext] = $optimized;
            $path = self::FOLDER.'/'.Str::uuid().'.'.$ext;

            if (Storage::disk(self::DISK)->put($path, $binary)) {
                return $path;
            }

            throw new RuntimeException('Gagal menyimpan gambar pengumuman yang telah dioptimasi.');
        }

        $path = $file->store(self::FOLDER, self::DISK);
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Gagal menyimpan gambar pengumuman.');
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function disk(): string
    {
        return self::DISK;
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function optimize(UploadedFile $file, string $mime): ?array
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $sourcePath = $file->getPathname();
        $source = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/gif' => @imagecreatefromgif($sourcePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default => false,
        };

        if (! $source) {
            return null;
        }

        if (in_array($mime, ['image/jpeg', 'image/jpg'], true) && function_exists('exif_read_data')) {
            $exif = @exif_read_data($sourcePath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $source = match ($orientation) {
                3 => imagerotate($source, 180, 0) ?: $source,
                6 => imagerotate($source, -90, 0) ?: $source,
                8 => imagerotate($source, 90, 0) ?: $source,
                default => $source,
            };
        }

        $width = imagesx($source);
        $height = imagesy($source);

        if ($width <= 0 || $height <= 0) {
            imagedestroy($source);

            return null;
        }

        $targetWidth = $width > self::MAX_WIDTH ? self::MAX_WIDTH : $width;
        $targetHeight = (int) round(($height / $width) * $targetWidth);

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($source);

        ob_start();
        if (function_exists('imagewebp')) {
            $ok = imagewebp($canvas, null, 82);
            $ext = 'webp';
        } else {
            // Flatten alpha onto white before JPEG encoding
            $flat = imagecreatetruecolor($targetWidth, $targetHeight);
            $white = imagecolorallocate($flat, 255, 255, 255);
            imagefilledrectangle($flat, 0, 0, $targetWidth, $targetHeight, $white);
            imagecopy($flat, $canvas, 0, 0, 0, 0, $targetWidth, $targetHeight);
            $ok = imagejpeg($flat, null, 84);
            imagedestroy($flat);
            $ext = 'jpg';
        }
        $binary = ob_get_clean();
        imagedestroy($canvas);

        if (! $ok || ! is_string($binary) || $binary === '') {
            return null;
        }

        return [$binary, $ext];
    }
}
