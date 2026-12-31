{{-- Panelde kurulan form. Alanlar, metinler ve alıcılar Formlar bölümünden gelir. --}}
@php
    use App\Enums\FormFieldType;
    $status = session('form_status', [])[$form->id] ?? null;
    $bag = $errors->getBag('form-'.$form->id);
    // Sayfada birden çok form varsa yazılanlar yalnızca gönderilen forma döner.
    $mine = $bag->any() || $status === 'failed';
    $inputs = $form->inputs();
    $optional = collect($inputs)->contains('required', false);
@endphp
<section id="form-{{ $form->id }}" aria-labelledby="form-{{ $form->id }}-baslik">
    <h2 id="form-{{ $form->id }}-baslik" class="text-heading font-bold">{{ $form->text('heading') }}</h2>
    @if ($form->text('intro') !== '')
        <p class="mt-4 max-w-prose whitespace-pre-line text-muted">{{ $form->text('intro') }}</p>
    @endif

    @if ($status === 'sent')
        <p role="status" class="mt-6 border-s-4 border-brand bg-tint p-5 font-medium">{{ $form->text('success') }}</p>
    @elseif ($status === 'failed')
        <p role="alert" class="mt-6 border-s-4 border-danger bg-tint p-5 font-medium">{{ $form->text('error') }}</p>
    @elseif ($bag->any())
        <p role="alert" class="mt-6 border-s-4 border-danger bg-tint p-5 font-medium">{{ __('site.contact.invalid') }}</p>
    @endif

    <form method="post" action="{{ route('form.send', $form->id ?: 0, false) }}" class="mt-8 max-w-2xl space-y-6" novalidate>
        @csrf
        <input type="hidden" name="locale" value="{{ $locale }}">
        <p class="text-muted">{{ __($optional ? 'site.contact.some_required' : 'site.contact.required') }}</p>

        @foreach ($inputs as $input)
            @php
                $id = 'form-'.$form->id.'-'.$input['name'];
                $error = $bag->first($input['name']);
                $value = $mine ? old($input['name']) : null;
                $describedBy = implode(' ', array_filter([$input['help'] !== '' ? "$id-yardim" : null, $error !== '' ? "$id-hata" : null]));
                $attributes = new Illuminate\View\ComponentAttributeBag(array_filter([
                    'id' => $id, 'name' => $input['name'], 'required' => $input['required'],
                    'autocomplete' => $input['type']->autocomplete(),
                    'aria-invalid' => $error !== '' ? 'true' : null, 'aria-describedby' => $describedBy ?: null,
                ]));
            @endphp
            <div>
                @if ($input['type'] === FormFieldType::Checkbox)
                    <label class="flex items-start gap-3">
                        <input type="checkbox" value="1" class="mt-1 size-5 shrink-0 accent-brand" @checked($value) {{ $attributes }}>
                        <span>{{ $input['label'] }}@unless ($input['required']) <span class="text-muted">({{ __('site.contact.optional') }})</span>@endunless</span>
                    </label>
                @else
                    <label for="{{ $id }}" class="mb-2 block font-semibold">{{ $input['label'] }}@if ($optional && ! $input['required']) <span class="font-normal text-muted">({{ __('site.contact.optional') }})</span>@endif</label>
                    @if ($input['type'] === FormFieldType::Message)
                        <textarea rows="7" maxlength="{{ $input['max'] }}" class="field" {{ $attributes }}>{{ $value }}</textarea>
                    @elseif ($input['type'] === FormFieldType::Select)
                        <select class="field" {{ $attributes }}>
                            <option value="">{{ __('site.contact.choose') }}</option>
                            @foreach ($input['options'] as $option)
                                <option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="{{ $input['type']->inputType() }}" value="{{ $value }}" maxlength="{{ $input['max'] }}" class="field" {{ $attributes }}>
                    @endif
                @endif
                @if ($input['help'] !== '')
                    <p id="{{ $id }}-yardim" class="mt-2 text-sm text-muted">{{ $input['help'] }}</p>
                @endif
                @if ($error !== '')
                    <p id="{{ $id }}-hata" class="mt-2 font-medium text-danger">{{ $error }}</p>
                @endif
            </div>
        @endforeach

        <button type="submit" class="button cursor-pointer" @disabled($preview)>{{ $form->text('button') }}</button>
    </form>
</section>
