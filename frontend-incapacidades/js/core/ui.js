// ── Componentes visuales reutilizables ──
import { pixelIcon } from './pixel.js';
import { ESTADOS_INCAPACIDAD, ESTADOS_EMPLEADO } from './catalogos.js';

// ── Escapar HTML (seguridad contra XSS) ──
export function esc(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

// ── Fechas ──
export const hoy = () => {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
export function fecha(iso) {
  if (!iso) return '—';
  const [y, m, d] = String(iso).slice(0, 10).split('-');
  return `${d} ${MESES[Number(m) - 1] ?? m} ${y}`;
}

export function diasEntre(inicio, fin) {
  const a = Date.parse(`${inicio}T00:00:00Z`);
  const b = Date.parse(`${fin}T00:00:00Z`);
  if (Number.isNaN(a) || Number.isNaN(b) || b < a) return 0;
  return Math.round((b - a) / 86400000) + 1;
}

// ── Mensajes emergentes (toasts) de éxito, error, aviso e información ──
const TOAST_ICONS = { success: 'ok', error: 'error', warn: 'warn', info: 'info' };
const TOAST_TITLES = { success: 'Listo', error: 'No se pudo completar', warn: 'Atención', info: 'Información' };

export function toast(type, message, title = TOAST_TITLES[type]) {
  const root = document.getElementById('toasts');
  if (!root) return;
  const el = document.createElement('div');
  el.className = `toast toast--${type}`;
  el.setAttribute('role', type === 'error' ? 'alert' : 'status');
  el.innerHTML = `
    <span class="toast__icon">${pixelIcon(TOAST_ICONS[type], 14)}</span>
    <div><p class="toast__title">${esc(title)}</p><p class="toast__msg">${esc(message)}</p></div>
    <button class="toast__close" type="button" aria-label="Cerrar">×</button>`;
  const close = () => {
    el.classList.add('is-leaving');
    setTimeout(() => el.remove(), 200);
  };
  el.querySelector('.toast__close').addEventListener('click', close);
  root.appendChild(el);
  setTimeout(close, type === 'error' ? 7000 : 4500);
}

export const toastError = (error) => toast('error', error?.message ?? 'Ocurrió un error inesperado');

// ── Indicador de carga ──
export const loader = (texto = 'Cargando') =>
  `<div class="loader"><span class="loader__blocks"><i></i><i></i><i></i></span><span class="pixel">${esc(texto)}…</span></div>`;

// ── Estado vacío (sin resultados) ──
export const emptyState = (titulo, detalle = '') => `
  <div class="empty">
    ${pixelIcon('slime', 44)}
    <strong>${esc(titulo)}</strong>
    ${detalle ? `<span>${esc(detalle)}</span>` : ''}
  </div>`;

// ── Insignias de estado ──
export const badge = (estado) =>
  `<span class="badge badge--${esc(estado)}">${esc(ESTADOS_INCAPACIDAD[estado] ?? ESTADOS_EMPLEADO[estado] ?? estado)}</span>`;

// ── Barra de días tipo "HP" ──
export function hpBar(inicio, fin, dias, { large = false } = {}) {
  const total = Number(dias) || diasEntre(inicio, fin);
  const transcurridos = Math.min(total, Math.max(0, diasEntre(inicio, hoy() < fin ? hoy() : fin)));
  const segmentos = 10;
  const llenos = total ? Math.round((transcurridos / total) * segmentos) : 0;
  const segs = Array.from({ length: segmentos }, (_, i) => `<i class="hp__seg ${i < llenos ? 'is-on' : ''}"></i>`).join('');
  return `<span class="hp ${large ? 'hp--lg' : ''}" title="${transcurridos} de ${total} día(s) transcurridos">
      <span class="hp__bar">${segs}</span><span class="hp__label">${total}d</span>
    </span>`;
}

// ── Ventana modal ──
export function openModal({ title, body, footer = '', size = '', onClose }) {
  const root = document.getElementById('modalRoot');
  const backdrop = document.createElement('div');
  backdrop.className = 'modal-backdrop';
  backdrop.innerHTML = `
    <div class="modal ${size ? `modal--${size}` : ''}" role="dialog" aria-modal="true" aria-label="${esc(title)}">
      <div class="modal__head">
        <h2 class="modal__title">${esc(title)}</h2>
        <button class="icon-btn" type="button" data-close aria-label="Cerrar">×</button>
      </div>
      <div class="modal__body">${body}</div>
      ${footer ? `<div class="modal__foot">${footer}</div>` : ''}
    </div>`;

  const close = () => {
    if (!backdrop.isConnected) return;
    document.removeEventListener('keydown', onKey);
    backdrop.remove();
    onClose?.();
  };
  const onKey = (e) => e.key === 'Escape' && close();
  document.addEventListener('keydown', onKey);
  backdrop.addEventListener('mousedown', (e) => e.target === backdrop && close());
  backdrop.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', close));

  root.appendChild(backdrop);
  backdrop.querySelector('input, select, textarea, button:not([data-close])')?.focus();
  return { el: backdrop, close };
}

// ── Confirmación (reemplazo elegante de window.confirm) ──
export function confirmDialog({ title, message, confirmText = 'Confirmar', danger = false }) {
  return new Promise((resolve) => {
    let answer = false;
    const modal = openModal({
      title,
      size: 'sm',
      body: `<p>${esc(message)}</p>`,
      footer: `<button class="btn" type="button" data-close>Cancelar</button>
               <button class="btn ${danger ? 'btn--danger' : 'btn--primary'}" type="button" data-ok>${esc(confirmText)}</button>`,
      onClose: () => resolve(answer),
    });
    modal.el.querySelector('[data-ok]').addEventListener('click', () => {
      answer = true;
      modal.close();
    });
  });
}

// ── Estado "cargando" de un botón ──
export async function withLoading(button, task) {
  const original = button.innerHTML;
  button.disabled = true;
  button.innerHTML = '<span class="loader__blocks"><i></i><i></i><i></i></span>';
  try {
    return await task();
  } finally {
    button.disabled = false;
    button.innerHTML = original;
  }
}

// ── Iniciales para el avatar ──
export const iniciales = (nombre = '') =>
  nombre.split(/\s+/).filter(Boolean).slice(0, 2).map((p) => p[0].toUpperCase()).join('') || '--';
