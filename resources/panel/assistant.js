/**
 * Yapay zekâ yardımcısı. Twill'in metin alanlarına düğme ekler; öneriyi pencerede gösterir,
 * kullanıcı onaylayınca Twill'in kendi alanına ve form deposuna yazar. Kaydetmek kullanıcıya kalır.
 */
const { url, token, isler, metin } = JSON.parse(document.getElementById('yz-ayar').textContent);
const fill = (text, values) => text.replace(/:(\w+)/g, (all, name) => values[name] ?? all);
const make = (tag, props = {}, ...children) => {
    const node = Object.assign(document.createElement(tag), props);
    node.append(...children);
    return node;
};
const store = () => window.vm?.$store;
const languages = () => store()?.state.language.all ?? [];
const activeLocale = () => store()?.state.language.active?.value ?? languages()[0]?.value;
const languageName = (code) => languages().find((item) => item.value === code)?.label ?? code;
const plain = (html) => new DOMParser().parseFromString(html.replace(/<(\/?(p|h2|h3|li|ul|ol)|br)\b/g, ' <$1'), 'text/html').body.textContent.replace(/\s+/g, ' ').trim();
const isHtml = (text) => /<\/?(p|h2|h3|ul|ol|li|strong|em|a|br)\b/i.test(text);
/** Adres, bağlantı ve teknik değerler metin değildir. */
const technical = (name) => /(^|[[_])(slug|url|link|href|video|email|e_?posta|phone|telefon|embed|permalink)\]?$/i.test(name.replace(/^ayar_/, ''));

/* ---------- Twill alanları ---------- */

/** Alanın Vue bileşeni; çerçevesi (.input) ayrı bir bileşendir. */
function component(frame) {
    for (let vm = frame.__vue__, depth = 0; vm && depth < 3; vm = vm.$parent, depth++) {
        if (['A17Textfield', 'A17Wysiwyg', 'A17WysiwygTiptap'].includes(vm.$options.name)) return vm;
    }
    return null;
}

function ancestor(vm, name) {
    for (let parent = vm.$parent, depth = 0; parent && depth < 3; parent = parent.$parent, depth++) {
        if (parent.$options.name === name) return parent;
    }
    return null;
}

/** Tek bir alanın bütün dillerdeki metnini okuyup yazan sarmalayıcı. */
function field(vm) {
    const rich = vm.$options.name !== 'A17Textfield';
    const meta = ancestor(vm, 'A17MediaMetadata');
    const library = vm.$el.closest('.mediasidebar__form');
    const name = vm.fieldName || vm.name.replace(/\[[a-z]{2}\]$/, '');

    if ((!rich && !['text', 'textarea'].includes(vm.type)) || vm.disabled || vm.readonly || technical(name)) return null;
    if (!vm.locale && !meta && !library) return null;

    const own = vm.locale?.value ?? activeLocale();
    // Dil değişince Twill aynı bileşeni başka dile bağlar; yazmadan önce hangi dilde durduğuna bakılır.
    const here = (locale) => !vm._isDestroyed && locale === (vm.locale?.value ?? own);
    const siblings = library ? (ancestor(vm, 'A17Locale')?.$children ?? []) : [];

    return {
        name, rich, own, library,
        label: vm.label || name,
        max: vm.maxlength > 0 ? vm.maxlength : null,
        modal: vm.inModal,
        media: /^alt_text|\[altText\]/.test(name) ? Number(library?.querySelector('input[name=id]')?.value ?? meta?.media?.id) || null : null,
        read(locale) {
            if (here(locale)) return vm.value || '';
            if (library) return siblings.find((other) => other.locale?.value === locale)?.value || '';
            const list = vm.inModal ? store().state.form.modalFields : store().state.form.fields;
            return list.find((item) => item.name === name)?.value?.[locale] || '';
        },
        write(locale, text) {
            if (!here(locale)) {
                store().commit(vm.inModal ? 'updateModalField' : 'updateFormField', { name, locale, value: text });
                meta?.saveMetadata({ locale, value: text });
                return;
            }
            if (rich) {
                vm.updateFromStore(text);
                vm.saveIntoStore(text);
                vm.$emit('change', text);
                vm.$emit('input', text);
            } else {
                vm.updateAndSaveValue(text);
                // Elle yazılmış gibi bildirilir: adres önerisi, görsel bilgisi ve "Ekle" düğmesi bu olayı dinler.
                vm.$nextTick(() => vm.$refs.input?.dispatchEvent(new Event('input', { bubbles: true })));
            }
            // Medya kitaplığı kaydı, alandan çıkılınca formdan okuyup gönderir.
            if (library) vm.$nextTick(() => vm.$emit('blur'));
        },
    };
}

