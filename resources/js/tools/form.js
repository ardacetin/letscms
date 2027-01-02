/*
 * Panelde kurulan formlar: koşullu sorular, adımlar ve göndermeden önce denetim.
 * Betik yüklenmezse bütün sorular görünür; aynı kuralları her durumda sunucu uygular
 * (app/Forms/Condition.php).
 */
document.querySelectorAll('form[data-form]').forEach((form) => {
    const find = (name) => form.querySelector(`[data-${name}]`);
    const rows = [...form.querySelectorAll('[data-row]')];
    const steps = [...form.querySelectorAll('[data-step]')];
    const [back, next, submit] = [find('back'), find('next'), form.querySelector('[type="submit"]')];
    const gone = new Set();
    let current = steps[0];

    const answers = (name) => {
        const data = new FormData(form);

        return [...data.getAll(name), ...data.getAll(`${name}[]`)]
            .map((value) => (value instanceof File ? value.name : value.trim())).filter(Boolean);
    };

    const met = ({ field, rule, values }) => {
        const given = answers(field);
        const hit = given.some((value) => values.includes(value));

        return { dolu: given.length > 0, bos: given.length === 0, degil: !hit }[rule] ?? hit;
    };

    /* Satırlar sırayla değerlendirilir; gizlenen soru kapatılır, böylece ne gönderilir ne sonraki koşulu etkiler. */
    const update = () => {
        rows.forEach((row) => {
            const open = !row.dataset.when || met(JSON.parse(row.dataset.when));
            const step = row.closest('[data-step]');
            const hidden = !open || (step !== row && gone.has(step));

            gone[hidden ? 'add' : 'delete'](row);

            if (row !== step) {
                row.hidden = hidden;
                row.querySelectorAll('input, select, textarea').forEach((control) => {
                    control.disabled = hidden;
                });
            }
        });
        show();
    };

    const open = () => steps.filter((step) => !gone.has(step));

    const show = () => {
        const list = open();
        const index = Math.max(0, list.indexOf(current));
        current = list[index];
        steps.forEach((step) => {
            step.hidden = step !== current;
        });
        back.hidden = index === 0;
        next.hidden = index === list.length - 1;
        submit.hidden = !next.hidden;
        find('progress').hidden = list.length < 2;

        const text = form.dataset.stepText.replace(':current', index + 1).replace(':total', list.length);
        const label = find('progress-text');

        if (label.textContent !== text) {
            label.textContent = text;
        }

        find('progress-bar').style.width = `${((index + 1) / list.length) * 100}%`;
    };

    const fileProblem = (control) => {
        const files = [...control.files];
        const allowed = control.accept.split(',');
        const total = [...form.querySelectorAll('[type="file"]:enabled')].flatMap((input) => [...input.files]).reduce((sum, file) => sum + file.size, 0);

        return files.length > Number(control.dataset.count) || (files.length > 0 && total > control.dataset.total * 1048576)
            || files.some((file) => file.size > control.dataset.size * 1048576 || !allowed.some((end) => file.name.toLowerCase().endsWith(end)));
    };

    /* Satırın hatası; sunucununkiyle aynı yerde ve aynı biçimde gösterilir. */
    const check = (row) => {
        const controls = [...row.querySelectorAll('input, select, textarea')].filter((control) => !control.disabled);
        const box = row.querySelector('[data-error]');

        if (!box || controls.length === 0) {
            return null;
        }

        const group = controls[0].hasAttribute('data-group-required') && !controls.some((control) => control.checked);
        const wrong = group ? controls[0] : controls.find((control) => !control.checkValidity() || (control.type === 'file' && fileProblem(control)));
        const missing = group || wrong?.validity.valueMissing;

        box.hidden = !wrong;
        box.textContent = wrong ? form.dataset[missing ? 'required' : 'check'] : '';
        controls.forEach((control) => {
            const linked = (control.getAttribute('aria-describedby') ?? '').split(' ').filter((id) => id && id !== box.id);
            wrong ? control.setAttribute('aria-invalid', 'true') : control.removeAttribute('aria-invalid');
            control.setAttribute('aria-describedby', [...linked, ...(wrong ? [box.id] : [])].join(' '));
        });

        return wrong ?? null;
    };

    const valid = (list) => {
        const wrong = list.flatMap((step) => [...step.querySelectorAll('[data-row]')]).map(check).filter(Boolean);

        if (wrong.length > 0) {
            current = wrong[0].closest('[data-step]');
            show();
            wrong[0].focus();
        }

        return wrong.length === 0;
    };

    const go = (direction) => {
        const list = open();
        current = list[list.indexOf(current) + direction];
        show();

        const title = current.querySelector('[data-step-title]') ?? current;
        title.tabIndex = -1;
        title.focus({ preventScroll: true });
        form.closest('section').scrollIntoView({ block: 'start' });
    };

    form.addEventListener('input', update);
    form.addEventListener('change', (event) => {
        const row = event.target.closest('[data-row]');

        // Hata görünürken düzeltilen satır hemen temizlenir; yazarken yeni hata çıkmaz.
        if (row?.querySelector('[data-error]:not([hidden])')) {
            check(row);
        }
    });
    back.addEventListener('click', () => go(-1));
    next.addEventListener('click', () => valid([current]) && go(1));
    let sending = false;
    form.addEventListener('submit', (event) => {
        const list = open();

        // Enter tuşu ara adımda formu göndermez, sonraki adıma geçirir.
        if (current !== list.at(-1)) {
            event.preventDefault();
            next.click();
        } else if (!valid(list)) {
            event.preventDefault();
        } else if (sending) {
            // Yavaş sunucuda ikinci tıklama formu iki kez göndermesin.
            event.preventDefault();
        } else {
            sending = true;
            find('elapsed').value = Math.round(performance.now() / 1000);
        }
    });
    addEventListener('pageshow', () => {
        sending = false;
    });

    update();
    current = form.querySelector('[data-error]:not([hidden])')?.closest('[data-step]') ?? (form.dataset.start === 'last' ? open().at(-1) : current);
    show();
});
