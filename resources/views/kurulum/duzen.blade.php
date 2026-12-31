{{-- Veritabanına ve temaya ihtiyaç duymaz; hiçbir dış dosya yüklemez. --}}
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title')</title>
    <style>
        *{box-sizing:border-box;margin:0}
        body{font:1rem/1.55 system-ui,sans-serif;color:#262626;background:#f2f2f2;overflow-wrap:break-word}
        main{max-width:36rem;margin:0 auto;padding:clamp(1.5rem,6vh,4rem) 1.25rem 4rem}
        .languages{display:flex;gap:1.25rem;justify-content:flex-end;margin-bottom:1rem}
        .languages>*{color:inherit;padding:.5rem 0}
        .languages [aria-current]{font-weight:600}
        h1{font-size:1.75rem;line-height:1.2;font-weight:600;margin-bottom:.5rem}
        h2{font-size:1.125rem;font-weight:600}
        p{max-width:60ch}
        .lead{color:#595959;margin-bottom:1.75rem}
        .sheet{background:#fff;border:1px solid #d9d9d9;border-radius:3px;padding:clamp(1.25rem,5vw,2rem)}
        .group+.group{margin-top:2rem;padding-top:1.75rem;border-top:1px solid #d9d9d9}
        .group h2+p{color:#595959;margin-top:.25rem}
        .field{margin-top:1.25rem}
        label{display:block;font-weight:500;margin-bottom:.25rem}
        .hint{color:#595959;font-size:.875rem;margin-bottom:.375rem}
        .wrong{color:#b3261e;font-size:.875rem;margin-top:.375rem}
        input{width:100%;min-height:2.75rem;padding:.5rem .75rem;border:1px solid #767676;border-radius:3px;background:#fff;color:inherit;font:inherit}
        input[aria-invalid]{border:2px solid #b3261e}
        .button{display:inline-flex;align-items:center;justify-content:center;min-height:2.75rem;margin-top:1.75rem;padding:.5rem 1.25rem;border:1px solid #157a2c;border-radius:3px;background:#157a2c;color:#fff;font:inherit;font-weight:500;text-decoration:none;cursor:pointer}
        .button:hover{background:#0f5f21;border-color:#0f5f21}
        .button[aria-disabled]{background:#595959;border-color:#595959;cursor:progress}
        :focus-visible{outline:3px solid #1558b0;outline-offset:2px}
        .stop{margin-bottom:1.5rem;padding:.75rem 1rem;background:#fdeceb;border-left:4px solid #b3261e}
        .stop a{color:inherit}
        ul{padding-left:1.25rem}
        .tasks{list-style:none;padding:0}
        .tasks li{padding:.875rem 0;border-bottom:1px solid #d9d9d9}
        .tasks li:first-child{padding-top:0}
        code{font:.9375em ui-monospace,monospace;background:#f2f2f2;padding:.1em .3em;overflow-wrap:anywhere}
        .sheet p+p{margin-top:.75rem}
    </style>
</head>
<body>
<main>
    <nav class="languages" aria-label="{{ __('site.language') }}">
        @foreach (App\Panel\PanelLanguage::NAMES as $code => $name)
            @if ($code === app()->getLocale())<span aria-current="true">{{ $name }}</span>@else<a href="?dil={{ $code }}" lang="{{ $code }}" hreflang="{{ $code }}">{{ $name }}</a>@endif
        @endforeach
    </nav>
    <h1>@yield('title')</h1>
    <p class="lead">@yield('lead')</p>
    @yield('content')
</main>
</body>
</html>
