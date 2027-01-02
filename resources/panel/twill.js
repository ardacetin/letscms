/**
 * Paylaşımlı hostinglerin güvenlik duvarı (ModSecurity) PUT, PATCH ve DELETE isteklerini 403 ile keser; kaydetme ve
 * silme çalışmaz. Twill'in istekleri POST olarak gider, asıl yöntem adreste taşınır.
 */
const open = XMLHttpRequest.prototype.open;

XMLHttpRequest.prototype.open = function (method, url, ...rest) {
    if (/^(put|patch|delete)$/i.test(method)) {
        const address = new URL(url, location.href);
        address.searchParams.set('_method', method.toUpperCase());
        [method, url] = ['POST', address.href];
    }

    // Uygulamanın kendi reddi JSON döner; gerisi hostingin duvarından gelir ve Twill nedenini yazmaz.
    this.addEventListener('load', () => {
        if ([403, 406, 413].includes(this.status) && !/json/.test(this.getResponseHeader('Content-Type') ?? '')) {
            const message = document.querySelector('meta[name="panel-blocked"]')?.content;
            setTimeout(() => window.vm?.$store?.commit('setNotification', { message, variant: 'error' }), 200);
        }
    });

    return open.call(this, method, url, ...rest);
};

/**
 * Twill kaydı reddedince yalnızca İngilizce, genel bir uyarı gösterir. Nedenler burada yazılır,
 * ekran ilk hatalı alana kayar. Satırların içindeki hatayı Twill alanın altında göstermez.
 */
