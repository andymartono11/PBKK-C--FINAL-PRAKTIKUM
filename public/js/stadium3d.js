// Langkah 1 beli tiket: stadion 3D sesuai venue event. Klik zona = memilih radio area yang sama, lalu booking.js membuka panel kursi.
// Daftar area di bawah kanvas tetap jadi jalur utama untuk keyboard/pembaca layar dan cadangan kalau 3D gagal dimuat.
const wrap = document.querySelector('.stadium3d');
if (wrap) init().catch(() => wrap.remove());

// Denah tiap venue, disederhanakan dari data publik (Wikipedia, StadiumDB, berita). Lapangan konser sama di semua venue;
// yang beda: oval + lintasan atletik vs persegi mepet lapangan, jumlah tingkat tribun [anak tangga, tinggi], dan atap.
// shortcut: venue dikenali dari nama di kolom venue; venue lain memakai GENERIC. Tambah entri di sini untuk venue baru.
const VENUES = [
  {match: /bung tomo/i, name: 'Stadion Gelora Bung Tomo', note: 'Oval · lintasan atletik 8 jalur · tribun satu tingkat · atap di tribun utama', oval: true, tiers: [[6, 2.6]], roof: 'main'},
  {match: /jakarta international|\bJIS\b/i, name: 'Jakarta International Stadium', note: 'Stadion sepak bola tanpa lintasan · tribun 3 tingkat mepet lapangan · atap buka-tutup', oval: false, tiers: [[3, 1.1], [3, 1.3], [4, 1.9]], roof: 'ring'},
  {match: /lautan api|GBLA/i, name: 'Stadion Gelora Bandung Lautan Api', note: 'Oval · lintasan atletik · tribun 2 tingkat · atap keliling', oval: true, tiers: [[4, 1.4], [3, 1.4]], roof: 'ring'},
  {match: /mandala krida/i, name: 'Stadion Mandala Krida', note: 'Oval · lintasan atletik · tribun satu tingkat rendah · atap hanya di tribun utama', oval: true, tiers: [[4, 1.2]], roof: 'main'},
];
const GENERIC = {name: '', note: '', oval: false, tiers: [[4, 1.4]], roof: null};

