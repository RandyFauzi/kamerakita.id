<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>KameraKita Error Alert</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 24px;">
    <div style="max-width: 780px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;">
        <div style="background: #991b1b; color: #ffffff; padding: 18px 24px;">
            <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.85;">
                KameraKita Error Alert ({{ $alert['environment'] ?? config('app.env') }})
            </div>
            <h1 style="margin: 6px 0 0; font-size: 18px; line-height: 1.35;">
                {{ $alert['exception_class'] ?? 'Throwable' }}
            </h1>
        </div>

        <div style="padding: 20px 24px;">
            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 14px; margin-bottom: 20px;">
                <div style="font-weight: 700; color: #991b1b; margin-bottom: 6px;">Pesan Error</div>
                <div style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 13px; white-space: pre-wrap; word-break: break-word;">{{ $alert['message'] ?? '-' }}</div>
                <div style="margin-top: 10px; font-size: 12px; color: #475569;">
                    <strong>Lokasi:</strong> {{ $alert['file'] ?? '-' }}:{{ $alert['line'] ?? 0 }}<br>
                    <strong>Fingerprint:</strong> <code>{{ $alert['fingerprint'] ?? '-' }}</code><br>
                    <strong>Total Occurrences:</strong> {{ $alert['occurrences'] ?? 1 }} |
                    <strong>Waktu:</strong> {{ $alert['occurred_at'] ?? '-' }}
                </div>
            </div>

            <h2 style="font-size: 14px; text-transform: uppercase; color: #334155; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px; margin-bottom: 10px;">
                Konteks KameraKita
            </h2>
            <table style="width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 20px;">
                @foreach(($alert['context'] ?? []) as $key => $val)
                    <tr>
                        <td style="padding: 6px 10px; border-bottom: 1px solid #f1f5f9; width: 200px; font-weight: 600; color: #475569; vertical-align: top;">{{ $key }}</td>
                        <td style="padding: 6px 10px; border-bottom: 1px solid #f1f5f9; font-family: ui-monospace, monospace; word-break: break-word;">
                            {{ is_scalar($val) || is_null($val) ? ($val ?? '-') : json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}
                        </td>
                    </tr>
                @endforeach
            </table>

            @if(!empty($alert['payload']))
                <h2 style="font-size: 14px; text-transform: uppercase; color: #334155; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px; margin-bottom: 10px;">
                    Sanitized Request Payload
                </h2>
                <pre style="background: #0f172a; color: #e2e8f0; padding: 14px; border-radius: 8px; font-size: 12px; overflow-x: auto; white-space: pre-wrap; word-break: break-word;">{{ json_encode($alert['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
            @endif

            <h2 style="font-size: 14px; text-transform: uppercase; color: #334155; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px; margin: 20px 0 10px;">
                Stack Trace (Top {{ count($alert['trace'] ?? []) }} Frames)
            </h2>
            <pre style="background: #f1f5f9; color: #1e293b; padding: 14px; border-radius: 8px; font-size: 11.5px; line-height: 1.5; overflow-x: auto; white-space: pre-wrap; word-break: break-word;">@foreach(($alert['trace'] ?? []) as $frame){{ $frame }}
@endforeach</pre>
        </div>
    </div>
</body>
</html>
