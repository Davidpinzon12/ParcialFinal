import { request } from '../core/api.js';
import { saveSession, getToken } from '../core/session.js';
import { showErrors, clearErrors } from '../core/forms.js';
import { withLoading, toast } from '../core/ui.js';
import { brandMarkup } from '../core/pixel.js';
import { initTheme, initKonami } from '../core/extras.js';

// ── Preparación de la página ──
initTheme();
initKonami();
document.getElementById('brandSlot').innerHTML = brandMarkup();

// Si ya existe una sesión guardada se entra directo al panel.
if (getToken()) window.location.replace('app.html');

const form = document.getElementById('loginForm');
const alertBox = document.getElementById('loginAlert');
const passInput = document.getElementById('contrasena');

// ── Mensajes que llegan por la URL (sesión expirada / cerrada) ──
const motivo = new URLSearchParams(window.location.search).get('sesion');
if (motivo === 'expirada') {
  alertBox.className = 'alert alert--warn';
  alertBox.textContent = 'Su sesión terminó o fue cerrada en otro equipo. ¿Continuar? Inicie sesión nuevamente.';
  alertBox.hidden = false;
} else if (motivo === 'cerrada') {
  toast('success', 'Sesión cerrada correctamente. ¡Hasta pronto!');
}

// ── Mostrar / ocultar contraseña ──
document.getElementById('togglePass').addEventListener('click', (e) => {
  const visible = passInput.type === 'text';
  passInput.type = visible ? 'password' : 'text';
  e.currentTarget.textContent = visible ? 'Mostrar' : 'Ocultar';
});

// ── Envío del formulario ──
form.addEventListener('submit', async (e) => {
  e.preventDefault();
  alertBox.hidden = true;

  const usuario = form.usuario.value.trim();
  const contrasena = form.contrasena.value;

  // ── Validación en cliente ──
  const errores = {};
  if (!usuario) errores.usuario = 'Ingrese su usuario o correo';
  if (!contrasena) errores.contrasena = 'Ingrese su contraseña';
  if (Object.keys(errores).length) {
    showErrors(form, errores);
    return;
  }
  clearErrors(form);

  // ── Petición a ms-auth ──
  try {
    const respuesta = await withLoading(document.getElementById('btnLogin'), () =>
      request('auth', '/auth/login', { method: 'POST', body: { usuario, contrasena }, auth: false })
    );
    saveSession(respuesta.data.token, respuesta.data.usuario);
    window.location.replace('app.html');
  } catch (error) {
    alertBox.className = 'alert alert--error';
    alertBox.textContent = error.message;
    alertBox.hidden = false;
    showErrors(form, error.errors ?? {});
    passInput.select();
  }
});
