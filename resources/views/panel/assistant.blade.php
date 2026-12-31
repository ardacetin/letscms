{{-- Yapay zekâ yardımcısı: resources/panel/assistant.js düğmeleri ve bu iki pencereyi yönetir. --}}
<script type="application/json" id="yz-ayar">{!! json_encode([
    'url' => route('twill.yapay-zeka.run'),
    'token' => csrf_token(),
    'isler' => App\Assistant\Task::menu(),
    'metin' => [
        'dugme' => __('Yapay zekâ'),
        'dugmeAdi' => __('Yapay zekâ yardımı: :field'),
        'baslik' => __('Başlık'),
        'nasil' => __('Nasıl olsun?'),
        'ek' => __('Eklemek istediğiniz (isteğe bağlı)'),
        'isteyin' => __('Önce ne istediğinizi yazın.'),
        'oner' => __('Öneri al'),
        'yeniden' => __('Yeniden dene'),
        'calisiyor' => __('Yazılıyor… Uzun metinde bir dakikayı bulabilir.'),
        'hazir' => __('Öneri hazır. Alana yerleştirmeden önce okuyun; bilgi hatası olabilir.'),
        'sayac' => __(':count / :max karakter'),
        'uzun' => __('Bu alan en çok :max karakter alır. Yerleştirmeden önce kısaltın.'),
        'yerlesti' => __('Yerleştirildi, henüz kaydedilmedi.'),
        'kaydedildi' => __('Yerleştirildi ve kaydedildi.'),
        'kapat' => __('Kapat'),
        'vazgec' => __('Vazgeç'),
        'geri' => __('Önceki metne dön'),
        'donuldu' => __('Önceki metne dönüldü.'),
        'seo' => __('SEO alanlarını doldur'),
        'seoDolu' => __('SEO alanlarının ve özetin hepsi dolu. Değiştirmek istediğiniz alanın kendi düğmesini kullanın.'),
        'bosSayfa' => __('Önce sayfaya metin yazın; öneri sayfanın içeriğinden çıkarılır.'),
        'cevir' => __('Bütün metinleri çevir'),
        'sayi' => __(':count alan çevrilecek.'),
        'alanYok' => __('Çevrilecek alan yok. Kaynak dilde metin olmayabilir veya hedef dildeki alanlar dolu olabilir.'),
        'ilerleme' => __('Çevriliyor: :done / :total alan'),
        'bitti' => __(':count alan çevrildi, henüz kaydedilmedi. Metinleri okuyun, sonra kaydedin. Yeni dilin yayımlanması için dil seçiminde o dili ayrıca işaretleyin.'),
        'yarim' => __(':count alan çevrildi, kalanı çevrilemedi.'),
        'uzunlar' => __('Karakter sınırını aşan alanlar: :fields'),
        'hata' => __('İstek tamamlanamadı. Bağlantınızı denetleyip yeniden deneyin.'),
        'oturum' => __('Oturumunuz kapanmış. Metninizi kopyalayıp sayfayı yenileyin.'),
        'yetki' => __('Yapay zekâ yardımını kullanma yetkiniz yok veya yardım kapatılmış.'),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>

<dialog class="yz" id="yz-alan" aria-labelledby="yz-alan-baslik">
    <form method="dialog" novalidate>
        <header class="yz__head">
            <h2 id="yz-alan-baslik"></h2>
            <button type="button" class="yz__close" data-yz-kapat aria-label="{{ __('Kapat') }}">&times;</button>
        </header>
        <div data-yz-secim>
            <label for="yz-is">{{ __('Ne yapılsın?') }}</label>
            <select id="yz-is"></select>
            <div data-yz-kaynak>
                <label for="yz-kaynak">{{ __('Kaynak dil') }}</label>
                <select id="yz-kaynak"></select>
            </div>
            <div data-yz-istek>
                <label for="yz-istek"></label>
                <textarea id="yz-istek" rows="3" maxlength="2000"></textarea>
            </div>
        </div>
        <p class="yz__status" role="status"></p>
        <div class="yz__results"></div>
        <footer class="yz__foot">
            <button type="button" class="pnl-button pnl-button--main" data-yz-yerlestir>{{ __('Alana yerleştir') }}</button>
            <button type="submit" class="pnl-button" data-yz-oner></button>
            <button type="button" class="pnl-button" data-yz-kapat>{{ __('Vazgeç') }}</button>
        </footer>
    </form>
</dialog>

<dialog class="yz" id="yz-sayfa" aria-labelledby="yz-sayfa-baslik">
    <form method="dialog" novalidate>
        <header class="yz__head">
            <h2 id="yz-sayfa-baslik">{{ __('Bütün metinleri çevir') }}</h2>
            <button type="button" class="yz__close" data-yz-kapat aria-label="{{ __('Kapat') }}">&times;</button>
        </header>
        <div class="yz__pair">
            <div><label for="yz-dilden">{{ __('Kaynak dil') }}</label><select id="yz-dilden"></select></div>
            <div><label for="yz-dile">{{ __('Çevrilecek dil') }}</label><select id="yz-dile"></select></div>
        </div>
        <label class="yz__check"><input type="checkbox" id="yz-ustune"> <span>{{ __('Dolu alanları da yeniden çevir') }}</span></label>
        <p class="yz__status" role="status"></p>
        <footer class="yz__foot">
            <button type="submit" class="pnl-button pnl-button--main">{{ __('Çevir') }}</button>
            <button type="button" class="pnl-button" data-yz-kapat>{{ __('Vazgeç') }}</button>
        </footer>
    </form>
</dialog>
@vite(['resources/panel/panel.css', 'resources/panel/assistant.css', 'resources/panel/assistant.js'])