async function init() {
  const THREE = await import('https://cdn.jsdelivr.net/npm/three@0.170.0/build/three.module.js');
  const canvas = wrap.querySelector('canvas'), labels = wrap.querySelector('.labels');
  const radios = [...document.querySelectorAll('input[name=ticket_id]')];
  const byName = Object.fromEntries(radios.map(r => [r.dataset.name, r]));
  const clamp = (x, a, b) => Math.min(b, Math.max(a, x));
  const V = VENUES.find(v => v.match.test(wrap.dataset.venue || '')) || GENERIC;

  const renderer = new THREE.WebGLRenderer({canvas, antialias: true, alpha: true});
  renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(36, 1, .1, 300);
  scene.add(new THREE.HemisphereLight(0xffffff, 0x1a1a1a, 1.5));
  const sun = new THREE.DirectionalLight(0xffffff, 1.8); sun.position.set(-8, 18, 12); scene.add(sun);

  const PW = 5, PL = 7, zCut = -PL; // lapangan 10 x 14, panggung di ujung z negatif; tribun di belakang panggung ditutup
  const glow = new THREE.PointLight(0xd7141a, 60, 30); glow.position.set(0, 5, -PL - 1); scene.add(glow);
  const mat = (color, extra = {}) => new THREE.MeshStandardMaterial({color, roughness: .85, ...extra});
  const box = (w, h, d, m, x, y, z) => { const b = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), m); b.position.set(x, y, z); return b; };
  const noHit = o => { o.traverse(c => { c.raycast = () => {}; }); return o; }; // hiasan (garis, atap, lintasan) tidak ikut dihitung saat klik
  const edges = (mesh, color) => { mesh.add(noHit(new THREE.LineSegments(new THREE.EdgesGeometry(mesh.geometry, 30), new THREE.LineBasicMaterial({color})))); return mesh; };

  const ground = new THREE.Mesh(new THREE.PlaneGeometry(120, 120), mat(0x0c0c0c)); ground.rotation.x = -Math.PI / 2; scene.add(noHit(ground));
  const pitch = new THREE.Mesh(new THREE.PlaneGeometry(PW * 2, PL * 2), mat(0x191919)); pitch.rotation.x = -Math.PI / 2; pitch.position.y = .01; scene.add(noHit(pitch));
  scene.add(noHit(box(6.5, .6, 1.6, mat(0xf5f5f3), 0, .3, -PL + .9)));                                            // panggung
  scene.add(noHit(box(7.5, 2.6, .15, mat(0x111111, {emissive: 0xd7141a, emissiveIntensity: .45}), 0, 2.3, -PL - .1))); // layar

  // Keliling tribun = persegi bersudut tumpul yang diperbesar sejauh d. Oval: sudutnya setengah lingkaran (mengelilingi lintasan).
  const base = V.oval ? {hw: 7.2, hd: 10.7, r: 7.2} : {hw: PW + .5, hd: PL + .5, r: 1.2};
  function ring(d) { // titik keliling searah jarum jam mulai dari tengah sisi panggung, dirapatkan tiap ±.15 supaya potongan rata
    const hw = base.hw + d, hd = base.hd + d, r = Math.min(base.r + d, hw), cx = hw - r, cz = hd - r, raw = [{x: 0, z: -hd}];
    [[cx, -cz], [cx, cz], [-cx, cz], [-cx, -cz]].forEach(([ox, oz], q) => {
      for (let i = 0; i <= 8; i++) { const t = -Math.PI / 2 + (q + i / 8) * Math.PI / 2; raw.push({x: ox + r * Math.cos(t), z: oz + r * Math.sin(t)}); }
    });
    raw.push({x: 0, z: -hd});
    const pts = [];
    raw.forEach((p, i) => { const q = raw[i + 1]; pts.push(p); if (!q) return;
      const n = Math.floor(Math.hypot(q.x - p.x, q.z - p.z) / .15); for (let k = 1; k < n; k++) pts.push({x: p.x + (q.x - p.x) * k / n, z: p.z + (q.z - p.z) * k / n}); });
    return pts;
  }
  const split = pts => { // bagian yang dijual (tribun U) dan bagian di belakang panggung (ditutup)
    const head = [], mid = [], tail = []; pts.forEach(p => (p.z > zCut ? mid : mid.length ? tail : head).push(p));
    return {open: mid, closed: tail.concat(head)};
  };
  const v2 = p => new THREE.Vector2(p.x, -p.z); // koordinat bentuk: y = -z dunia
  function solid(shape, h, y0, m) {
    const g = new THREE.ExtrudeGeometry(shape, {depth: h, bevelEnabled: false, curveSegments: 1}); g.rotateX(-Math.PI / 2); g.translate(0, y0, 0);
    return new THREE.Mesh(g, m);
  }
  const band = (outer, inner, h, m) => { const s = new THREE.Shape(outer.map(v2)); [...inner].reverse().forEach(p => s.lineTo(p.x, -p.z)); return solid(s, h, 0, m); };
  const loop = (d0, d1, h, y0, m) => { const s = new THREE.Shape(ring(d1).map(v2)); s.holes.push(new THREE.Path(ring(d0).map(v2))); return solid(s, h, y0, m); };

  // Tribun bertingkat: tiap anak tangga = pita setinggi h; antar tingkat ada celah selasar
  const tribun = new THREE.Group(), STEP = .55, shades = [0x5c5c5c, 0x4e4e4e, 0x686868];
  let off = 0, y = 0, inner = split(ring(0));
  V.tiers.forEach(([n, H], t) => {
    if (t) { y += .3; off += .15; inner = split(ring(off)); }
    for (let i = 0; i < n; i++) {
      const h = y + (i + 1) / n * H, outer = split(ring(off + STEP));
      tribun.add(edges(band(outer.open, inner.open, h, mat(shades[t % 3])), 0x161616));
      scene.add(noHit(band(outer.closed, inner.closed, h, mat(0x232323)))); // belakang panggung: tidak dijual
      inner = outer; off += STEP;
    }
    y += H;
  });
  const top = y, depth = off;
  if (V.oval) scene.add(noHit(loop(-1.1, -.2, .02, .005, mat(0x6e2620))));                                      // lintasan atletik
  const glass = () => new THREE.MeshStandardMaterial({color: 0xf5f5f3, transparent: true, opacity: .14, depthWrite: false, side: THREE.DoubleSide});
  if (V.roof === 'ring') scene.add(noHit(loop(depth * .3, depth + .3, .08, top + .6, glass())));               // atap keliling
  if (V.roof === 'main') { const w = depth * .8; scene.add(noHit(box(w, .08, 2 * (base.hd - base.r) + 5, glass(), -(base.hw + depth + .3 - w / 2), top + .6, 0))); } // atap tribun utama (barat)

  const plat = edges(box(6, .2, 2, mat(0xf5f5f3), 0, .1, -PL + 2.8), 0x0c0c0c);
  const vip = edges(box(7.6, .2, 1.8, mat(0xd7141a), 0, .1, -1.8), 0x0c0c0c);
  const fest = edges(box(8.4, .1, 5.6, mat(0x2a2a2a), 0, .05, 2.4), 0xf0383e);

  // Hubungkan objek 3D dengan radio area (nama kategori sama) + label HTML yang mengikuti posisinya
  const zones = [];
  [['Platinum', plat, [0, .5, -PL + 2.8]], ['VIP', vip, [0, .5, -1.8]], ['Festival', fest, [0, .4, 2.4]], ['Tribun', tribun, [0, top * .6, base.hd + depth / 2]]].forEach(([name, obj, at]) => {
    scene.add(obj);
    const radio = byName[name];
    const fade = () => obj.traverse(o => { if (o.material) { o.material.color.set(0x3a3a3a); o.material.transparent = true; o.material.opacity = .3; } });
    if (!radio) { fade(); return; }
    const el = document.createElement('div'); el.className = 'label'; // label hanya tulisan; klik tembus ke kanvas supaya label tidak menutupi zona lain
    el.innerHTML = `<b>${name}</b><span>${radio.disabled ? 'Sold out' : radio.closest('label').querySelector('em').textContent}</span>`;
    if (radio.disabled) { el.classList.add('off'); fade(); } // habis: abu-abu pudar + label dicoret, tidak bisa dipilih
    labels.append(el);
    zones.push({name, obj, radio, el, at: new THREE.Vector3(...at), base: obj.position.y, lift: 0});
  });
  const stageLabel = document.createElement('div'); stageLabel.className = 'label stage'; stageLabel.textContent = 'Panggung'; labels.append(stageLabel);
  const stageAt = new THREE.Vector3(0, 3.9, -PL - .1); // di atas layar panggung supaya tidak menumpuk label Platinum
  if (V.name) { const note = document.createElement('p'); note.className = 'venue-note'; note.innerHTML = `<b>${V.name}</b>${V.note}`; wrap.append(note); }

  // Kamera mengorbit lapangan; geser kiri/kanan untuk memutar. Jarak kamera mengikuti ukuran stadion.
  const E = Math.max(base.hw, base.hd) + depth;
  let yaw = .35, targetYaw = 0, radius = 16, tilt = .62, hover = null, drag = null;
  const ray = new THREE.Raycaster(), ndc = new THREE.Vector2();
  function zoneAt(e) {
    const r = canvas.getBoundingClientRect(); ndc.set((e.clientX - r.left) / r.width * 2 - 1, -(e.clientY - r.top) / r.height * 2 + 1);
    ray.setFromCamera(ndc, camera);
    const hit = ray.intersectObjects(zones.map(z => z.obj), true)[0];
    return hit && zones.find(z => { let o = hit.object; while (o) { if (o === z.obj) return true; o = o.parent; } return false; });
  }
  canvas.addEventListener('pointerdown', e => { drag = {x: e.clientX, yaw: targetYaw, moved: false}; canvas.setPointerCapture(e.pointerId); });
  canvas.addEventListener('pointermove', e => {
    if (drag) { const dx = e.clientX - drag.x; if (Math.abs(dx) > 5) drag.moved = true; if (drag.moved) targetYaw = clamp(drag.yaw - dx * .006, -1, 1); return; }
    hover = zoneAt(e); canvas.style.cursor = hover ? (hover.radio.disabled ? 'not-allowed' : 'pointer') : 'grab';
  });
  canvas.addEventListener('pointerup', e => { if (drag && !drag.moved) { const z = zoneAt(e); if (z && !z.radio.disabled) z.radio.click(); } drag = null; });
  canvas.addEventListener('pointerleave', () => { hover = null; });

  function layout() {
    const w = wrap.clientWidth, h = wrap.clientHeight; renderer.setSize(w, h, false);
    camera.aspect = w / h; camera.updateProjectionMatrix();
    radius = E * 1.7 * (camera.aspect < 1.3 ? Math.max(1, 1.15 / camera.aspect) : Math.max(1, 1.8 / camera.aspect)); // layar sempit: kamera mundur supaya seluruh stadion terlihat
    tilt = camera.aspect < 1.3 ? 1.25 : .95; // dan lebih dari atas supaya label zona tidak bertumpuk
  }
  new ResizeObserver(layout).observe(wrap); layout();

  const v = new THREE.Vector3(), place = (el, p) => {
    v.copy(p).project(camera);
    el.style.transform = `translate(${(v.x + 1) / 2 * wrap.clientWidth}px,${(1 - v.y) / 2 * wrap.clientHeight}px) translate(-50%,-50%)`; // label tepat di tengah zonanya
  };
  let visible = true; new IntersectionObserver(([e]) => { visible = e.isIntersecting; }).observe(wrap);
  renderer.setAnimationLoop(() => {
    if (!visible) return;
    yaw += (targetYaw - yaw) * .08;
    camera.position.set(Math.sin(yaw) * radius, radius * tilt, Math.cos(yaw) * radius);
    camera.lookAt(0, 0, 2.2);
    const picked = radios.find(r => r.checked);
    zones.forEach(z => {
      const on = picked === z.radio, target = z.radio.disabled ? 0 : on ? .45 : hover === z ? .22 : 0; // zona terpilih/ditunjuk terangkat
      z.lift += (target - z.lift) * .15; z.obj.position.y = z.base + z.lift;
      z.el.classList.toggle('on', on);
      place(z.el, v.copy(z.at).setY(z.at.y + z.lift));
    });
    place(stageLabel, stageAt);
    renderer.render(scene, camera);
  });
}
