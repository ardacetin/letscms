<section class="pnl-section" aria-labelledby="sina">
    <h2 id="sina">Bağlantıları sına</h2>
    <p>Deneme bu sunucudan yapılır, ziyaretçi verisi göndermez. Kayıtlı taslaktaki kimlik kullanılır.</p>
    <div class="pnl-actions">
        @foreach (App\Settings\ConsentServices::LABELS as $service => $label)
            <form method="post" action="{{ route('twill.baglanti-sina.test', $service) }}">@csrf<button class="pnl-button">{{ $label }}</button></form>
        @endforeach
    </div>
    <h2>Panelin göremediği ve ayrıca yapmanız gerekenler</h2>
    <ul class="pnl-list">
        <li>Google Analytics 4: veri saklama süresini, Google sinyallerini ve reklam özelliklerini Analytics yönetim ekranında ayarlayın.</li>
        <li>Google Tag Manager: kapsayıcıdaki her etiketi çerez envanterine yazın. Yeni etiket eklenince envanteri ve kategorileri güncelleyin; panel kapsayıcının içini okuyamaz.</li>
        <li>Meta Pixel: gelişmiş eşleştirme ve otomatik olayları Meta Etkinlik Yöneticisi’nden kapatın veya aydınlatma metnine ekleyin.</li>
        <li>YouTube ve Google Maps: izin verildikten sonra çerçevenin içinde hangi çerezlerin oluştuğunu sağlayıcı belirler; bu site onları göremez ve silemez.</li>
    </ul>
</section>
