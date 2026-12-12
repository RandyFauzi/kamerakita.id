<?php

namespace App\Services;

use App\Mail\SystemErrorAlertMail;
use App\Models\Partner;
use App\Models\SystemErrorLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class ErrorAlertService
{
    private const MAX_TRACE_FRAMES = 20;

    private const MAX_VALUE_LENGTH = 500;

    private const SENSITIVE_KEY_PATTERN = '/(password|token|secret|authorization|cookie|api_key|signature)/i';

    public function handle(Throwable $exception, array $extraContext = []): void
    {
        try {
            if (! config('error_alert.enabled')) {
                return;
            }

            $recipient = config('error_alert.recipient');
            if (empty($recipient)) {
                return;
            }

            if ($this->shouldIgnore($exception)) {
                return;
            }

            $fingerprint = $this->buildFingerprint($exception);
            $context = $this->buildContext($extraContext);
            $payload = $this->sanitizePayload($this->extractRequestPayload());
            $trace = $this->extractTopTraceFrames($exception, self::MAX_TRACE_FRAMES);

            $occurrences = $this->recordOccurrence($fingerprint, $exception, [
                'context' => $context,
                'payload' => $payload,
                'trace' => $trace,
            ]);

            $isConsoleOrQueue = ! empty($extraContext['job']) || $this->isConsoleContext($extraContext);
            $cooldownMinutes = $isConsoleOrQueue
                ? (int) config('error_alert.console_cooldown_minutes', 60)
                : (int) config('error_alert.cooldown_minutes', 30);

            $cooldownKey = "error_alert:cooldown:{$fingerprint}";
            if (! Cache::add($cooldownKey, 1, now()->addMinutes(max(1, $cooldownMinutes)))) {
                return;
            }

            if ($this->exceedsGlobalCap()) {
                return;
            }

            $alertData = [
                'environment' => config('app.env'),
                'fingerprint' => $fingerprint,
                'exception_class' => get_class($exception),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'occurrences' => $occurrences,
                'occurred_at' => now()->toDateTimeString(),
                'subject_target' => $this->resolveSubjectTarget($context),
                'context' => $context,
                'payload' => $payload,
                'trace' => $trace,
            ];

            Mail::to($recipient)->queue(new SystemErrorAlertMail($alertData));
        } catch (Throwable $internalError) {
            try {
                Log::warning('ErrorAlertService silent failure: ' . $internalError->getMessage(), [
                    'original_exception' => get_class($exception),
                ]);
            } catch (Throwable) {
                // Never throw from exception reporter.
            }
        }
    }

    public function shouldIgnore(Throwable $exception): bool
    {
        // Prevent infinite loop when mail transport itself fails.
        $current = $exception;
        while ($current !== null) {
            if ($current instanceof TransportExceptionInterface) {
                return true;
            }
            $current = $current->getPrevious();
        }

        if (
            $exception instanceof AuthenticationException
            || $exception instanceof AuthorizationException
            || $exception instanceof ValidationException
            || $exception instanceof TokenMismatchException
            || $exception instanceof ModelNotFoundException
            || $exception instanceof ThrottleRequestsException
        ) {
            return true;
        }

        if ($exception instanceof HttpExceptionInterface) {
            $ignoredStatuses = (array) config('error_alert.ignored_http_statuses', [401, 403, 404, 419, 422, 429]);
            if (in_array($exception->getStatusCode(), $ignoredStatuses, true)) {
                return true;
            }
        }

        return false;
    }

    public function buildFingerprint(Throwable $exception): string
    {
        $appFrame = $this->findFirstAppFrame($exception) ?? '';

        return hash('sha256', implode('|', [
            get_class($exception),
            $exception->getFile(),
            $exception->getLine(),
            $appFrame,
        ]));
    }

    private function findFirstAppFrame(Throwable $exception): ?string
    {
        $normalizedAppPath = str_replace('\\', '/', app_path());

        foreach ($exception->getTrace() as $frame) {
            if (empty($frame['file'])) {
                continue;
            }

            $normalizedFile = str_replace('\\', '/', $frame['file']);
            if (str_starts_with($normalizedFile, $normalizedAppPath)) {
                $relative = ltrim(substr($normalizedFile, strlen($normalizedAppPath)), '/');
                $line = $frame['line'] ?? 0;

                return "app/{$relative}:{$line}";
            }
        }

        return null;
    }

    private function isConsoleContext(array $extraContext = []): bool
    {
        if (($extraContext['source'] ?? null) === 'console') {
            return true;
        }

        if (! app()->runningInConsole()) {
            return false;
        }

        if (app()->runningUnitTests()) {
            try {
                $request = request();
                if ($request instanceof Request && ($request->route() !== null || $request->getPathInfo() !== '/' || $request->method() !== 'GET')) {
                    return false;
                }
            } catch (Throwable) {
                return true;
            }
        }

        return true;
    }

    private function buildContext(array $extraContext = []): array
    {
        $context = [];

        if (! empty($extraContext['job'])) {
            $context['source'] = 'queue';
            $context['job'] = $extraContext['job'];
            $context['queue'] = $extraContext['queue'] ?? null;
            $context['connection'] = $extraContext['connection'] ?? null;
        } elseif ($this->isConsoleContext($extraContext)) {
            $context['source'] = 'console';
            $argv = $_SERVER['argv'] ?? [];
            $context['command'] = $extraContext['command'] ?? (count($argv) > 1 ? implode(' ', array_slice($argv, 1)) : 'artisan');
        } else {
            $context['source'] = 'http';
        }

        if ($context['source'] === 'http') {
            try {
                $request = request();
                if ($request instanceof Request) {
                    $context['url'] = $request->fullUrl();
                    $context['method'] = $request->method();
                    $context['route_name'] = $request->route()?->getName();
                    $context['ip'] = $request->ip();
                    $context['user_agent'] = $request->userAgent();
                }
            } catch (Throwable) {
                // Ignore if request is unavailable.
            }
        }

        try {
            $user = Auth::user();
            if ($user) {
                $context['user_id'] = $user->id;
                $context['users.role'] = $user->role ?? null;

                $partner = Partner::query()
                    ->select(['id', 'mitra_id', 'partner_role', 'project_track'])
                    ->where('user_id', $user->id)
                    ->first();

                if ($partner) {
                    $context['partner_id'] = $partner->id;
                    $context['mitra_id'] = $partner->mitra_id;
                    $context['partners.partner_role'] = $partner->partner_role;
                    $context['project_track'] = $partner->project_track;
                }
            }
        } catch (Throwable) {
            // DB might be unavailable when reporting a DB error.
        }

        return array_merge($context, array_diff_key($extraContext, array_flip(['job', 'queue', 'connection'])));
    }

    private function resolveSubjectTarget(array $context): string
    {
        if (! empty($context['job'])) {
            return class_basename((string) $context['job']);
        }

        if (! empty($context['command'])) {
            return (string) $context['command'];
        }

        if (! empty($context['route_name'])) {
            return (string) $context['route_name'];
        }

        if (! empty($context['url'])) {
            $path = parse_url((string) $context['url'], PHP_URL_PATH) ?: '/';

            return trim(($context['method'] ?? 'HTTP') . ' ' . $path);
        }

        return $context['source'] ?? 'app';
    }

    private function extractRequestPayload(): array
    {
        if ($this->isConsoleContext()) {
            return [];
        }

        try {
            $request = request();
            if (! $request instanceof Request) {
                return [];
            }

            return $request->except(['_token']);
        } catch (Throwable) {
            return [];
        }
    }

    public function sanitizePayload(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEY_PATTERN, $key)) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizePayload($value);
                continue;
            }

            if (is_string($value) && mb_strlen($value) > self::MAX_VALUE_LENGTH) {
                $sanitized[$key] = mb_substr($value, 0, self::MAX_VALUE_LENGTH) . '...[TRUNCATED]';
                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    private function extractTopTraceFrames(Throwable $exception, int $limit = 20): array
    {
        $frames = [];
        $trace = array_slice($exception->getTrace(), 0, $limit);

        foreach ($trace as $index => $frame) {
            $file = $frame['file'] ?? '[internal function]';
            $line = isset($frame['line']) ? "({$frame['line']})" : '';
            $call = ($frame['class'] ?? '') . ($frame['type'] ?? '') . ($frame['function'] ?? '');
            $frames[] = "#{$index} {$file}{$line}: {$call}()";
        }

        return $frames;
    }

    private function recordOccurrence(string $fingerprint, Throwable $exception, array $contextJson): int
    {
        try {
            $now = now();
            $existing = SystemErrorLog::where('fingerprint', $fingerprint)->first();

            if ($existing) {
                $existing->increment('occurrences');
                $existing->forceFill([
                    'message' => $exception->getMessage(),
                    'context_json' => $contextJson,
                    'last_seen_at' => $now,
                ])->save();

                return (int) $existing->fresh()->occurrences;
            }

            $created = SystemErrorLog::create([
                'fingerprint' => $fingerprint,
                'exception_class' => get_class($exception),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'occurrences' => 1,
                'context_json' => $contextJson,
                'last_seen_at' => $now,
            ]);

            return (int) $created->occurrences;
        } catch (Throwable) {
            return 1;
        }
    }

    private function exceedsGlobalCap(): bool
    {
        $maxPerHour = (int) config('error_alert.max_per_hour', 5);
        $maxPerDay = (int) config('error_alert.max_per_day', 20);

        $hourKey = 'error_alert:cap:hour:' . now()->format('YmdH');
        Cache::add($hourKey, 0, now()->addHours(2));
        $hourCount = (int) Cache::increment($hourKey);

        if ($hourCount > $maxPerHour) {
            return true;
        }

        $dayKey = 'error_alert:cap:day:' . now()->format('Ymd');
        Cache::add($dayKey, 0, now()->addDays(2));
        $dayCount = (int) Cache::increment($dayKey);

        return $dayCount > $maxPerDay;
    }
}
