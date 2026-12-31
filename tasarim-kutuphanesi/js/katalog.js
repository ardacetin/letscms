/* Katalog arayüzü. Seçimler yalnızca bu tarayıcıda (localStorage) saklanır. */
const STORE = 'tasarim-kutuphanesi';
const read = () => { try { return JSON.parse(localStorage.getItem(STORE)) ?? {}; } catch { return {}; } };
const save = (values) => localStorage.setItem(STORE, JSON.stringify({ ...read(), ...values }));

/* Türkçe harf ayrımı aranırken önemsizdir: "bagis" yazınca "Bağış" bulunur. */
const plain = (text) => text.toLocaleLowerCase('tr').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replaceAll('ı', 'i');

let timer;
function announce(message) {
    const box = document.getElementById('duyuru');
    box.textContent = message;
    box.hidden = false;
    clearTimeout(timer);
    timer = setTimeout(() => { box.hidden = true; }, 4000);
}

async function copy(text, message) {
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        // Güvenli bağlam dışında (ör. ağdaki başka bir bilgisayardan) pano kapalıdır.
        const area = Object.assign(document.createElement('textarea'), { value: text });
        document.body.append(area);
        area.select();
        const done = document.execCommand('copy');
        area.remove();
        if (!done) return announce('Kopyalanamadı. Metni seçip elle kopyalayın.');
    }
    announce(message);
}

document.querySelectorAll('[data-kopyala]').forEach((button) => {
    button.addEventListener('click', () => copy(button.dataset.kopyala, button.dataset.bildir));
});

/* Arama ve aile süzgeci. Durum adreste durur; bağlantı paylaşılınca korunur. */
const filter = document.querySelector('[data-suzgec]');

if (filter) {
    const items = [...document.querySelectorAll('[data-oge]')].map((node) => ({ node, text: plain(node.dataset.metin) }));
    const params = new URLSearchParams(location.search);

    filter.ara.value = params.get('ara') ?? '';
    const family = filter.querySelector(`[name=aile][value="${CSS.escape(params.get('aile') ?? '')}"]`);
    if (family) family.checked = true;

    const apply = () => {
        const words = plain(filter.ara.value).split(/\s+/).filter(Boolean);
        const chosen = filter.elements.aile.value;
        let count = 0;

        items.forEach(({ node, text }) => {
            const visible = (!chosen || node.dataset.aile === chosen) && words.every((word) => text.includes(word));
            node.hidden = !visible;
            count += visible;
        });
        document.querySelectorAll('[data-grup]').forEach((group) => { group.hidden = !group.querySelector('[data-oge]:not([hidden])'); });

        const active = words.length > 0 || chosen;
        filter.querySelector('[data-sonuc]').textContent = count === 0
            ? 'Eşleşen seçenek yok. Daha kısa bir sözcük deneyin veya aileyi değiştirin.'
            : active ? `${count} seçenek` : '';

        const query = new URLSearchParams();
        if (filter.ara.value) query.set('ara', filter.ara.value);
        if (chosen) query.set('aile', chosen);
        const suffix = query.size ? `?${query}` : '';
        history.replaceState(null, '', location.pathname + suffix);
        items.forEach(({ node }) => { const link = node.querySelector('a'); link.href = link.pathname + suffix; });
    };

    filter.addEventListener('input', apply);
    filter.addEventListener('submit', (event) => event.preventDefault());
    apply();

    // Ayrıntı sayfasında seçili satır görünür kalsın.
    const current = document.querySelector('.satirlar [aria-current]');
    if (current) current.parentElement.parentElement.scrollTop = current.offsetTop - current.parentElement.parentElement.offsetTop - 80;
}

/* Önizleme çerçevesi */
const frame = document.querySelector('[data-cerceve]');

