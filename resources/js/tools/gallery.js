import { openDialog } from './dialog.js';

const viewer = document.querySelector('[data-viewer]');
const image = viewer.querySelector('[data-image]');
const caption = viewer.querySelector('[data-text]');
const count = viewer.querySelector('[data-count]');
const name = viewer.querySelector('[data-name]');
let photos = [];
let current = 0;

function show(index) {
    // Sondan başa döner; klavyedeki odak hiçbir uçta kapalı düğmede kalmaz.
    current = (index + photos.length) % photos.length;
    const link = photos[current];
    const small = link.querySelector('img');

    image.width = link.dataset.width;
    image.height = link.dataset.height;
    image.srcset = small.srcset;
    image.sizes = '100vw';
    image.src = link.href;
    image.alt = small.alt;
    caption.textContent = link.dataset.caption;
    count.textContent = `${current + 1} / ${photos.length}`;
    name.textContent = small.alt;

    // Komşu fotoğraf hazır beklesin.
    if (photos.length > 1) {
        const next = photos[(current + 1) % photos.length].querySelector('img');
        Object.assign(new Image(), { sizes: '100vw', srcset: next.srcset });
    }
}

document.querySelectorAll('[data-gallery]').forEach((gallery) => {
    const links = [...gallery.querySelectorAll('[data-photo]')];

    gallery.addEventListener('click', (event) => {
        const link = event.target.closest('[data-photo]');

        // Yeni sekmede açma kısayolları tarayıcıya kalır.
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        photos = links;
        viewer.querySelector('.photo-moves').hidden = links.length < 2;
        show(links.indexOf(link));
        openDialog(viewer, link);
    });
});

viewer.querySelector('[data-previous]').addEventListener('click', () => show(current - 1));
viewer.querySelector('[data-next]').addEventListener('click', () => show(current + 1));
viewer.addEventListener('close', () => { image.removeAttribute('srcset'); image.removeAttribute('src'); });

viewer.addEventListener('keydown', (event) => {
    const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];

    if (step && photos.length > 1) {
        event.preventDefault();
        show(current + (document.documentElement.dir === 'rtl' ? -step : step));
    }
});

/* Parmakla yana kaydırma. Yakınlaştırılmış fotoğrafta gezinme tarayıcıya kalır. */
let start = null;
image.addEventListener('pointerdown', (event) => { start = event.isPrimary && event.pointerType !== 'mouse' ? event : null; });
image.addEventListener('pointercancel', () => { start = null; });
image.addEventListener('pointerup', (event) => {
    const moved = start ? event.clientX - start.clientX : 0;
    const zoomed = (window.visualViewport?.scale ?? 1) > 1.05;
    start = null;

    if (Math.abs(moved) > 50 && photos.length > 1 && !zoomed) {
        show(current + (moved < 0 ? 1 : -1) * (document.documentElement.dir === 'rtl' ? -1 : 1));
    }
});
