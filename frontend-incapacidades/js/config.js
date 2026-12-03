// ── Configuración de las URLs de los microservicios ──
export const API = {
  auth: 'http://localhost:8001',
  empleados: 'http://localhost:8002',
  incapacidades: 'http://localhost:8003',
  seguimiento: 'http://localhost:8004',
};

// ── Nombres legibles de cada servicio (para mensajes de error) ──
export const SERVICE_NAMES = {
  auth: 'ms-auth',
  empleados: 'ms-empleados',
  incapacidades: 'ms-incapacidades',
  seguimiento: 'ms-seguimiento',
};

// ── Clave usada para guardar la sesión en el navegador ──
export const SESSION_KEY = 'cs_incapacidades_sesion';
