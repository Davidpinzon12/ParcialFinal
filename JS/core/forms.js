import { esc, openModal, withLoading, toast } from './ui.js';

// ── Generación del HTML de los campos ──
export function renderFields(fields, values = {}) {
  const html = fields.map((f) => {
    const value = values[f.name] ?? f.value ?? '';
    const id = `f_${f.name}`;
    const req = f.required ? '<span class="req">*</span>' : '';
    const attrs = [
      `id="${id}"`, `name="${f.name}"`,
      f.required ? 'required' : '',
      f.placeholder ? `placeholder="${esc(f.placeholder)}"` : '',
      f.min ? `min="${f.min}"` : '',
      f.max ? `max="${f.max}"` : '',
      f.maxLength ? `maxlength="${f.maxLength}"` : '',
      f.readonly ? 'readonly' : '',
      f.disabled ? 'disabled' : '',
    ].filter(Boolean).join(' ');

    // Según el tipo de campo se genera un <select>, <textarea> o <input>.
    let control;
    if (f.type === 'select') {
      const options = (f.options ?? [])
        .map((o) => `<option value="${esc(o.value)}" ${String(o.value) === String(value) ? 'selected' : ''}>${esc(o.label)}</option>`)
        .join('');
      control = `<select class="select" ${attrs}>${f.placeholder ? `<option value="">${esc(f.placeholder)}</option>` : ''}${options}</select>`;
    } else if (f.type === 'textarea') {
      control = `<textarea class="textarea" ${attrs}>${esc(value)}</textarea>`;
    } else {
      control = `<input class="input" type="${f.type ?? 'text'}" value="${esc(value)}" ${attrs}>`;
    }

    return `
      <div class="field ${f.full ? 'col-2' : ''}" data-field="${f.name}">
        <label for="${id}">${esc(f.label)}${req}</label>
        ${control}
        ${f.hint ? `<small class="field__hint" data-hint>${esc(f.hint)}</small>` : ''}
        <small class="field__error"></small>
      </div>`;
  }).join('');

  return `<div class="form-grid">${html}</div>`;
}

// ── Lectura de valores del formulario ──
// Devuelve un objeto { campo: valor } con los textos sin espacios sobrantes.
export function readForm(form, fields) {
  const data = {};
  fields.forEach((f) => {
    const el = form.elements.namedItem(f.name);
    if (el && !f.readonly) data[f.name] = typeof el.value === 'string' ? el.value.trim() : el.value;
  });
  return data;
}

// ── Reglas de validación básicas ──
const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

export function isValidDate(value) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
  const [y, m, d] = value.split('-').map(Number);
  const date = new Date(Date.UTC(y, m - 1, d));
  return date.getUTCFullYear() === y && date.getUTCMonth() === m - 1 && date.getUTCDate() === d;
}

// ── Validación de todos los campos ──
// Reglas: obligatorio, formato de correo, fecha válida, mínimo/máximo de fecha,
// patrón (expresión regular) y una validación personalizada opcional.
export function validateFields(fields, data) {
  const errors = {};
  fields.forEach((f) => {
    if (f.readonly || f.disabled) return;
    const value = data[f.name] ?? '';
    if (f.required && value === '') {
      errors[f.name] = 'Este campo es obligatorio';
      return;
    }
    if (value === '') return;
    if (f.type === 'email' && !EMAIL_RE.test(value)) errors[f.name] = 'Ingrese un correo válido';
    else if (f.type === 'date' && !isValidDate(value)) errors[f.name] = 'Fecha no válida';
    else if (f.type === 'date' && f.max && value > f.max) errors[f.name] = f.maxMsg ?? 'La fecha supera el máximo permitido';
    else if (f.type === 'date' && f.min && value < f.min) errors[f.name] = f.minMsg ?? 'La fecha es anterior al mínimo permitido';
    else if (f.pattern && !f.pattern.test(value)) errors[f.name] = f.patternMsg ?? 'Formato no válido';
    else if (f.minLength && value.length < f.minLength) errors[f.name] = `Mínimo ${f.minLength} caracteres`;
    else if (f.validate) {
      const msg = f.validate(value, data);
      if (msg) errors[f.name] = msg;
    }
  });
  return errors;
}

// ── Mostrar y limpiar errores bajo cada campo ──
// Sirve tanto para errores del cliente como para los "errors" que devuelve la API.
export function showErrors(form, errors = {}) {
  clearErrors(form);
  Object.entries(errors).forEach(([name, message]) => {
    const field = form.querySelector(`[data-field="${name}"]`);
    if (!field) return;
    field.classList.add('field--error');
    field.querySelector('.field__error').textContent = message;
  });
  form.querySelector('.field--error input, .field--error select, .field--error textarea')?.focus();
}

export function clearErrors(form) {
  form.querySelectorAll('.field--error').forEach((f) => {
    f.classList.remove('field--error');
    f.querySelector('.field__error').textContent = '';
  });
}

// ── Formulario dentro de un modal (crear / editar) ──
// Une las piezas anteriores: genera los campos, valida al enviar, llama a
// onSubmit (que hace el fetch) y muestra los errores que devuelva la API.

export function formModal({ title, fields, values = {}, submitText = 'Guardar', intro = '', onSubmit, onReady }) {
  const modal = openModal({
    title,
    body: `${intro}<form id="modalForm" novalidate>${renderFields(fields, values)}</form>`,
    footer: `<button class="btn" type="button" data-close>Cancelar</button>
             <button class="btn btn--primary" type="submit" form="modalForm" data-submit>${submitText}<span class="btn__cursor">▶</span></button>`,
  });
  const form = modal.el.querySelector('#modalForm');
  const submitBtn = modal.el.querySelector('[data-submit]');
  onReady?.(form);

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = readForm(form, fields);
    const errors = validateFields(fields, data);
    if (Object.keys(errors).length) {
      showErrors(form, errors);
      toast('warn', 'Revise los campos marcados en rojo', 'Datos incompletos');
      return;
    }
    clearErrors(form);
    try {
      await withLoading(submitBtn, () => onSubmit(data));
      modal.close();
    } catch (error) {
      showErrors(form, error.errors ?? {});
      toast('error', error.message);
    }
  });

  return modal;
}
