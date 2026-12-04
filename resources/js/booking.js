// Pantalla de reserva: plano, lista, ficha del puesto, refresco y cuenta atrás.
import { PlanSvg } from './plan-svg';
import { t, locale } from './i18n';

// Aspecto de cada puesto en el plano según su estado (relleno claro + borde; "tuyo" en oscuro)
const LOOK = {
    libre: { fill: '#e6f5ee', stroke: '#1f9d6b', text: '#13704b' },
    mio: { fill: '#355066', stroke: '#1c2b3a', text: '#ffffff' },
    en_proceso: { fill: '#fdf3e2', stroke: '#f2a93b', text: '#8a560b' },
    ocupado: { fill: '#fcecea', stroke: '#e0564f', text: '#a63b35' },
    no_disponible: { fill: '#f1f5f9', stroke: '#cbd5e1', text: '#94a3b8' },
};
const STATE = {
    libre: { text: t('Libre'), dot: 'bg-free', badge: 'bg-free-50 text-free', marker: 'bg-free text-white hover:scale-125 cursor-pointer' },
    mio: { text: t('Reservado por ti'), dot: 'bg-brand-700', badge: 'bg-brand-50 text-brand-700', marker: 'bg-brand-700 text-white ring-brand-200 cursor-pointer' },
    en_proceso: { text: t('Alguien lo está reservando'), dot: 'bg-hold', badge: 'bg-hold-50 text-[#8a560b]', marker: 'bg-hold text-ink cursor-pointer' },
    ocupado: { text: t('Ocupado'), dot: 'bg-busy', badge: 'bg-busy-50 text-busy', marker: 'bg-busy text-white cursor-pointer' },
    no_disponible: { text: t('No disponible para ti'), dot: 'bg-slate-300', badge: 'bg-slate-100 text-slate-500', marker: 'bg-slate-300 text-slate-600 cursor-pointer' },
};

