import { api } from '../core/api.js';
import { esc, fecha, hoy, badge, hpBar, loader, emptyState, toast, toastError, confirmDialog, diasEntre } from '../core/ui.js';
import { formModal } from '../core/forms.js';
import { navigate } from '../core/router.js';
import { ESTADOS_INCAPACIDAD, TIPOS_INCAPACIDAD, toOptions } from '../core/catalogos.js';

let empleados = [];

// ── Renderizado del módulo ──
export async function renderIncapacidades(view) {
  view.innerHTML = `
    <section class="card">
      <form class="toolbar" id="filtros">
        <div class="field field--wide"><label for="fEmp">Empleado</label><select class="select" id="fEmp" name="empleado_id"><option value="">Todos</option></select></div>
        <div class="field"><label for="fFecha">Vigente en la fecha</label><input class="input" type="date" id="fFecha" name="fecha"></div>
        <div class="field"><label for="fEstado">Estado</label><select class="select" id="fEstado" name="estado"><option value="">Todos</option>${opciones(ESTADOS_INCAPACIDAD)}</select></div>
        <div class="field"><label for="fTipo">Tipo</label><select class="select" id="fTipo" name="tipo"><option value="">Todos</option>${opciones(TIPOS_INCAPACIDAD)}</select></div>
        <div class="toolbar__actions">
          <button class="btn" type="submit">Buscar</button>
          <button class="btn btn--ghost" type="reset">Limpiar</button>
          <button class="btn btn--primary" type="button" id="btnNueva">+ Registrar incapacidad</button>
        </div>
      </form>
      <div id="tabla">${loader('Cargando incapacidades')}</div>
    </section>`;

  const filtros = view.querySelector('#filtros');
  filtros.addEventListener('submit', (e) => { e.preventDefault(); cargar(view); });
  filtros.addEventListener('reset', () => setTimeout(() => cargar(view)));
  view.querySelector('#btnNueva').addEventListener('click', () => abrirRegistro(view));

  await cargarEmpleados(view);
  await cargar(view);
}

const opciones = (catalogo) => toOptions(catalogo).map((o) => `<option value="${o.value}">${esc(o.label)}</option>`).join('');
const nombreEmpleado = (id) => empleados.find((e) => e.id === id)?.nombre_completo ?? `Empleado #${id}`;

// ── Empleados desde ms-empleados (para filtros, formulario y nombres) ──
async function cargarEmpleados(view) {
  try {
    const { data } = await api.get('empleados', '/empleados');
    empleados = data;
    view.querySelector('#fEmp').insertAdjacentHTML('beforeend',
      data.map((e) => `<option value="${e.id}">${esc(e.nombre_completo)} · ${esc(e.documento)}</option>`).join(''));
  } catch (error) {
    toast('warn', `${error.message} Los nombres de los empleados no estarán disponibles.`, 'ms-empleados');
  }
}

// ── Consulta y tabla (GET /incapacidades?filtros) ──
async function cargar(view) {
  const tabla = view.querySelector('#tabla');
  const filtros = Object.fromEntries(new FormData(view.querySelector('#filtros')));
  tabla.innerHTML = loader('Consultando');

  try {
    const { data } = await api.get('incapacidades', '/incapacidades', filtros);
    if (!data.length) {
      tabla.innerHTML = emptyState('No hay incapacidades con esos criterios', 'Pruebe otros filtros o registre una nueva incapacidad.');
      return;
    }
    tabla.innerHTML = `
      <div class="table-wrap"><table class="table">
        <thead><tr><th>#</th><th>Empleado</th><th>Tipo</th><th>Periodo</th><th>Días</th><th>Entidad médica</th><th>Estado</th><th></th></tr></thead>
        <tbody>${data.map(fila).join('')}</tbody>
      </table></div>
      <div class="table-foot"><span>${data.length} resultado(s) · ${data.reduce((s, i) => s + i.dias_incapacidad, 0)} días en total</span><span class="count">INC ${String(data.length).padStart(3, '0')}</span></div>`;

    tabla.querySelector('tbody').addEventListener('click', (e) => {
      const btn = e.target.closest('button[data-accion]');
      if (!btn) return;
      const inc = data.find((x) => x.id === Number(btn.dataset.id));
      if (btn.dataset.accion === 'editar') abrirEdicion(view, inc);
      if (btn.dataset.accion === 'finalizar') finalizar(view, inc);
      if (btn.dataset.accion === 'historial') navigate('seguimiento', { incapacidad: inc.id });
    });
  } catch (error) {
    tabla.innerHTML = emptyState('No fue posible cargar las incapacidades', error.message);
  }
}

