// Plano en SVG compartido por la pantalla de reserva y el editor de administración.
// Cada puesto es un rectángulo: el relleno indica el estado y una franja, el perfil (puestos fijos).
// En el móvil se puede girar 90° para que los puestos se vean más grandes.
const NS = 'http://www.w3.org/2000/svg';

export function el(tag, attrs = {}) {
    const e = document.createElementNS(NS, tag);
    for (const k in attrs) if (attrs[k] !== null && attrs[k] !== undefined) e.setAttribute(k, attrs[k]);
    return e;
}

export class PlanSvg {
    /**
     * @param {SVGSVGElement} svg
     * @param {(d:object)=>{fill:string,stroke:string,text:string,dash?:boolean,width?:number}} look
     */
    constructor(svg, look) {
        this.svg = svg;
        this.look = look;
        this.W = +svg.dataset.w;
        this.H = +svg.dataset.h;
        this.rot = svg.querySelector('[data-rot]');
        this.layer = svg.querySelector('[data-desks]');
        this.rotated = false;
        this.onPick = null;
    }

    /** Rectángulo del puesto en unidades del plano (x, y = esquina superior izquierda). */
    box(d) {
        const w = (d.w / 100) * this.W, h = (d.h / 100) * this.H;
        return { x: (d.x / 100) * this.W - w / 2, y: (d.y / 100) * this.H - h / 2, w, h };
    }

    draw(desks) {
        const keep = new Set(desks.map((d) => String(d.id)));
        this.layer.querySelectorAll('[data-id]').forEach((g) => keep.has(g.dataset.id) || g.remove());
        desks.forEach((d) => this.drawOne(d));
    }

    drawOne(d) {
        let g = this.layer.querySelector(`[data-id="${d.id}"]`);
        if (!g) {
            g = el('g', { 'data-id': d.id, class: 'desk', tabindex: 0, role: 'button' });
            g.addEventListener('click', (e) => this.onPick?.(d.id, e));
            g.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); this.onPick?.(d.id, e); } });
            this.layer.appendChild(g);
        }
        g.replaceChildren();
        const b = this.box(d), lk = this.look(d), r = Math.min(b.w, b.h) * 0.12;
        g.appendChild(el('rect', { class: 'desk-base', x: b.x + 0.75, y: b.y + 0.75, width: b.w - 1.5, height: b.h - 1.5, rx: r,
            fill: lk.fill, stroke: lk.stroke, 'stroke-width': lk.width ?? 1.5, 'stroke-dasharray': lk.dash ? '4 3' : null }));
        // Franja del perfil: arriba en pantalla (con el plano girado, arriba es el lado izquierdo del rectángulo)
        let tx = b.x + b.w / 2, ty = b.y + b.h / 2;
        if (d.color) {
            const s = Math.max(4, Math.min(b.w, b.h) * 0.2);
            if (this.rotated) {
                g.appendChild(el('rect', { x: b.x + 2, y: b.y + 2, width: s, height: b.h - 4, rx: 1.5, fill: d.color }));
                tx += s / 2;
            } else {
                g.appendChild(el('rect', { x: b.x + 2, y: b.y + 2, width: b.w - 4, height: s, rx: 1.5, fill: d.color }));
                ty += s / 2;
            }
        }
        const fs = Math.min(b.w, b.h) * (d.code.length > 2 ? 0.36 : 0.42);
        const t = el('text', { class: 'desk-code', x: tx, y: ty, 'text-anchor': 'middle', 'dominant-baseline': 'central', fill: lk.text,
            'font-size': fs, transform: this.rotated ? `rotate(-90 ${tx} ${ty})` : null });
        t.textContent = d.code;
        g.appendChild(t);
        if (lk.label) g.setAttribute('aria-label', lk.label);
        return g;
    }

    /** Gira 90° (o vuelve). Los códigos de puesto y los rótulos de filas y columnas se mantienen derechos. */
    setRotated(on, desks) {
        this.rotated = on;
        const { W, H } = this;
        if (on) this.rot.setAttribute('transform', `translate(${H},0) rotate(90)`);
        else this.rot.removeAttribute('transform');
        this.svg.querySelectorAll('[data-bg] text').forEach((t) => {
            if (t.closest('.pf-badge-g')) return;
            if (on) t.setAttribute('transform', `rotate(-90 ${t.getAttribute('x')} ${t.getAttribute('y')})`);
            else t.removeAttribute('transform');
        });
        // Los rótulos de puertas (Entrada / Emergencia) giran con el plano y quedan pegados a su pared:
        // así no ensanchan el encuadre y los puestos se ven más grandes en el móvil.
        if (desks) this.draw(desks);
        this.svg.setAttribute('viewBox', on ? `0 0 ${H} ${W}` : `0 0 ${W} ${H}`);
        this.svg.classList.toggle('is-rotated', on);
    }

    /** Punto del puntero en % del plano (deshace el giro). */
    toPct(e) {
        const p = this.svg.createSVGPoint();
        p.x = e.clientX; p.y = e.clientY;
        const q = p.matrixTransform(this.rot.getScreenCTM().inverse());
        return { x: Math.min(100, Math.max(0, (q.x / this.W) * 100)), y: Math.min(100, Math.max(0, (q.y / this.H) * 100)) };
    }
}
