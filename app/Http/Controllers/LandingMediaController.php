<?php

namespace App\Http\Controllers;

use App\Models\LandingMediaItem;
use App\Services\LandingMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class LandingMediaController extends Controller
{
    public function show(Request $request, LandingMediaItem $item, string $kind = 'file', LandingMediaService $service = null): Response
    {
        $service ??= app(LandingMediaService::class);

        if (! $item->is_active && ! Auth::user()?->hasFullAdminAccess()) {
            abort(404);
        }

        $path = $kind === 'thumbnail' ? $item->thumbnail_path : $item->file_path;
        abort_unless($path, 404);

        if (str_starts_with($path, 'public/')) {
            $fullPath = public_path(substr($path, 7));
            abort_unless(is_file($fullPath), 404);
            $mime = mime_content_type($fullPath) ?: 'image/png';

            return response()->file($fullPath, [
                'Content-Type' => $mime,
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        $disk = Storage::disk($service->disk());
        abort_unless($disk->exists($path), 404);

        $fullPath = $disk->path($path);
        $size = filesize($fullPath);
        $mime = $disk->mimeType($path) ?: 'application/octet-stream';

        // Support HTTP Range requests for smooth HTML5 video playback & seeking (Chrome/Safari/iOS)
        $rangeHeader = $request->header('Range');
        if ($size > 0 && $rangeHeader && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $matches)) {
            $start = $matches[1] !== '' ? (int) $matches[1] : 0;
            $end = $matches[2] !== '' ? (int) $matches[2] : ($size - 1);
            $end = min($end, $size - 1);

            if ($start > $end || $start >= $size) {
                return response('', 416, [
                    'Content-Range' => "bytes */{$size}",
                ]);
            }

            $length = $end - $start + 1;

            return response()->stream(function () use ($fullPath, $start, $length) {
                $handle = fopen($fullPath, 'rb');
                if (! $handle) {
                    return;
                }
                fseek($handle, $start);
                $remaining = $length;
                while ($remaining > 0 && ! feof($handle)) {
                    $chunk = fread($handle, min(8192, $remaining));
                    if ($chunk === false) {
                        break;
                    }
                    echo $chunk;
                    $remaining -= strlen($chunk);
                }
                fclose($handle);
            }, 206, [
                'Content-Type' => $mime,
                'Content-Length' => $length,
                'Content-Range' => "bytes {$start}-{$end}/{$size}",
                'Accept-Ranges' => 'bytes',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        return response()->stream(function () use ($disk, $path) {
            $stream = $disk->readStream($path);
            if ($stream) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mime,
            'Content-Length' => $size,
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
