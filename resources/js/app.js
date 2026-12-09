// Fold the directory filters on small screens. They render open, so they
// still work when JavaScript is off.
const filters = document.querySelector('details[data-filters]');
if (filters && !window.matchMedia('(min-width: 1024px)').matches) {
    filters.open = false;
}

// ---------- Contribution form ----------
const form = document.querySelector('[data-contribution-form]');

if (form) {
    // Show only the steps that apply to the chosen action (all steps show without JavaScript).
    const syncKind = () => {
        const kind = form.querySelector('[data-kind]:checked')?.value ?? 'add';
        form.querySelectorAll('[data-for-kind]').forEach((el) => {
            el.classList.toggle('hidden', !el.dataset.forKind.split(' ').includes(kind));
        });
    };
    form.querySelectorAll('[data-kind]').forEach((r) => r.addEventListener('change', syncKind));
    syncKind();

    // "Is this the person?" lookup: directory matches first, then OpenAlex.
    const input = form.querySelector('[data-lookup]');
    const box = form.querySelector('[data-lookup-results]');
    let timer;

    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text) node.textContent = text; // text only: never inject HTML
        return node;
    };

    const hide = () => box.classList.add('hidden');

    const render = ({ directory = [], openalex = [] }) => {
        box.replaceChildren();
        if (!directory.length && !openalex.length) return hide();

        const panel = el('div', 'card overflow-hidden text-sm shadow-lg');

        if (directory.length) {
            panel.append(el('p', 'bg-mist px-4 py-2 text-xs font-semibold tracking-wide text-muted uppercase', 'Already in the directory'));
            directory.forEach((s) => {
                const a = el('a', 'block border-t border-line px-4 py-2.5 hover:bg-forest-50');
                a.href = `${location.pathname}?scholar=${encodeURIComponent(s.slug)}&kind=update`;
                a.append(el('span', 'block font-medium text-ink', s.name), el('span', 'block text-xs text-muted', `${s.hint} · Update this profile instead`));
                panel.append(a);
            });
        }

        if (openalex.length) {
            panel.append(el('p', 'bg-mist px-4 py-2 text-xs font-semibold tracking-wide text-muted uppercase', 'Is it one of these? (from OpenAlex)'));
            openalex.forEach((p) => {
                const b = el('button', 'block w-full border-t border-line px-4 py-2.5 text-left hover:bg-forest-50');
                b.type = 'button';
                b.append(el('span', 'block font-medium text-ink', p.name), el('span', 'block text-xs text-muted', [p.hint, p.works ? `${p.works} works` : null].filter(Boolean).join(' · ')));
                b.addEventListener('click', () => {
                    input.value = p.name;
                    form.querySelector('[name=openalex]').value = p.openalex ?? '';
                    if (p.orcid) form.querySelector('[name=orcid]').value = p.orcid;
                    const org = form.querySelector('[name=organization]');
                    if (p.hint && org && !org.value) org.value = p.hint;
                    hide();
                });
                panel.append(b);
            });
        }

        box.append(panel);
        box.classList.remove('hidden');
    };

    input?.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 3) return hide();
        timer = setTimeout(async () => {
            try {
                const res = await fetch(`${input.dataset.lookup}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
                if (res.ok) render(await res.json());
            } catch {
                hide();
            }
        }, 350);
    });
    input?.addEventListener('keydown', (e) => e.key === 'Escape' && hide());
    document.addEventListener('click', (e) => !box.contains(e.target) && e.target !== input && hide());
}

// ---------- Admin: photo picker (links only, nothing is stored) ----------
document.querySelectorAll('[data-photo-picker]').forEach((picker) => {
    const form = picker.closest('form');
    const urlInput = picker.querySelector('[data-photo-url]');
    const sourceInput = picker.querySelector('[data-photo-source]');
    const preview = picker.querySelector('[data-photo-preview]');
    const empty = picker.querySelector('[data-photo-empty]');
    const results = picker.querySelector('[data-photo-results]');
    const status = picker.querySelector('[data-photo-status]');

    const show = (url) => {
        preview.classList.toggle('hidden', !url);
        empty.classList.toggle('hidden', !!url);
        if (url) preview.src = url;
    };
    preview.addEventListener('error', () => { preview.classList.add('hidden'); empty.textContent = 'Cannot load'; empty.classList.remove('hidden'); });
    urlInput.addEventListener('change', () => show(urlInput.value.trim()));

    // Pasting a staff page or homepage runs the photo search on it straight away.
    form.querySelector('[name=homepage]')?.addEventListener('change', (e) => {
        if (/^https?:\/\/\S+\.\S+/.test(e.target.value.trim())) picker.querySelector('[data-photo-find]').click();
    });

    const say = (text) => { status.textContent = text; status.classList.toggle('hidden', !text); };

    picker.querySelector('[data-photo-find]').addEventListener('click', async () => {
        const params = new URLSearchParams({ name: form.querySelector('[name=name]').value });
        const orcid = form.querySelector('[name=orcid]').value.trim();
        if (orcid) params.set('orcid', orcid);
        const org = form.querySelector('[name=organization]')?.value.trim();
        if (org) params.set('organization', org);
        const ror = form.querySelector('[name=organization_ror]')?.value.trim();
        if (ror) params.set('ror', ror);
        const pages = [form.querySelector('[name=homepage]').value, ...[...form.querySelectorAll('input[name$="[url]"]')].map((i) => i.value)]
            .map((u) => u.trim()).filter((u, i, all) => u && all.indexOf(u) === i).slice(0, 5);
        pages.forEach((p) => params.append('pages[]', p));

        say('Looking on Wikidata, ORCID, the linked pages and the institution’s website…');
        results.replaceChildren();
        try {
            const res = await fetch(`${picker.dataset.endpoint}?${params}`, { headers: { Accept: 'application/json' } });
            const { candidates = [] } = res.ok ? await res.json() : {};
            say(candidates.length ? 'Click the photo that shows this person.' : 'No photos found. You can paste an image URL instead.');
            candidates.forEach((c) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.title = c.label;
                btn.className = 'group block overflow-hidden rounded-md ring-1 ring-line hover:ring-2 hover:ring-forest-500';
                const img = document.createElement('img');
                img.src = c.url;
                img.alt = c.label;
                img.referrerPolicy = 'no-referrer';
                img.loading = 'lazy';
                img.className = 'aspect-square w-full bg-mist object-cover object-top';
                img.addEventListener('error', () => btn.remove());
                const cap = document.createElement('span');
                cap.className = 'block truncate px-1.5 py-1 text-[10px] text-muted';
                cap.textContent = c.label;
                btn.append(img, cap);
                btn.addEventListener('click', () => { urlInput.value = c.url; sourceInput.value = c.source; show(c.url); });
                results.append(btn);
            });
        } catch {
            say('Could not search for photos right now.');
        }
    });
});

// ---------- Join: confirm found ties, search African institutions ----------
const joinForm = document.querySelector('[data-join-form]');

if (joinForm) {
    // Choosing a found record fills in where they are now, unless the person already typed something.
    joinForm.querySelectorAll('input[name=record]').forEach((radio) => radio.addEventListener('change', () => {
        [['organization', 'organization'], ['country', 'country'], ['fields', 'fields']].forEach(([field, key]) => {
            const input = joinForm.querySelector(`[name=${field}]`);
            if (input && (!input.value || input.dataset.filled === 'auto') && radio.dataset[key]) {
                input.value = radio.dataset[key];
                input.dataset.filled = 'auto';
            }
        });
    }));

    // Once the person edits a field, it is theirs: stop filling it in.
    joinForm.querySelectorAll('[data-filled]').forEach((input) => input.addEventListener('input', () => delete input.dataset.filled));

    const search = joinForm.querySelector('[data-institution-search]');
    const list = document.getElementById(search?.getAttribute('list') ?? '');
    const country = joinForm.querySelector('[name=tie_country]');
    let found = [];
    let timer;

    search?.addEventListener('input', () => {
        // Picking a suggestion sets the country too.
        const picked = found.find((i) => i.name === search.value);
        if (picked && country) country.value = picked.country;

        clearTimeout(timer);
        const q = search.value.trim();
        if (q.length < 3 || picked) return;
        timer = setTimeout(async () => {
            try {
                const res = await fetch(`${search.dataset.institutionSearch}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
                found = res.ok ? await res.json() : [];
                list.replaceChildren(...found.map((i) => {
                    const option = document.createElement('option');
                    option.value = i.name;
                    option.label = i.country_name; // text only: never inject HTML
                    return option;
                }));
            } catch {
                found = [];
            }
        }, 250);
    });
}
