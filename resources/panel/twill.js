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

        setTimeout(() => {
            const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
            document.querySelector('.input--error')?.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
        }, 100);
    });
}

(function wait(tries) {
    const store = window.vm?.$store;

    if (store) {
        explain(store);
    } else if (tries > 0) {
        setTimeout(() => wait(tries - 1), 200);
    }
})(25);
