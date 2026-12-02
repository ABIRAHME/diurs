/**
 * A stack of field notes. The note under the pointer lifts and its neighbours
 * fan away, as a researcher follows one clue and compares it with the rest.
 */
const {
  Cam, clamp, facing, fillet, fit, hull, open, poly, proj, rad, ringAt, rrect, run, seg,
  tdone, tset, tval, tween, disposer, mk, place, pointer, reflect, register,
} = HL;

const N = 5, W = 86, H = 58, G = 15, TAB_W = 23, TAB_H = 7;
const REST = -10, BACK = -22, FWD = 17, LIFT = 18;
const X0 = -5, X1 = W + 5, Y0 = -8, Y1 = (N - 1) * G + 8, TRAY_H = 18, TRAY_W = 2.2;

const LR = (pts) => (pts[0][0] <= pts[pts.length - 1][0] ? pts : pts.slice().reverse());

function tray(P, front, outer, inner) {
  const far = [
    [poly(hull(ringAt(P, outer, 0).concat(ringAt(P, outer, TRAY_H)))), "sil"],
    [poly(ringAt(P, inner, TRAY_H)), "nf"],
    [open(ringAt(P, run(inner, (q) => !front(q)), 2.5)), "nf lo"],
  ];
  const iF = LR(ringAt(P, run(inner, front), TRAY_H));
  const oT = LR(ringAt(P, run(outer, front), TRAY_H));
  const oB = LR(ringAt(P, run(outer, front), 0));
  const near = [
    [poly([...iF, oT[oT.length - 1], ...oB.slice().reverse(), oT[0]]), "fo"],
    [open(oT), "nf lo"], [open(iF), "nf"],
    [open([oT[0], ...oB, oT[oT.length - 1]]), "nf sil"],
  ];
  return { far, near };
}

function card(i) {
  const tab = i % 2 === 0 ? 12 : 51;
  const shape = fillet(
    [[0, 0], [W, 0], [W, H], [tab + TAB_W, H], [tab + TAB_W, H + TAB_H], [tab, H + TAB_H], [tab, H], [0, H]],
    [1, 1, 3.2, 1.8, 2.4, 2.4, 1.8, 3.2],
  );
  return { tab, shape };
}

function pose(P, i, tab, shape, tilt, lift) {
  const yb = i * G, s = Math.sin(rad(tilt)), c = Math.cos(rad(tilt));
  const top = (u, v) => P(u, yb + v * s, v * c + lift);
  const base = (u, v) => P(u, yb + v * s - 2.4 * c, v * c + 2.4 * s + lift);
  const rules = [14, 23, 32, 41].map((v) => seg(top(7, v), top(W - 7, v))).join("");
  const dots = Array.from({ length: 3 }, (_, k) => top(tab + 7 + k * 5, H + TAB_H / 2));
  return { back: poly(shape.map((p) => base(p[0], p[1]))), face: poly(shape.map((p) => top(p[0], p[1]))), rules, dots };
}

function mount({ stage, svg, read }, value) {
  const bag = disposer();
  let stagger = value;
  const C = Cam(45, 0.5, 1.58);
  fit(C, [[X0, Y0, 0], [X1, Y1, 0], [X1, Y0, TRAY_H], [X0, Y1, 0], [X0, Y0, H + TAB_H], [X1, Y0, H + TAB_H + LIFT]], 200, 166);
  const P = proj(C), front = facing(C);
  const outer = rrect(X0, Y0, X1, Y1, 7, 6), inner = rrect(X0 + TRAY_W, Y0 + TRAY_W, X1 - TRAY_W, Y1 - TRAY_W, 4.8, 6);
  const paths = tray(P, front, outer, inner), group = mk("g", {}, svg);
  reflect(svg, group, P, front, outer, 0, 13);
  for (const [d, cls] of paths.far) mk("path", { d, class: cls }, group);
  const notes = [];
  for (let i = 0; i < N; i++) {
    const { tab, shape } = card(i), g = mk("g", {}, group);
    const back = mk("path", { class: "lo" }, g), face = mk("path", { class: "sil" }, g);
    const rules = mk("path", { class: "nf lo" }, g);
    const dots = Array.from({ length: 3 }, (_, k) => mk("circle", { r: 1.15, class: "dot " + (i === 2 && k === 1 ? "m" : "off") }, g));
    notes.push({ tab, shape, back, face, rules, dots, tilt: tween(REST), lift: tween(0) });
  }
  for (const [d, cls] of paths.near) mk("path", { d, class: cls }, group);

  function draw(note, i, tilt, lift) {
    const q = pose(P, i, note.tab, note.shape, tilt, lift);
    note.back.setAttribute("d", q.back); note.face.setAttribute("d", q.face); note.rules.setAttribute("d", q.rules);
    note.dots.forEach((dot, k) => place(dot, q.dots[k]));
  }
  const loop = register(stage, (_dt, now) => {
    let moving = false;
    notes.forEach((note, i) => {
      draw(note, i, tval(note.tilt, now), tval(note.lift, now));
      if (!tdone(note.tilt, now) || !tdone(note.lift, now)) moving = true;
    });
    return moving;
  });
  bag.add(loop.unregister);

  const top = (i) => P(W / 2, i * G + H * Math.sin(rad(REST)), H * Math.cos(rad(REST)));
  const c0 = top(0), c1 = top(1), d = [c1[0] - c0[0], c1[1] - c0[1]];
  const p0 = P(0, 0, 0), p1 = P(1, 0, 0), ex = [p1[0] - p0[0], p1[1] - p0[1]];
  const det = d[0] * ex[1] - d[1] * ex[0];
  function hit([x, y]) {
    const qx = x - c0[0], qy = y - c0[1];
    const s = (qx * ex[1] - qy * ex[0]) / det, r = (d[0] * qy - d[1] * qx) / det;
    if (Math.abs(r) > W / 2 + 7 || s < -0.5 || s > N + 1) return -1;
    return clamp(Math.round(s), 0, N - 1);
  }
  let active = -1;
  function select(next) {
    if (next === active) return;
    const now = performance.now(), from = next >= 0 ? next : active;
    active = next;
    notes.forEach((note, i) => {
      const delay = Math.abs(i - from) * stagger;
      tset(note.tilt, next < 0 ? REST : i < next ? BACK : i > next ? FWD : 0, now, delay);
      tset(note.lift, next === i ? LIFT : 0, now, delay);
      note.face.classList.toggle("hi", next === i);
      note.dots.forEach((dot, k) => dot.classList.toggle("m", next < 0 ? i === 2 && k === 1 : i === next && k === 1));
    });
    read.textContent = next < 0 ? "rest" : `note ${next + 1}`;
    loop.wake();
  }
  bag.add(pointer(stage, { move: (p) => select(hit(p)), leave: () => select(-1) }));
  bag.add(() => svg.replaceChildren());
  return { set: (v) => { stagger = v; }, destroy: bag.dispose };
}

hairline({
  name: "field-notes",
  means: "A stack of field notes: the chosen note lifts while the others fan away.",
  rules: [1, 2, 5, 8, 10],
  range: [0, 34, 78],
  tour: [[162, 155], [213, 132], [255, 160], null],
  mount,
});