const title = document.querySelector('meta[name="panel-not-saved"]')?.content;
const escape = (text) => String(text).replace(/[&<>"]/g, (char) => `&#${char.charCodeAt(0)};`);

function explain(store) {
    store.subscribe(({ type, payload }, state) => {
        if (payload?.variant !== 'error' || !String(payload.message).startsWith('Your submission could not be validated')) {
            return;
        }

        const reasons = [...new Set(Object.values(state.form?.errors ?? {}).flat().filter((text) => typeof text === 'string'))];
        store.commit(type, { ...payload, message: [title, ...reasons.slice(0, 3)].map(escape).join(' ') });

        markErrors(Object.keys(state.form?.errors ?? {}));
        setTimeout(() => {
            const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
            document.querySelector('.input--error')?.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
        }, 100);
    });
}

/**
 * Uzun formlar: her bölüm bir sekme olur, kısa alanlar yan yana durur. Bölümün başındaki şemayı ve alan adlarını
 * resources/views/panel/group.blade.php yazar. Betik çalışmazsa bölümler alt alta görünür.
 *
 * Twill sınıfları yeniden yazabildiği için işaretler yalnızca data- özniteliğiyle konur.
 */
let tabs = [];
const words = JSON.parse(document.querySelector('meta[name="panel-words"]')?.content ?? '{}');

function markErrors(keys) {
    const names = keys.map((key) => key.replace(/^(repeaters|medias)\./, '').split('.')[0]);

    for (const tab of tabs) {
        const wrong = tab.names.some((name) => names.includes(name)) || tab.panel.querySelector('.input--error') !== null;
        tab.button.toggleAttribute('data-hata', wrong);
        tab.warning.hidden = !wrong;
    }

    // Adı hiçbir bölümde geçmeyen hata, açıklaması olmayan ilk bölümdeki (formun adı gibi) alanındır.
    (tabs.find((tab) => tab.warning.hidden === false) ?? (keys.length ? tabs[0] : null))?.open();
}

/** Başlığın yanındaki simgenin gizli adı sekme metnine karışmaz. */
function caption(panel) {
    const header = panel.querySelector('.fieldset__header')?.cloneNode(true);
    header?.querySelectorAll('svg').forEach((icon) => icon.remove());

    return header?.textContent.trim() ?? '';
}

function buildTabs(column) {
    const panels = [...column.children].filter((child) => child.matches('.fieldset'));

    if (panels.length < 3 || column.querySelectorAll('.grup').length < 2) {
        return;
    }

    const list = document.createElement('div');
    list.className = 'sekmeler';
    list.setAttribute('role', 'tablist');
    list.setAttribute('aria-label', words.tabs ?? '');

    tabs = panels.map((panel) => {
        const data = panel.querySelector('.grup')?.dataset.grup;
        const button = Object.assign(document.createElement('button'), { type: 'button', id: `sekme-${panel.id}`, textContent: caption(panel) });
        const warning = Object.assign(document.createElement('span'), { className: 'sekmeler__hata', hidden: true, textContent: words.error ?? '' });

        button.append(' ', warning);
        button.setAttribute('role', 'tab');
        button.setAttribute('aria-controls', panel.id);
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', button.id);
        list.append(button);

        return { panel, button, warning, names: data ? JSON.parse(data).names : [], open: () => show(panel) };
    });

    const show = (current) => tabs.forEach(({ panel, button }) => {
        panel.hidden = panel !== current;
        button.setAttribute('aria-selected', String(panel === current));
        button.tabIndex = panel === current ? 0 : -1;
    });
    const choose = (tab) => {
        tab.open();
        history.replaceState(history.state, '', `#${tab.panel.id}`);
    };
    // Kaydettikten sonra ve dışarıdan gelen bağlantıda aynı sekme açılır.
    const follow = () => {
        const target = location.hash.length > 1 ? document.getElementById(decodeURIComponent(location.hash.slice(1))) : null;

        return tabs.find((tab) => target !== null && tab.panel.contains(target));
    };

    list.addEventListener('click', (event) => {
        const tab = tabs.find(({ button }) => button === event.target.closest('button'));
        tab && choose(tab);
    });
    list.addEventListener('keydown', (event) => {
        const now = tabs.findIndex(({ button }) => button === event.target);
        const next = { ArrowRight: now + 1, ArrowLeft: now - 1, Home: 0, End: tabs.length - 1 }[event.key];

        if (now >= 0 && next !== undefined) {
            event.preventDefault();
            const tab = tabs[(next + tabs.length) % tabs.length];
            choose(tab);
            tab.button.focus();
        }
    });
    // Tarayıcı bölüme kayınca sekmeler üst şeridin altında kalır.
    const arrive = () => {
        const tab = follow();
        (tab ?? tabs[0]).open();
        tab && setTimeout(() => scrollTo(0, 0), 50);
    };
    addEventListener('hashchange', arrive);

    column.insertBefore(list, panels[0]);
    document.body.dataset.sekmeli = '';
    arrive();
}

/** Yarım satır yeten alanların en dış kutusunu işaretler; açılan satırların içindekileri de. */
function halve(column) {
    for (const group of column.querySelectorAll('.grup[data-grup]')) {
        const { short, rows } = JSON.parse(group.dataset.grup);

        for (const field of group.closest('.fieldset')?.querySelectorAll('[class*="input-wrapper-"]') ?? []) {
            const name = field.className.match(/input-wrapper-(\S+)/)[1].replace(/\[[a-z]{2}\]$/, '');
            const child = name.match(/^blocks\[.*\[(\w+)\]$/)?.[1];
            const grid = field.closest(child ? '.block__body' : '.fieldset__content');

            if (!grid || !(child ? rows.includes(child) : short.includes(name))) {
                continue;
            }

            let cell = field;
            while (cell.parentElement !== grid && cell.parentElement) cell = cell.parentElement;
            cell.dataset.yarim = '';
        }
    }
}

/** Twill satır düğmelerine ad yazmaz; satır da yalnızca çift tıklamayla açılır. */
function nameRows(column) {
    for (const [symbol, label] of Object.entries(words.icons ?? {})) {
        column.querySelectorAll(`.block__actions .icon--${symbol}`).forEach((icon) => icon.parentElement.setAttribute('aria-label', label));
    }
}

document.addEventListener('click', (event) => {
    const header = event.target.closest('.form .block__toggle')?.parentElement;
    event.target.closest('a, button') ?? header?.querySelector('.icon--expand, .icon--close_modal')?.closest('button')?.click();
});

function arrange() {
    const column = document.querySelector('.form .col--primary');

    if (column) {
        const settle = () => (halve(column), nameRows(column));

        buildTabs(column);
        settle();
        new MutationObserver(settle).observe(column, { childList: true, subtree: true });
    }
}

/** Her ekranın sekme başlığı kendi adını taşır; açık sekmeler birbirinden ayrılır. */
const place = document.querySelector('.titleEditor__title, .pnl-head h1') ?? [...document.querySelectorAll('.header__nav [aria-current]')].pop();

if (place?.textContent.trim()) {
    document.title = `${place.textContent.trim()} | ${document.title}`;
}

(function wait(tries) {
    const store = window.vm?.$store;

    if (store) {
        explain(store);
        arrange();
    } else if (tries > 0) {
        setTimeout(() => wait(tries - 1), 200);
    }
})(25);
