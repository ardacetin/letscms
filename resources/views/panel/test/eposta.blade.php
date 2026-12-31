<section class="pnl-section" aria-labelledby="sina">
    <h2 id="sina">Gönderimi sına</h2>
    <p>Yayındaki ayarlarla, oturum açtığınız e-posta adresine tek bir ileti hazırlanır.</p>
    <form method="post" action="{{ route('twill.eposta-dene.test') }}" class="pnl-actions">@csrf<button class="pnl-button">Deneme e-postası gönder</button></form>
</section>