/** Sayfadaki bütün çok dilli metinler: ekrandaki alanlar ve yalnızca form deposunda duranlar (ör. başlık). */
function pageFields() {
    const shown = [...document.querySelectorAll('.input')].map(component).filter(Boolean)
        .map(field).filter((item) => item && !item.library && !item.modal);
    const names = new Set(shown.map((item) => item.name));
    const codes = languages().map((item) => item.value);
    const hidden = (store()?.state.form.fields ?? []).filter(({ name, value }) => !names.has(name) && !technical(name) && !name.startsWith('mediaMeta')
        && value && typeof value === 'object' && !Array.isArray(value) && Object.keys(value).length > 0
        && Object.entries(value).every(([code, text]) => codes.includes(code) && (text === null || typeof text === 'string')))
        .map(({ name }) => {
            const read = (locale) => store().state.form.fields.find((item) => item.name === name)?.value?.[locale] || '';
            return {
                name, read, max: null, label: name === 'title' ? metin.baslik : name, rich: codes.some((code) => isHtml(read(code))),
                write: (locale, value) => store().commit('updateFormField', { name, locale, value }),
            };
        });
    return [...hidden, ...shown];
}

/** Sayfanın düz metni; öneri buradan çıkarılır. */
const pageText = (locale, except = []) => pageFields()
    .filter((item) => !except.includes(item.name) && !/^seo_/.test(item.name) && item.read(locale).trim() !== '')
    .map((item) => `${item.label}: ${item.rich ? plain(item.read(locale)) : item.read(locale)}`).join('\n').slice(0, 12000);

/* ---------- İstek ---------- */

async function ask(data, signal) {
    let response;
    try {
        response = await fetch(url, {
            method: 'POST', signal, credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(data),
        });
    } catch (error) {
        throw error.name === 'AbortError' ? error : new Error(metin.hata);
    }
    if (response.redirected || [401, 419].includes(response.status)) throw new Error(metin.oturum);
    if ([403, 404].includes(response.status)) throw new Error(metin.yetki);
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
        throw new Error(([422, 429].includes(response.status) && (body.message ?? Object.values(body)[0]?.[0])) || metin.hata);
    }
    return body.results;
}

const item = (target, text) => ({ id: target.name.slice(0, 200), text, html: target.rich, label: target.label.slice(0, 200), max: target.max });

/* ---------- Pencereler ---------- */

function open(dialog, opener) {
    const controller = new AbortController();
    const status = dialog.querySelector('.yz__status');
    // İstek sürerken düğme `disabled` yapılmaz: odak kaybolur, klavye kullanan pencerenin dışına düşerdi.
    const session = {
        signal: controller.signal, busy: false,
        say(text, error = false) {
            status.textContent = text;
            status.toggleAttribute('data-hata', error);
        },
        close: () => dialog.close(),
    };
    session.say('');
    // Twill'in açık penceresi Escape tuşunu kendi kapanışı sanmasın.
    dialog.onkeydown = (event) => {
        event.stopPropagation();
        if (event.key === 'Escape') event.preventDefault();
    };
    dialog.onkeyup = (event) => {
        event.stopPropagation();
        if (event.key === 'Escape') dialog.close();
    };
    dialog.querySelectorAll('[data-yz-kapat]').forEach((button) => { button.onclick = () => dialog.close(); });
    dialog.onclose = () => {
        controller.abort();
        opener?.isConnected && opener.focus();
    };
    dialog.showModal();
    return session;
}

