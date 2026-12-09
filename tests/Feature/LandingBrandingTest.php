<?php

namespace Tests\Feature;

use App\Models\LandingMediaItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LandingBrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_branding_dashboard(): void
    {
        $worker = User::factory()->create([
            'role' => 'worker',
            'has_completed_onboarding' => true,
        ]);

        $this->actingAs($worker)
            ->get(route('admin.branding.index'))
            ->assertForbidden();
    }

    public function test_admin_can_manage_branding_settings_photos_and_videos_on_landing_page(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create([
            'role' => 'admin',
            'has_completed_onboarding' => true,
        ]);

        // Update section header settings
        $this->actingAs($admin)
            ->put(route('admin.branding.settings.update'), [
                'eyebrow' => 'CERITA VISUAL',
                'title' => 'Galeri & Video Kontributor',
                'subtitle' => 'Lihat aktivitas nyata kontributor kami.',
                'cta_label' => 'Mulai Sekarang',
                'cta_url' => '/register',
                'is_enabled' => '1',
            ])
            ->assertRedirect();

        // Upload photo for carousel
        $photo = UploadedFile::fake()->image('activity.png', 1600, 1000);
        $this->actingAs($admin)
            ->post(route('admin.branding.media.store'), [
                'media_type' => 'photo',
                'title' => 'Rekam di Rumah',
                'caption' => 'Cukup pakai HP saja.',
                'photo_file' => $photo,
                'sort_order' => 1,
            ])
            ->assertRedirect();

        $photoItem = LandingMediaItem::where('title', 'Rekam di Rumah')->firstOrFail();
        Storage::disk('local')->assertExists($photoItem->file_path);

        // Add YouTube video highlight
        $this->actingAs($admin)
            ->post(route('admin.branding.media.store'), [
                'media_type' => 'video',
                'title' => 'Video Highlight Kontributor',
                'author_name' => 'Asha Aulia • Kontributor',
                'external_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'is_featured' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect();

        $videoItem = LandingMediaItem::where('title', 'Video Highlight Kontributor')->firstOrFail();
        $this->assertTrue($videoItem->is_featured);
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0', $videoItem->youtubeEmbedUrl());

        // Public landing page displays both carousel photo & video highlight
        $this->get('/')
            ->assertOk()
            ->assertSee('Galeri &amp; Video Kontributor', false)
            ->assertSee('Rekam di Rumah')
            ->assertSee('Video Highlight Kontributor')
            ->assertSee('VIDEO HIGHLIGHT');

        // Public photo streaming works
        $this->get(route('landing-media.show', [$photoItem, 'file']))
            ->assertOk();

        // Toggle photo inactive -> hidden from public streaming
        $this->actingAs($admin)
            ->post(route('admin.branding.media.toggle', $photoItem))
            ->assertRedirect();

        auth()->logout();
        $this->get(route('landing-media.show', [$photoItem, 'file']))
            ->assertNotFound();

        // Disable section -> showcase hidden on landing page
        $this->actingAs($admin)
            ->put(route('admin.branding.settings.update'), [
                'eyebrow' => 'CERITA VISUAL',
                'title' => 'Galeri & Video Kontributor',
                'is_enabled' => '0',
            ])
            ->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="showcase"', false);

        // Delete photo cleans up file
        $path = $photoItem->file_path;
        $this->actingAs($admin)
            ->delete(route('admin.branding.media.destroy', $photoItem))
            ->assertRedirect();

        Storage::disk('local')->assertMissing($path);
    }

    public function test_uploaded_mp4_video_supports_http_range_streaming(): void
    {
        Storage::fake('local');

        $path = 'landing-media/videos/sample.mp4';
        Storage::disk('local')->put($path, str_repeat('MP4DATA', 200));

        $video = LandingMediaItem::create([
            'media_type' => LandingMediaItem::TYPE_VIDEO,
            'title' => 'Highlight MP4',
            'file_path' => $path,
            'is_featured' => true,
            'is_active' => true,
        ]);

        $this->withHeaders(['Range' => 'bytes=0-15'])
            ->get(route('landing-media.show', [$video, 'file']))
            ->assertStatus(206);
    }

    public function test_xhr_upload_returns_json_status_for_progress_bar(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create([
            'role' => 'admin',
            'has_completed_onboarding' => true,
        ]);

        $photo = UploadedFile::fake()->image('xhr-photo.jpg', 800, 600);

        $this->actingAs($admin)
            ->postJson(route('admin.branding.media.store'), [
                'media_type' => 'photo',
                'title' => 'XHR Upload Test',
                'photo_file' => $photo,
            ])
            ->assertCreated()
            ->assertJson(['status' => 'ok']);
    }

    public function test_filepond_chunked_video_upload_and_store_flow(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create([
            'role' => 'admin',
            'has_completed_onboarding' => true,
        ]);

        // 1. Init chunked upload
        $chunkA = 'CHUNK_PART_ONE_';
        $chunkB = 'CHUNK_PART_TWO_END';
        $totalLen = strlen($chunkA) + strlen($chunkB);

        $initRes = $this->actingAs($admin)
            ->withHeaders(['Upload-Length' => (string) $totalLen])
            ->post(route('admin.branding.upload.process'));
        $initRes->assertOk();
        $uploadId = trim($initRes->getContent());
        $this->assertStringStartsWith('fp_', $uploadId);

        // 2. Send chunk 1 & chunk 2 via PATCH
        $this->actingAs($admin)
            ->call('PATCH', route('admin.branding.upload.patch', ['patch' => $uploadId]), [], [], [], [
                'HTTP_UPLOAD_OFFSET' => '0',
                'HTTP_UPLOAD_LENGTH' => (string) $totalLen,
                'HTTP_UPLOAD_NAME' => 'testimony.mp4',
            ], $chunkA)
            ->assertStatus(204);

        $this->actingAs($admin)
            ->call('PATCH', route('admin.branding.upload.patch', ['patch' => $uploadId]), [], [], [], [
                'HTTP_UPLOAD_OFFSET' => (string) strlen($chunkA),
                'HTTP_UPLOAD_LENGTH' => (string) $totalLen,
                'HTTP_UPLOAD_NAME' => 'testimony.mp4',
            ], $chunkB)
            ->assertStatus(204);

        // 3. Submit storeMedia with uploaded_video_id
        $this->actingAs($admin)
            ->postJson(route('admin.branding.media.store'), [
                'media_type' => 'video',
                'title' => 'Chunked Video',
                'author_name' => 'Farid',
                'uploaded_video_id' => $uploadId,
                'is_featured' => '1',
            ])
            ->assertCreated()
            ->assertJson(['status' => 'ok']);

        $video = LandingMediaItem::where('title', 'Chunked Video')->firstOrFail();
        $this->assertNotNull($video->file_path);
        Storage::disk('local')->assertExists($video->file_path);
    }
}
