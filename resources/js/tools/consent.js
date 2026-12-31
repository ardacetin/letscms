import { openDialog } from './dialog.js';

/*
 * Çerez tercihi. İzin isteyen hiçbir kod sayfada hazır durmaz: buradaki tablo dışında
 * dış adres yoktur ve servisler ancak geçerli bir izin çerezi okunduktan sonra yüklenir.
 * Çerez okunamazsa, süresi dolmuşsa veya kayıt başarısızsa her şey kapalı kalır.
 */
const config = JSON.parse(document.getElementById('cerez-ayari').textContent);
const banner = document.querySelector('[data-consent]');
const preferences = document.querySelector('[data-preferences]');
const form = document.querySelector('[data-preferences-form]');
const toast = document.querySelector('[data-consent-toast]');
const optional = [...new Set(config.services.flatMap((service) => service.categories))];
const started = new Set();

function read() {
    try {
        const raw = document.cookie.split('; ').find((part) => part.startsWith(`${config.cookie}=`));
        const choice = raw && JSON.parse(decodeURIComponent(raw.slice(config.cookie.length + 1)));

        return choice && choice.v === config.version && choice.s * 1000 > Date.now() && Array.isArray(choice.k) ? choice : null;
    } catch {
        return null;
    }
}

let choice = config.preview ? null : read();
const granted = (categories) => categories.length > 0 && categories.every((category) => choice?.k.includes(category));

/* Bağlı servisler. Her biri sayfa başına en çok bir kez başlar. */
function script(url) {
    const element = document.createElement('script');
    element.async = true;
    element.src = url;
    document.head.append(element);
}

function gtag() {
    window.dataLayer ??= [];
    window.dataLayer.push(arguments);
}

function googleConsent() {
    if (!started.has('google-izin')) {
        started.add('google-izin');
        const state = (service) => (granted(config.services.find((item) => item.key === service)?.categories ?? []) ? 'granted' : 'denied');
        const all = (...names) => (names.some((name) => state(name) === 'granted') ? 'granted' : 'denied');
        gtag('consent', 'default', { analytics_storage: all('ga4', 'gtm'), ad_storage: state('gtm'), ad_user_data: state('gtm'), ad_personalization: state('gtm') });
    }
}

const loaders = {
    ga4(service) {
        googleConsent();
        script(`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(service.id)}`);
        gtag('js', new Date());
        gtag('config', service.id);
    },
    gtm(service) {
        googleConsent();
        window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
        script(`https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(service.id)}`);
    },
    meta(service) {
        const fbq = function () { fbq.callMethod ? fbq.callMethod(...arguments) : fbq.queue.push(arguments); };
        Object.assign(fbq, { push: fbq, loaded: true, version: '2.0', queue: [] });
        window.fbq = window._fbq = fbq;
        script('https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', service.id);
        fbq('track', 'PageView');
    },
    youtube: () => embeds('youtube'),
    maps: () => embeds('maps'),
};

function embeds(service, only = null) {
    document.querySelectorAll(`[data-embed="${service}"]`).forEach((box) => {
        if (box.dataset.done || (only && only !== box)) {
            return;
        }

        box.dataset.done = '1';
        const frame = document.createElement('iframe');
        frame.src = box.dataset.src;
        frame.title = box.dataset.title;
        frame.allow = 'encrypted-media; picture-in-picture; fullscreen';
        frame.allowFullscreen = true;
        frame.referrerPolicy = 'strict-origin-when-cross-origin';
        frame.loading = 'lazy';
        const hadFocus = box.contains(document.activeElement);
        box.replaceChildren(frame);

        if (hadFocus) {
            frame.focus();
        }
    });
}

function start() {
    config.services.forEach((service) => {
        if (!started.has(service.key) && granted(service.categories)) {
            started.add(service.key);
            loaders[service.key](service);
        }
    });
}

/* Geri çekilen izinde bu sitenin silebildiği çerezler silinir. */
function clearCookies(services) {
    const patterns = services.flatMap((service) => service.cookies);
    const names = document.cookie.split('; ').map((part) => part.split('=')[0])
        .filter((name) => patterns.some((pattern) => (pattern.endsWith('*') ? name.startsWith(pattern.slice(0, -1)) : name === pattern)));
    const host = location.hostname.split('.');
    const domains = ['', ...host.map((part, index) => host.slice(index).join('.')).flatMap((name) => [`; domain=${name}`, `; domain=.${name}`])];

    names.forEach((name) => domains.forEach((domain) => { document.cookie = `${name}=; max-age=0; path=/${domain}`; }));
    ['localStorage', 'sessionStorage'].forEach((box) => {
        try {
            Object.keys(window[box]).filter((name) => patterns.some((pattern) => name.startsWith(pattern.replace('*', '')))).forEach((name) => window[box].removeItem(name));
        } catch { /* Depolama kapalıysa silinecek kayıt da yoktur. */ }
    });
}

