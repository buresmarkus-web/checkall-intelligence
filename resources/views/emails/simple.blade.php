<!doctype html>
<html lang="de"><body style="margin:0;padding:28px 12px;background:#F5F5F7;font-family:-apple-system,BlinkMacSystemFont,'SF Pro Text','Helvetica Neue',Arial,sans-serif;color:#1D1D1F">
<div style="max-width:560px;margin:0 auto">
    <div style="padding:0 8px 16px;font-weight:600;font-size:15px;color:#1D1D1F"><span style="display:inline-block;width:22px;height:22px;border-radius:6px;background:#0071E3;color:#fff;text-align:center;line-height:22px;font-size:14px;vertical-align:-3px;margin-right:8px">✓</span>CHECKALL Intelligence</div>
    <div style="background:#fff;border-radius:28px;padding:36px 34px">
        <h1 style="font-size:28px;line-height:1.15;letter-spacing:-.02em;margin:0 0 18px">{{ $heading }}</h1>
        @foreach ($lines as $l)<p style="font-size:16px;line-height:1.55;margin:0 0 14px">{{ $l }}</p>@endforeach

        @if ($details)
            <table role="presentation" style="width:100%;border-collapse:collapse;margin:8px 0 18px;background:#F5F5F7;border-radius:16px">
                @foreach ($details as $k => $v)
                    <tr><td style="padding:10px 16px;font-size:13px;color:#6E6E73;width:34%;vertical-align:top">{{ $k }}</td><td style="padding:10px 16px;font-size:15px">{{ $v }}</td></tr>
                @endforeach
            </table>
        @endif

        @if ($steps)
            @if ($stepsTitle)<p style="font-size:15px;font-weight:600;margin:6px 0 8px">{{ $stepsTitle }}</p>@endif
            <ol style="margin:0 0 18px;padding-left:20px;font-size:15px;line-height:1.6">@foreach ($steps as $s)<li style="margin-bottom:4px">{{ $s }}</li>@endforeach</ol>
        @endif

        @if ($actionUrl)
            <p style="margin:26px 0 18px"><a href="{{ $actionUrl }}" style="display:inline-block;background:#0071E3;color:#fff;text-decoration:none;padding:13px 28px;border-radius:999px;font-weight:600;font-size:16px">{{ $actionLabel }}</a></p>
            <p style="font-size:12px;line-height:1.5;color:#6E6E73;word-break:break-all;margin:0">Funktioniert der Knopf nicht? Kopieren Sie diese Adresse in Ihren Browser:<br>{{ $actionUrl }}</p>
        @endif

        @if ($note)<p style="font-size:13px;line-height:1.5;color:#6E6E73;margin:22px 0 0;padding-top:16px;border-top:1px solid #E8E8ED">{{ $note }}</p>@endif
    </div>
    @php($contact = config('freshradar.access.contact'))   {{-- nur die ausdrücklich eingestellte Kontaktadresse; das interne Anfrage-Postfach erscheint nie im Text --}}
    <p style="text-align:center;font-size:12px;line-height:1.5;color:#6E6E73;margin:18px 0 0">@if ($contact)Fragen? Antworten Sie einfach auf diese E-Mail oder schreiben Sie an {{ $contact }}.<br>@endif CHECKALL Intelligence · checkall.at</p>
</div>
</body></html>