// ── Fila de la tabla ──
const fila = (i) => `
  <tr>
    <td class="mono">${String(i.id).padStart(3, '0')}</td>
    <td><div class="cell-main">${esc(nombreEmpleado(i.empleado_id))}</div><div class="cell-sub">${esc(i.diagnostico_general)}</div></td>
    <td>${esc(TIPOS_INCAPACIDAD[i.tipo] ?? i.tipo)}</td>
    <td class="mono" style="white-space:nowrap">${fecha(i.fecha_inicio)}<br><span class="cell-sub">al ${fecha(i.fecha_fin)}</span></td>
    <td>${hpBar(i.fecha_inicio, i.fecha_fin, i.dias_incapacidad)}</td>
    <td>${esc(i.entidad_medica)}</td>
    <td>${badge(i.estado)}</td>
    <td><div class="actions">
      <button class="btn btn--sm" data-accion="historial" data-id="${i.id}">Historial</button>
      ${i.estado !== 'finalizada' ? `<button class="btn btn--sm" data-accion="editar" data-id="${i.id}">Editar</button>` : ''}
      ${i.estado === 'aprobada' ? `<button class="btn btn--sm btn--primary" data-accion="finalizar" data-id="${i.id}">Finalizar</button>` : ''}
    </div></td>
  </tr>`;

// ── Validación compartida de fechas ──
const validarFin = (fin, datos) => (datos.fecha_inicio && fin < datos.fecha_inicio ? 'La fecha fin no puede ser menor a la fecha inicio' : null);

// Muestra en vivo los días calculados mientras el usuario cambia las fechas.
function enlazarCalculoDias(form) {
  const actualizar = () => {
    const n = diasEntre(form.fecha_inicio.value, form.fecha_fin.value);
    form.dias.value = n ? `${n} día(s)` : '—';
  };
  form.fecha_inicio.addEventListener('change', actualizar);
  form.fecha_fin.addEventListener('change', actualizar);
  actualizar();
}

// ── Registrar incapacidad (POST /incapacidades + seguimiento inicial) ──
function abrirRegistro(view) {
  const activos = empleados.filter((e) => e.estado === 'activo');
  formModal({
    title: 'Registrar incapacidad',
    submitText: 'Registrar',
    intro: activos.length ? '' : '<div class="alert alert--warn">No hay empleados activos disponibles. Verifique ms-empleados.</div>',
    fields: [
      { name: 'empleado_id', label: 'Empleado', type: 'select', required: true, full: true, placeholder: 'Seleccione un empleado',
        options: activos.map((e) => ({ value: e.id, label: `${e.nombre_completo} · ${e.documento} · ${e.area}` })) },
      { name: 'tipo', label: 'Tipo de incapacidad', type: 'select', required: true, placeholder: 'Seleccione', options: toOptions(TIPOS_INCAPACIDAD) },
      { name: 'entidad_medica', label: 'Entidad médica', required: true, maxLength: 150, placeholder: 'Ej. Clínica Central' },
      { name: 'fecha_inicio', label: 'Fecha inicio', type: 'date', required: true, value: hoy() },
      { name: 'fecha_fin', label: 'Fecha fin', type: 'date', required: true, value: hoy(), validate: validarFin },
      { name: 'dias', label: 'Total de días (cálculo automático)', readonly: true, full: true },
      { name: 'diagnostico_general', label: 'Diagnóstico general', type: 'textarea', required: true, full: true, minLength: 3 },
      { name: 'observaciones', label: 'Observaciones', type: 'textarea', full: true, placeholder: 'Opcional' },
    ],
    onReady: enlazarCalculoDias,
    onSubmit: async (datos) => {
      const r = await api.post('incapacidades', '/incapacidades', datos);
      toast('success', r.message, 'Incapacidad registrada');
      await registrarSeguimiento(r.data.id, 'registrada', 'Incapacidad registrada en el sistema');
      cargar(view);
    },
  });
}

