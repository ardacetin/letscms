{{-- Önizleme çerçevesi: iç genişlik gerçektir, yalnızca ekrana sığması için ölçeklenir. --}}
<div class="cerceve" data-cerceve>
    <div class="arac">
        <fieldset class="secim">
            <legend>{{ __('Genişlik') }}</legend>
            @foreach ([390 => __('Telefon'), 768 => __('Tablet'), 1440 => __('Masaüstü')] as $width => $label)
                <label><input type="radio" name="genislik" value="{{ $width }}" @checked($width === 1440)><span>{{ __($label) }} {{ $width }}</span></label>
            @endforeach
        </fieldset>
        <label class="alan">{{ __('Görünüm') }}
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
        <label class="alan">{{ __('Renkler') }}
            <select name="renk">
                <option value="gorunum">{{ __('Görünümün renkleri') }}</option>
                <option value="site">{{ __('Bu sitenin renkleri') }}</option>
            </select>
        </label>
        <label class="alan">{{ __('Durum') }}
            <select name="durum">
                @foreach ($states as $key => $label)
                    <option value="{{ $key }}">{{ __($label) }}</option>
                @endforeach
            </select>
        </label>
        <a class="yeni" data-ac target="_blank" rel="noopener" href="#">{{ __('Ayrı sekmede aç') }}</a>
    </div>
    <div class="tuval" data-tuval><iframe data-onizleme title="{{ $frameTitle }}" data-taban="{{ route('twill.kutuphane.preview', absolute: false) }}"></iframe></div>
</div>