// "Otra fecha": calendario propio en un panel flotante. No se usa el selector nativo porque
// Safari no lo abre desde un botón (showPicker() sobre un campo oculto no hace nada ni da error).
const MESES = Array.from({ length: 12 }, (_, i) => new Intl.DateTimeFormat(locale(), { month: 'long' }).format(new Date(2026, i, 1)));
const DIAS = ['L', 'M', 'X', 'J', 'V', 'S', 'D'].map((d) => t(d));
const iso = (y, m, d) => `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;

function initDatePicker() {
    const btn = document.querySelector('[data-date-picker]');
    if (!btn) return;
    const { min, max, current, goDate } = btn.dataset;
    const workdays = JSON.parse(btn.dataset.workdays || '[1,2,3,4,5]');
    const closed = JSON.parse(btn.dataset.closed || '{}');
    let panel = null;
    let view; // [año, mes] mostrado

    const reason = (date, dow) => {
        if (date < min || date > max) return t('Fuera del plazo de reserva');
        if (!workdays.includes(dow)) return t('La oficina no abre ese día');
        if (closed[date]) return t('Cerrado: :reason', { reason: closed[date] });
        return null;
    };

    const render = () => {
        const [y, m] = view;
        const first = new Date(y, m, 1);
        const lead = (first.getDay() + 6) % 7; // huecos antes del día 1 (semana empieza en lunes)
        const days = new Date(y, m + 1, 0).getDate();
        const canPrev = iso(y, m, 1) > min;
        const canNext = iso(y, m, days) < max;
        let cells = '<span></span>'.repeat(lead);
        for (let d = 1; d <= days; d++) {
            const date = iso(y, m, d);
            const why = reason(date, ((lead + d - 1) % 7) + 1);
            const sel = date === current;
            const cls = why ? 'text-slate-300 cursor-not-allowed' : sel ? 'bg-ink text-white' : 'text-ink hover:bg-brand-50';
            cells += `<button type="button" data-day="${date}" class="num h-9 rounded-xl text-sm ${cls}" ${why ? `disabled title="${why}"` : ''} ${sel ? 'aria-current="date"' : ''} aria-label="${d} de ${MESES[m]}">${d}</button>`;
        }
        panel.innerHTML = `
            <div class="mb-2 flex items-center justify-between">
                <button type="button" data-nav="-1" class="h-9 w-9 rounded-xl text-lg text-brand-700 hover:bg-brand-50 disabled:opacity-30" ${canPrev ? '' : 'disabled'} aria-label="${t('Mes anterior')}">‹</button>
                <span class="text-sm font-semibold text-ink first-letter:uppercase">${MESES[m]} ${y}</span>
                <button type="button" data-nav="1" class="h-9 w-9 rounded-xl text-lg text-brand-700 hover:bg-brand-50 disabled:opacity-30" ${canNext ? '' : 'disabled'} aria-label="${t('Mes siguiente')}">›</button>
            </div>
            <div class="grid grid-cols-7 gap-1 text-center text-xs text-slate-500">${DIAS.map((d) => `<span class="py-1">${d}</span>`).join('')}</div>
            <div class="grid grid-cols-7 gap-1 text-center">${cells}</div>`;
    };

    const place = () => {
        const r = btn.getBoundingClientRect();
        const w = panel.offsetWidth;
        const left = Math.max(8, Math.min(r.right - w, window.innerWidth - w - 8));
        let top = r.bottom + 8;
        if (top + panel.offsetHeight > window.innerHeight - 8) top = Math.max(8, r.top - panel.offsetHeight - 8);
        panel.style.left = `${left}px`;
        panel.style.top = `${top}px`;
    };

    const close = () => {
        if (!panel) return;
        panel.remove();
        panel = null;
        btn.setAttribute('aria-expanded', 'false');
        document.removeEventListener('pointerdown', outside, true);
        document.removeEventListener('keydown', onKey);
        window.removeEventListener('resize', close);
        window.removeEventListener('scroll', place, true);
    };
    const outside = (e) => { if (panel && !panel.contains(e.target) && !btn.contains(e.target)) close(); };
    const onKey = (e) => { if (e.key === 'Escape') { close(); btn.focus(); } };

    const open = () => {
        const [y, m] = current.split('-').map(Number);
        view = [y, m - 1];
        panel = document.createElement('div');
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-label', t('Elegir fecha'));
        panel.className = 'fixed z-50 w-72 rounded-2xl bg-white p-3 shadow-lift ring-1 ring-slate-200';
        panel.addEventListener('click', (e) => {
            const nav = e.target.closest('[data-nav]');
            if (nav && !nav.disabled) {
                view = [view[0], view[1] + +nav.dataset.nav];
                if (view[1] < 0) view = [view[0] - 1, 11];
                if (view[1] > 11) view = [view[0] + 1, 0];
                render();
                return;
            }
            const day = e.target.closest('[data-day]');
            if (day && !day.disabled) {
                close();
                if (day.dataset.day !== current) location.href = goDate.replace('__D__', day.dataset.day);
            }
        });
        render();
        document.body.appendChild(panel);
        place();
        btn.setAttribute('aria-expanded', 'true');
        document.addEventListener('pointerdown', outside, true);
        document.addEventListener('keydown', onKey);
        window.addEventListener('resize', close);
        window.addEventListener('scroll', place, true);
        (panel.querySelector('[aria-current]:not([disabled])') || panel.querySelector('[data-day]:not([disabled])'))?.focus();
    };

    btn.addEventListener('click', () => (panel ? close() : open()));
}

export function initBooking() {
    // Comunes: fecha libre, horas a medida, envío automático
    initDatePicker();
    document.querySelectorAll('[data-toggle]').forEach((b) => b.addEventListener('click', () => {
        const el = document.querySelector(b.dataset.toggle);
        el.hidden = !el.hidden;
        b.closest('[role=tablist]').querySelectorAll('[role=tab]').forEach((t) => t.setAttribute('aria-selected', t === b ? 'true' : 'false'));
    }));
    const f = document.querySelector('form[data-autosubmit]');
    f?.querySelectorAll('select').forEach((i) => i.addEventListener('change', () => {
        if (+f.hasta.value <= +f.desde.value) f.hasta.value = String(+f.desde.value + 1);
        f.submit();
    }));
    document.querySelector('[data-day-strip] [aria-current]')?.scrollIntoView({ inline: 'center', block: 'nearest' });

    initCountdown();

    const root = document.getElementById('booking-plan');
    if (!root) return;
    const holdForm = document.getElementById('hold-form');
    let desks = JSON.parse(root.dataset.desks);

    /* ---------- Vista plano / lista ---------- */
    const panels = document.querySelectorAll('[data-panel]');
    const viewBtns = document.querySelectorAll('[data-view]');
    const showView = (v) => {
        panels.forEach((p) => (p.hidden = p.dataset.panel !== v));
        viewBtns.forEach((b) => b.setAttribute('aria-selected', b.dataset.view === v ? 'true' : 'false'));
        try { localStorage.setItem('vista', v); } catch {}
    };
    viewBtns.forEach((b) => b.addEventListener('click', () => showView(b.dataset.view)));
    let saved = null; try { saved = localStorage.getItem('vista'); } catch {}
    showView(saved || (window.innerWidth < 640 ? 'lista' : 'plano'));
    /* ---------- Ficha inferior ---------- */
    const sheet = document.querySelector('[data-sheet]');
    const backdrop = document.querySelector('[data-sheet-backdrop]');
    const S = (k) => sheet.querySelector(`[data-s="${k}"]`);
    let current = null;
    const openSheet = (d) => {
        current = d;
        const st = STATE[d.state];
        S('code').textContent = d.code;
        S('label').textContent = d.label;
        S('state').className = `badge ${st.badge}`;
        S('state').textContent = d.overflow && d.state === 'libre' ? t('Libre · fijo liberado') : st.text;
        S('note').textContent = d.overflow && d.state === 'libre'
            ? t('Es un puesto fijo de otro perfil. Puedes reservarlo porque la pradera está llena en esta franja.')
            : (d.note || '');
        S('note').hidden = !S('note').textContent;
        S('busy').textContent = d.busy.length ? t('Reservas de ese día: :hours h', { hours: d.busy.join(', ') }) : t('Sin reservas ese día.');
        const cta = S('cta');
        cta.hidden = d.state !== 'libre';
        const [hFrom, hTo] = sheet.dataset.hours.split('–');
        cta.textContent = t('Reservar de :from a :to', { from: hFrom, to: hTo });
        backdrop.hidden = false;
        requestAnimationFrame(() => { backdrop.classList.add('opacity-100'); sheet.dataset.open = 'true'; });
        cta.hidden ? sheet.querySelector('[data-sheet-close]').focus() : cta.focus();
    };
    const closeSheet = () => {
        sheet.dataset.open = 'false';
        backdrop.classList.remove('opacity-100');
        setTimeout(() => (backdrop.hidden = true), 250);
        current = null;
    };
    S('cta').addEventListener('click', () => {
        if (!current) return;
        S('cta').disabled = true;
        S('cta').textContent = t('Apartando el puesto…');
        holdForm.desk_id.value = current.id;
        holdForm.submit();
    });
    sheet.querySelector('[data-sheet-close]').addEventListener('click', closeSheet);
    backdrop.addEventListener('click', closeSheet);
    document.addEventListener('keydown', (e) => e.key === 'Escape' && current && closeSheet());

    /* ---------- Plano ---------- */
    const plan = new PlanSvg(root.querySelector('svg'), (d) => {
        const lk = LOOK[d.state];
        return { ...lk, dash: d.released, stroke: d.released && d.color ? d.color : lk.stroke, width: d.released ? 2.2 : 1.5,
            label: t('Puesto :code', { code: d.code }) + (d.profile ? ', ' + t('fijo :profile', { profile: d.profile }) : '') + ', ' + STATE[d.state].text };
    });
    plan.onPick = (id) => openSheet(desks.find((x) => x.id === id));
    const drawPlan = () => plan.draw(desks);
    // Girar: en el móvil en vertical arranca girado (el plano es tres veces más ancho que alto); se recuerda la elección
    const rotBtn = document.querySelector('[data-rotate]');
    const svgEl = root.querySelector('svg');
    const zooms = [1, 1.5, 2, 3];
    let z = 0;
    const fit = () => {
        // Sin girar y en pantalla estrecha, ancho mínimo para que los puestos se puedan tocar (se desliza en horizontal)
        svgEl.style.width = zooms[z] * 100 + '%';
        svgEl.style.minWidth = plan.rotated ? '' : Math.round(760 * zooms[z]) + 'px';
    };
    const rotate = (on, save) => {
        plan.setRotated(on, desks);
        rotBtn?.setAttribute('aria-pressed', on ? 'true' : 'false');
        fit();
        if (save) try { localStorage.setItem('plano-girado', on ? '1' : '0'); } catch {}
    };
    let savedRot = null; try { savedRot = localStorage.getItem('plano-girado'); } catch {}
    const portraitPhone = window.matchMedia('(max-width: 639px) and (orientation: portrait)').matches;
    rotBtn?.addEventListener('click', () => rotate(!plan.rotated, true));
    document.querySelectorAll('[data-zoom]').forEach((b) => b.addEventListener('click', () => {
        z = Math.max(0, Math.min(zooms.length - 1, z + Number(b.dataset.zoom)));
        fit();
    }));
    drawPlan();
    let rotInit = false;
    const initRotation = () => {
        if (rotInit || root.offsetParent === null) return;
        rotInit = true;
        rotate(savedRot !== null ? savedRot === '1' : portraitPhone, false);
    };
    initRotation();
    viewBtns.forEach((b) => b.addEventListener('click', () => requestAnimationFrame(initRotation)));

    /* ---------- Lista ---------- */
    const list = document.querySelector('[data-desk-list]');
    const empty = document.querySelector('[data-list-empty]');
    const search = document.querySelector('[data-list-search]');
    let filter = 'libre';
    document.querySelectorAll('[data-list-filter]').forEach((b) => b.addEventListener('click', () => {
        filter = b.dataset.listFilter;
        document.querySelectorAll('[data-list-filter]').forEach((x) => x.setAttribute('aria-selected', x === b ? 'true' : 'false'));
        drawList();
    }));
    search.addEventListener('input', () => drawList());
    const drawList = () => {
        const term = search.value.trim().toUpperCase();
        const rows = desks.filter((d) => (filter === 'todos' || d.state === 'libre') && (!term || d.code.startsWith(term)));
        list.replaceChildren(...rows.map((d) => {
            const li = document.createElement('li');
            const st = STATE[d.state];
            li.innerHTML = `<button type="button" class="card flex w-full flex-col items-start gap-2 p-3.5 text-left transition hover:ring-brand-500 active:scale-[.98]">
                <span class="flex w-full items-center justify-between"><span class="num text-3xl leading-none"></span><span class="h-2.5 w-2.5 rounded-full ${st.dot}"></span></span>
                <span class="tag-soft max-w-full truncate"></span>
                <span class="text-xs text-slate-500"></span></button>`;
            li.querySelector('.num').textContent = d.code;
            li.querySelector('.tag-soft').textContent = d.label;
            li.querySelector('.text-xs').textContent = d.overflow && d.state === 'libre' ? 'Fijo liberado' : st.text;
            li.firstElementChild.addEventListener('click', () => openSheet(d));
            return li;
        }));
        empty.classList.toggle('hidden', rows.length > 0 || term !== '');
    };

    const freeCount = document.querySelector('[data-free-count]');
    const drawAll = () => { drawPlan(); drawList(); freeCount.textContent = desks.filter((d) => d.state === 'libre').length; };
    drawAll();

    // Refresco cada 20 s para ver lo que reservan los demás
    setInterval(() => {
        if (document.hidden) return;
        fetch(root.dataset.refreshUrl, { headers: { Accept: 'application/json' } })
            .then((r) => r.ok && r.json()).then((d) => {
                if (!d) return;
                desks = d;
                drawAll();
                if (current) {
                    const upd = desks.find((x) => x.id === current.id);
                    if (upd && upd.state !== current.state) openSheet(upd);
                }
            }).catch(() => {});
    }, 20000);
}

function initCountdown() {
    const c = document.querySelector('[data-countdown]');
    if (!c) return;
    let s = +c.dataset.countdown;
    const bar = document.querySelector('[data-countdown-bar]');
    const total = s || 1;
    const tick = () => {
        c.textContent = `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
        if (bar) bar.style.width = `${(s / total) * 100}%`;
        if (s-- <= 0) {
            c.closest('[data-countdown-box]').textContent = t('La pre-reserva ha caducado. Vuelve a elegir el puesto.');
            document.querySelector('form[action*="confirmar"] button').disabled = true;
            return;
        }
        setTimeout(tick, 1000);
    };
    tick();
}
