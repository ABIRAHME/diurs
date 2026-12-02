/** A research journal links three source notes to the plotted finding they support. */
const {
  Cam, clamp, facing, fillet, fit, hull, open, poly, proj, rings, prism, seg, tween, tdone, tset, tval,
  disposer, mk, pointer, put, register, solid,
} = HL;

const PAGE_Z = 1.2, CARD_Z = 2.1, X0 = -8, X1 = 111, Y0 = -9, Y1 = 77;
const ROWS = [7, 28, 49], BAR_X = [62, 75, 88], BASE_BARS = [15, 23, 18];

function mount({ stage, svg, read }, liftAmount) {
  const bag = disposer(), C = Cam(45, 0.5, 2.35);
  fit(C, [[-12, -13, -4], [115, 82, 32], [-12, 82, 0], [115, -13, 0]], 200, 166);
  const P = proj(C), front = facing(C), scene = mk("g", {}, svg);
  const [board, boardInset] = rings(X0, Y0, X1, Y1, 9, 2);
  put(solid(scene), prism(P, front, board, boardInset, -4, 0));

  const leaves = [];
  for (const [x0, x1] of [[-2, 50], [54, 106]]) {
    const [edge, inset] = rings(x0, 0, x1, 68, 4, 1.2), leaf = solid(scene);
    put(leaf, prism(P, front, edge, inset, 0, PAGE_Z));
    leaves.push(leaf);
  }
  mk("path", { d: open([P(52, 3, PAGE_Z + 0.1), P(52, 65, PAGE_Z + 0.1)]), class: "lo" }, scene);

  const pageRules = [];
  for (const y of [22, 43, 64]) pageRules.push(mk("path", { class: "nf lo" }, scene));
  pageRules.forEach((line, i) => line.setAttribute("d", open([P(4, [22, 43, 64][i], PAGE_Z + 0.1), P(46, [22, 43, 64][i], PAGE_Z + 0.1)])));

  const graphLines = [];
  for (const y of [10, 20, 30, 40, 50]) graphLines.push(mk("path", { class: "nf lo" }, scene));
  graphLines.forEach((line, i) => line.setAttribute("d", open([P(61, [10, 20, 30, 40, 50][i], PAGE_Z + 0.1), P(100, [10, 20, 30, 40, 50][i], PAGE_Z + 0.1)])));
  const axis = mk("path", { class: "nf" }, scene);
  axis.setAttribute("d", open([P(60, 7, PAGE_Z + 0.1), P(60, 54, PAGE_Z + 0.1), P(102, 54, PAGE_Z + 0.1)]));

  const cards = ROWS.map((y, i) => {
    const x0 = 4, x1 = 46, y0 = y, y1 = y + 14;
    const shape = fillet([[x0, y0], [x1, y0], [x1, y1], [x0, y1]], [1.5, 1.5, 1.5, 1.5], 5);
    const g = mk("g", {}, scene), back = mk("path", { class: "lo" }, g), face = mk("path", { class: "sil" }, g);
    const rules = mk("path", { class: "nf lo" }, g), mark = mk("circle", { r: 1.3, class: "dot off" }, g);
    return { x0, x1, y0, y1, shape, back, face, rules, mark, pose: tween(i === 1 ? 3 : 0) };
  });
  const bars = BAR_X.map((x, i) => {
    const [ring, inset] = rings(x, 8, x + 6, 14, 1.5, .8), el = solid(scene);
    return { x, ring, inset, el, height: tween(BASE_BARS[i] + (i === 1 ? 8 : 0)), drawn: NaN };
  });
  let active = -1, maxLift = liftAmount;

  function cardPoint(card, u, v, z, angleDegrees = 0) {
    const cx = (card.x0 + card.x1) / 2, cy = (card.y0 + card.y1) / 2;
    const angle = angleDegrees * Math.PI / 180, dx = u - cx, dy = v - cy;
    return P(cx + dx * Math.cos(angle) - dy * Math.sin(angle), cy + dx * Math.sin(angle) + dy * Math.cos(angle), z);
  }
  function drawCard(card, i, pose) {
    const bottom = card.shape.map((p) => P(p[0], p[1], PAGE_Z + 0.2));
    const top = card.shape.map((p) => cardPoint(card, p[0], p[1], CARD_Z + Math.max(0, pose), pose));
    card.back.setAttribute("d", poly(hull(bottom.concat(top))));
    card.face.setAttribute("d", poly(top));
    const y = card.y0 + 8;
    card.rules.setAttribute("d", seg(
      cardPoint(card, card.x0 + 4, y, CARD_Z + Math.max(0, pose), pose),
      cardPoint(card, card.x1 - 4, y, CARD_Z + Math.max(0, pose), pose),
    ) + seg(
      cardPoint(card, card.x0 + 4, y + 3.2, CARD_Z + Math.max(0, pose), pose),
      cardPoint(card, card.x1 - 10, y + 3.2, CARD_Z + Math.max(0, pose), pose),
    ));
    const dot = cardPoint(card, card.x1 - 5, card.y0 + 4, CARD_Z + Math.max(0, pose), pose);
    card.mark.setAttribute("cx", dot[0]); card.mark.setAttribute("cy", dot[1]);
    const chosen = i === active || (active < 0 && i === 1);
    card.face.classList.toggle("hi", chosen); card.mark.classList.toggle("m", chosen); card.mark.classList.toggle("off", !chosen);
  }
  function drawBar(bar, i, height) {
    if (height !== bar.drawn) { bar.drawn = height; put(bar.el, prism(P, front, bar.ring, bar.inset, PAGE_Z, PAGE_Z + height)); }
    bar.el.sil.classList.toggle("hi", i === active || (active < 0 && i === 1));
  }
  const loop = register(stage, (_dt, now) => {
    let moving = false;
    cards.forEach((card, i) => { if (!tdone(card.pose, now)) moving = true; drawCard(card, i, tval(card.pose, now)); });
    bars.forEach((bar, i) => { if (!tdone(bar.height, now)) moving = true; drawBar(bar, i, tval(bar.height, now)); });
    return moving;
  });
  bag.add(loop.unregister);

  const targets = ROWS.map((y) => P(25, y + 7, CARD_Z));
  function hit(p) {
    let best = -1, distance = 34;
    targets.forEach(([x, y], i) => { const d = Math.hypot(p[0] - x, p[1] - y); if (d < distance) { best = i; distance = d; } });
    return best;
  }
  function select(next) {
    if (next === active) return;
    active = next;
    const now = performance.now(), origin = next < 0 ? 1 : next;
    cards.forEach((card, i) => tset(card.pose, next < 0 ? (i === 1 ? 3 : 0) : (i === next ? maxLift : i < next ? -5 : 4), now, Math.abs(i - origin) * 42));
    bars.forEach((bar, i) => tset(bar.height, BASE_BARS[i] + (i === next ? 9 : (next < 0 && i === 1 ? 8 : 0)), now, Math.abs(i - origin) * 42));
    read.textContent = next < 0 ? "rest" : `source ${next + 1}`;
    loop.wake();
  }
  bag.add(pointer(stage, { move: (p) => select(hit(p)), leave: () => select(-1) }));
  bag.add(() => svg.replaceChildren());
  return { set: (v) => { maxLift = v; }, destroy: bag.dispose };
}

hairline({
  name: "research-desk",
  means: "A journal turns source notes into plotted findings; selecting a source lifts its result.",
  rules: [1, 2, 3, 5, 8, 10],
  range: [8, 13, 18],
  tour: [[190, 151], [155, 169], [120, 186], null],
  mount,
});