const options = (select, pairs, chosen) => select.replaceChildren(...pairs.map(([value, text]) => new Option(text, value, false, value === chosen)));

/** Yerleştirilen metnin yanında geri dönüş düğmesi. Medya kitaplığı kendiliğinden kaydeder (`saved`). */
function offerUndo(place, before, undo, saved = false) {
    place.querySelector(':scope > .yz-undo')?.remove();
    const note = make('p', { className: 'yz-undo' }, make('span', { textContent: saved ? metin.kaydedildi : metin.yerlesti }));
    note.setAttribute('role', 'status');
    note.append(make('button', {
        type: 'button', textContent: metin.geri,
        onclick() {
            undo(before);
            note.replaceChildren(metin.donuldu);
        },
    }));
    place.append(note);
}

/** Bir veya birkaç alan için öneri alır. `fixed` verilirse iş seçimi sorulmaz. */
function suggest({ title, targets, locale, opener, place, fixed = null }) {
    const dialog = document.getElementById('yz-alan');
    const find = (selector) => dialog.querySelector(selector);
    const [task, source, wish, results] = [find('#yz-is'), find('#yz-kaynak'), find('#yz-istek'), find('.yz__results')];
    const [send, apply] = [find('[data-yz-oner]'), find('[data-yz-yerlestir]')];
    const [target] = targets;
    const empty = target.read(locale).trim() === '';
    const sources = languages().filter(({ value }) => value !== locale && target.read(value).trim() !== '');
    const page = target.library || target.modal ? '' : pageText(locale, targets.map(({ name }) => name));
    const allowed = Object.entries(isler).filter(([id, info]) => {
        if (id === 'gorsel') return target.media;
        if (id === 'cevir') return sources.length > 0;
        if (id === 'sayfadan') return page !== '';
        return info.bos || !empty;
    });
    const preferred = target.media ? 'gorsel' : empty && sources.length ? 'cevir' : empty && page !== '' ? 'sayfadan' : null;
    let editors = [];

    find('h2').textContent = title;
    find('[data-yz-secim]').hidden = fixed !== null;
    options(task, allowed.map(([id, info]) => [id, info.ad]), preferred);
    options(source, sources.map(({ value, label }) => [value, label]), sources[0]?.value);
    wish.value = '';

    const reset = () => {
        editors = [];
        results.replaceChildren();
        apply.hidden = true;
        send.textContent = metin.oner;
        send.classList.add('pnl-button--main');
        const id = fixed ?? task.value;
        find('[data-yz-kaynak]').hidden = id !== 'cevir';
        find('[data-yz-istek]').hidden = ['gorsel', 'duzelt'].includes(id);
        find('label[for=yz-istek]').textContent = isler[id]?.istek ? metin.nasil : metin.ek;
        wish.required = isler[id]?.istek ?? false;
    };
    reset();
    const session = open(dialog, opener);
    task.onchange = () => { reset(); session.say(''); };

    const show = (texts) => {
        editors = targets.map((one, index) => {
            const text = texts[one.name.slice(0, 200)];
            const id = `yz-sonuc-${index}`;
            const box = make('div', {}, make(one.rich ? 'p' : 'label', { textContent: one.label, ...(one.rich ? { className: 'pnl-hidden' } : { htmlFor: id }) }));
            if (one.rich) {
                // Sunucu, düzenleyicinin kabul ettiği etiketler dışındakileri atmıştır (App\Support\RichText).
                box.append(make('div', { className: 'yz__preview', innerHTML: text, dir: 'auto', lang: locale, tabIndex: 0 }));
                results.append(box);
                return { one, value: () => text };
            }
            const area = make('textarea', { id, value: text, dir: 'auto', lang: locale, rows: text.length > 200 ? 8 : 3 });
            const count = make('p', { className: 'yz__count' });
            const update = () => {
                const long = area.value.length > one.max;
                count.textContent = fill(long ? metin.uzun : metin.sayac, { count: area.value.length, max: one.max });
                count.toggleAttribute('data-uzun', long);
            };
            box.append(area);
            if (one.max) {
                area.oninput = update;
                area.setAttribute('aria-describedby', count.id = `${id}-sayac`);
                update();
                box.append(count);
            }
            results.append(box);
            return { one, value: () => area.value };
        });
    };

    const run = async (event) => {
        event?.preventDefault();
        if (session.busy) return;
        const id = fixed ?? task.value;
        if (wish.required && wish.value.trim() === '') {
            session.say(metin.isteyin, true);
            wish.focus();
            return;
        }
        reset();
        session.busy = true;
        send.setAttribute('aria-disabled', 'true');
        session.say(metin.calisiyor);
        try {
            const texts = await ask({
                task: id, locale,
                source: id === 'cevir' ? source.value : null,
                instruction: ['gorsel', 'duzelt'].includes(id) ? null : wish.value.trim() || null,
                context: id === 'sayfadan' ? page : null,
                media: id === 'gorsel' ? target.media : null,
                items: targets.map((one) => item(one, one.read(id === 'cevir' ? source.value : locale))),
            }, session.signal);
            show(texts);
            session.say(metin.hazir);
            apply.hidden = false;
            send.textContent = metin.yeniden;
            send.classList.remove('pnl-button--main');
            // Ekran okuyucu ve klavye doğrudan sonuca geçer.
            results.querySelector('textarea, [tabindex]')?.focus();
        } catch (error) {
            if (error.name !== 'AbortError') session.say(error.message, true);
        } finally {
            session.busy = false;
            send.removeAttribute('aria-disabled');
        }
    };
    dialog.querySelector('form').onsubmit = run;
    apply.onclick = () => {
        const before = editors.map(({ one }) => [one, one.read(locale)]);
        editors.forEach(({ one, value }) => one.write(locale, value().trim()));
        offerUndo(place, before, (list) => list.forEach(([one, text]) => one.write(locale, text)), Boolean(target.library));
        session.close();
    };
    if (fixed !== null) run();
}