if (frame) {
    const iframe = frame.querySelector('iframe');
    const canvas = frame.querySelector('[data-tuval]');
    const field = (name) => frame.querySelector(`[name=${name}]`);
    const width = () => Number(frame.querySelector('[name=genislik]:checked').value);
    const builder = document.querySelector('[data-olustur]');
    const id = document.querySelector('[data-id]')?.dataset.id;
    const stored = read();

    const shared = new URLSearchParams(location.search);
    const pick = (name) => shared.get(name) ?? stored[name];
    ['kimlik', 'durum'].forEach((name) => {
        const select = field(name);
        if ([...select.options].some((option) => option.value === pick(name))) select.value = pick(name);
    });
    const size = frame.querySelector(`[name=genislik][value="${CSS.escape(pick('genislik') ?? '')}"]`);
    if (size) size.checked = true;

    const fit = () => {
        const inner = width();
        const scale = Math.min(1, canvas.clientWidth / inner);
        const fixed = builder && matchMedia('(min-width: 60rem)').matches;
        const height = fixed ? canvas.clientHeight : Math.min(innerHeight * .82, (inner === 390 ? 844 : inner === 768 ? 1024 : 900) * scale);

        if (!fixed) canvas.style.height = `${height}px`;
        iframe.style.width = `${inner}px`;
        iframe.style.height = `${height / scale}px`;
        iframe.style.transform = `scale(${scale}) translateX(-50%)`;
    };

    const parts = document.querySelector('[data-parcalar]');
    const presets = builder ? JSON.parse(builder.dataset.hazir) : null;
    const families = ['header', 'hero', 'card', 'footer'];
    const boxes = parts ? [...parts.querySelectorAll('[name=acik]')] : [];

    const usePreset = () => {
        const preset = presets[field('kimlik').value];
        families.forEach((name) => { parts.elements[name].value = preset[name].default ?? preset[name]; });
        boxes.forEach((box) => { box.checked = preset.hero.allowed.includes(box.value) || preset.card.allowed.includes(box.value); });
    };

    const selection = () => {
        const query = new URLSearchParams({ kimlik: field('kimlik').value });
        if (parts) families.forEach((name) => query.set(name, parts.elements[name].value));
        else query.set('id', id);
        return query;
    };

    let last;
    const load = () => {
        const query = selection();
        if (field('durum').value !== 'normal') query.set('durum', field('durum').value);
        const url = `${iframe.dataset.taban}?${query}`;
        if (url !== last) iframe.src = last = url;
        frame.querySelector('[data-ac]').href = url;

        save({ kimlik: field('kimlik').value, durum: field('durum').value, genislik: String(width()) });
        if (parts) {
            save({ sayfa: Object.fromEntries(families.map((name) => [name, parts.elements[name].value])), acik: boxes.filter((box) => box.checked).map((box) => box.value) });
            const link = selection();
            link.set('genislik', width());
            history.replaceState(null, '', `${location.pathname}?${link}`);
            showSettings();
        }
    };

    const settingsUrl = () => {
        const query = selection();
        query.set('acik', boxes.filter((box) => box.checked).map((box) => box.value).join(','));
        return `${parts.querySelector('[data-ayar]').dataset.ayar}?${query}`;
    };
    const fetchSettings = async () => (await fetch(settingsUrl())).text();
    const output = parts?.querySelector('[data-cikti]');
    const showSettings = async () => { if (output?.open) output.querySelector('code').textContent = await fetchSettings(); };

    if (parts) {
        usePreset();
        const page = stored.sayfa ?? {};
        families.forEach((name) => {
            const value = shared.get(name) ?? page[name];
            if ([...parts.elements[name].options].some((option) => option.value === value)) parts.elements[name].value = value;
        });
        if (stored.acik) boxes.forEach((box) => { box.checked = stored.acik.includes(box.value); });

        parts.addEventListener('change', load);
        parts.addEventListener('submit', (event) => event.preventDefault());
        parts.querySelector('[data-sifirla]').addEventListener('click', () => { usePreset(); load(); });
        parts.querySelector('[data-ayar]').addEventListener('click', async () => copy(await fetchSettings(), 'Tema ayarları kopyalandı.'));
        output.addEventListener('toggle', showSettings);
        // Kimlik değişince o kimliğin önerdiği bileşenler gelir.
        field('kimlik').addEventListener('change', usePreset);
    }

    frame.addEventListener('change', () => { fit(); load(); });
    new ResizeObserver(fit).observe(canvas);
    fit();
    load();
}
