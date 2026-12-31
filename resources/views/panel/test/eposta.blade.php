<section class="pnl-section" aria-labelledby="sina">
    <h2 id="sina">{{ __('Gönderimi sına') }}</h2>
    <p>{{ __('Yayındaki ayarlarla, oturum açtığınız e-posta adresine tek bir ileti hazırlanır.') }}</p>
    <form method="post" action="{{ route('twill.eposta-dene.test') }}" class="pnl-actions">@csrf<button class="pnl-button">{{ __('Deneme e-postası gönder') }}</button></form>
</section>
