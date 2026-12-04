// Traducciones de los textos de JavaScript · Translations for JavaScript strings.
// El servidor deja en la página un <script type="application/json" id="i18n"> con el diccionario del idioma activo.
let dict = null;
const load = () => {
    if (dict) return dict;
    try { dict = JSON.parse(document.getElementById('i18n')?.textContent || '{}'); } catch { dict = {}; }
    return dict;
};

/** t('Texto en español con :x', { x: 1 }) → texto traducido · translated text */
export function t(s, repl = {}) {
    let out = load()[s] || s;
    for (const [k, v] of Object.entries(repl)) out = out.replaceAll(':' + k, String(v));
    return out;
}

export const locale = () => document.documentElement.lang || 'es';
