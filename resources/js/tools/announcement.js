/* Bandı kapatma ve yeniden gösterme kuralı. Yalnızca ziyaretçi kapatırsa kayıt oluşur. */
document.querySelectorAll('[data-band]').forEach((band) => {
    const button = band.querySelector('[data-band-close]');
    button.hidden = false;
    button.addEventListener('click', () => {
        try {
            const store = band.dataset.repeat === 'oturum' ? sessionStorage : localStorage;
            store.setItem(band.dataset.store, JSON.stringify({ id: band.dataset.band, until: Date.now() + Number(band.dataset.days) * 86400000 }));
        } catch { /* Depolama kapalıysa bant yalnızca bu sayfada kapanır. */ }

        band.hidden = true;
        const main = document.getElementById('icerik');
        main.tabIndex = -1;
        main.focus({ preventScroll: true });
    });
});
