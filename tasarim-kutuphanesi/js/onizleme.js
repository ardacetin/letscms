/* Önizlemede bağlantı ve form dışarı çıkmaz; menü, slayt ve klavye gerçek sayfadaki gibi çalışır. */
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');

    if (link && !link.getAttribute('href').startsWith('#')) {
        event.preventDefault();
    }
});

document.addEventListener('submit', (event) => event.preventDefault());

/* Alt bilgi önizlemesi sayfanın sonundan başlar. */
if ('sona' in document.body.dataset) {
    addEventListener('load', () => scrollTo({ top: document.body.scrollHeight, behavior: 'instant' }));
}
