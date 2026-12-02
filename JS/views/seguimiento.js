import { api } from '../core/api.js';
import { getUser } from '../core/session.js';
import { esc, fecha, hoy, badge, hpBar, loader, emptyState, toast, toastError, withLoading } from '../core/ui.js';
import { renderFields, readForm, validateFields, showErrors, clearErrors } from '../core/forms.js';
import { navigate } from '../core/router.js';
import { ESTADOS_INCAPACIDAD, TIPOS_INCAPACIDAD, RUTA_ESTADOS, toOptions } from '../core/catalogos.js';

let empleados = [];
let incapacidades = [];

// ── Renderizado del módulo ──
export async function renderSeguimiento(view, params) {
  view.innerHTML = loader('Cargando seguimiento');

  // Se cargan en paralelo los datos de apoyo de los otros microservicios.
  const [rEmp, rInc] = await Promise.allSettled([api.get('empleados', '/empleados'), api.get('incapacidades', '/incapacidades')]);
  empleados = rEmp.status === 'fulfilled' ? rEmp.value.data : [];
  incapacidades = rInc.status === 'fulfilled' ? rInc.value.data : [];

  const seleccion = Number(params.incapacidad) || '';
  view.innerHTML = `
    <section class="card">
      <form class="toolbar" id="selector">
        <div class="field" style="width:min(100%,460px)"><label for="sInc">Incapacidad</label>
          <select class="select" id="sInc" name="incapacidad">
            <option value="">Todas · ver seguimientos recientes</option>
            ${incapacidades.map((i) => `<option value="${i.id}" ${i.id === seleccion ? 'selected' : ''}>#${String(i.id).padStart(3, '0')} · ${esc(nombreEmpleado(i.empleado_id))} · ${esc(TIPOS_INCAPACIDAD[i.tipo])} · ${fecha(i.fecha_inicio)}</option>`).join('')}
          </select></div>
        ${seleccion ? '' : `<div class="field"><label for="sEstado">Estado</label><select class="select" id="sEstado" name="estado"><option value="">Todos</option>${toOptions(ESTADOS_INCAPACIDAD).map((o) => `<option value="${o.value}">${o.label}</option>`).join('')}</select></div>`}
        ${rInc.status === 'rejected' ? `<div class="alert alert--warn">${esc(rInc.reason.message)}</div>` : ''}
      </form>
    </section>
    <div id="contenido"></div>`;

  // ── Cambio de incapacidad seleccionada ──
  // Se actualiza el hash para que la selección quede en la URL (se puede recargar
  // o compartir el enlace y se abre la misma incapacidad).
  view.querySelector('#sInc').addEventListener('change', (e) => {
    navigate('seguimiento', e.target.value ? { incapacidad: e.target.value } : {});
  });
  view.querySelector('#sEstado')?.addEventListener('change', () => listarTodos(view));

  if (seleccion) await mostrarHistorial(view, seleccion);
  else await listarTodos(view);
}

const nombreEmpleado = (id) => empleados.find((e) => e.id === id)?.nombre_completo ?? `Empleado #${id}`;

// ── Vista general: todos los seguimientos (GET /seguimientos) ──
async function listarTodos(view) {
  const cont = view.querySelector('#contenido');
  cont.innerHTML = loader('Consultando');
  try {
    const { data } = await api.get('seguimiento', '/seguimientos', { estado: view.querySelector('#sEstado')?.value });
    if (!data.length) {
      cont.innerHTML = `<section class="card">${emptyState('No hay seguimientos registrados')}</section>`;
      return;
    }
    const incPorId = Object.fromEntries(incapacidades.map((i) => [i.id, i]));
    cont.innerHTML = `
      <section class="card">
        <header class="card__head"><div><h2 class="card__title">Seguimientos recientes</h2><p class="card__sub">Seleccione una incapacidad para ver su historial completo y registrar novedades.</p></div></header>
        <div class="table-wrap"><table class="table">
          <thead><tr><th>Fecha</th><th>Incapacidad</th><th>Comentario</th><th>Estado</th><th>Responsable</th><th></th></tr></thead>
          <tbody>${data.map((s) => `
            <tr>
              <td class="mono">${fecha(s.fecha)}</td>
              <td><div class="cell-main">#${String(s.incapacidad_id).padStart(3, '0')}</div><div class="cell-sub">${esc(incPorId[s.incapacidad_id] ? nombreEmpleado(incPorId[s.incapacidad_id].empleado_id) : '')}</div></td>
              <td>${esc(s.comentario)}</td>
              <td>${badge(s.estado)}</td>
              <td class="mono">@${esc(s.usuario_responsable)}</td>
              <td><div class="actions"><button class="btn btn--sm" data-id="${s.incapacidad_id}">Abrir</button></div></td>
            </tr>`).join('')}</tbody>
        </table></div>
        <div class="table-foot"><span>${data.length} registro(s)</span><span class="count">LOG ${String(data.length).padStart(3, '0')}</span></div>
      </section>`;
    cont.querySelector('tbody').addEventListener('click', (e) => {
      const btn = e.target.closest('button[data-id]');
      if (btn) navigate('seguimiento', { incapacidad: btn.dataset.id });
    });
  } catch (error) {
    cont.innerHTML = `<section class="card">${emptyState('No fue posible cargar los seguimientos', error.message)}</section>`;
  }
}

// ── Historial de una incapacidad (GET /seguimientos/incapacidad/{id}) ──
async function mostrarHistorial(view, id) {
  const cont = view.querySelector('#contenido');
  cont.innerHTML = loader('Cargando historial');
  let data;
  try {
    ({ data } = await api.get('seguimiento', `/seguimientos/incapacidad/${id}`));
  } catch (error) {
    cont.innerHTML = `<section class="card">${emptyState('No fue posible cargar el historial', error.message)}</section>`;
    return;
  }

  const inc = data.incapacidad;
  const cerrada = inc.estado === 'finalizada';
  const usuario = getUser();

  cont.innerHTML = `
    <div class="grid-aside">
      <div class="stack" style="gap:20px">
        <!-- Datos de la incapacidad y ruta de estados -->
        <article class="card">
          <header class="card__head">
            <div><h2 class="card__title">Incapacidad #${String(inc.id).padStart(3, '0')}</h2><p class="card__sub">${esc(nombreEmpleado(inc.empleado_id))}</p></div>
            ${badge(inc.estado)}
          </header>
          <div class="card__body stack" style="gap:20px">
            ${rutaEstados(inc.estado)}
            <dl class="details">
              <div><dt>Tipo</dt><dd>${esc(TIPOS_INCAPACIDAD[inc.tipo] ?? inc.tipo)}</dd></div>
              <div><dt>Entidad médica</dt><dd>${esc(inc.entidad_medica)}</dd></div>
              <div><dt>Periodo</dt><dd class="mono">${fecha(inc.fecha_inicio)} – ${fecha(inc.fecha_fin)}</dd></div>
              <div><dt>Días</dt><dd>${hpBar(inc.fecha_inicio, inc.fecha_fin, inc.dias_incapacidad, { large: true })}</dd></div>
              <div class="col-2"><dt>Diagnóstico general</dt><dd>${esc(inc.diagnostico_general)}</dd></div>
              <div class="col-2"><dt>Observaciones</dt><dd>${esc(inc.observaciones || 'Sin observaciones')}</dd></div>
            </dl>
          </div>
        </article>

        <!-- Línea de tiempo -->
        <article class="card">
          <header class="card__head">
            <div><h2 class="card__title">Historial de seguimiento</h2>
            <p class="card__sub">${data.resumen.total_registros} registro(s) · ${data.resumen.cambios_estado} cambio(s) de estado</p></div>
          </header>
          <div class="card__body">${linea(data.historial)}</div>
        </article>
      </div>

      <div class="stack" style="gap:20px">
        <!-- Formulario de registro de seguimiento -->
        <article class="card">
          <header class="card__head"><div><h2 class="card__title">Registrar seguimiento</h2><p class="card__sub">Se guarda con su usuario como responsable</p></div></header>
          <form class="card__body stack" id="formSeg" novalidate style="gap:14px">
            ${cerrada ? '<div class="alert alert--info">Incapacidad finalizada: solo se admiten notas de cierre.</div>' : ''}
            ${renderFields(camposSeguimiento(inc.estado, usuario))}
            <button class="btn btn--primary btn--block" type="submit">Registrar seguimiento <span class="btn__cursor">▶</span></button>
          </form>
        </article>

        <!-- Cambio rápido de estado (PATCH) -->
        ${cerrada ? '' : `
        <article class="card">
          <header class="card__head"><div><h2 class="card__title">Cambio rápido de estado</h2><p class="card__sub">Registra el seguimiento automáticamente</p></div></header>
          <div class="card__body row" id="rapido">
            ${siguientesEstados(inc.estado).map((e) => `<button class="btn btn--sm" type="button" data-estado="${e}">${esc(ESTADOS_INCAPACIDAD[e])}</button>`).join('')}
          </div>
        </article>`}
      </div>
    </div>`;

  // ── Envío del formulario (POST /seguimientos) ──
  const form = cont.querySelector('#formSeg');
  const campos = camposSeguimiento(inc.estado, usuario);
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const datos = readForm(form, campos);
    const errores = validateFields(campos, datos);
    if (Object.keys(errores).length) {
      showErrors(form, errores);
      return;
    }
    clearErrors(form);
    try {
      const r = await withLoading(form.querySelector('[type="submit"]'), () =>
        api.post('seguimiento', '/seguimientos', { ...datos, incapacidad_id: inc.id }));
      toast('success', r.message, r.data.estado_actualizado ? 'Estado actualizado' : 'Seguimiento guardado');
      mostrarHistorial(view, id);
    } catch (error) {
      showErrors(form, error.errors ?? {});
      toastError(error);
    }
  });

  // ── Cambio rápido (PATCH /seguimientos/incapacidad/{id}/estado) ──
  cont.querySelector('#rapido')?.addEventListener('click', async (e) => {
    const btn = e.target.closest('button[data-estado]');
    if (!btn) return;
    try {
      const r = await withLoading(btn, () => api.patch('seguimiento', `/seguimientos/incapacidad/${inc.id}/estado`, { estado: btn.dataset.estado }));
      toast('success', r.message, 'Estado actualizado');
      mostrarHistorial(view, id);
    } catch (error) {
      toastError(error);
    }
  });
}

