@php $from ??= 'Yayında'; $to ??= 'Taslakta'; @endphp
<table class="pnl-table pnl-table--diff">
    <thead><tr><th scope="col">Ayar</th><th scope="col">{{ $from }}</th><th scope="col">{{ $to }}</th></tr></thead>
    <tbody>
        @foreach ($changes as $change)
            <tr>
                <th scope="row">{{ $change['label'] }}</th>
                @foreach (['from', 'to'] as $side)
                    <td data-label="{{ $side === 'from' ? $from : $to }}">
                        @if (preg_match('/^#[0-9a-f]{6}$/', $change[$side]))<span class="pnl-swatch" style="background:{{ $change[$side] }}"></span>@endif{{ $change[$side] }}
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
