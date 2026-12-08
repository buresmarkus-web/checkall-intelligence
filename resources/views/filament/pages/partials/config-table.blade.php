<div style="overflow-x:auto;">
    <table style="width:100%; font-size:.85rem; border-collapse:collapse;">
        <thead><tr style="text-align:left; color:#6E6E73;"><th>Einstellung</th><th>Wert</th></tr></thead>
        <tbody>
        @foreach ($rows as [$k, $v])
            <tr style="border-top:1px solid #E8E8ED;"><td><code>{{ $k }}</code></td><td>{{ $v }}</td></tr>
        @endforeach
        </tbody>
    </table>
</div>
