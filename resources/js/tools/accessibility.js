import './dialog.js';

/* Erişilebilirlik penceresi. Uygulama kodu sayfa başındaki window.erisim içindedir. */
const steps = [100, 115, 130, 150, 175, 200];
const dialog = document.querySelector('[data-a11y]');
const { erisim } = window;
const status = dialog.querySelector('[data-status]');
const value = dialog.querySelector('[data-size-value]');
const systemMotion = matchMedia('(prefers-reduced-motion: reduce)');

function media(root = document) {
    // İşletim sistemi tercihi, ziyaretçi burada bir şey seçmese de geçerlidir.
    if (['kayan', 'hareket'].some((name) => erisim.state.acik.includes(name)) || systemMotion.matches) {
        root.querySelectorAll('video[autoplay]').forEach((video) => { video.pause(); video.removeAttribute('autoplay'); });
    }
}

function render() {
    if (value) {
        value.textContent = `%${erisim.state.metin}`;
        dialog.querySelector('[data-step="-1"]').disabled = erisim.state.metin <= 100;
        dialog.querySelector('[data-step="1"]').disabled = erisim.state.metin >= 200;
    }

    dialog.querySelectorAll('[data-switch]').forEach((button) => button.setAttribute('aria-checked', String(erisim.state.acik.includes(button.dataset.switch))));
    dialog.querySelectorAll('[data-system-motion]').forEach((note) => { note.hidden = !systemMotion.matches; });
}

function save(message) {
    erisim.apply();
    render();
    media();
    status.textContent = message;

    try {
        const empty = erisim.state.metin === 100 && erisim.state.acik.length === 0;
        const box = erisim.box();
        // Hiçbir tercih kalmadıysa kayıt da kalmaz.
        empty ? box.removeItem(erisim.store) : box.setItem(erisim.store, JSON.stringify({ ...erisim.state, s: Date.now() + (erisim.days || 1) * 86400000 }));
    } catch { /* Depolama kapalıysa tercih yalnızca bu sayfada geçerlidir. */ }
}

dialog.addEventListener('click', (event) => {
    const button = event.target.closest('button');

    if (button?.dataset.step !== undefined) {
        const move = Number(button.dataset.step);
        const index = steps.findLastIndex((step) => step <= erisim.state.metin);
        erisim.state.metin = move === 0 ? 100 : steps[Math.max(0, Math.min(steps.length - 1, index + move))];
        save(dialog.dataset.size.replace(':size', erisim.state.metin));

        if (button.disabled) {
            // Devre dışı kalan düğme odağı kaybettirmez.
            dialog.querySelector(`[data-step="${-move}"]`).focus();
        }
    } else if (button?.dataset.switch) {
        const name = button.dataset.switch;
        const on = !erisim.state.acik.includes(name);
        erisim.state.acik = on ? [...erisim.state.acik, name] : erisim.state.acik.filter((item) => item !== name);
        save(dialog.dataset[on ? 'on' : 'off'].replace(':name', button.textContent.trim()));
    } else if (button?.dataset.reset !== undefined) {
        erisim.state = { metin: 100, acik: [] };
        save(dialog.dataset.resetDone);
    }
});

systemMotion.addEventListener('change', render);
render();
media();
