<section id="iletisim-formu" aria-labelledby="iletisim-formu-baslik">
    <h2 id="iletisim-formu-baslik" class="text-heading font-bold">{{ __('site.contact.form_title') }}</h2>

    @if (session('contact_status') === 'sent')
        <p role="status" class="mt-6 border-l-4 border-brand bg-tint p-5 font-medium">{{ __('site.contact.sent') }}</p>
    @elseif (session('contact_status') === 'failed')
        <p role="alert" class="mt-6 border-l-4 border-danger bg-tint p-5 font-medium">{{ __('site.contact.failed') }}</p>
    @elseif ($errors->any())
        <p role="alert" class="mt-6 border-l-4 border-danger bg-tint p-5 font-medium">{{ __('site.contact.invalid') }}</p>
    @endif

    <form method="post" action="{{ route('contact.send', [], false) }}" class="mt-8 max-w-2xl space-y-6" novalidate>
        @csrf
        <input type="hidden" name="locale" value="{{ $locale }}">
        <p class="text-muted">{{ __('site.contact.required') }}</p>

        @foreach (['name' => 'name', 'email' => 'email', 'message' => null] as $field => $autocomplete)
            <div>
                <label for="contact-{{ $field }}" class="mb-2 block font-semibold">{{ __('site.contact.'.$field) }}</label>
                @php($attributes = new Illuminate\View\ComponentAttributeBag(array_filter([
                    'id' => 'contact-'.$field, 'name' => $field, 'class' => 'field', 'required' => true,
                    'autocomplete' => $autocomplete,
                    'aria-invalid' => $errors->has($field) ? 'true' : null,
                    'aria-describedby' => $errors->has($field) ? "contact-$field-error" : null,
                ])))
                @if ($field === 'message')
                    <textarea rows="7" maxlength="5000" {{ $attributes }}>{{ old($field) }}</textarea>
                @else
                    <input type="{{ $field === 'email' ? 'email' : 'text' }}" value="{{ old($field) }}" maxlength="{{ $field === 'email' ? 190 : 120 }}" {{ $attributes }}>
                @endif
                @error($field)
                    <p id="contact-{{ $field }}-error" class="mt-2 font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>
        @endforeach

        <button type="submit" class="button cursor-pointer" @disabled($preview)>{{ __('site.contact.send') }}</button>
    </form>
</section>
