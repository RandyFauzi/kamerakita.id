<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingMediaItem;
use App\Models\LandingShowcaseSetting;
use App\Services\LandingMediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LandingBrandingController extends Controller
{
    public function index(): View
    {
        $setting = LandingShowcaseSetting::current();
        $photos = LandingMediaItem::query()->photos()->ordered()->get();
        $videos = LandingMediaItem::query()->videos()->ordered()->get();

        return view('admin.branding.index', compact('setting', 'photos', 'videos'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'eyebrow' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:1000'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $setting = LandingShowcaseSetting::query()->first() ?? new LandingShowcaseSetting();
        $setting->fill([
            'eyebrow' => trim($data['eyebrow']),
            'title' => trim($data['title']),
            'subtitle' => isset($data['subtitle']) ? trim($data['subtitle']) : null,
            'cta_label' => isset($data['cta_label']) && trim($data['cta_label']) !== '' ? trim($data['cta_label']) : null,
            'cta_url' => isset($data['cta_url']) && trim($data['cta_url']) !== '' ? trim($data['cta_url']) : null,
            'is_enabled' => $request->boolean('is_enabled'),
        ]);
        $setting->save();

        return back()->with('success', 'Pengaturan section Branding Landing berhasil disimpan.');
    }

    public function uploadProcess(Request $request, LandingMediaService $service): \Illuminate\Http\Response
    {
        if ($request->hasHeader('Upload-Length')) {
            $uploadId = $service->initTempUpload();

            return response($uploadId, 200, ['Content-Type' => 'text/plain']);
        }

        $file = $request->file('filepond')
            ?? $request->file('video_file')
            ?? $request->file('photo_file')
            ?? $request->file('thumbnail_file');

        if (is_array($file)) {
            $file = $file[0] ?? null;
        }

        if (! $file || ! $file->isValid()) {
            return response('File upload tidak valid.', 400);
        }

        $uploadId = $service->storeDirectTemp($file);

        return response($uploadId, 200, ['Content-Type' => 'text/plain']);
    }

    public function uploadPatch(Request $request, LandingMediaService $service): \Illuminate\Http\Response
    {
        $uploadId = (string) $request->query('patch', '');
        $offset = (int) $request->header('Upload-Offset', 0);
        $totalLength = (int) $request->header('Upload-Length', 0);
        $originalName = (string) $request->header('Upload-Name', 'video.mp4');
        $rawBytes = $request->getContent();

        if ($uploadId === '' || $rawBytes === '') {
            return response('Chunk data tidak valid.', 400);
        }

        $service->appendTempChunk($uploadId, $offset, $totalLength, $originalName, $rawBytes);

        return response('', 204);
    }

    public function uploadRevert(Request $request, LandingMediaService $service): \Illuminate\Http\Response
    {
        $uploadId = trim($request->getContent());
        if ($uploadId !== '') {
            $service->revertTemp($uploadId);
        }

        return response('', 200);
    }

    public function storeMedia(Request $request, LandingMediaService $service): RedirectResponse|JsonResponse
    {
        $type = $request->input('media_type');

        $rules = [
            'media_type' => ['required', Rule::in([LandingMediaItem::TYPE_PHOTO, LandingMediaItem::TYPE_VIDEO])],
            'title' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:-100', 'max:1000'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'uploaded_photo_id' => ['nullable', 'string', 'max:120'],
            'uploaded_video_id' => ['nullable', 'string', 'max:120'],
            'uploaded_thumbnail_id' => ['nullable', 'string', 'max:120'],
        ];

        if ($type === LandingMediaItem::TYPE_PHOTO) {
            $rules['photo_file'] = ['required_without:uploaded_photo_id', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192'];
        } else {
            $rules['video_file'] = ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:51200'];
            $rules['external_url'] = ['nullable', 'url', 'max:500'];
            $rules['thumbnail_file'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'];
        }

        $data = $request->validate($rules);

        if (
            $type === LandingMediaItem::TYPE_VIDEO
            && ! $request->hasFile('video_file')
            && empty($data['uploaded_video_id'])
            && empty($data['external_url'])
        ) {
            return back()
                ->withErrors(['video_file' => 'Upload file video (MP4/WebM) atau masukkan link video (YouTube/MP4).'])
                ->withInput();
        }

        $filePath = null;
        $thumbnailPath = null;

        if ($type === LandingMediaItem::TYPE_PHOTO) {
            $filePath = ! empty($data['uploaded_photo_id'])
                ? $service->consumeTempImage($data['uploaded_photo_id'])
                : $service->storeOptimizedImage($request->file('photo_file'));
        } else {
            if (! empty($data['uploaded_video_id'])) {
                $filePath = $service->consumeTempVideo($data['uploaded_video_id']);
            } elseif ($request->hasFile('video_file')) {
                $filePath = $service->storeVideo($request->file('video_file'));
            }

            if (! empty($data['uploaded_thumbnail_id'])) {
                $thumbnailPath = $service->consumeTempImage($data['uploaded_thumbnail_id'], 1000);
            } elseif ($request->hasFile('thumbnail_file')) {
                $thumbnailPath = $service->storeOptimizedImage($request->file('thumbnail_file'), 1000);
            }
        }

        if ($request->boolean('is_featured')) {
            LandingMediaItem::query()->where('media_type', $type)->update(['is_featured' => false]);
        }

        LandingMediaItem::create([
            'media_type' => $type,
            'title' => isset($data['title']) && trim($data['title']) !== '' ? trim($data['title']) : null,
            'caption' => isset($data['caption']) && trim($data['caption']) !== '' ? trim($data['caption']) : null,
            'author_name' => isset($data['author_name']) && trim($data['author_name']) !== '' ? trim($data['author_name']) : null,
            'file_path' => $filePath,
            'thumbnail_path' => $thumbnailPath,
            'external_url' => $data['external_url'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'created_by' => $request->user()?->id,
        ]);

        $message = $type === LandingMediaItem::TYPE_PHOTO
            ? 'Foto carousel berhasil diupload dan dioptimasi.'
            : 'Video highlight berhasil ditambahkan ke landing page.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => $message,
            ], 201);
        }

        return back()->with('success', $message);
    }

    public function updateMedia(Request $request, LandingMediaItem $item, LandingMediaService $service): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:-100', 'max:1000'],
            'external_url' => ['nullable', 'url', 'max:500'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $payload = [
            'title' => isset($data['title']) && trim($data['title']) !== '' ? trim($data['title']) : null,
            'caption' => isset($data['caption']) && trim($data['caption']) !== '' ? trim($data['caption']) : null,
            'author_name' => isset($data['author_name']) && trim($data['author_name']) !== '' ? trim($data['author_name']) : null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($item->media_type === LandingMediaItem::TYPE_VIDEO && array_key_exists('external_url', $data)) {
            $payload['external_url'] = $data['external_url'] ?: null;
        }

        if ($request->hasFile('thumbnail_file')) {
            $service->deleteFile($item->thumbnail_path);
            $payload['thumbnail_path'] = $service->storeOptimizedImage($request->file('thumbnail_file'), 1000);
        }

        if ($payload['is_featured'] && $item->media_type === LandingMediaItem::TYPE_VIDEO) {
            LandingMediaItem::query()->videos()->where('id', '!=', $item->id)->update(['is_featured' => false]);
        }

        $item->update($payload);

        return back()->with('success', 'Item media berhasil diperbarui.');
    }

    public function toggleMedia(LandingMediaItem $item): RedirectResponse
    {
        $item->update(['is_active' => ! $item->is_active]);

        return back()->with('success', $item->is_active
            ? 'Media diaktifkan dan tampil di landing page.'
            : 'Media disembunyikan dari landing page.');
    }

    public function destroyMedia(LandingMediaItem $item, LandingMediaService $service): RedirectResponse
    {
        $service->deleteFile($item->file_path);
        $service->deleteFile($item->thumbnail_path);
        $item->delete();

        return back()->with('success', 'Item media berhasil dihapus.');
    }
}
