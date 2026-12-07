<!doctype html>
<html lang="de"><body style="margin:0;padding:24px;background:#F5F5F7;font-family:-apple-system,BlinkMacSystemFont,'Helvetica Neue',Arial,sans-serif;color:#1D1D1F">
<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:24px;padding:32px">
    <div style="font-weight:600;color:#6E6E73;margin-bottom:18px">CHECKALL Intelligence</div>
    <h1 style="font-size:24px;margin:0 0 16px">{{ $heading }}</h1>
    @foreach ($lines as $l)<p style="font-size:16px;line-height:1.5;margin:0 0 12px">{{ $l }}</p>@endforeach
    @if ($actionUrl)
        <p style="margin:24px 0"><a href="{{ $actionUrl }}" style="background:#0071E3;color:#fff;text-decoration:none;padding:12px 24px;border-radius:999px;font-weight:600">{{ $actionLabel }}</a></p>
        <p style="font-size:13px;color:#6E6E73;word-break:break-all">Falls der Knopf nicht funktioniert, kopieren Sie diese Adresse in den Browser:<br>{{ $actionUrl }}</p>
    @endif
</div>
</body></html>
