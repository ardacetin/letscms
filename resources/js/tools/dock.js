import { reducedMotion } from './dialog.js';

/* Köşe düğmeleri: sıralama, dar ekranda tek menü, yukarı dön, çakışma önleme. */
const root = document.querySelector('[data-docks]');
const narrow = matchMedia('(width < 48rem)');
const docks = [...root.querySelectorAll('[data-dock]')];
const items = [...root.querySelectorAll('.dock-item')];
const homes = new Map(items.map((item) => [item, item.parentElement]));
const menu = root.querySelector('[data-dock-menu]');
const list = root.querySelector('[data-dock-list]');
const menuButton = menu.querySelector('button');

function toggle(button, open) {
    button.setAttribute('aria-expanded', String(open));
    document.getElementById(button.getAttribute('aria-controls')).hidden = !open;
}

function arrange() {
    toggle(menuButton, false);
    root.querySelectorAll('[data-contact]').forEach((button) => toggle(button, false));

    const small = narrow.matches;
    const shown = items.filter((item) => !(small && item.dataset.mobile === 'gizle'));
    const collected = small && shown.length > 2;

    items.forEach((item) => {
        const home = homes.get(item);
        // Kenar ortasındaki düğme dar ekranda aynı yandaki alt köşeye iner.
        const corner = docks.find((dock) => dock.dataset.dock === home.dataset.dock.replace('orta', 'alt'));
        (collected ? list : small && corner ? corner : home).append(item);
        item.classList.toggle('dock-off', !shown.includes(item));
    });
    [...docks, list].forEach((parent) => [...parent.querySelectorAll(':scope > .dock-item')]
        .sort((a, b) => a.dataset.priority - b.dataset.priority).forEach((item) => parent.append(item)));

    docks.forEach((dock) => {
        dock.dataset.at = small ? dock.dataset.dock.replace('orta', 'alt') : dock.dataset.dock;
    });
    menu.hidden = !collected;
    // Menü, önceliği en yüksek aracın köşesinde durur.
    const first = shown.toSorted((a, b) => a.dataset.priority - b.dataset.priority)[0];
    menu.dataset.at = first ? homes.get(first).dataset.dock.replace('orta', 'alt') : 'sag-alt';
    root.hidden = false;
    avoid();
}

const meets = (own, element) => {
    const box = element.getBoundingClientRect();
    return box.width > 0 && box.width < innerWidth * 0.98 && box.left < own.right && box.right > own.left && box.top < own.bottom && box.bottom > own.top;
};

/* Düğmeler odaktaki öğeyi ve formların gönderme düğmesini örtmez. Çağrı düğmesine denk gelirse yalnızca simgeye küçülür. */
function avoid() {
    const focused = document.activeElement;
    const watched = [...document.querySelectorAll('main form [type="submit"], [data-dock-avoid]')];
    const links = [...document.querySelectorAll('main a.button')];

    if (focused && focused !== document.body && !root.contains(focused) && !focused.closest('dialog')) {
        watched.push(focused);
    }

    [...docks, menu].forEach((dock) => {
        dock.classList.remove('dock-slim');
        const own = dock.getBoundingClientRect();
        const inside = dock.contains(focused);

        dock.classList.toggle('dock-slim', !inside && own.width > 0 && links.some((element) => meets(own, element)));
        dock.classList.toggle('dock-yield', !inside && own.width > 0 && watched.some((element) => meets(dock.getBoundingClientRect(), element)));
    });
}

let queued = false;
function later() {
    if (!queued) {
        queued = true;
        requestAnimationFrame(() => { queued = false; update(); });
    }
}

const top = root.querySelector('[data-tool="yukari-don"]');
function update() {
    if (top) {
        const show = scrollY > Number(top.dataset.threshold);
        // Klavye odağı düğmedeyken düğme kaybolmaz.
        if (show || !top.contains(document.activeElement)) {
            top.hidden = !show;
        }
    }
    avoid();
}

root.addEventListener('click', (event) => {
    const button = event.target.closest('button');

    if (button?.matches('[aria-expanded]')) {
        toggle(button, button.getAttribute('aria-expanded') !== 'true');
    } else if (button?.matches('[data-top]')) {
        scrollTo({ top: 0, behavior: reducedMotion() ? 'auto' : 'smooth' });
        const main = document.getElementById('icerik');
        main.tabIndex = -1;
        main.focus({ preventScroll: true });
    }
});

const opened = () => [...root.querySelectorAll('[aria-expanded="true"]')];
document.addEventListener('keydown', (event) => {
    const button = event.key === 'Escape' && opened().findLast((candidate) => candidate.closest('.dock-item, .dock-menu').contains(document.activeElement));

    if (button) {
        toggle(button, false);
        button.focus();
    }
});
document.addEventListener('click', (event) => opened().forEach((button) => {
    if (!button.closest('.dock-item, .dock-menu').contains(event.target)) {
        toggle(button, false);
    }
}));

narrow.addEventListener('change', arrange);
addEventListener('scroll', later, { passive: true });
addEventListener('resize', later);
document.addEventListener('focusin', later);
arrange();
update();

// Çerez bandı açılınca veya kapanınca düğmelerin yeri değişir (--consent-height).
new MutationObserver(later).observe(document.documentElement, { attributes: true, attributeFilter: ['style'] });
