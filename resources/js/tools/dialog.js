/*
 * Araç pencereleri. Odak tuzağı, Esc ve arka planın devre dışı kalması tarayıcının
 * kendi <dialog> davranışıdır; burada aynı anda tek pencere kuralı ve odağın dönüşü var.
 */
const opened = new WeakMap();

function closeMenus() {
    document.querySelectorAll('details[data-menu][open], details[data-dropdown][open]').forEach((menu) => { menu.open = false; });
}

export function openDialog(dialog, opener = document.activeElement) {
    if (dialog.open) {
        return;
    }

    closeMenus();
    document.querySelectorAll('dialog[open]').forEach((other) => {
        // Bildirimin yerine tercih penceresi açılınca odak, ikisi de kapandığında ilk düğmeye döner.
        opener = other.contains(opener) ? opened.get(other) ?? opener : opener;
        other.dataset.replaced = '';
        other.close();
        delete other.dataset.replaced;
    });

    opened.set(dialog, opener);
    dialog.showModal();
}

function wire(dialog) {
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || event.target.closest('[data-close]')) {
            dialog.close();
        }
    });
    dialog.addEventListener('close', () => {
        const opener = opened.get(dialog);

        if (opener?.isConnected && opener.offsetParent !== null) {
            opener.focus();
        }
    });
}

document.querySelectorAll('dialog').forEach(wire);
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-open-dialog]');

    if (button) {
        event.preventDefault();
        openDialog(document.getElementById(button.dataset.openDialog), button);
    }
});

export const reducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches || 'hareket' in document.documentElement.dataset;
