{{-- Formun tek satırı: soru, ara başlık veya gizli alan. --}}
@php
    use App\Enums\FormFieldType;
    $type = $input['type'];
    $name = $input['name'];
    $many = in_array($type, [FormFieldType::Choices, FormFieldType::File], true);
    // Yazılanlar istekten geldiği gibi döner; beklenmeyen dizi veya iç içe değer gösterilmez.
    $value = $many ? array_filter((array) $value, 'is_string') : (is_scalar($value) ? (string) $value : null);
    $fileNote = $type === FormFieldType::File ? __('site.form.file_note', ['types' => implode(', ', $input['extensions']), 'size' => $input['size']]) : '';
    $describedBy = implode(' ', array_filter([$input['help'] !== '' ? "$id-yardim" : null, $fileNote !== '' ? "$id-dosya" : null, $error !== '' ? "$id-hata" : null]));
    $control = new Illuminate\View\ComponentAttributeBag(array_filter([
        'id' => $id, 'name' => $many ? $name.'[]' : $name, 'required' => $input['required'], 'autocomplete' => $type->autocomplete(),
        'placeholder' => e($input['placeholder']), 'aria-invalid' => $error !== '' ? 'true' : null, 'aria-describedby' => $describedBy ?: null,
    ]));
    $note = $input['required'] || $type === FormFieldType::Section ? '' : '('.__('site.contact.optional').')';
    $today = App\Support\SiteTime::now()->toDateString();
@endphp
@if ($type === FormFieldType::Hidden)
    @php($sent = request()->query($input['param']))
    <input type="hidden" name="{{ $name }}" value="{{ $value ?? (is_string($sent) ? Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $sent), 190, '') : '') }}">
@else
<div data-row="{{ $name }}" @if ($when) data-when="{{ $when }}" @endif @class(['min-w-0', 'sm:col-span-2' => ! $input['half']])>
    @if ($type === FormFieldType::Section)
        <h4 class="mt-4 text-xl font-bold">{{ $input['label'] }}</h4>
    @elseif ($type === FormFieldType::Checkbox || $type === FormFieldType::Newsletter)
        <label class="flex items-start gap-3">
            <input type="checkbox" value="1" class="mt-1 size-5 shrink-0 accent-brand" @checked($value) {{ $control }}>
            <span>{{ $input['label'] }} @if ($note !== '') <span class="text-muted">{{ $note }}</span> @endif</span>
        </label>
    @elseif ($type->isGroup())
        <fieldset @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
            <legend class="mb-2 block font-semibold">{{ $input['label'] }} @if ($note !== '') <span class="font-normal text-muted">{{ $note }}</span> @endif</legend>
            @if ($type->hasOptions())
                <div class="space-y-2">
                    @foreach ($input['options'] as $option)
                        <label class="flex items-start gap-3 py-1">
                            <input type="{{ $many ? 'checkbox' : 'radio' }}" name="{{ $many ? $name.'[]' : $name }}" value="{{ $option }}" class="mt-0.5 size-5 shrink-0 accent-brand"
                                @checked(in_array($option, $many ? $value : [$value], true)) @if ($input['required']) {{ $many ? 'data-group-required' : 'required' }} @endif @if ($error !== '') aria-invalid="true" @endif>
                            <span>{{ $option }}</span>
                        </label>
                    @endforeach
                </div>
            @else
                <div @class(['flex flex-wrap', 'stars' => $type === FormFieldType::Rating, 'gap-2' => $type === FormFieldType::Scale])>
                    @foreach (range($input['low'], $input['high']) as $point)
                        <label class="{{ $type === FormFieldType::Rating ? 'star' : 'point' }}">
                            <input type="radio" name="{{ $name }}" value="{{ $point }}" class="sr-only" @checked($value === (string) $point) @required($input['required']) @if ($error !== '') aria-invalid="true" @endif>
                            @if ($type === FormFieldType::Rating)
                                <span class="sr-only">{{ $point }} / {{ $input['high'] }}</span>
                                <svg viewBox="0 0 24 24" class="size-9" aria-hidden="true"><path d="m12 2.8 2.8 5.9 6.4.8-4.7 4.4 1.2 6.4-5.7-3.1-5.7 3.1 1.2-6.4-4.7-4.4 6.4-.8z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
                            @else
                                <span>{{ $point }}</span>
                            @endif
                        </label>
                    @endforeach
                </div>
                @if (array_filter($input['ends']))
                    <p class="mt-2 flex justify-between gap-6 text-sm text-muted"><span>{{ $input['low'] }}: {{ $input['ends'][0] }}</span><span class="text-end">{{ $input['high'] }}: {{ $input['ends'][1] }}</span></p>
                @endif
            @endif
        </fieldset>
    @else
        <label for="{{ $id }}" class="mb-2 block font-semibold">{{ $input['label'] }} @if ($note !== '') <span class="font-normal text-muted">{{ $note }}</span> @endif</label>
        @if ($type === FormFieldType::Message || $type === FormFieldType::Address)
            <textarea rows="{{ $type === FormFieldType::Message ? 7 : 3 }}" maxlength="{{ $input['max'] }}" @if ($type === FormFieldType::Message && $input['required']) minlength="10" @endif class="field" {{ $control }}>{{ $value }}</textarea>
        @elseif ($type === FormFieldType::Select)
            <select class="field" {{ $control }}>
                <option value="">{{ __('site.contact.choose') }}</option>
                @foreach ($input['options'] as $option)
                    <option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>
                @endforeach
            </select>
        @elseif ($type === FormFieldType::File)
            <input type="file" class="field file:me-4 file:cursor-pointer file:border-0 file:bg-transparent file:font-semibold file:text-ink" accept=".{{ implode(',.', $input['extensions']) }}"
                data-size="{{ $input['size'] }}" data-count="{{ $input['count'] }}" data-total="{{ App\Forms\Upload::total() }}" @if ($input['count'] > 1) multiple @endif {{ $control }}>
        @else
            <input type="{{ $type->inputType() }}" value="{{ $value }}" class="field" {{ $control->merge(array_filter([
                'maxlength' => $type->isText() || $type === FormFieldType::Quiz ? $input['max'] : null,
                'inputmode' => $type === FormFieldType::Url ? 'url' : null,
                'step' => $type === FormFieldType::Number ? 'any' : null,
                'min' => $type === FormFieldType::Number ? $input['low'] : ($input['dates'] === 'gelecek' && $type === FormFieldType::Date ? $today : null),
                'max' => $type === FormFieldType::Number ? $input['high'] : ($input['dates'] === 'gecmis' && $type === FormFieldType::Date ? $today : null),
            ], fn (mixed $item) => $item !== null)) }}>
        @endif
    @endif
    @if ($input['help'] !== '')
        <p id="{{ $id }}-yardim" class="mt-2 max-w-prose text-sm whitespace-pre-line text-muted">{{ $input['help'] }}</p>
    @endif
    @if ($fileNote !== '')
        <p id="{{ $id }}-dosya" class="mt-2 text-sm text-muted">{{ $fileNote }} @if ($input['count'] > 1) {{ __('site.form.file_count', ['count' => $input['count']]) }} @endif</p>
    @endif
    @if ($type !== FormFieldType::Section)
        <p id="{{ $id }}-hata" data-error class="mt-2 font-medium text-danger" @if ($error === '') hidden @endif>{{ $error }}</p>
    @endif
</div>
@endif