const statuses = document.querySelectorAll('[data-consent] [data-status], [data-preferences] [data-status]');
const say = (text) => statuses.forEach((status) => { status.textContent = text; });

function closeAll() {
    preferences.open && preferences.close();
    hideBanner();
}

async function decide(categories) {
    if (config.preview) {
        closeAll();
        return;
    }

    say('');
    const before = choice?.k ?? [];
    const withdrawn = config.services.filter((service) => started.has(service.key) || service.categories.every((name) => before.includes(name)))
        .filter((service) => !service.categories.every((name) => categories.includes(name)));

    try {
        const response = await fetch(config.url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ surum: config.version, kategoriler: categories, dil: config.locale, no: choice?.n ?? null }),
        });

        if (response.status === 409) {
            // Servisler bu sayfa açıkken değişti; ziyaretçi güncel listeyi görmeli.
            location.reload();
            return;
        }

        if (!response.ok) {
            throw new Error(String(response.status));
        }

        choice = await response.json();
    } catch {
        if (categories.some((name) => !before.includes(name))) {
            say(config.messages.failed);
            return;
        }

        // Ret ve geri çekme sunucuya bağlı değildir.
        const now = Math.floor(Date.now() / 1000);
        choice = { v: config.version, k: categories, t: now, s: now + config.rejectDays * 86400, n: choice?.n ?? null };
        document.cookie = `${config.cookie}=${encodeURIComponent(JSON.stringify(choice))}; path=/; max-age=${config.rejectDays * 86400}; samesite=lax${location.protocol === 'https:' ? '; secure' : ''}`;
    }

    clearCookies(withdrawn);

    if (withdrawn.some((service) => started.has(service.key))) {
        // Çalışmaya başlamış bir betik ancak sayfa yenilenince durur.
        location.reload();
        return;
    }

    closeAll();
    toast.textContent = config.messages.saved;
    setTimeout(() => { toast.textContent = ''; }, 5000);
    start();
}

const size = new ResizeObserver(() => document.documentElement.style.setProperty(
    '--consent-height', banner.hidden || (banner.dataset.layout === 'kose' && innerWidth >= 768) ? '0px' : `${banner.offsetHeight}px`,
));

function showBanner() {
    if (!banner || choice) {
        return;
    }

    if (banner.tagName === 'DIALOG') {
        // Başka bir pencere veya menü odağı tutarken araya girmez.
        document.querySelector('dialog[open], details[data-menu][open]') ? setTimeout(showBanner, 1000) : banner.showModal();
    } else {
        banner.hidden = false;
        size.observe(banner);
    }
}

function hideBanner() {
    if (banner?.tagName === 'DIALOG') {
        banner.open && banner.close();
    } else if (banner && !banner.hidden) {
        const inside = banner.contains(document.activeElement);
        banner.hidden = true;
        document.documentElement.style.setProperty('--consent-height', '0px');

        if (inside) {
            const main = document.getElementById('icerik');
            main.tabIndex = -1;
            main.focus({ preventScroll: true });
        }
    }
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-choose], [data-dismiss], [data-allow]');

    if (!button) {
        return;
    }

    if (button.dataset.dismiss !== undefined) {
        // Kapatmak karar değildir: kayıt oluşmaz, sonraki sayfada yeniden sorulur.
        hideBanner();
    } else if (button.dataset.choose) {
        decide(button.dataset.choose === 'all' ? optional : []);
    } else {
        decide([...new Set([...(choice?.k ?? []), ...button.dataset.allow.split(' ')])]);
    }
});

form.addEventListener('submit', (event) => {
    event.preventDefault();
    decide([...form.querySelectorAll('[name="kategori"]:checked')].map((input) => input.value));
});

// Pencere her açıldığında geçerli karar gösterilir; karar yoksa bütün kutular işaretsizdir.
new MutationObserver(() => {
    if (preferences.open) {
        say('');
        form.querySelectorAll('[name="kategori"]').forEach((input) => { input.checked = Boolean(choice?.k.includes(input.value)); });
    }
}).observe(preferences, { attributes: true, attributeFilter: ['open'] });

document.querySelectorAll('[data-allow]').forEach((button) => { button.hidden = false; });

if (location.hash === '#cerez-tercihleri') {
    openDialog(preferences);
}

if (!choice && !config.preview) {
    // Süresi dolmuş veya başka sürüme ait izin kullanılmaz; ondan kalan çerezler silinir.
    clearCookies(config.services);
}

start();
setTimeout(showBanner, config.delay * 1000);

// Geri düğmesiyle bellekten dönen sayfa, başka sekmede değişmiş kararı kullanmaz.
addEventListener('pageshow', (event) => {
    if (event.persisted && !config.preview && JSON.stringify(read()?.k ?? null) !== JSON.stringify(choice?.k ?? null)) {
        location.reload();
    }
});
