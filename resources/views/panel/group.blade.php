{{-- Form bölümünün başı. Veriyi twill.js okur: sekmeler, yarım satırlar ve hatanın hangi sekmede olduğu. --}}
<div class="grup" v-pre data-grup='@json(['names' => $names, 'short' => $short, 'rows' => $rows])'>
    @if ($text !== '')
        <x-panel-place :zones="$zones" />
        <p>{{ $text }}</p>
    @endif
</div>
