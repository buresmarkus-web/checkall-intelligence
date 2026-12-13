@php($b = $this->budget())
<x-filament-panels::page>
    <p style="color: var(--gray-500); max-width: 60rem;">
        KI-generierte Einschätzungen je Warengruppe. <strong>Nicht Teil des Scores.</strong> Jede Aussage wird im Code gegen
        die vorliegenden Daten bzw. die echten Suchtreffer geprüft; ohne Beleg wird sie verworfen. Modell: {{ $b['model'] }}.
    </p>

    <div style="display:flex; flex-wrap:wrap; gap:.5rem; align-items:center;">
        <x-filament::button size="sm" :color="$this->radar === '' ? 'primary' : 'gray'" wire:click="$set('radar', '')">Alle Bereiche</x-filament::button>
        @foreach ($this->filterOptions() as $k => $label)
            <x-filament::button size="sm" :color="$this->radar === $k ? 'primary' : 'gray'" wire:click="$set('radar', '{{ $k }}')">{{ $label }}</x-filament::button>
        @endforeach
    </div>

    @unless ($this->hasKey())
        <x-filament::section>
            <strong>Kein Anthropic-Zugang hinterlegt.</strong> Unter „Datenquellen“ → „Anthropic – KI-Funktionen“ → „Zugang eintragen“ den Key speichern.
        </x-filament::section>
    @endunless

    <x-filament::section heading="KI je Bereich ein- und ausschalten">
        <p style="margin:0 0 .75rem; color: var(--gray-600);">Ausgeschaltet entstehen <strong>keine KI-Kosten</strong> (auch nicht durch „Jetzt erzeugen“), und Kunden sehen für diesen Bereich keine KI-Texte. Gut, solange es wenige Kunden gibt; bei Bedarf wieder einschalten. Je Bereich gilt ein eigenes Tagesbudget.</p>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(18rem, 1fr)); gap:1rem;">
            @foreach ($this->radars() as $r)
                <div style="border:1px solid var(--gray-200); border-radius:1rem; padding:1rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:.5rem;">
                        <strong>{{ $r['name'] }}</strong>
                        <span style="font-weight:600; color: {{ $r['on'] ? '#15803d' : '#b91c1c' }}">{{ $r['on'] ? 'KI an' : 'KI aus' }}</span>
                    </div>
                    <p style="margin:.5rem 0; font-size:.9rem;">Heute: <strong>{{ number_format($r['spent'], 2, ',', '.') }} €</strong> von {{ number_format($r['budget'], 2, ',', '.') }} €
                        @if ($r['on'] && $r['spent'] >= $r['budget']) – <strong style="color:#b91c1c">Budget erreicht, pausiert bis morgen.</strong>@endif</p>
                    <x-filament::button size="sm" :color="$r['on'] ? 'danger' : 'success'" wire:click="toggle('{{ $r['radar'] }}')"
                        wire:confirm="{{ $r['on'] ? 'KI für '.$r['name'].' ausschalten? Es entstehen dann keine Kosten mehr und Kunden sehen keine KI-Texte.' : 'KI für '.$r['name'].' einschalten?' }}">{{ $r['on'] ? 'Ausschalten' : 'Einschalten' }}</x-filament::button>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <x-filament::section heading="Läufe">
        <p style="margin:0 0 .5rem;">
            <strong>Automatisch</strong> läuft täglich gegen 06:11 Uhr (Wiener Zeit, im Sommer 07:11) jede Funktion, wenn ihr Mindestabstand abgelaufen ist
            (Achtung und Nachrichten 20 Stunden, Ausblick 72 Stunden, bei Energie 48 Stunden) und das Tagesbudget des Bereichs reicht.
            Energie-Märkte, die kein Kunde nutzt (Deutschland, Schweiz), werden automatisch ausgelassen – das spart Kosten.
            <strong>Von Hand</strong> startest du hier alle Läufe sofort – unabhängig vom Mindestabstand, aber nie über das Tagesbudget hinaus.
        </p>
        @if ($this->queue !== [])
            <div wire:poll.500ms="runNext">
                <strong>{{ $this->total - count($this->queue) }} von {{ $this->total }} erledigt …</strong>
                <span style="color: var(--gray-500);">Bitte diese Seite offen lassen; jeder Lauf dauert bis zu einer Minute.</span>
            </div>
        @else
            <x-filament::button wire:click="startAll" wire:confirm="Alle KI-Läufe der eingeschalteten Bereiche jetzt starten? Das verbraucht Tagesbudget (geschätzt 0,5 bis 2 €).">Alle jetzt erzeugen</x-filament::button>
        @endif
        @if ($this->results !== [] && $this->queue === [])
            <ul style="margin-top:.75rem; font-size:.85rem;">
                @foreach ($this->results as $x)<li>{{ $x['status'] === 'ok' ? '✓' : '✗' }} {{ $x['label'] }}{{ $x['status'] === 'ok' ? '' : ' – '.$x['message'] }}</li>@endforeach
            </ul>
        @endif
    </x-filament::section>

    <x-filament::section heading="Verbrauch und Tagesbudget (gesamt)">
        <p>Heute gesamt: <strong>{{ number_format($b['spent'], 2, ',', '.') }} €</strong> von {{ number_format($b['budget'], 2, ',', '.') }} €
            @if ($b['spent'] >= $b['budget']) – <strong style="color:#b91c1c">Budget erreicht, KI pausiert bis morgen.</strong> @endif
        </p>
        <div style="display:flex; gap:2rem; flex-wrap:wrap; margin-top:.5rem; color: var(--gray-600);">
            @foreach ($this->usage() as $label => $u)
                <span>{{ $label }}: {{ number_format($u['cost'], 2, ',', '.') }} € · {{ $u['runs'] }} Läufe · {{ $u['searches'] }} Suchen</span>
            @endforeach
        </div>
        <p style="font-size:.8rem; color: var(--gray-500); margin-top:.5rem;">Kosten sind aus den gemessenen Token berechnet (Preis der Websuche ist eine Annahme, bitte mit der Anthropic-Preisliste abgleichen).</p>
    </x-filament::section>

    @foreach ($this->groups() as $g)
        <x-filament::section :heading="\App\Modules\FreshRadar\Ai\AiGroups::radarName($g['radar']).' · '.$g['name']">
            @if ($this->queue === [])
                <div style="text-align:right; margin-bottom:.5rem;"><x-filament::button size="xs" color="gray" wire:click="startAll('{{ $g['key'] }}')">Diese Gruppe erzeugen ({{ count($g['functions']) }} {{ count($g['functions']) === 1 ? 'Lauf' : 'Läufe' }})</x-filament::button></div>
            @endif
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(20rem, 1fr)); gap:1rem;">
                @foreach ($g['functions'] as $fn => $d)
                    @php($ok = $d['ok'])
                    @php($last = $d['last'])
                    <div style="border:1px solid var(--gray-200); border-radius:1rem; padding:1rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <strong>{{ config('freshradar_ki.functions')[$fn]['label'] }}</strong>
                            <x-filament::button size="xs" color="gray" wire:click="start('{{ $g['key'] }}','{{ $fn }}')" wire:loading.attr="disabled">Jetzt erzeugen</x-filament::button>
                        </div>
                        @if ($ok)
                            <div style="font-size:.75rem; color: var(--gray-500); margin:.25rem 0 .5rem;">
                                Stand {{ $ok->started_at->timezone('Europe/Vienna')->format('d.m.Y H:i') }} · KI-generiert, nicht im Score
                            </div>
                            @if ($fn === 'ausblick' && ! empty($ok->meta['summary']))
                                <p>{{ $ok->meta['summary'] }}</p>
                                @if (! empty($ok->meta['uncertainty']))<p style="font-size:.8rem; color: var(--gray-500);">Unsicherheit: {{ $ok->meta['uncertainty'] }}</p>@endif
                            @endif
                            @forelse ($ok->items ?? [] as $it)
                                <div style="margin:.5rem 0; padding-top:.5rem; border-top:1px solid var(--gray-100);">
                                    <div><strong>{{ $it['title'] ?? (($it['horizon'] ?? '').(! empty($it['direction']) ? ' · '.$it['direction'] : '')) }}</strong>
                                        @if (! empty($it['product'])) <span style="color: var(--gray-500);">· {{ $it['product'] }}</span>@endif
                                        @if (! empty($it['priority'])) <span style="color: var(--gray-500);">· {{ $it['priority'] }}</span>@endif
                                    </div>
                                    <div>{{ $it['text'] ?? $it['summary'] ?? '' }}</div>
                                    @if (! empty($it['relevance']))<div style="font-size:.85rem; color: var(--gray-600);">Warum relevant: {{ $it['relevance'] }}</div>@endif
                                    @foreach ($it['evidence'] ?? [] as $e)
                                        <div style="font-size:.75rem; color: var(--gray-500);">Beleg {{ $e['fact_id'] ?? '' }}: „{{ $e['quote'] ?? '' }}“</div>
                                    @endforeach
                                    @if (! empty($it['url']))
                                        <div style="font-size:.75rem;"><a href="{{ $it['url'] }}" target="_blank" rel="noopener noreferrer" style="color:#0071E3;">Quelle öffnen</a>@if (! empty($it['published'])) · {{ $it['published'] }}@endif</div>
                                    @endif
                                </div>
                            @empty
                                <p style="color: var(--gray-500);">Keine belegte Aussage – es liegt nichts Auffälliges vor.</p>
                            @endforelse
                            @if (! empty($ok->dropped))
                                <div style="font-size:.75rem; color: var(--gray-500);">{{ count($ok->dropped) }} Aussage(n) mangels Beleg verworfen.</div>
                            @endif
                        @else
                            <p style="color: var(--gray-500); margin-top:.5rem;">Noch kein Lauf.</p>
                        @endif
                        @if ($last && $last->status !== 'ok')
                            <div style="font-size:.8rem; color:#b91c1c; margin-top:.5rem;">Letzter Lauf {{ $last->started_at->timezone('Europe/Vienna')->format('d.m. H:i') }}: {{ $last->message }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
