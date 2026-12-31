@php $band = $tools->announcement; @endphp
<section class="band" data-band="{{ $band['id'] }}" data-store="{{ $band['store'] }}" data-repeat="{{ $band['repeat'] }}" data-days="{{ $band['days'] }}"
         data-tone="{{ $band['tone'] }}" data-size="{{ $band['size'] }}" data-mobile="{{ $band['mobile'] }}" style="--band-y: {{ $band['padding_y'] }}px" aria-label="{{ __('site.tools.announcement') }}">
    <div class="band-in">
        @include('tools.icon', ['name' => $band['icon']])
        <p>@if ($band['title'] !== '')<strong>{{ $band['title'] }}</strong> @endif{{ $band['text'] }}@if ($band['link']) <a href="{{ $band['link']['url'] }}">{{ $band['link']['label'] }}</a>@endif</p>
        @if ($band['dismissible'])
            <button type="button" data-band-close aria-label="{{ __('site.tools.dismiss') }}" hidden>@include('tools.icon', ['name' => 'kapat'])</button>
        @endif
    </div>
</section>
@if ($band['dismissible'])
    {{-- Kapatılmış bant, sayfa çizilmeden gizlenir; içerik zıplamaz. --}}
    <script nonce="{{ Vite::cspNonce() }}">try{let b=document.currentScript.previousElementSibling,r=JSON.parse((b.dataset.repeat==='oturum'?sessionStorage:localStorage).getItem(b.dataset.store)||'{}');if(r.id===b.dataset.band&&r.until>Date.now())b.hidden=true}catch(e){}</script>
@endif
