<?php

namespace Tests\Feature;

use App\Mail\SystemErrorAlertMail;
use App\Models\Partner;
use App\Models\SystemErrorLog;
use App\Models\User;
use App\Services\ErrorAlertService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class ErrorAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Cache::flush();

        config([
            'error_alert.enabled' => true,
            'error_alert.recipient' => 'randyfauzi24@gmail.com',
            'error_alert.cooldown_minutes' => 30,
            'error_alert.console_cooldown_minutes' => 60,
            'error_alert.max_per_hour' => 5,
            'error_alert.max_per_day' => 20,
            'error_alert.prune_days' => 30,
        ]);
    }

    public function test_noise_exceptions_and_http_statuses_are_ignored(): void
    {
        $service = app(ErrorAlertService::class);

        $service->handle(new AuthenticationException('Unauthenticated'));
        $service->handle(new AuthorizationException('Forbidden'));
        $service->handle(new NotFoundHttpException('Not found'));
        $service->handle(new TokenMismatchException('CSRF mismatch'));
        $service->handle(ValidationException::withMessages(['email' => 'Invalid']));
        $service->handle(new ThrottleRequestsException('Too many attempts'));

        Mail::assertNothingQueued();
        $this->assertDatabaseCount('system_error_logs', 0);

        $this->get('/non-existent-route-404-check')->assertStatus(404);
        Mail::assertNothingQueued();
    }

    public function test_unhandled_500_http_error_queues_alert_with_kamerakita_context_and_subject(): void
    {
        Route::post('/test-error-alert-boom', function () {
            throw new RuntimeException('Database deadlock on payroll');
        })->name('test.error.boom');

        $user = User::factory()->create(['role' => 'worker']);
        $partner = Partner::factory()->create([
            'user_id' => $user->id,
            'mitra_id' => 'KMK-777',
            'partner_role' => Partner::ROLE_WORKER,
            'project_track' => Partner::TRACK_COMMERCIAL,
        ]);

        $this->actingAs($user)
            ->post('/test-error-alert-boom', ['note' => 'test payload'])
            ->assertStatus(500);

        Mail::assertQueued(SystemErrorAlertMail::class, function (SystemErrorAlertMail $mail) use ($user, $partner) {
            $subject = $mail->envelope()->subject;
            $ctx = $mail->alertData['context'];

            return str_starts_with($subject, '[KAMERAKITA BUG] RuntimeException | test.error.boom (')
                && ($ctx['user_id'] ?? null) === $user->id
                && ($ctx['users.role'] ?? null) === 'worker'
                && ($ctx['partner_id'] ?? null) === $partner->id
                && ($ctx['mitra_id'] ?? null) === 'KMK-777'
                && ($ctx['partners.partner_role'] ?? null) === Partner::ROLE_WORKER
                && ($ctx['project_track'] ?? null) === Partner::TRACK_COMMERCIAL
                && ($ctx['route_name'] ?? null) === 'test.error.boom'
                && ($ctx['method'] ?? null) === 'POST';
        });

        $this->assertDatabaseCount('system_error_logs', 1);
        $this->assertDatabaseHas('system_error_logs', [
            'exception_class' => RuntimeException::class,
            'occurrences' => 1,
        ]);
    }

    public function test_http_cooldown_deduplicates_and_increments_occurrences(): void
    {
        Route::get('/test-http-cooldown', function () {
            throw new RuntimeException('Repeated HTTP boom');
        })->name('test.http.cooldown');

        $this->get('/test-http-cooldown')->assertStatus(500);
        $this->get('/test-http-cooldown')->assertStatus(500);

        Mail::assertQueued(SystemErrorAlertMail::class, 1);

        $log = SystemErrorLog::firstOrFail();
        $this->assertSame(2, $log->occurrences);

        // After 31 minutes (> 30m HTTP cooldown), a new alert is queued.
        $this->travel(31)->minutes();
        $this->get('/test-http-cooldown')->assertStatus(500);

        Mail::assertQueued(SystemErrorAlertMail::class, 2);
        $this->assertSame(3, $log->fresh()->occurrences);
    }

    public function test_console_cooldown_is_60_minutes(): void
    {
        $service = app(ErrorAlertService::class);
        $exception = new RuntimeException('IMAP sync timeout');

        $service->handle($exception, ['source' => 'console', 'command' => 'app:pull-mailbox-emails']);
        $service->handle($exception, ['source' => 'console', 'command' => 'app:pull-mailbox-emails']);

        Mail::assertQueued(SystemErrorAlertMail::class, 1);

        // At 35 minutes, still within 60-minute console cooldown.
        $this->travel(35)->minutes();
        $service->handle($exception, ['source' => 'console', 'command' => 'app:pull-mailbox-emails']);
        Mail::assertQueued(SystemErrorAlertMail::class, 1);

        // At 61 minutes total, cooldown expired and second alert is queued.
        $this->travel(26)->minutes();
        $service->handle($exception, ['source' => 'console', 'command' => 'app:pull-mailbox-emails']);
        Mail::assertQueued(SystemErrorAlertMail::class, 2);
    }

    public function test_global_hard_cap_per_hour_and_per_day(): void
    {
        config([
            'error_alert.max_per_hour' => 3,
            'error_alert.max_per_day' => 5,
        ]);

        $service = app(ErrorAlertService::class);

        // Trigger 4 distinct exceptions in the same hour -> capped at 3.
        for ($i = 1; $i <= 4; $i++) {
            $e = new RuntimeException("Hourly error {$i}", $i);
            // Distinct line via anonymous eval-free helper: vary exception class or call site
            $this->triggerDistinctErrorAtLine($service, $i);
        }

        Mail::assertQueued(SystemErrorAlertMail::class, 3);

        // Advance 2 hours -> new hour window, trigger 3 more -> daily cap (5) allows only 2 more.
        $this->travel(2)->hours();
        for ($i = 5; $i <= 7; $i++) {
            $this->triggerDistinctErrorAtLine($service, $i);
        }

        Mail::assertQueued(SystemErrorAlertMail::class, 5);
    }

    public function test_payload_sanitization_redacts_secrets_and_truncates_long_values(): void
    {
        $service = app(ErrorAlertService::class);

        $sanitized = $service->sanitizePayload([
            'password' => 'my-secret-pass',
            'api_key' => 'key-123',
            'nested' => [
                'access_token' => 'tok-xyz',
                'webhook_signature' => 'sig-999',
                'authorization' => 'Bearer abc',
                'cookie' => 'session=123',
                'client_secret' => 'sec-000',
            ],
            'long_text' => str_repeat('A', 750),
            'normal' => 'ok',
        ]);

        $this->assertSame('[REDACTED]', $sanitized['password']);
        $this->assertSame('[REDACTED]', $sanitized['api_key']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['access_token']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['webhook_signature']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['authorization']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['cookie']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['client_secret']);
        $this->assertSame('ok', $sanitized['normal']);
        $this->assertStringEndsWith('...[TRUNCATED]', $sanitized['long_text']);
        $this->assertSame(514, mb_strlen($sanitized['long_text']));
    }

    public function test_transport_exception_is_ignored_to_prevent_infinite_loop(): void
    {
        $service = app(ErrorAlertService::class);

        $direct = new TransportException('SMTP connection refused');
        $wrapped = new RuntimeException('Mail failed', 0, $direct);

        $service->handle($direct);
        $service->handle($wrapped);

        Mail::assertNothingQueued();
        $this->assertDatabaseCount('system_error_logs', 0);
    }

    public function test_old_system_error_logs_are_pruned_after_30_days(): void
    {
        $old = SystemErrorLog::create([
            'fingerprint' => hash('sha256', 'old-error'),
            'exception_class' => RuntimeException::class,
            'message' => 'Old error',
            'file' => __FILE__,
            'line' => 10,
            'occurrences' => 1,
            'last_seen_at' => now()->subDays(31),
        ]);

        $recent = SystemErrorLog::create([
            'fingerprint' => hash('sha256', 'recent-error'),
            'exception_class' => RuntimeException::class,
            'message' => 'Recent error',
            'file' => __FILE__,
            'line' => 20,
            'occurrences' => 1,
            'last_seen_at' => now()->subDays(5),
        ]);

        Artisan::call('model:prune', ['--model' => SystemErrorLog::class]);

        $this->assertDatabaseMissing('system_error_logs', ['id' => $old->id]);
        $this->assertDatabaseHas('system_error_logs', ['id' => $recent->id]);
    }

    private function triggerDistinctErrorAtLine(ErrorAlertService $service, int $slot): void
    {
        $e = match ($slot) {
            1 => new RuntimeException('Err 1'),
            2 => new RuntimeException('Err 2'),
            3 => new RuntimeException('Err 3'),
            4 => new RuntimeException('Err 4'),
            5 => new RuntimeException('Err 5'),
            6 => new RuntimeException('Err 6'),
            default => new RuntimeException('Err 7'),
        };

        $service->handle($e, ['source' => 'console', 'command' => "test:cap:{$slot}"]);
    }
}
