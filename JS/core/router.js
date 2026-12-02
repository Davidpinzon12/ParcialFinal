// ── Lectura del hash actual ──
export function parseHash() {
  const raw = window.location.hash.replace(/^#\/?/, '');
  const [path, queryString = ''] = raw.split('?');
  return { name: path || 'inicio', params: Object.fromEntries(new URLSearchParams(queryString)) };
}

// ── Navegación programática ──
export function navigate(name, params = {}) {
  const qs = new URLSearchParams(params).toString();
  window.location.hash = `/${name}${qs ? `?${qs}` : ''}`;
}

// ── Inicio del enrutador ──
// routes = { inicio: { title, eyebrow, render }, ... }. render(container, params)
// es la función de cada vista que pinta su contenido.
export function startRouter(routes, { container, onChange }) {
  const handle = async () => {
    let { name, params } = parseHash();
    if (!routes[name]) {
      navigate('inicio');
      return;
    }
    const route = routes[name];
    onChange?.(name, route);
    container.scrollTop = 0;
    window.scrollTo(0, 0);
    await route.render(container, params);
  };
  window.addEventListener('hashchange', handle);
  handle();
}
