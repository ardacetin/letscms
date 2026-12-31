{{-- Panelde kurulan form. Alanlar, metinler ve alıcılar Formlar bölümünden gelir. Betik yüklenmese de bütün adımlar alt alta görünür ve form çalışır. --}}
@php
    $open = $form->isOpen();
    $status = session('form_status', [])[$form->id] ?? null;
    // Son yeri alan ziyaretçi de gönderiminin ulaştığını görür.
    $status = $open || $status === 'sent' ? $status : 'closed';
    $bag = $errors->getBag('form-'.$form->id);
    // Sayfada birden çok form varsa yazılanlar yalnızca gönderilen forma döner.
    $mine = $bag->any() || $status === 'failed';
    $pages = ! $open && ! $preview ? [] : $form->pages();
    $questions = collect($pages)->flatMap(fn (array $page) => $page['rows'])->reject(fn (array $row) => $row['type']->isLayout() || $row['type'] === App\Enums\FormFieldType::Hidden);
    $optional = $questions->contains('required', false);
    $steps = count($pages);
    $rule = fn (?array $when) => $when === null ? null : json_encode($when);
@endphp
{{-- Aynı form sayfada iki kez seçildiyse kimlikler çakışmasın diye yalnızca ilki gösterilir. --}}
@unless (request()->attributes->get("form-$form->id"))
@php(request()->attributes->set("form-$form->id", true))
<section id="form-{{ $form->id }}" aria-labelledby="form-{{ $form->id }}-baslik">
    <h2 id="form-{{ $form->id }}-baslik" class="text-heading font-bold">{{ $form->text('heading') }}</h2>
    @if ($form->text('intro') !== '')
        <p class="mt-4 max-w-prose whitespace-pre-line text-muted">{{ $form->text('intro') }}</p>
    @endif

    @if ($status === 'sent')
        <p role="status" class="mt-6 border-s-4 border-brand bg-tint p-5 font-medium whitespace-pre-line">{{ $form->text('success') }}</p>
    @elseif ($status === 'closed')
        <p role="status" class="mt-6 border-s-4 border-brand bg-tint p-5 font-medium whitespace-pre-line">{{ $form->text('closed') }}</p>
    @elseif ($status === 'failed')
        <p role="alert" class="mt-6 border-s-4 border-danger bg-tint p-5 font-medium">{{ $form->text('error') }}</p>
    @elseif ($bag->any())
        <p role="alert" class="mt-6 border-s-4 border-danger bg-tint p-5 font-medium">{{ __('site.contact.invalid') }}</p>
    @endif

    @if ($pages !== [])
        {{-- Yerleşim, formun betiğini yalnızca bu işaret varken yükler. --}}
        @php(request()->attributes->set('has-form', true))
        <form method="post" action="{{ route('form.send', $form->id ?: 0, false) }}" class="mt-8 max-w-2xl" novalidate
            data-form data-start="{{ $status === 'failed' ? 'last' : 'first' }}" data-required="{{ __('site.form.required') }}" data-check="{{ __('site.form.check') }}"
            data-step-text="{{ __('site.form.step') }}" @if ($questions->contains('type', App\Enums\FormFieldType::File)) enctype="multipart/form-data" @endif>
            @csrf
            <input type="hidden" name="locale" value="{{ app()->getLocale() }}">
            <input type="hidden" name="form_sure" data-elapsed>
            <div class="sr-only" aria-hidden="true"><label>{{ __('site.newsletter.trap') }}<input name="web_sitesi" tabindex="-1" autocomplete="off"></label></div>

            <div data-progress class="mb-8" hidden>
                <p data-progress-text class="mb-2 font-semibold" aria-live="polite"></p>
                <div class="h-1.5 bg-line" aria-hidden="true"><div data-progress-bar class="h-full bg-brand"></div></div>
            </div>
            <p class="mb-6 text-muted">{{ __($optional ? 'site.contact.some_required' : 'site.contact.required') }}</p>

            @foreach ($pages as $page)
                <div data-step @if ($page['name']) data-row="{{ $page['name'] }}" data-when="{{ $rule($page['when']) }}" @endif @class(['mt-12' => ! $loop->first])>
                    @if ($page['title'] !== '')
                        <h3 data-step-title class="mb-2 text-2xl font-bold">{{ $page['title'] }}</h3>
                        @if ($page['help'] !== '') <p class="max-w-prose whitespace-pre-line text-muted">{{ $page['help'] }}</p> @endif
                    @endif
                    <div class="grid gap-6 pt-2 sm:grid-cols-2">
                        @foreach ($page['rows'] as $input)
                            @include('partials.form-row', ['id' => 'form-'.$form->id.'-'.$input['name'], 'when' => $rule($input['when']),
                                'error' => $bag->first($input['name']) ?: $bag->first($input['name'].'.*'), 'value' => $mine ? old($input['name']) : null])
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="mt-8 flex flex-wrap gap-3">
                <button type="button" data-back class="button button-quiet cursor-pointer" hidden>{{ __('site.form.back') }}</button>
                <button type="button" data-next class="button cursor-pointer" hidden>{{ __('site.form.next') }}</button>
                <button type="submit" class="button cursor-pointer" @disabled($preview)>{{ $form->text('button') }}</button>
            </div>
        </form>
    @endif
</section>
@endunless
