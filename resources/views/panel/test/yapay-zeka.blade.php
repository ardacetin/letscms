@php($usage = app(App\Assistant\Usage::class)->month())
<section class="pnl-section" aria-labelledby="sina">
    <h2 id="sina">{{ __('Bağlantıyı sına') }}</h2>
    <p>{{ __('Kayıtlı taslaktaki anahtar ve model denenir. Metin gönderilmez, ücret yazılmaz.') }}</p>
    <form method="post" action="{{ route('twill.yapay-zeka-dene.test') }}" class="pnl-actions">@csrf<button class="pnl-button">{{ __('Bağlantıyı sına') }}</button></form>
    <h2>{{ __('Bu ayki kullanım') }}</h2>
    <ul class="pnl-list">
        <li>{{ __(':count istek (sınır :limit)', ['count' => number_format($usage['requests'], 0, ',', '.'), 'limit' => number_format(app(App\Settings\Settings::class)->live('yapay-zeka')['monthly_limit'], 0, ',', '.')]) }}</li>
        <li>{{ __('Gönderilen :input, üretilen :output birim (token). Ücret, servisin fiyat listesine göre bu sayılardan hesaplanır.', ['input' => number_format($usage['input_tokens'], 0, ',', '.'), 'output' => number_format($usage['output_tokens'], 0, ',', '.')]) }}</li>
    </ul>
</section>
