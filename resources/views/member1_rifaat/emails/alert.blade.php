<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $alertTitle }}</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #0f172a; color: #e2e8f0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 24px;">
        <div style="font-size: 12px; font-weight: bold; text-transform: uppercase; color: {{ $severity === 'critical' ? '#f87171' : ($severity === 'warning' ? '#fbbf24' : '#60a5fa') }}; margin-bottom: 8px;">
            LifePulse &bull; {{ strtoupper($category) }} &bull; {{ strtoupper($severity) }}
        </div>
        <h2 style="margin: 0 0 12px; color: #ffffff; font-size: 20px;">{{ $alertTitle }}</h2>
        <p style="margin: 0 0 20px; line-height: 1.6; color: #cbd5e1; font-size: 14px;">{{ $alertMessage }}</p>

        @if ($actionUrl)
            <div style="margin-top: 20px;">
                <a href="{{ $actionUrl }}" style="display: inline-block; background-color: #dc2626; color: #ffffff; text-decoration: none; font-weight: bold; padding: 10px 18px; border-radius: 8px; font-size: 13px;">
                    {{ $actionLabel ?? 'View Details' }}
                </a>

                @if ($declineUrl)
                    <a href="{{ $declineUrl }}" style="display: inline-block; margin-left: 10px; background-color: #334155; color: #e2e8f0; text-decoration: none; font-weight: bold; padding: 10px 18px; border-radius: 8px; font-size: 13px;">
                        Decline Request
                    </a>
                @endif
            </div>
        @endif

        <hr style="border: none; border-top: 1px solid #334155; margin: 24px 0 12px;">
        <p style="font-size: 11px; color: #94a3b8; margin: 0;">
            LifePulse Voluntary Blood Donation &amp; Emergency Matching Platform
        </p>
    </div>
</body>
</html>