// ── Editar incapacidad (PUT /incapacidades/{id}) ──
function abrirEdicion(view, inc) {
  // "Finalizada" solo se ofrece si la incapacidad ya está aprobada (regla de negocio).
  const estados = Object.fromEntries(Object.entries(ESTADOS_INCAPACIDAD).filter(([k]) => k !== 'finalizada' || inc.estado === 'aprobada'));
  formModal({
    title: `Editar incapacidad #${String(inc.id).padStart(3, '0')}`,
    submitText: 'Guardar cambios',
    intro: `<div class="alert alert--info">${esc(nombreEmpleado(inc.empleado_id))} · ${esc(TIPOS_INCAPACIDAD[inc.tipo])} · ${esc(inc.entidad_medica)}</div>`,
    values: inc,
    fields: [
      { name: 'fecha_inicio', label: 'Fecha inicio', type: 'date', required: true },
      { name: 'fecha_fin', label: 'Fecha fin', type: 'date', required: true, validate: validarFin },
      { name: 'dias', label: 'Total de días (cálculo automático)', readonly: true },
      { name: 'estado', label: 'Estado', type: 'select', required: true, options: toOptions(estados) },
      { name: 'observaciones', label: 'Observaciones', type: 'textarea', full: true },
      { name: 'comentario', label: 'Comentario para el historial', type: 'textarea', full: true, placeholder: 'Opcional: se guardará en el seguimiento' },
    ],
    onReady: enlazarCalculoDias,
    onSubmit: async ({ comentario, ...datos }) => {
      const r = await api.put('incapacidades', `/incapacidades/${inc.id}`, datos);
      toast('success', r.message);

      // ── Trazabilidad del cambio ──
      const cambios = [];
      if (datos.estado !== inc.estado) cambios.push(`Estado: ${ESTADOS_INCAPACIDAD[inc.estado]} → ${ESTADOS_INCAPACIDAD[datos.estado]}`);
      if (datos.fecha_inicio !== inc.fecha_inicio || datos.fecha_fin !== inc.fecha_fin) cambios.push(`Fechas: ${datos.fecha_inicio} a ${datos.fecha_fin} (${r.data.dias_incapacidad} días)`);
      if ((datos.observaciones ?? '') !== (inc.observaciones ?? '')) cambios.push('Observaciones actualizadas');
      if (cambios.length || comentario) {
        await registrarSeguimiento(inc.id, datos.estado, comentario || `Edición desde el módulo de incapacidades. ${cambios.join('. ')}`);
      }
      cargar(view);
    },
  });
}

// ── Finalizar incapacidad (PATCH /incapacidades/{id}/finalizar) ──
async function finalizar(view, inc) {
  const ok = await confirmDialog({
    title: 'Finalizar incapacidad',
    message: `La incapacidad #${inc.id} de ${nombreEmpleado(inc.empleado_id)} quedará cerrada y no admitirá más cambios. ¿Desea continuar?`,
    confirmText: 'Finalizar',
  });
  if (!ok) return;
  try {
    const r = await api.patch('incapacidades', `/incapacidades/${inc.id}/finalizar`, {});
    toast('success', r.message, 'Misión cumplida');
    await registrarSeguimiento(inc.id, 'finalizada', 'Incapacidad finalizada y cerrada administrativamente');
    cargar(view);
  } catch (error) {
    toastError(error);
  }
}

// ── Registro automático en ms-seguimiento ──
// Si ms-seguimiento no responde, la acción principal ya quedó guardada; solo se
// avisa que la trazabilidad no pudo registrarse.
async function registrarSeguimiento(incapacidadId, estado, comentario) {
  try {
    await api.post('seguimiento', '/seguimientos', { incapacidad_id: incapacidadId, fecha: hoy(), estado, comentario });
  } catch (error) {
    toast('warn', `El cambio se guardó, pero no se registró el seguimiento: ${error.message}`, 'Trazabilidad');
  }
}
