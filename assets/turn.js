// Lets people turn the solids on pages shown after a test: drag, or focus a solid and use the arrow keys. A double click puts it back.
// The camera and colors are those of figure_xy() and PAINTS in src/figures.php, so a turn starts from the same picture.
(() => {
  const EDGE = 34, YAW = 35, PITCH = 28, RAD = Math.PI / 180;
  const PAINTS = {b: ['#8db0ff', '#3f72ee', '#2450bd', '#16307d'], o: ['#ffd19b', '#f9993f', '#d56f17', '#7c3c05'], w: ['#ffffff', '#e6ecf9', '#bac6e0', '#43507a']};
  const mix = (a, b, t) => '#' + [1, 3, 5].map(i => Math.round(parseInt(a.substr(i, 2), 16) * (1 - t) + parseInt(b.substr(i, 2), 16) * t).toString(16).padStart(2, '0')).join('');

  document.querySelectorAll('svg[data-solid]').forEach(svg => {
    const f = JSON.parse(svg.dataset.solid), first = svg.innerHTML;
    const has = new Set(f.c.map(c => c.slice(0, 3).join()));
    const middle = [0, 1, 2].map(i => (Math.min(...f.c.map(c => c[i])) + Math.max(...f.c.map(c => c[i])) + 1) / 2);
    let yaw = YAW, pitch = PITCH;

    const camera = (yaw, pitch) => {
      const [sa, ca, sp, cp] = [Math.sin(yaw * RAD), Math.cos(yaw * RAD), Math.sin(pitch * RAD), Math.cos(pitch * RAD)];
      return {see: [sa * cp, ca * cp, sp], side: [ca, -sa], at: (x, y, z) => [EDGE * (ca * x - sa * y), EDGE * (sp * (sa * x + ca * y) - cp * z)]};
    };
    const pin = camera(YAW, PITCH).at(...middle);   // the middle of the solid stays in its place

    const draw = () => {
      const {see, side, at} = camera(yaw, pitch);
      const dir = see.map(v => v < 0 ? -1 : 1);
      const xy = p => at(...p.map((v, i) => v - middle[i])).map((v, i) => (v + pin[i]).toFixed(1)).join(' ');
      const shape = (points, fill, edge) => `<path d="M${points.map(xy).join('L')}z" fill="${fill}" stroke="${edge}"/>`;
      let out = '';
      const [w, d] = f.f ?? [0, 0];
      if (pitch > 0) for (let x = 0; x < w; x++) for (let y = 0; y < d; y++) out += shape([[x, y, 0], [x + 1, y, 0], [x + 1, y + 1, 0], [x, y + 1, 0]], '#f1f5fd', '#c3cfe8');
      const depth = c => c[0] * dir[0] + c[1] * dir[1] + c[2] * dir[2];
      for (const c of [...f.c].sort((a, b) => depth(a) - depth(b))) {   // far to near
        const [top, front, right, edge] = PAINTS[c[3] ?? f.k ?? 'b'];
        for (const i of [1, 0, 2]) {
          const next = c.slice(0, 3);
          next[i] += dir[i];
          if (Math.abs(see[i]) < 1e-6 || has.has(next.join())) continue;
          const [j, k] = [0, 1, 2].filter(a => a !== i);
          const corners = [[0, 0], [1, 0], [1, 1], [0, 1]].map(([u, v]) => { const p = c.slice(0, 3); p[i] += dir[i] > 0 ? 1 : 0; p[j] += u; p[k] += v; return p; });
          // The light comes from the left of the screen, so a side gets darker while it turns to the right.
          out += shape(corners, i === 2 ? (dir[2] > 0 ? top : right) : mix(front, right, Math.min(1, Math.max(0, (dir[i] * side[i] + 0.5736) / 1.3928))), edge);
        }
      }
      if (f.b) {   // outline of the full block: the edges that touch a visible side
        const size = [w, d, f.b];
        for (let i = 0; i < 3; i++) for (const [u, v] of [[0, 0], [1, 0], [1, 1], [0, 1]]) {
          const [j, k] = [0, 1, 2].filter(a => a !== i);
          if ((u ? 1 : -1) !== dir[j] && (v ? 1 : -1) !== dir[k]) continue;
          const a = [0, 0, 0], b = [0, 0, 0];
          a[j] = b[j] = u * size[j]; a[k] = b[k] = v * size[k]; b[i] = size[i];
          out += `<path d="M${xy(a)}L${xy(b)}" fill="none" stroke="#e8394a" stroke-width="2" stroke-dasharray="6 5"/>`;
        }
      }
      if (f.l && pitch > 0) {   // arrow that points at the front side
        const [x, y] = xy([w / 2, d + 1.05, 0]).split(' ');
        out += `<path d="M${x} ${y}L${xy([w / 2, d + 0.2, 0])}M${xy([w / 2 - 0.22, d + 0.55, 0])}L${xy([w / 2, d + 0.2, 0])}L${xy([w / 2 + 0.22, d + 0.55, 0])}" fill="none" stroke="#e8394a" stroke-width="3.5"/>`
          + `<text x="${x}" y="${+y + 15}" text-anchor="middle" font-size="13" font-weight="800" fill="#c81e30" stroke="none">FRONT</text>`;
      }
      svg.innerHTML = out;
    };
    const turn = (x, y) => { yaw += x; pitch = Math.min(90, Math.max(-90, pitch + y)); draw(); };

    let from = null;
    svg.addEventListener('pointerdown', e => { from = [e.clientX, e.clientY]; svg.setPointerCapture(e.pointerId); });
    svg.addEventListener('pointermove', e => {
      if (!from) return;
      turn((from[0] - e.clientX) * 0.7, (e.clientY - from[1]) * 0.7);
      from = [e.clientX, e.clientY];
    });
    for (const end of ['pointerup', 'pointercancel']) svg.addEventListener(end, () => { from = null; });
    svg.addEventListener('dblclick', () => { yaw = YAW; pitch = PITCH; svg.innerHTML = first; });
    svg.addEventListener('keydown', e => {
      const step = {ArrowLeft: [10, 0], ArrowRight: [-10, 0], ArrowUp: [0, -10], ArrowDown: [0, 10]}[e.key];
      if (step) { e.preventDefault(); turn(...step); }
    });
    svg.tabIndex = 0;
    svg.setAttribute('aria-label', svg.getAttribute('aria-label') + '. Turn it with the arrow keys.');
  });

  // One short hint per question.
  document.querySelectorAll('.question, .mistake').forEach(box => {
    if (box.querySelector('svg[data-solid]')) box.querySelector('.choices, .answer-pair').insertAdjacentHTML('beforebegin', '<p class="turn-hint">Drag a solid to turn it. Double-click to put it back.</p>');
  });
})();
