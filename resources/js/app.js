// Confirmación de acciones sensibles sin JavaScript en línea (la CSP lo bloquea).
document.addEventListener("submit", (e) => {
    const msg = e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
});

// Perfiles filtrados por el departamento elegido (formulario de usuario).
function filterDependent(select) {
    const parent = document.getElementById(select.dataset.dependsOn);
    if (!parent) return;
    const dep = parent.value;
    let visible = 0;
    for (const opt of select.options) {
        if (!opt.dataset.department) continue;          // "Sin perfil" siempre visible
        const show = dep !== "" && opt.dataset.department === dep;
        opt.hidden = !show;
        opt.disabled = !show;
        if (show) visible++;
        if (!show && opt.selected) select.value = "";
    }
    select.disabled = dep === "";
    const hint = select.parentElement.querySelector("[data-empty-hint]");
    if (hint) hint.hidden = dep === "" || visible > 0;
}
document.querySelectorAll("select[data-depends-on]").forEach((sel) => {
    filterDependent(sel);
    document.getElementById(sel.dataset.dependsOn)?.addEventListener("change", () => filterDependent(sel));
});

// Contador de puestos marcados en el formulario de perfil.
document.querySelectorAll("[data-desk-grid]").forEach((grid) => {
    const out = document.querySelector("[data-desk-count]");
    grid.addEventListener("change", () => { out.textContent = grid.querySelectorAll("input:checked").length; });
});

// Editor del plano (solo se carga en la página que lo tiene).
const planEditor = document.getElementById("plan-editor");
if (planEditor) import("./plan-editor.js").then((m) => m.initPlanEditor(planEditor));

// Pantalla de reserva
if (document.getElementById("booking-plan") || document.querySelector("[data-countdown], [data-day-strip]")) import("./booking.js").then((m) => m.initBooking());

// Escáner QR integrado
const scanBox = document.querySelector("[data-scanner]");
if (scanBox) import("./scanner.js").then((m) => m.initScanner(scanBox));

// App instalable (PWA)
if ("serviceWorker" in navigator && window.isSecureContext) navigator.serviceWorker.register("/sw.js").catch(() => {});
