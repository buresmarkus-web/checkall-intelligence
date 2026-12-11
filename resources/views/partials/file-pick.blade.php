{{-- Dateiauswahl im Stil der Seite (der Browser-Standardknopf ist unformatiert und englisch). $label: Knopftext --}}
<span class="filepick">
    <label class="pick">{{ $label ?? 'Datei auswählen' }}<input type="file" name="datei" accept=".xlsx,.csv,.txt" required onchange="this.closest('.filepick').querySelector('.fname').textContent = this.files.length ? this.files[0].name : 'Keine Datei gewählt'"></label>
    <span class="fname">Keine Datei gewählt</span>
</span>
