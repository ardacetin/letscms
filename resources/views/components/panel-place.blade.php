@props(['zones'])
{{-- Sayfanın küçük şeması; alanların göründüğü yer marka rengiyle boyanır. Anlamı yanındaki cümle taşır. --}}
@unless ($zones === ['yok'])
@php $on = fn (string $zone) => in_array($zone, $zones, true) || in_array('hepsi', $zones, true) ? 'grup__yer' : 'grup__gri'; @endphp
<svg class="grup__sema" viewBox="0 0 96 72" width="96" height="72" aria-hidden="true" focusable="false">
    <rect class="grup__cerceve" x=".5" y=".5" width="95" height="71" rx="5"/>
    @if (in_array('eposta', $zones, true))
        <rect class="grup__gri" x="18" y="18" width="60" height="38" rx="3"/><path class="grup__cizgi" d="M20 21l28 19 28-19"/>
    @elseif (in_array('arama', $zones, true))
        <rect class="grup__gri" x="10" y="10" width="76" height="8" rx="4"/><rect class="grup__yer" x="10" y="26" width="44" height="5" rx="1"/><rect class="grup__gri" x="10" y="34" width="70" height="3" rx="1"/><rect class="grup__gri" x="10" y="40" width="58" height="3" rx="1"/><rect class="grup__gri" x="10" y="52" width="38" height="5" rx="1"/><rect class="grup__gri" x="10" y="60" width="66" height="3" rx="1"/>
    @elseif (in_array('panel', $zones, true))
        <path class="grup__gri" d="M1 6a5 5 0 0 1 5-5h20v70H6a5 5 0 0 1-5-5z"/><rect class="grup__yer" x="34" y="10" width="40" height="6" rx="1"/><rect class="grup__gri" x="34" y="24" width="52" height="8" rx="2"/><rect class="grup__gri" x="34" y="38" width="52" height="8" rx="2"/><rect class="grup__gri" x="34" y="52" width="30" height="8" rx="2"/>
    @else
        <rect class="{{ $on('sekme') }}" x="6" y="4" width="26" height="5" rx="1.5"/>
        <rect class="{{ $on('bant') }}" x="1" y="12" width="94" height="5"/>
        <rect class="{{ $on('ust') }}" x="6" y="20" width="84" height="6" rx="1"/>
        <rect class="{{ $on('acilis') }}" x="6" y="29" width="84" height="12" rx="1"/>
        @foreach ([6, 35, 64] as $x)<rect class="{{ $on('icerik') }}" x="{{ $x }}" y="44" width="26" height="12" rx="1"/>@endforeach
        <path class="{{ $on('alt') }}" d="M1 60h94v6a5 5 0 0 1-5 5H6a5 5 0 0 1-5-5z"/>
        @if (in_array('kose', $zones, true))<circle class="grup__yer grup__ust" cx="84" cy="58" r="7"/>@endif
        @if (in_array('pencere', $zones, true))<rect class="grup__yer grup__ust" x="22" y="24" width="52" height="28" rx="3"/>@endif
    @endif
</svg>
@endunless