function translatePage(opener, place) {
    const dialog = document.getElementById('yz-sayfa');
    const [from, to, over] = ['yz-dilden', 'yz-dile', 'yz-ustune'].map((id) => document.getElementById(id));
    const [send, cancel] = ['[type=submit]', 'footer [data-yz-kapat]'].map((selector) => dialog.querySelector(selector));
    const fields = pageFields();
    const filled = (locale) => fields.filter((one) => one.read(locale).trim() !== '').length;
    const pairs = languages().map(({ value, label }) => [value, label]);
    const first = [...pairs].sort((a, b) => filled(b[0]) - filled(a[0]))[0][0];
    const last = activeLocale() !== first ? activeLocale() : [...pairs].filter(([code]) => code !== first).sort((a, b) => filled(a[0]) - filled(b[0]))[0][0];

    options(from, pairs, first);
    options(to, pairs, last);
    over.checked = false;
    send.hidden = false;
    cancel.textContent = metin.vazgec;
    const session = open(dialog, opener);
    const waiting = () => from.value === to.value ? [] : fields.filter((one) => one.read(from.value).trim() !== '' && (over.checked || one.read(to.value).trim() === ''));
    const refresh = () => {
        const count = waiting().length;
        session.say(count ? fill(metin.sayi, { count }) : metin.alanYok);
        send.disabled = count === 0;
    };
    [from, to, over].forEach((control) => { control.disabled = false; control.onchange = refresh; });
    refresh();

    dialog.querySelector('form').onsubmit = async (event) => {
        event.preventDefault();
        if (session.busy) return;
        const [source, locale, list] = [from.value, to.value, waiting()];
        const [before, long] = [[], []];
        session.busy = true;
        send.setAttribute('aria-disabled', 'true');
        [from, to, over].forEach((control) => { control.disabled = true; });

        const groups = [];
        let size = Infinity;
        for (const one of list) {
            const length = one.read(source).length;
            if (size + length > 6000 || groups.at(-1).length === 20) {
                groups.push([]);
                size = 0;
            }
            groups.at(-1).push(one);
            size += length;
        }

        let problem = null;
        for (const group of groups) {
            session.say(fill(metin.ilerleme, { done: before.length, total: list.length }));
            try {
                const texts = await ask({ task: 'cevir', locale, source, items: group.map((one) => item(one, one.read(source))) }, session.signal);
                group.forEach((one) => {
                    const text = texts[one.name.slice(0, 200)];
                    before.push([one, one.read(locale)]);
                    one.write(locale, text);
                    if (one.max && !one.rich && text.length > one.max) long.push(one.label);
                });
            } catch (error) {
                problem = error;
                break;
            }
        }

        if (before.length) offerUndo(place, before, (done) => done.forEach(([one, text]) => one.write(locale, text)));
        session.busy = false;
        send.removeAttribute('aria-disabled');
        if (problem?.name === 'AbortError') return;
        send.hidden = true;
        cancel.textContent = metin.kapat;
        cancel.focus();
        session.say([
            problem ? `${problem.message} ${before.length ? fill(metin.yarim, { count: before.length }) : ''}` : fill(metin.bitti, { count: before.length }),
            long.length ? fill(metin.uzunlar, { fields: long.join(', ') }) : '',
        ].join(' ').trim(), problem !== null);
        // Çeviri, seçilen dilin alanlarında görünsün.
        if (before.length) store().commit('updateLanguage', locale);
    };
}

