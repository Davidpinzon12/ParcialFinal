// ── Catálogos compartidos del frontend ──

export const ESTADOS_INCAPACIDAD = {
  registrada: 'Registrada',
  en_revision: 'En revisión',
  aprobada: 'Aprobada',
  rechazada: 'Rechazada',
  finalizada: 'Finalizada',
};

export const TIPOS_INCAPACIDAD = {
  enfermedad_general: 'Enfermedad general',
  accidente_laboral: 'Accidente laboral',
  licencia_medica: 'Licencia médica',
  incapacidad_temporal: 'Incapacidad temporal',
};

export const ESTADOS_EMPLEADO = {
  activo: 'Activo',
  inactivo: 'Inactivo',
};

// ── Ruta "normal" de estados (para el indicador de progreso) ──
export const RUTA_ESTADOS = ['registrada', 'en_revision', 'aprobada', 'finalizada'];

// ── Convierte un objeto {valor: etiqueta} en opciones para <select> ──
export const toOptions = (catalogo) => Object.entries(catalogo).map(([value, label]) => ({ value, label }));
