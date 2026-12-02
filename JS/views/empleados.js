import { api } from '../core/api.js';
import { esc, fecha, hoy, badge, loader, emptyState, toast, toastError, confirmDialog } from '../core/ui.js';
import { formModal } from '../core/forms.js';
import { ESTADOS_EMPLEADO, toOptions } from '../core/catalogos.js';

// ── Definición dinámica del formulario de empleado ──
// Las mismas reglas que valida el backend se revisan antes de enviar, para dar
// una respuesta inmediata al usuario (validación básica en cliente).
const camposEmpleado = (esEdicion) => [
  { name: 'nombres', label: 'Nombres', required: true, maxLength: 100, pattern: /^[\p{L}\s'.-]{2,100}$/u, patternMsg: 'Solo letras (mínimo 2)' },
  { name: 'apellidos', label: 'Apellidos', required: true, maxLength: 100, pattern: /^[\p{L}\s'.-]{2,100}$/u, patternMsg: 'Solo letras (mínimo 2)' },
  { name: 'documento', label: 'Documento de identificación', required: true, maxLength: 20, pattern: /^[A-Za-z0-9]{5,20}$/, patternMsg: '5 a 20 letras o números, sin puntos', placeholder: 'Ej. 1000123456' },
  { name: 'correo', label: 'Correo electrónico', type: 'email', required: true, maxLength: 150, placeholder: 'nombre@empresa.com' },
  { name: 'telefono', label: 'Teléfono', type: 'tel', required: true, maxLength: 20, pattern: /^[0-9+()\s-]{7,20}$/, patternMsg: 'Entre 7 y 20 dígitos' },
  { name: 'cargo', label: 'Cargo', required: true, maxLength: 100 },
  { name: 'area', label: 'Área', required: true, maxLength: 100, placeholder: 'Ej. Tecnologia' },
  { name: 'fecha_ingreso', label: 'Fecha de ingreso', type: 'date', required: true, max: hoy(), maxMsg: 'La fecha de ingreso no puede ser futura', min: '1950-01-01' },
  ...(esEdicion ? [{ name: 'estado', label: 'Estado', type: 'select', required: true, options: toOptions(ESTADOS_EMPLEADO) }] : []),
];

// ── Renderizado del módulo ──
export async function renderEmpleados(view) {
  view.innerHTML = `
    <section class="card">
      <form class="toolbar" id="filtros">
        <div class="field"><label for="fDoc">Documento</label><input class="input" id="fDoc" name="documento" placeholder="Buscar por documento"></div>
        <div class="field"><label for="fArea">Área</label><select class="select" id="fArea" name="area"><option value="">Todas</option></select></div>
        <div class="field"><label for="fEstado">Estado</label>
          <select class="select" id="fEstado" name="estado"><option value="">Todos</option>
            ${toOptions(ESTADOS_EMPLEADO).map((o) => `<option value="${o.value}">${o.label}</option>`).join('')}</select></div>
        <div class="toolbar__actions">
          <button class="btn" type="submit">Buscar</button>
          <button class="btn btn--ghost" type="reset">Limpiar</button>
          <button class="btn btn--primary" type="button" id="btnNuevo">+ Nuevo empleado</button>
        </div>
      </form>
      <div id="tabla">${loader('Cargando empleados')}</div>
    </section>`;

  const filtros = view.querySelector('#filtros');

  // ── Eventos de la barra de filtros ──
  filtros.addEventListener('submit', (e) => {
    e.preventDefault();
    cargar(view);
  });
  filtros.addEventListener('reset', () => setTimeout(() => cargar(view)));
  view.querySelector('#btnNuevo').addEventListener('click', () => abrirFormulario(view));

  await Promise.all([cargarAreas(view), cargar(view)]);
}

// ── Opciones del filtro de área (GET /empleados/areas) ──
async function cargarAreas(view) {
  try {
    const { data } = await api.get('empleados', '/empleados/areas');
    view.querySelector('#fArea').insertAdjacentHTML('beforeend', data.map((a) => `<option value="${esc(a)}">${esc(a)}</option>`).join(''));
  } catch {
    // Si falla, el filtro simplemente queda con la opción "Todas".
  }
}

// ── Consulta y pintado de la tabla (GET /empleados?filtros) ──
async function cargar(view) {
  const tabla = view.querySelector('#tabla');
  const filtros = Object.fromEntries(new FormData(view.querySelector('#filtros')));
  tabla.innerHTML = loader('Consultando');

  try {
    const { data } = await api.get('empleados', '/empleados', filtros);
    if (!data.length) {
      tabla.innerHTML = emptyState('No se encontraron empleados', 'Ajuste los filtros o registre un nuevo empleado.');
      return;
    }
    tabla.innerHTML = `
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Empleado</th><th>Documento</th><th>Cargo</th><th>Área</th><th>Ingreso</th><th>Estado</th><th></th></tr></thead>
        <tbody>${data.map(fila).join('')}</tbody>
      </table></div>
      <div class="table-foot"><span>${data.length} resultado(s)</span><span class="count">EMP ${String(data.length).padStart(3, '0')}</span></div>`;

    // ── Acciones por fila (delegación de eventos) ──
    // Un solo listener en la tabla atiende los clics de todos los botones,
    // identificando el empleado por el atributo data-id.
    tabla.querySelector('tbody').addEventListener('click', (e) => {
      const btn = e.target.closest('button[data-accion]');
      if (!btn) return;
      const empleado = data.find((x) => x.id === Number(btn.dataset.id));
      if (btn.dataset.accion === 'editar') abrirFormulario(view, empleado);
      if (btn.dataset.accion === 'estado') cambiarEstado(view, empleado);
    });
  } catch (error) {
    tabla.innerHTML = emptyState('No fue posible cargar los empleados', error.message);
  }
}

// ── Fila de la tabla ──
const fila = (e) => `
  <tr>
    <td><div class="cell-main">${esc(e.nombre_completo)}</div><div class="cell-sub">${esc(e.correo)} · ${esc(e.telefono)}</div></td>
    <td class="mono">${esc(e.documento)}</td>
    <td>${esc(e.cargo)}</td>
    <td>${esc(e.area)}</td>
    <td class="mono">${fecha(e.fecha_ingreso)}</td>
    <td>${badge(e.estado)}</td>
    <td><div class="actions">
      <button class="btn btn--sm" data-accion="editar" data-id="${e.id}">Editar</button>
      <button class="btn btn--sm ${e.estado === 'activo' ? 'btn--danger' : ''}" data-accion="estado" data-id="${e.id}">${e.estado === 'activo' ? 'Inactivar' : 'Activar'}</button>
    </div></td>
  </tr>`;

// ── Crear (POST) o editar (PUT) un empleado ──
function abrirFormulario(view, empleado = null) {
  const esEdicion = Boolean(empleado);
  formModal({
    title: esEdicion ? `Editar empleado · ${empleado.nombre_completo}` : 'Registrar nuevo empleado',
    fields: camposEmpleado(esEdicion),
    values: empleado ?? {},
    submitText: esEdicion ? 'Guardar cambios' : 'Registrar empleado',
    onSubmit: async (datos) => {
      const r = esEdicion
        ? await api.put('empleados', `/empleados/${empleado.id}`, datos)
        : await api.post('empleados', '/empleados', datos);
      toast('success', r.message);
      cargar(view);
    },
  });
}

// ── Activar / inactivar (PATCH /empleados/{id}/estado) ──
async function cambiarEstado(view, empleado) {
  const nuevo = empleado.estado === 'activo' ? 'inactivo' : 'activo';
  const ok = await confirmDialog({
    title: nuevo === 'inactivo' ? 'Inactivar empleado' : 'Activar empleado',
    message: `¿Confirma que desea dejar a ${empleado.nombre_completo} en estado "${ESTADOS_EMPLEADO[nuevo]}"?${nuevo === 'inactivo' ? ' No se le podrán registrar nuevas incapacidades.' : ''}`,
    confirmText: nuevo === 'inactivo' ? 'Inactivar' : 'Activar',
    danger: nuevo === 'inactivo',
  });
  if (!ok) return;
  try {
    const r = await api.patch('empleados', `/empleados/${empleado.id}/estado`, { estado: nuevo });
    toast('success', r.message);
    cargar(view);
  } catch (error) {
    toastError(error);
  }
}
