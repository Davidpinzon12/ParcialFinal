import { toast } from './ui.js';

const THEME_KEY = 'cs_tema';

// ── Aplicar y alternar tema ──
export function applyTheme(theme) {
  if (theme === 'light') document.documentElement.removeAttribute('data-theme');
  else document.documentElement.setAttribute('data-theme', theme);
  localStorage.setItem(THEME_KEY, theme);
}

export function initTheme(button) {
  applyTheme(localStorage.getItem(THEME_KEY) ?? 'light');
  button?.addEventListener('click', () => {
    const actual = localStorage.getItem(THEME_KEY) ?? 'light';
    applyTheme(actual === 'light' ? 'dark' : 'light');
  });
}

// ── Código Konami ──
// Se guarda la secuencia de teclas presionadas y se compara con la esperada.
const KONAMI = ['ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'b', 'a'];

export function initKonami() {
  let progreso = 0;
  document.addEventListener('keydown', (e) => {
    const tecla = e.key.length === 1 ? e.key.toLowerCase() : e.key;
    progreso = tecla === KONAMI[progreso] ? progreso + 1 : (tecla === KONAMI[0] ? 1 : 0);
    if (progreso < KONAMI.length) return;
    progreso = 0;
    const actual = localStorage.getItem(THEME_KEY) ?? 'light';
    if (actual === 'arcade') {
      applyTheme(localStorage.getItem(`${THEME_KEY}_previo`) ?? 'light');
      toast('info', 'Se restauró el tema habitual.', 'Modo arcade desactivado');
    } else {
      localStorage.setItem(`${THEME_KEY}_previo`, actual);
      applyTheme('arcade');
      toast('success', '+1 vida extra. Repita el código para salir.', 'Modo arcade activado');
    }
  });
}
