@php $columns = __('site.consent.columns'); @endphp
<ul class="cookie-list">
    @foreach ($rows as $row)
        <li><strong>{{ $row['cookie'] }}</strong>
            <dl>
                @foreach (['provider', 'purpose', 'duration', 'domain', 'transfer'] as $name)
                    @if ($row[$name] !== '')<div><dt>{{ $columns[$name] }}</dt><dd>{{ $row[$name] }}</dd></div>@endif
                @endforeach
            </dl></li>
    @endforeach
</ul>
