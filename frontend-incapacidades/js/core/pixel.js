// ── Íconos y sprites pixel-art ──

const SPRITES = {
  // ── Navegación ──
  inicio: [
    '.........',
    '......##.',
    '......##.',
    '...##.##.',
    '...##.##.',
    '##.##.##.',
    '##.##.##.',
    '##.##.##.',
    '#########',
  ],
  empleados: [
    '...###...',
    '..#####..',
    '..#####..',
    '...###...',
    '.........',
    '.#######.',
    '#########',
    '#########',
    '#########',
  ],
  incapacidades: [
    '.##...##.',
    '####.####',
    '#########',
    '#########',
    '.#######.',
    '..#####..',
    '...###...',
    '....#....',
  ],
  seguimiento: [
    '#########',
    '#.......#',
    '#.#.###.#',
    '#.......#',
    '#.#.###.#',
    '#.......#',
    '#.#.##..#',
    '#.......#',
    '#########',
  ],
  salir: [
    '....#....',
    '.#..#..#.',
    '#...#...#',
    '#...#...#',
    '#.......#',
    '#.......#',
    '.#.....#.',
    '..#####..',
  ],
  // ── Marca: cruz médica pixelada ──
  logo: [
    '.#########.',
    '####www####',
    '####www####',
    '####www####',
    '#wwwwwwwww#',
    '#wwwwwwwww#',
    '#wwwwwwwww#',
    '####www####',
    '####www####',
    '####www####',
    '.#########.',
  ],
  // ── Notificaciones ──
  ok: [
    '......#',
    '.....##',
    '#...##.',
    '##.##..',
    '.###...',
    '..#....',
  ],
  error: [
    '#.....#',
    '##...##',
    '.##.##.',
    '..###..',
    '.##.##.',
    '##...##',
    '#.....#',
  ],
  info: [
    '..##..',
    '..##..',
    '......',
    '.###..',
    '..##..',
    '..##..',
    '.####.',
  ],
  warn: [
    '.##.',
    '.##.',
    '.##.',
    '.##.',
    '....',
    '.##.',
  ],
  // ── Personaje para estados vacíos (un "slime" amistoso) ──
  slime: [
    '....####....',
    '..########..',
    '.##########.',
    '.###.##.###.',
    '.###.##.###.',
    '############',
    '############',
    '.##########.',
  ],
  calendario: [
    '.#.....#.',
    '#########',
    '#########',
    '#.......#',
    '#.#.#.#.#',
    '#.......#',
    '#.#.#.#.#',
    '#########',
  ],
};

// ── Conversión de cuadrícula a SVG ──
export function pixelIcon(name, size = 18, extraClass = '') {
  const rows = SPRITES[name];
  if (!rows) return '';
  const height = rows.length;
  const width = rows[0].length;
  let rects = '';
  rows.forEach((row, y) => {
    [...row].forEach((char, x) => {
      if (char === '#') rects += `<rect x="${x}" y="${y}" width="1" height="1"/>`;
      if (char === 'w') rects += `<rect x="${x}" y="${y}" width="1" height="1" fill="#fff"/>`;
    });
  });
  return `<svg class="px-icon ${extraClass}" viewBox="0 0 ${width} ${height}" width="${size}" height="${size}" fill="currentColor" shape-rendering="crispEdges" aria-hidden="true">${rects}</svg>`;
}

// ── Bloque de marca (logo + nombre) ──
export function brandMarkup() {
  return `
    <span style="color:#3b6476">${pixelIcon('logo', 30)}</span>
    <span>
      <span class="brand__name">Corporate Solutions</span><br>
      <span class="brand__sub">Gestión de Incapacidades</span>
    </span>`;
}