// ── Campos del formulario de seguimiento ──
// El estado por defecto es el actual; el responsable es el usuario en sesión
// (solo lectura). Si la incapacidad está finalizada solo se ofrece "Finalizada".
function camposSeguimiento(estadoActual, usuario) {
  const opciones = estadoActual === 'finalizada'
    ? { finalizada: ESTADOS_INCAPACIDAD.finalizada }
    : Object.fromEntries(Object.entries(ESTADOS_INCAPACIDAD).filter(([k]) => k !== 'finalizada' || ['aprobada'].includes(estadoActual)));
  return [
    { name: 'fecha', label: 'Fecha', type: 'date', required: true, value: hoy(), max: hoy(), maxMsg: 'La fecha no puede ser futura', full: true },
    { name: 'estado', label: 'Estado actualizado', type: 'select', required: true, value: estadoActual, options: toOptions(opciones), full: true },
    { name: 'comentario', label: 'Comentario', type: 'textarea', required: true, minLength: 5, full: true, placeholder: 'Describa la novedad, soporte recibido o decisión tomada' },
    { name: 'usuario_responsable', label: 'Usuario responsable', readonly: true, value: usuario ? `${usuario.nombre} (@${usuario.usuario})` : '', full: true },
  ];
}

// ── Estados a los que se puede pasar desde el actual ──
function siguientesEstados(actual) {
  const mapa = {
    registrada: ['en_revision', 'aprobada', 'rechazada'],
    en_revision: ['aprobada', 'rechazada', 'registrada'],
    aprobada: ['finalizada', 'en_revision'],
    rechazada: ['en_revision'],
  };
  return mapa[actual] ?? [];
}

