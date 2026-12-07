<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\AnnouncementImageService;
use App\Services\AnnouncementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnnouncementController extends Controller
{
    public function dismiss(Request $request, Announcement $announcement, AnnouncementService $service): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $sessionId = $request->hasSession() ? $request->session()->getId() : null;
        $service->dismiss($announcement, $user, $sessionId);

        return response()->json(['status' => 'ok']);
    }

    public function image(Announcement $announcement, AnnouncementImageService $imageService): StreamedResponse
    {
        abort_unless($announcement->image_path, 404);

        $disk = Storage::disk($imageService->disk());
        abort_unless($disk->exists($announcement->image_path), 404);

        $mime = $disk->mimeType($announcement->image_path) ?: 'image/webp';

        return response()->stream(function () use ($disk, $announcement) {
            $stream = $disk->readStream($announcement->image_path);
            if ($stream) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
