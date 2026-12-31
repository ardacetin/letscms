/* Çerçeve gerçek genişliktedir; pencereye sığmıyorsa yalnızca küçültülerek gösterilir. */
document.querySelectorAll('[data-stage]').forEach((stage) => {
    const frame = stage.querySelector('[data-frame]');
    const buttons = [...document.querySelectorAll('[data-width]')];
    let width = 1440;

    const fit = () => {
        const scale = Math.min(1, stage.clientWidth / width);
        frame.style.width = `${width}px`;
        frame.style.height = `${stage.clientHeight / scale}px`;
        frame.style.transform = `scale(${scale})`;
    };

    buttons.forEach((button) => button.addEventListener('click', () => {
        width = Number(button.dataset.width);
        buttons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        fit();
    }));

    new ResizeObserver(fit).observe(stage);
    fit();
});
