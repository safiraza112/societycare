@php $rtl = in_array(app()->getLocale(), ['ur', 'pa', 'sd'], true); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $headline }}</title></head>
<body style="margin:0;background:#F8FAFC;font-family:{{ $rtl ? "'Noto Nastaliq Urdu','Noto Naskh Arabic',Tahoma,serif" : "Inter,'Segoe UI',Arial,sans-serif" }};color:#475569;line-height:{{ $rtl ? '2' : '1.6' }}">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #E2E8F0;border-radius:12px">
            <tr><td style="padding:20px 28px;border-bottom:1px solid #E2E8F0">
                <span style="display:inline-block;width:28px;height:28px;border-radius:7px;background:#146C43;vertical-align:middle"></span>
                <strong style="color:#0F172A;font-size:16px;vertical-align:middle;margin:0 8px">{{ __('app.app_name') }}</strong>
            </td></tr>
            <tr><td style="padding:28px">
                <p style="margin:0 0 12px">{{ __('app.mail.greeting', ['name' => $recipientName]) }}</p>
                <h1 style="margin:0 0 8px;font-size:20px;color:#0F172A">{{ $headline }}</h1>
                <p style="margin:0 0 20px">{{ $body }}</p>
                @if ($trackingId)
                    <p style="margin:0 0 20px">{{ __('app.mail.tracking') }}:
                        <span dir="ltr" style="font-family:'JetBrains Mono',Consolas,monospace;background:#F1F5F9;border:1px solid #E2E8F0;border-radius:6px;padding:2px 8px;color:#0F172A">{{ $trackingId }}</span></p>
                @endif
                @if ($actionUrl)
                    <a href="{{ $actionUrl }}" style="display:inline-block;background:#146C43;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:6px;font-weight:600">{{ __('app.mail.button') }}</a>
                @endif
            </td></tr>
            <tr><td style="padding:16px 28px;border-top:1px solid #E2E8F0;font-size:12px;color:#94A3B8">
                {{ __('app.mail.footer', ['society' => app(\App\Services\SettingsService::class)->get('society_name')]) }}
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
