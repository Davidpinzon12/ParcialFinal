// ── Módulo: Panel general (dashboard) ──
import { api } from '../core/api.js';
import { getUser } from '../core/session.js';
import { esc, fecha, hoy, badge, hpBar, loader, emptyState } from '../core/ui.js';
import { pixelIcon } from '../core/pixel.js';
import { ESTADOS_INCAPACIDAD, TIPOS_INCAPACIDAD } from '../core/catalogos.js';

export async function renderInicio(view) {
  view.innerHTML = loader('Cargando panel');

  // ── Consultas en paralelo ──
  const [rEmp, rInc, rSeg] = await Promise.allSettled([
    api.get('empleados', '/empleados'),
    api.get('incapacidades', '/incapacidades'),
    api.get('seguimiento', '/seguimientos'),
  ]);
  const empleados = rEmp.status === 'fulfilled' ? rEmp.value.data : null;
  const incapacidades = rInc.status === 'fulfilled' ? rInc.value.data : null;
  const seguimientos = rSeg.status === 'fulfilled' ? rSeg.value.data : null;
  const nombres = Object.fromEntries((empleados ?? []).map((e) => [e.id, e.nombre_completo]));

  // ── Cálculo de indicadores ──
  const hoyIso = hoy();
  const inc = incapacidades ?? [];
  const activos = (empleados ?? []).filter((e) => e.estado === 'activo').length;
  const vigentes = inc.filter((i) => i.fecha_inicio <= hoyIso && i.fecha_fin >= hoyIso && !['rechazada', 'finalizada'].includes(i.estado)).length;
  const pendientes = inc.filter((i) => ['registrada', 'en_revision'].includes(i.estado)).length;
  const dias = inc.filter((i) => ['aprobada', 'finalizada'].includes(i.estado)).reduce((s, i) => s + Number(i.dias_incapacidad), 0);
  const na = (v, total) => (v === null ? '—' : String(total).padStart(2, '0'));

  const usuario = getUser();
  const fechaLarga = new Intl.DateTimeFormat('es-CO', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());

  // ── Plantilla del panel ──
  view.innerHTML = `
    <p class="muted">Hola, <strong style="color:var(--ink)">${esc(usuario?.nombre ?? '')}</strong> · ${esc(fechaLarga)}</p>

    <section class="kpis">
      ${kpi('empleados', 'Empleados activos', na(empleados, activos), empleados ? `de ${empleados.length} registrados` : 'ms-empleados sin conexión')}
      ${kpi('incapacidades', 'Incapacidades vigentes', na(incapacidades, vigentes), incapacidades ? 'en curso a la fecha de hoy' : 'ms-incapacidades sin conexión')}
      ${kpi('seguimiento', 'Pendientes de revisión', na(incapacidades, pendientes), 'registradas o en revisión')}
      ${kpi('calendario', 'Días aprobados', na(incapacidades, dias), 'aprobadas y finalizadas')}
    </section>

    <section class="grid-2">
      <article class="card">
        <header class="card__head"><div><h2 class="card__title">Incapacidades por estado</h2><p class="card__sub">Total: ${inc.length}</p></div></header>
        <div class="card__body">${incapacidades ? distribucion(inc, 'estado', ESTADOS_INCAPACIDAD, true) : emptyState('Sin datos', 'No fue posible consultar ms-incapacidades')}</div>
      </article>
      <article class="card">
        <header class="card__head"><div><h2 class="card__title">Incapacidades por tipo</h2><p class="card__sub">Clasificación médica</p></div></header>
        <div class="card__body">${incapacidades ? distribucion(inc, 'tipo', TIPOS_INCAPACIDAD, false) : emptyState('Sin datos')}</div>
      </article>
    </section>

    <section class="grid-2">
      <article class="card">
        <header class="card__head"><div><h2 class="card__title">Actividad reciente</h2><p class="card__sub">Últimos seguimientos registrados</p></div>
          <a class="btn btn--sm" href="#/seguimiento">Ver todo</a></header>
        <div class="card__body card__body--flush">${actividad(seguimientos)}</div>
      </article>
      <article class="card">
        <header class="card__head"><div><h2 class="card__title">Últimas incapacidades</h2><p class="card__sub">Ordenadas por fecha de inicio</p></div>
          <a class="btn btn--sm" href="#/incapacidades">Gestionar</a></header>
        <div class="card__body card__body--flush">${recientes(incapacidades, nombres)}</div>
      </article>
    </section>`;
}

// ── Tarjeta de indicador ──
const kpi = (icon, label, value, foot) => `
  <article class="card kpi">
    <span class="kpi__label">${pixelIcon(icon, 14)} ${esc(label)}</span>
    <span class="kpi__value">${esc(value)}</span>
    <span class="kpi__foot">${esc(foot)}</span>
  </article>`;

// ── Barras de distribución ──
function distribucion(lista, campo, catalogo, coloreado) {
  const max = Math.max(1, ...Object.keys(catalogo).map((k) => lista.filter((i) => i[campo] === k).length));
  return `<div class="dist">${Object.entries(catalogo).map(([valor, etiqueta]) => {
    const n = lista.filter((i) => i[campo] === valor).length;
    const color = coloreado ? `--c: var(--st-${valor})` : '--c: var(--accent)';
    return `<div class="dist__row"><span>${esc(etiqueta)}</span>
      <span class="dist__track"><span class="dist__fill" style="width:${(n / max) * 100}%;${color}"></span></span>
      <span class="dist__num">${n}</span></div>`;
  }).join('')}</div>`;
}

// ── Lista de actividad reciente ──
function actividad(seguimientos) {
  if (seguimientos === null) return emptyState('Sin conexión', 'No fue posible consultar ms-seguimiento');
  if (!seguimientos.length) return emptyState('Aún no hay seguimientos');
  return `<ul class="list">${seguimientos.slice(0, 5).map((s) => `
    <li>
      <div class="stack" style="flex:1;min-width:0">
        <div class="row">${badge(s.estado)}<span class="cell-sub mono">${fecha(s.fecha)}</span></div>
        <span>${esc(s.comentario)}</span>
        <span class="cell-sub">Incapacidad #${s.incapacidad_id} · @${esc(s.usuario_responsable)}</span>
      </div>
      <a class="btn btn--sm btn--ghost" href="#/seguimiento?incapacidad=${s.incapacidad_id}">Abrir</a>
    </li>`).join('')}</ul>`;
}

// ── Lista de incapacidades recientes ──
function recientes(incapacidades, nombres) {
  if (incapacidades === null) return emptyState('Sin conexión', 'No fue posible consultar ms-incapacidades');
  if (!incapacidades.length) return emptyState('Aún no hay incapacidades registradas');
  return `<ul class="list">${incapacidades.slice(0, 5).map((i) => `
    <li>
      <div class="stack" style="flex:1;min-width:0">
        <span class="cell-main">${esc(nombres[i.empleado_id] ?? `Empleado #${i.empleado_id}`)}</span>
        <span class="cell-sub">${esc(TIPOS_INCAPACIDAD[i.tipo] ?? i.tipo)} · ${fecha(i.fecha_inicio)} – ${fecha(i.fecha_fin)}</span>
      </div>
      <div class="stack" style="align-items:flex-end">${badge(i.estado)}${hpBar(i.fecha_inicio, i.fecha_fin, i.dias_incapacidad)}</div>
    </li>`).join('')}</ul>`;
}
