// Editor del plano: arrastrar puestos, añadirlos con un clic y editar sus datos.
import { PlanSvg } from './plan-svg';
import { t } from './i18n';

const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

export function initPlanEditor(root) {
    const desks = new Map(JSON.parse(root.dataset.desks).map((d) => [d.id, d]));
    const panel = document.getElementById('desk-panel');
    const form = document.getElementById('desk-form');
    const del = document.getElementById('desk-delete');
    const help = document.querySelector('[data-mode-help]');
    const modeBtns = document.querySelectorAll('[data-mode]');
    const svg = root.querySelector('svg');
    let mode = 'move';
    let selected = null;

    const plan = new PlanSvg(svg, (d) => {
        const base = !d.active ? { fill: '#f1f5f9', stroke: '#94a3b8', text: '#64748b', dash: true }
            : d.type === 'fijo' ? { fill: '#ffffff', stroke: '#64748b', text: '#1c2b3a' }
                : { fill: '#f0fdfa', stroke: '#0d9488', text: '#115e59' };
        return selected === d.id ? { ...base, stroke: '#f59e0b', width: 3.5 } : base;
    });
    const render = (d) => {
        const g = plan.drawOne(d);
        g.setAttribute('aria-label', `${t('Puesto :code', { code: d.code })} · ${d.label}`);
        g.style.cursor = mode === 'move' ? 'grab' : 'crosshair';
        return g;
    };

    const setMode = (m) => {
        mode = m;
        modeBtns.forEach((b) => b.className = 'rounded-md px-3 py-1.5 text-sm font-semibold ' + (b.dataset.mode === m ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600'));
        svg.style.cursor = m === 'add' ? 'crosshair' : 'default';
        help.textContent = m === 'add' ? t('Haz clic en el plano donde quieras crear un puesto nuevo. Después cambia su código en el panel.') : t('Arrastra un puesto para moverlo. Haz clic en él para editar sus datos.');
        desks.forEach(render);
    };
    modeBtns.forEach((b) => b.addEventListener('click', () => setMode(b.dataset.mode)));

    const select = (id) => {
        const prev = selected;
        selected = id;
        if (prev && desks.get(prev)) render(desks.get(prev));
        const d = desks.get(id);
        render(d);
        panel.hidden = false;
        panel.querySelector('[data-f="code"]').textContent = d.code;
        panel.querySelector('[data-f="label"]').textContent = d.label;
        form.action = `${root.dataset.baseUrl}/${d.id}`;
        del.action = `${root.dataset.baseUrl}/${d.id}`;
        document.getElementById('desk-qr').action = `${root.dataset.baseUrl}/${d.id}/qr`;
        const scan = document.getElementById('desk-scan');
        scan.hidden = !d.scan;
        if (d.scan) scan.href = d.scan;
        form.code.value = d.code;
        form.type.value = d.type;
        form.profile_id.value = d.profile_id ?? '';
        form.name.value = d.name ?? '';
        form.querySelector('#d-active').checked = d.active;
        toggleProfile();
        if (window.innerWidth < 1024) panel.scrollIntoView({ behavior: 'smooth' });
    };

    const toggleProfile = () => {
        const fixed = form.type.value === 'fijo';
        form.querySelector('[data-profile-field]').hidden = !fixed;
        form.profile_id.required = fixed;
    };
    form.type.addEventListener('change', toggleProfile);

    const send = (url, method, body) => fetch(url, {
        method, headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify(body),
    }).then((r) => { if (!r.ok) throw new Error(r.status); return r.json(); });

    // Arrastrar: se mueve el centro del puesto conservando el punto por el que se cogió
    svg.addEventListener('pointerdown', (e) => {
        const g = e.target.closest('[data-id]');
        if (mode !== 'move' || !g) return;
        e.preventDefault();
        const d = desks.get(Number(g.dataset.id));
        const p0 = plan.toPct(e), orig = { x: d.x, y: d.y };
        const start = { x: e.clientX, y: e.clientY };
        let moved = false;
        svg.setPointerCapture(e.pointerId);
        const onMove = (ev) => {
            if (!moved && Math.hypot(ev.clientX - start.x, ev.clientY - start.y) < 4) return;
            moved = true;
            const p = plan.toPct(ev);
            d.x = Math.min(100, Math.max(0, orig.x + p.x - p0.x));
            d.y = Math.min(100, Math.max(0, orig.y + p.y - p0.y));
            render(d);
        };
        const onUp = () => {
            svg.removeEventListener('pointermove', onMove);
            svg.removeEventListener('pointerup', onUp);
            if (!moved) return select(d.id);
            send(`${root.dataset.baseUrl}/${d.id}/posicion`, 'PATCH', { x: +d.x.toFixed(3), y: +d.y.toFixed(3) })
                .then((upd) => { desks.set(upd.id, upd); render(upd); })
                .catch(() => { Object.assign(d, orig); render(d); alert(t('No se ha podido guardar la posición.')); });
        };
        svg.addEventListener('pointermove', onMove);
        svg.addEventListener('pointerup', onUp);
    });
    plan.onPick = (id) => { if (mode === 'move') return; select(id); };
    // Teclado: Intro sobre un puesto lo selecciona
    svg.addEventListener('keydown', (e) => {
        const g = e.target.closest?.('[data-id]');
        if (g && e.key === 'Enter') select(Number(g.dataset.id));
    });

    svg.addEventListener('click', (e) => {
        if (mode !== 'add' || e.target.closest('[data-id]')) return;
        const p = plan.toPct(e);
        send(root.dataset.storeUrl, 'POST', { x: +p.x.toFixed(3), y: +p.y.toFixed(3) })
            .then((d) => { desks.set(d.id, d); render(d); select(d.id); setMode('move'); })
            .catch(() => alert(t('No se ha podido crear el puesto.')));
    });

    // Zoom (100 %–400 %)
    const zooms = [1, 1.5, 2, 3, 4];
    let z = window.innerWidth < 640 ? 2 : 0;
    const applyZoom = () => {
        svg.style.width = zooms[z] * 100 + '%';
        document.querySelector('[data-zoom-label]').textContent = zooms[z] * 100 + '%';
    };
    document.querySelectorAll('[data-zoom]').forEach((b) => b.addEventListener('click', () => {
        z = Math.max(0, Math.min(zooms.length - 1, z + Number(b.dataset.zoom)));
        applyZoom();
    }));
    applyZoom();

    setMode('move');
    if (root.dataset.selected && desks.has(Number(root.dataset.selected))) select(Number(root.dataset.selected));
}
