@if ($form)
    <x-ui.section :section="$section ?? null" as="div">@include('partials.form')</x-ui.section>
@endif
