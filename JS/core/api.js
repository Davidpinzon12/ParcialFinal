import { API, SERVICE_NAMES } from '../config.js';
import { getToken, clearSession } from './session.js';

// ── Error personalizado con código HTTP y errores por campo ──
export class ApiError extends Error {
  constructor(message, status = 0, errors = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
  }
}

// ── Petición genérica ──
export async function request(service, path, { method = 'GET', body, query, auth = true } = {}) {
  const url = new URL(API[service] + path);

  // Solo se agregan a la URL los filtros que tienen valor.
  Object.entries(query ?? {}).forEach(([key, value]) => {
    if (value !== undefined && value !== null && String(value).trim() !== '') {
      url.searchParams.set(key, value);
    }
  });

  const headers = { Accept: 'application/json' };
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  if (auth && getToken()) headers.Authorization = `Bearer ${getToken()}`;

  // ── Envío de la petición ──
  let response;
  try {
    response = await fetch(url, { method, headers, body: body !== undefined ? JSON.stringify(body) : undefined });
  } catch {
    // fetch solo falla aquí cuando no hay conexión con el servidor.
    throw new ApiError(`No se pudo conectar con ${SERVICE_NAMES[service]}. Verifique que el microservicio esté en ejecución.`, 0);
  }

  const payload = await response.json().catch(() => ({}));

  // ── Sesión vencida o inválida: se cierra la sesión local ──
  if (response.status === 401 && auth) {
    clearSession();
    window.location.replace('index.html?sesion=expirada');
    throw new ApiError(payload.message ?? 'Sesión expirada', 401);
  }

  if (!response.ok || payload.success === false) {
    throw new ApiError(payload.message ?? `Error ${response.status}`, response.status, payload.errors ?? {});
  }

  return payload;
}

// ── Atajos por método HTTP ──
export const api = {
  get: (service, path, query) => request(service, path, { query }),
  post: (service, path, body) => request(service, path, { method: 'POST', body }),
  put: (service, path, body) => request(service, path, { method: 'PUT', body }),
  patch: (service, path, body) => request(service, path, { method: 'PATCH', body }),
};

// ── Verificación de estado de un microservicio ──
// Consulta la ruta pública "/" de cada servicio para pintar los indicadores
// verde/rojo de la barra superior.
export async function ping(service) {
  try {
    const res = await fetch(API[service] + '/', { headers: { Accept: 'application/json' } });
    return res.ok;
  } catch {
    return false;
  }
}
