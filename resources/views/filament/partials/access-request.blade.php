<div style="display:flex;flex-direction:column;gap:10px;font-size:.95rem">
    <div><strong>Name:</strong> {{ $r->name }}</div>
    <div><strong>Unternehmen:</strong> {{ $r->company ?: '–' }}</div>
    <div><strong>E-Mail:</strong> {{ $r->email }}</div>
    <div><strong>Interesse:</strong><br>{!! nl2br(e($r->interest ?: '–')) !!}</div>
    <div><strong>Eingang:</strong> {{ $r->created_at->timezone('Europe/Vienna')->format('d.m.Y H:i') }} · Einwilligung zur Speicherung: {{ $r->consent_at->timezone('Europe/Vienna')->format('d.m.Y H:i') }}</div>
    @if ($r->handled_at)<div><strong>Bearbeitet:</strong> {{ $r->handled_at->timezone('Europe/Vienna')->format('d.m.Y H:i') }} · {{ \App\Models\AccessRequest::STATUS[$r->status] }}</div>@endif
    @if ($r->note)<div><strong>Interne Notiz:</strong> {{ $r->note }}</div>@endif
</div>
