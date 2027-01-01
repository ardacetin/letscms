/** WordPress aktarımını iş bitene kadar küçük isteklerle yürütür. Betik çalışmazsa "Devam et" düğmesi aynı işi yapar. */
const box = document.getElementById('aktarim');

if (box) {
    const find = (name) => box.querySelector(`[data-${name}]`);
    const wait = (seconds) => new Promise((resolve) => setTimeout(resolve, seconds * 1000));
    const resume = find('devam');
    let failures = 0;
    let busy = false;

    const problem = (text) => {
        find('sorun').textContent = text;
        find('sorun').hidden = text === '';
    };

    const show = (state) => {
        // Aşama adı yalnızca değişince yazılır; ekran okuyucu her adımda yinelemesin.
        if (state.asama && find('asama').textContent !== state.asama) find('asama').textContent = state.asama;
        if (state.ayrinti) find('ayrinti').textContent = state.ayrinti;
        if (state.yuzde) find('cubuk').value = state.yuzde;
    };

    const run = async () => {
        if (busy) return;
        busy = true;
        resume.hidden = true;

        while (failures < 6) {
            try {
                const response = await fetch(box.dataset.url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': box.dataset.token } });

                // Oturum bitti: sayfa yenilenince giriş ekranı açılır.
                if ([401, 403, 419].includes(response.status)) return location.reload();
                if (!response.ok) throw new Error(String(response.status));
                const state = await response.json();
                failures = 0;
                problem('');
                show(state);
                if (state.bitti) return location.assign(state.adres);
                if (state.mesgul) await wait(4);
            } catch {
                failures += 1;
                problem(box.dataset.hata);
                await wait(5 * failures);
            }
        }

        problem(box.dataset.durdu);
        failures = 0;
        busy = false;
        resume.hidden = false;
    };

    resume.addEventListener('submit', (event) => {
        event.preventDefault();
        run();
    });
    run();
}
