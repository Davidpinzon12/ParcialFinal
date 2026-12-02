import { request, ping } from '../core/api.js';
import { requireSession, getUser, saveSession, getToken, clearSession, ROLES } from '../core/session.js';
import { startRouter } from '../core/router.js';
import { pixelIcon, brandMarkup } from '../core/pixel.js';
import { iniciales, confirmDialog, toast } from '../core/ui.js';
import { initTheme, initKonami } from '../core/extras.js';
import { API } from '../config.js';
import { renderInicio } from '../views/inicio.js';
import { renderEmpleados } from '../views/empleados.js';
import { renderIncapacidades } from '../views/incapacidades.js';
import { renderSeguimiento } from '../views/seguimiento.js';

// ── 1. Protección de la página ──
if (requireSession()) {
  initTheme(document.getElementById('btnTheme'));
  initKonami();
  pintarLayout();
  validarSesion();
  revisarServicios();

  // ── 2. Registro de módulos (rutas) ──
  startRouter(
    {
      inicio: { title: 'Panel general', eyebrow: 'Resumen', render: renderInicio },
      empleados: { title: 'Empleados', eyebrow: 'Gestión de personal', render: renderEmpleados },
      incapacidades: { title: 'Incapacidades', eyebrow: 'Gestión médica', render: renderIncapacidades },
      seguimiento: { title: 'Seguimiento', eyebrow: 'Control y trazabilidad', render: renderSeguimiento },
    },
    {
      container: document.getElementById('view'),
      onChange: (name, route) => {
        document.getElementById('viewTitle').textContent = route.title;
        document.getElementById('viewEyebrow').textContent = route.eyebrow;
        document.title = `${route.title} · Gestión de Incapacidades`;
        document.querySelectorAll('.nav__item').forEach((a) => a.classList.toggle('is-active', a.dataset.route === name));
        document.getElementById('sidebar').classList.remove('is-open');
      },
    }
  );
}

// ── Pintar logo, íconos del menú y datos del usuario ──
function pintarLayout() {
  document.getElementById('brandSlot').innerHTML = brandMarkup();
  document.querySelectorAll('[data-icon]').forEach((el) => {
    el.insertAdjacentHTML('afterbegin', pixelIcon(el.dataset.icon, 16));
  });
  pintarUsuario(getUser());

  document.getElementById('btnMenu').addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('is-open');
  });
  document.getElementById('btnLogout').addEventListener('click', cerrarSesion);
}

function pintarUsuario(usuario) {
  if (!usuario) return;
  document.getElementById('userName').textContent = usuario.nombre;
  document.getElementById('userRole').textContent = `${ROLES[usuario.rol] ?? usuario.rol} · @${usuario.usuario}`;
  document.getElementById('userAvatar').firstChild.textContent = iniciales(usuario.nombre);
}

// ── Validación de la sesión contra ms-auth ──
// Si el token ya no es válido, api.js redirige automáticamente al login (401).
async function validarSesion() {
  try {
    const { data } = await request('auth', '/auth/validar');
    saveSession(getToken(), data.usuario);
    pintarUsuario(data.usuario);
  } catch (error) {
    if (error.status === 0) toast('warn', error.message, 'Sin conexión con ms-auth');
  }
}

// ── Indicadores de estado de los microservicios ──
async function revisarServicios() {
  const dots = document.getElementById('servicesDots');
  const servicios = Object.keys(API);
  dots.innerHTML = servicios.map((s) => `<i class="services__dot" title="ms-${s}"></i>`).join('');
  const resultados = await Promise.all(servicios.map(ping));
  resultados.forEach((ok, i) => {
    const dot = dots.children[i];
    dot.classList.add(ok ? 'is-up' : 'is-down');
    dot.title = `ms-${servicios[i]}: ${ok ? 'en línea' : 'sin conexión'}`;
  });
  const caidos = servicios.filter((_, i) => !resultados[i]);
  if (caidos.length) toast('warn', `Sin conexión con: ${caidos.map((s) => `ms-${s}`).join(', ')}. Revise que estén iniciados.`, 'Microservicios');
}

// ── Cierre de sesión ──
// Requerimiento 8.1.2: se envía POST /auth/logout para que el backend invalide
// el token y luego se borra la sesión local.
async function cerrarSesion() {
  const ok = await confirmDialog({ title: 'Cerrar sesión', message: '¿Desea salir del sistema?', confirmText: 'Cerrar sesión' });
  if (!ok) return;
  try {
    await request('auth', '/auth/logout', { method: 'POST' });
  } catch {
    // Aunque el servidor no responda, la sesión local se elimina igualmente.
  }
  clearSession();
  window.location.replace('index.html?sesion=cerrada');
}