// ── Indicador de progreso tipo "mapa de niveles" ──
function rutaEstados(estado) {
  const rechazada = estado === 'rechazada';
  const pasos = rechazada ? ['registrada', 'en_revision', 'rechazada'] : RUTA_ESTADOS;
  const posicion = pasos.indexOf(estado);
  return `<div class="route" aria-label="Progreso de la incapacidad">${pasos.map((p, i) => {
    const clase = i < posicion ? 'is-done' : i === posicion ? `is-current ${rechazada ? 'is-bad' : ''}` : '';
    return `<div class="route__step ${clase}"><span class="route__node"></span><span>${esc(ESTADOS_INCAPACIDAD[p])}</span></div>`;
  }).join('')}</div>`;
}

// ── Línea de tiempo del historial ──
function linea(historial) {
  if (!historial.length) return emptyState('Sin registros de seguimiento', 'Registre el primer seguimiento con el formulario.');
  return `<ol class="timeline">${historial.map((h) => `
    <li class="timeline__item">
      <span class="timeline__node" style="--c: var(--st-${esc(h.estado)})"><i></i></span>
      <div>
        <div class="timeline__head">${badge(h.estado)}<span class="timeline__date">${fecha(h.fecha)}</span><span class="timeline__who">· @${esc(h.usuario_responsable)}</span></div>
        <p class="timeline__text">${esc(h.comentario)}</p>
        ${h.cambio_estado && h.estado_anterior ? `<p class="timeline__change">Cambio de estado: ${esc(ESTADOS_INCAPACIDAD[h.estado_anterior])} → ${esc(ESTADOS_INCAPACIDAD[h.estado])}</p>` : ''}
      </div>
    </li>`).join('')}</ol>`;
}
