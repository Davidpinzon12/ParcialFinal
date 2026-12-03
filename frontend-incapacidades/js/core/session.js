// ── Manejo de la sesión en el navegador ──
import { SESSION_KEY } from '../config.js';

// ── Leer la sesión guardada ──
export function getSession() {
  try {
    return JSON.parse(localStorage.getItem(SESSION_KEY)) ?? null;
  } catch {
    return null;
  }
}

export const getToken = () => getSession()?.token ?? null;
export const getUser = () => getSession()?.usuario ?? null;

// ── Guardar y eliminar la sesión ──
export function saveSession(token, usuario) {
  localStorage.setItem(SESSION_KEY, JSON.stringify({ token, usuario, inicio: Date.now() }));
}

export function clearSession() {
  localStorage.removeItem(SESSION_KEY);
}

// ── Protección de páginas privadas ──
export function requireSession() {
  if (!getToken()) {
    window.location.replace('index.html');
    return false;
  }
  return true;
}

// ── Etiquetas legibles de los roles ──
export const ROLES = {
  administrador: 'Administrador',
  gestion_humana: 'Gestión humana',
  empleado: 'Empleado',
};