function fillSeo(opener, place) {
    const locale = activeLocale();
    const targets = ['seo_title', 'seo_description', 'summary'].map((name) => pageFields().find((one) => one.name === name)).filter((one) => one && one.read(locale).trim() === '');
    const note = place.querySelector('[data-yz-not]');
    note.textContent = targets.length === 0 ? metin.seoDolu : pageText(locale) === '' ? metin.bosSayfa : '';
    if (note.textContent === '') suggest({ title: metin.seo, targets, locale, opener, place, fixed: 'sayfadan' });
}

/* ---------- Düğmeler ---------- */

function decorate() {
    if (!store()) return;

    for (const frame of document.querySelectorAll('.input')) {
        if (frame.querySelector(':scope > .yz-field')) continue;
        const vm = component(frame);
        const target = vm && field(vm);
        if (!target) continue;
        const button = make('button', {
            type: 'button', className: 'yz-open', textContent: metin.dugme,
            onclick() {
                // Bileşen dil değişince başka metne bağlanır; tıklama anındaki hâli okunur.
                const now = field(component(frame));
                suggest({ title: now.label, targets: [now], locale: now.own, opener: button, place: frame });
            },
        });
        button.setAttribute('aria-label', fill(metin.dugmeAdi, { field: target.label }));
        button.setAttribute('aria-haspopup', 'dialog');
        frame.append(make('div', { className: 'yz-field' }, button));
    }

    const aside = document.querySelector('[data-sticky-target=publisher]');
    if (aside && !aside.querySelector('.yz-form') && document.querySelector('.yz-field')) {
        const box = make('div', { className: 'pnl-aside pnl-aside--box yz-form' }, make('p', {}, make('strong', { textContent: metin.dugme })));
        const add = (text, action) => box.append(make('button', { type: 'button', className: 'pnl-button', textContent: text, onclick() { action(this, box); } }));
        if (languages().length > 1) add(metin.cevir, translatePage);
        if (pageFields().some((one) => one.name === 'seo_title')) add(metin.seo, fillSeo);
        if (box.querySelector('button')) {
            const note = make('p');
            note.setAttribute('role', 'status');
            note.dataset.yzNot = '';
            box.append(note);
            aside.append(box);
        }
    }
}

let queued = false;
const queue = () => {
    if (queued) return;
    queued = true;
    requestAnimationFrame(() => { queued = false; decorate(); });
};
new MutationObserver(queue).observe(document.body, { childList: true, subtree: true });
queue();
