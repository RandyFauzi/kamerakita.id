<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('evidence');
        Storage::fake('local');
        \Illuminate\Support\Facades\Event::fake([\Illuminate\Database\Events\TransactionCommitted::class]);
    }

    public function test_worker_can_submit_atlas_report()
    {
        $user = User::factory()->create();
        Partner::factory()->create(['user_id' => $user->id, 'partner_role' => 'worker']);
        $this->actingAs($user);

        Storage::disk('local')->put('filepond-temp/tmp_email/email.jpg', 'fake-image');
        Storage::disk('local')->put('filepond-temp/tmp_atlas1/atlas1.jpg', 'fake-image');
        Storage::disk('local')->put('filepond-temp/tmp_atlas2/atlas2.jpg', 'fake-image');

        $response = $this->post(route('reports.store'), [
            'project_name' => 'atlas',
            'submission_date' => now()->format('Y-m-d'),
            'submitted_duration_minutes' => 120,
            'evidence_email_image_path' => 'tmp_email',
            'evidence_submitted_image_paths' => [
                'tmp_atlas1',
                'tmp_atlas2',
            ],
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('http://localhost');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('video_work_reports', [
            'project_name' => 'atlas',
            'submitted_duration_minutes' => 120,
        ]);
    }

    public function test_worker_can_submit_minutes_data_report()
    {
        $user = User::factory()->create();
        Partner::factory()->create(['user_id' => $user->id, 'partner_role' => 'worker']);
        $this->actingAs($user);

        Storage::disk('local')->put('filepond-temp/tmp_email_md/email.jpg', 'fake-image');
        Storage::disk('local')->put('filepond-temp/tmp_quality_md/quality.jpg', 'fake-image');

        $response = $this->post(route('reports.store'), [
            'project_name' => 'minutes_data',
            'submission_date' => now()->format('Y-m-d'),
            'submitted_duration_minutes' => 60,
            'evidence_email_image_path' => 'tmp_email_md',
            'evidence_app_quality_image_path' => 'tmp_quality_md',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('http://localhost');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('video_work_reports', [
            'project_name' => 'minutes_data',
            'submitted_duration_minutes' => 60,
        ]);
    }

    public function test_validation_fails_for_missing_required_fields()
    {
        $user = User::factory()->create();
        Partner::factory()->create(['user_id' => $user->id, 'partner_role' => 'worker']);
        $this->actingAs($user);

        $response = $this->post(route('reports.store'), []);

        $response->assertStatus(302);
        $response->assertSessionHasErrors([
            'project_name',
            'submission_date',
            'submitted_duration_minutes',
            'evidence_email_image_path',
        ]);
    }

    public function test_returns_redirect_error_for_empty_payload_meaning_oversized()
    {
        $user = User::factory()->create();
        Partner::factory()->create(['user_id' => $user->id, 'partner_role' => 'worker']);
        $this->actingAs($user);

        // Simulate an empty $_POST but a positive CONTENT_LENGTH (PHP Drops Payload)
        $response = $this->call('POST', route('reports.store'), [], [], [], [
            'CONTENT_LENGTH' => 50000000,
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors([
            'project_name',
            'submission_date',
            'submitted_duration_minutes',
            'evidence_email_image_path',
        ]);
    }
}
