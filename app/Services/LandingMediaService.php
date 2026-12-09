<?php

namespace App\Services;

use App\Models\LandingMediaItem;
use App\Models\LandingShowcaseSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class LandingMediaService
{
    private const DISK = 'local';
    private const IMAGE_FOLDER = 'landing-media/images';
    private const VIDEO_FOLDER = 'landing-media/videos';

    public function disk(): string
    {
        return self::DISK;
    }

    public function storeOptimizedImage(UploadedFile $file, int $maxWidth = 1400): string
    {
        $mime = (string) $file->getMimeType();
        $optimized = $this->optimize($file, $mime, $maxWidth);

        if ($optimized !== null) {
            [$binary, $ext] = $optimized;
            $path = self::IMAGE_FOLDER.'/'.Str::uuid().'.'.$ext;

            if (Storage::disk(self::DISK)->put($path, $binary)) {
                return $path;
            }

            throw new RuntimeException('Gagal menyimpan gambar yang telah dioptimasi.');
        }

        $path = $file->store(self::IMAGE_FOLDER, self::DISK);
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Gagal menyimpan gambar.');
        }

        return $path;
    }

    public function storeVideo(UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'mp4');
        $path = $file->storeAs(self::VIDEO_FOLDER, Str::uuid().'.'.$ext, self::DISK);

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Gagal menyimpan file video.');
        }

        return $path;
    }

    public function deleteFile(?string $path): void
    {
        if (! $path || str_starts_with($path, 'public/')) {
            return;
        }

        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function initTempUpload(): string
    {
        $uploadId = 'fp_'.Str::uuid()->toString();
        Storage::disk(self::DISK)->makeDirectory('landing-media/tmp/'.$uploadId);

        return $uploadId;
    }

    public function storeDirectTemp(UploadedFile $file): string
    {
        $uploadId = $this->initTempUpload();
        $safeName = $this->sanitizeFilename($file->getClientOriginalName() ?: 'upload.bin');
        $file->storeAs('landing-media/tmp/'.$uploadId, $safeName, self::DISK);

        return $uploadId;
    }

    public function appendTempChunk(string $uploadId, int $offset, int $totalLength, string $originalName, string $rawBytes): void
    {
        $uploadId = $this->sanitizeUploadId($uploadId);
        $dir = Storage::disk(self::DISK)->path('landing-media/tmp/'.$uploadId);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $partPath = $dir.'/part.bin';
        $handle = fopen($partPath, file_exists($partPath) ? 'c+b' : 'w+b');
        if (! $handle) {
            throw new RuntimeException('Gagal membuka file chunk sementara.');
        }

        try {
            fseek($handle, $offset);
            fwrite($handle, $rawBytes);
        } finally {
            fclose($handle);
        }

        if ($totalLength > 0 && ($offset + strlen($rawBytes)) >= $totalLength) {
            $safeName = $this->sanitizeFilename($originalName ?: 'upload.bin');
            rename($partPath, $dir.'/'.$safeName);
        }
    }

    public function consumeTempImage(string $uploadId, int $maxWidth = 1400): string
    {
        $tempFile = $this->findTempFile($uploadId);
        $mime = mime_content_type($tempFile) ?: 'image/jpeg';
        $uploaded = new UploadedFile($tempFile, basename($tempFile), $mime, null, true);

        try {
            return $this->storeOptimizedImage($uploaded, $maxWidth);
        } finally {
            $this->revertTemp($uploadId);
        }
    }

    public function consumeTempVideo(string $uploadId): string
    {
        $tempFile = $this->findTempFile($uploadId);
        $ext = strtolower(pathinfo($tempFile, PATHINFO_EXTENSION) ?: 'mp4');
        $destRel = self::VIDEO_FOLDER.'/'.Str::uuid().'.'.$ext;
        $destAbs = Storage::disk(self::DISK)->path($destRel);

        $destDir = dirname($destAbs);
        if (! is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        if (! rename($tempFile, $destAbs)) {
            copy($tempFile, $destAbs);
        }

        $this->revertTemp($uploadId);

        return $destRel;
    }

    public function revertTemp(string $uploadId): void
    {
        $uploadId = $this->sanitizeUploadId($uploadId);
        Storage::disk(self::DISK)->deleteDirectory('landing-media/tmp/'.$uploadId);
    }

    private function findTempFile(string $uploadId): string
    {
        $uploadId = $this->sanitizeUploadId($uploadId);
        $files = Storage::disk(self::DISK)->files('landing-media/tmp/'.$uploadId);
        $files = array_values(array_filter($files, fn ($f) => basename($f) !== 'part.bin'));

        if (empty($files)) {
            throw new RuntimeException('File upload sementara tidak ditemukan atau belum selesai diunggah.');
        }

        return Storage::disk(self::DISK)->path($files[0]);
    }

    private function sanitizeUploadId(string $uploadId): string
    {
        $clean = preg_replace('/[^A-Za-z0-9_-]/', '', trim($uploadId));
        if (! $clean) {
            throw new RuntimeException('Upload ID tidak valid.');
        }

        return $clean;
    }

    private function sanitizeFilename(string $name): string
    {
        $base = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($name));

        return $base !== '' ? $base : 'upload.bin';
    }

    /**
     * @return array{setting: LandingShowcaseSetting, photos: \Illuminate\Support\Collection, spotlightPhoto: ?LandingMediaItem, video: ?LandingMediaItem, videos: \Illuminate\Support\Collection}
     */
    public function getPublicShowcaseData(): array
    {
        if (! Schema::hasTable('landing_showcase_settings') || ! Schema::hasTable('landing_media_items')) {
            return [
                'setting' => new LandingShowcaseSetting(['is_enabled' => false]),
                'photos' => collect(),
                'spotlightPhoto' => null,
                'video' => null,
                'videos' => collect(),
            ];
        }

        $setting = LandingShowcaseSetting::current();
        if (! $setting->is_enabled) {
            return [
                'setting' => $setting,
                'photos' => collect(),
                'spotlightPhoto' => null,
                'video' => null,
                'videos' => collect(),
            ];
        }

        $items = LandingMediaItem::query()
            ->active()
            ->ordered()
            ->get();

        $allPhotos = $items->where('media_type', LandingMediaItem::TYPE_PHOTO)->values();
        $spotlightPhoto = $allPhotos->firstWhere('is_featured', true);
        $carouselPhotos = $spotlightPhoto
            ? $allPhotos->where('id', '!=', $spotlightPhoto->id)->values()
            : $allPhotos;

        $videos = $items->where('media_type', LandingMediaItem::TYPE_VIDEO)->values();

        return [
            'setting' => $setting,
            'photos' => $carouselPhotos,
            'spotlightPhoto' => $spotlightPhoto,
            'video' => $videos->first(),
            'videos' => $videos->take(1),
        ];
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function optimize(UploadedFile $file, string $mime, int $maxWidth): ?array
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
            $source = $this->applyExifOrientation($source, $orientation);
        }

        $width = imagesx($source);
        $height = imagesy($source);

        if ($width <= 0 || $height <= 0) {
            imagedestroy($source);

            return null;
        }

        $targetWidth = $width > $maxWidth ? $maxWidth : $width;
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

    private function applyExifOrientation(\GdImage $image, int $orientation): \GdImage
    {
        return match ($orientation) {
            2 => (function ($img) { imageflip($img, IMG_FLIP_HORIZONTAL); return $img; })($image),
            3 => imagerotate($image, 180, 0) ?: $image,
            4 => (function ($img) { imageflip($img, IMG_FLIP_VERTICAL); return $img; })($image),
            5 => (function ($img) { $r = imagerotate($img, -90, 0) ?: $img; imageflip($r, IMG_FLIP_HORIZONTAL); return $r; })($image),
            6 => imagerotate($image, -90, 0) ?: $image,
            7 => (function ($img) { $r = imagerotate($img, 90, 0) ?: $img; imageflip($r, IMG_FLIP_HORIZONTAL); return $r; })($image),
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }
}
