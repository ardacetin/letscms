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
        close(target, true);
    }
});

document.addEventListener('click', (event) => {
    document.querySelectorAll(popups).forEach((details) => {
        if (details.open && !details.contains(event.target)) {
            close(details, false);
        }
    });
});

document.querySelectorAll(dropdowns).forEach((details) => {
    details.addEventListener('toggle', () => {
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
