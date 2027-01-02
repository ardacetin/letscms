@if ($buttons)
    <x-ui.section :section="$section ?? null" as="div">
        <ul @class(['flex flex-wrap gap-4', 'justify-center' => $centered])>
            @foreach ($buttons as $button)
                <li><x-ui.button :href="$button['url']">{{ $button['label'] }}</x-ui.button></li>
            @endforeach
        </ul>
    </x-ui.section>
@endif
