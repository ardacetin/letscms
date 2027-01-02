/*
 * Açılır menüler ve elle gezilen slaytlar. Menüler <details> olduğu için betik
 * yüklenmese de açılır; burada yalnızca Esc, dış tıklama ve odak yönetimi var.
 */
const dropdowns = 'details[data-dropdown]';
const popups = 'details[data-dropdown], details[data-menu]';

function close(details, restoreFocus) {
    details.open = false;

    if (restoreFocus) {
        details.querySelector('summary').focus();
    }
}

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    // En içteki açık parça önce kapanır.
    const open = [...document.querySelectorAll(popups)].filter((details) => details.open);
    const target = open.findLast((details) => details.contains(document.activeElement)) ?? open.at(-1);

    if (target) {
        close(target, target.contains(document.activeElement));
    }
});

document.addEventListener('click', (event) => {
    document.querySelectorAll(popups).forEach((details) => {
        if (details.open && !details.contains(event.target)) {
            close(details, false);
        }
    });
});

/* Alt kademelerin hepsi sığıyorsa liste o yana açılır; hiçbir yanda yer yoksa kademe satırın altında kalır. */
function chooseSide(root) {
    delete root.dataset.side;
    const panel = root.querySelector('ul').getBoundingClientRect();
    const needed = (root.dataset.levels - 1) * (panel.width + 8);
    const room = { right: document.documentElement.clientWidth - panel.right, left: panel.left };
    const order = getComputedStyle(root).direction === 'rtl' ? ['left', 'right'] : ['right', 'left'];
    const side = order.find((name) => room[name] >= needed);

    if (side) {
        root.dataset.side = side;
    }
}

/* Yana açılan liste ekranın altından taşarsa yukarı kayar. */
function keepInView(list) {
    list.style.marginTop = '';
    const { top, bottom } = list.getBoundingClientRect();
    const over = Math.min(bottom + 8 - innerHeight, top - 8);

    if (over > 0) {
        list.style.marginTop = `${-over}px`;
    }

    // Ekrandan uzun liste yanda okunamaz; kaydırılabilen alt alta düzene döner.
    if (list.offsetHeight > innerHeight - 16) {
        list.style.marginTop = '';
        delete list.closest('[data-side]').dataset.side;
    }
}

document.querySelectorAll(dropdowns).forEach((details) => {
    details.addEventListener('toggle', () => {
        if (!details.open) {
            delete details.dataset.hovered;
            details.querySelectorAll(dropdowns).forEach((inner) => {
                inner.open = false;
            });
        } else if (details.dataset.levels) {
            chooseSide(details);
        } else if (details.closest('[data-side]')) {
            keepInView(details.querySelector('ul'));
        }

        if (details.open) {
            document.querySelectorAll(dropdowns).forEach((other) => {
                if (other !== details && !other.contains(details)) {
                    other.open = false;
                }
            });
        }
    });

    details.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !details.contains(event.relatedTarget)) {
            details.open = false;
        }
    });
});

/*
 * Fareyle üzerine gelince de açılır. Dokunmada ve klavyede düğme kullanılır; satırın
 * altına inen kademe fareyle açılmaz, yoksa liste imlecin altından kayar.
 */
document.querySelectorAll('[data-hover]').forEach((item) => {
    const details = item.querySelector(':scope > details');
    let timer;

    item.addEventListener('pointerenter', (event) => {
        clearTimeout(timer);

        if (event.pointerType === 'mouse' && !details.open && (!item.closest('.nav-panel') || item.closest('[data-side]'))) {
            details.open = true;
            details.dataset.hovered = '';
        }
    });

    item.addEventListener('pointerleave', () => {
        timer = setTimeout(() => {
            if ('hovered' in details.dataset) {
                details.open = false;
            }
        }, 250);
    });

    // Fareyle açılmış listeye tıklamak onu kapatmaz, sabitler.
    details.querySelector('summary').addEventListener('click', (event) => {
        if ('hovered' in details.dataset) {
            event.preventDefault();
            delete details.dataset.hovered;
        }
    });
});

/* Tam ekran menü açıkken arkadaki sayfa odak almaz ve kaymaz. */
document.querySelectorAll('details[data-fullscreen]').forEach((details) => {
    details.addEventListener('toggle', () => {
        document.documentElement.style.overflow = details.open ? 'hidden' : '';
        document.querySelectorAll('main, footer').forEach((region) => {
            region.inert = details.open;
        });
    });
});

document.querySelectorAll('[data-slides]').forEach((root) => {
    const track = root.querySelector('[data-track]');
    const slides = [...track.children];
    const controls = root.querySelector('[data-controls]');
    const status = root.querySelector('[data-status]');
    const [previous, next] = controls.querySelectorAll('button');
    let current = 0;

    const show = (index) => {
        current = index;
        status.textContent = `${index + 1} / ${slides.length}`;
        previous.disabled = index === 0;
        next.disabled = index === slides.length - 1;
    };

    const go = (index) => {
        track.scrollTo({
            left: slides[index].offsetLeft - slides[0].offsetLeft,
            behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
        show(index);
    };

    previous.addEventListener('click', () => go(Math.max(0, current - 1)));
    next.addEventListener('click', () => go(Math.min(slides.length - 1, current + 1)));

    // Parmakla veya klavyeyle kaydırıldığında sayaç da ilerler.
    track.addEventListener('scrollend', () => {
        const start = slides[0].offsetLeft;
        const atEnd = Math.abs(track.scrollLeft) + track.clientWidth >= track.scrollWidth - 4;
        const distances = slides.map((slide) => Math.abs(slide.offsetLeft - start - track.scrollLeft));

        show(atEnd ? slides.length - 1 : distances.indexOf(Math.min(...distances)));
    });

    controls.hidden = false;
    show(0);
});
