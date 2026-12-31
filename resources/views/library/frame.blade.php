{{-- Önizleme çerçevesi: iç genişlik gerçektir, yalnızca ekrana sığması için ölçeklenir. --}}
<div class="cerceve" data-cerceve>
    <div class="arac">
        <fieldset class="secim">
            <legend>Genişlik</legend>
            @foreach ([390 => 'Telefon', 768 => 'Tablet', 1440 => 'Masaüstü'] as $width => $label)
                <label><input type="radio" name="genislik" value="{{ $width }}" @checked($width === 1440)><span>{{ $label }} {{ $width }}</span></label>
            @endforeach
        </fieldset>
        <label class="alan">Görünüm
            <select name="kimlik">
                @foreach (collect($looks)->groupBy('group', true) as $group => $members)
                    <optgroup label="{{ $group }}">
                        @foreach ($members as $key => $look)
                            <option value="{{ $key }}">{{ $look->name }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </label>
        <label class="alan">Renkler
            <select name="renk">
                <option value="gorunum">Görünümün renkleri</option>
                <option value="site">Bu sitenin renkleri</option>
            </select>
        </label>
        <label class="alan">Durum
            <select name="durum">
                @foreach ($states as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <a class="yeni" data-ac target="_blank" rel="noopener" href="#">Ayrı sekmede aç</a>
    </div>
    <div class="tuval" data-tuval><iframe data-onizleme title="{{ $frameTitle }}" data-taban="{{ route('twill.kutuphane.preview', absolute: false) }}"></iframe></div>
</div>
