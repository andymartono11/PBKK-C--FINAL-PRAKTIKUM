// Section "The Music" di halaman utama: sampul album + piringan hitam Dewa 19 yang bergerak mengikuti scroll.
// Teks & progress jalan tanpa 3D; Three.js dimuat terpisah, jadi kalau gagal (offline/WebGL mati) teks tetap tampil.
const hero = document.querySelector('.vinyl');
if (hero) {
  const stage = hero.querySelector('.stage'), canvas = hero.querySelector('canvas');
  const {photo, year, date, city} = hero.dataset;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const chs = [...hero.querySelectorAll('.ch')], bar = hero.querySelector('.bar i'), time = hero.querySelector('.time');
  const vplayer = hero.querySelector('.vplayer'), vframe = vplayer.querySelector('iframe'), songs = [...hero.querySelectorAll('[data-clip]')];
  let setCover = () => {}; // diisi init3d: ganti label piringan dengan sampul album lagu yang diputar

  // Pick a song: video klip YouTube diputar di tengah section ini; 3D mengecil ke kanan (lihat draw3d)
  function play(btn) {
    vframe.src = btn ? `https://www.youtube-nocookie.com/embed/${btn.dataset.clip}?rel=0&autoplay=1` : 'about:blank';
    vplayer.hidden = !btn; hero.classList.toggle('playing', !!btn);
    songs.forEach(b => b.setAttribute('aria-pressed', b === btn));
    setCover(btn && btn.dataset.cover);
  }
  songs.forEach(b => b.addEventListener('click', () => play(b)));
  vplayer.querySelector('.vclose').addEventListener('click', () => play(null));
  const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
  const smooth = (a, b, x) => { const t = clamp((x - a) / (b - a)); return t * t * (3 - 2 * t); };
  const lerp = (a, b, t) => a + (b - a) * t;

  function text(p) {
    const op = [smooth(.72, .86, p)]; // setlist muncul di bawah piringan setelah piringan kembali ke tengah
    [...chs, vplayer].forEach((el, i) => { const o = op[0]; el.style.opacity = o; el.style.pointerEvents = o > .5 ? 'auto' : 'none'; if (i < chs.length) el.style.translate = `0 ${(1 - o) * 24}px`; });
    const s = p * 199; bar.style.width = p * 100 + '%';
    time.textContent = `0${s / 60 | 0}:${String(s % 60 | 0).padStart(2, '0')} / 03:19`;
  }

  let sp = 0, draw3d = null, last = performance.now();
  (function frame(now) {
    const r = hero.getBoundingClientRect(), p = clamp(-r.top / (r.height - innerHeight)), dt = Math.min(.05, (now - last) / 1000); last = now;
    sp = reduce ? p : sp + (p - sp) * .12;
    text(sp);
    if (draw3d && r.bottom > 0) draw3d(sp, dt);
    requestAnimationFrame(frame);
  })(last);

  init3d().catch(() => canvas.remove());

  async function init3d() {
    const THREE = await import('https://cdn.jsdelivr.net/npm/three@0.170.0/build/three.module.js');
    const INK = '#0a0a0a', PAPER = '#f5f5f3', ACCENT = '#d7141a', F_LOGO = '"Willow Light"', F_DISPLAY = 'Inter';
    const setFont = (g, css) => { g.font = css; };

    // Logo seperti aslinya: D besar, kolom E kecil di atas kotak 19, lalu WA (huruf Willow). Mengembalikan lebar total.
    function logo(g, x, y, size, ink, boxBg, boxInk, center = false) {
      const at = s => `${s}px ${F_LOGO}`;
      setFont(g, at(size)); const cap = g.measureText('D').actualBoundingBoxAscent, wD = g.measureText('D').width, wWA = g.measureText('WA').width;
      const gap = cap * .04, half = (cap - gap) / 2, es = size * half / cap; // tinggi E = setengah tinggi huruf besar
      setFont(g, at(es)); const wE = g.measureText('E').width;
      const bs = es * .62; setFont(g, at(bs)); const m19 = g.measureText('19');
      const colW = Math.max(wE, m19.width + bs * .3), total = wD + colW + wWA + gap * 2, x0 = center ? x - total / 2 : x, cx = x0 + wD + gap;
      g.textAlign = 'left'; g.fillStyle = ink;
      setFont(g, at(size)); g.fillText('D', x0, y); g.fillText('WA', cx + colW + gap, y);
      setFont(g, at(es)); g.fillText('E', cx + (colW - wE) / 2, y - cap + half);
      const by = y - half; g.fillStyle = boxBg; g.fillRect(cx, by, colW, half);
      setFont(g, at(bs)); g.fillStyle = boxInk; g.fillText('19', cx + (colW - m19.width) / 2, by + (half + m19.actualBoundingBoxAscent) / 2);
      return total;
    }
    const fitLogo = (g, x, y, maxW, maxSize, ...rest) => {
      const w = logo(document.createElement('canvas').getContext('2d'), 0, 0, 100, '#000', '#000', '#000');
      logo(g, x, y, Math.min(maxSize, 100 * maxW / w), ...rest);
    };
    const hex = h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16));
    const mk = n => { const c = document.createElement('canvas'); c.width = c.height = n; return [c, c.getContext('2d')]; };
    function duotone(img, dark, light) {
      const c = document.createElement('canvas'); c.width = img.naturalWidth; c.height = img.naturalHeight;
      const x = c.getContext('2d'); x.drawImage(img, 0, 0);
      const d = x.getImageData(0, 0, c.width, c.height), p = d.data, a = hex(dark), b = hex(light);
      for (let i = 0; i < p.length; i += 4) {
        const l = clamp(((p[i] * .3 + p[i + 1] * .59 + p[i + 2] * .11) / 255 - .1) * 1.3);
        for (let k = 0; k < 3; k++) p[i + k] = a[k] + (b[k] - a[k]) * l;
      }
      x.putImageData(d, 0, 0); return c;
    }
    function sleeveFront(img) {
      const [c, g] = mk(1024); g.fillStyle = PAPER; g.fillRect(0, 0, 1024, 1024);
      setFont(g, `600 20px ${F_DISPLAY}`); g.fillStyle = INK; g.letterSpacing = '5px';
      g.fillText('TIKETIN RECORDS', 60, 80); g.textAlign = 'right'; g.fillText(`LP · ${year}`, 964, 80); g.textAlign = 'left';
      const ph = duotone(img, INK, PAPER), rw = 904, rh = 600; g.drawImage(ph, 0, 0, ph.width, ph.width * rh / rw, 60, 110, rw, rh);
      g.letterSpacing = '0px'; setFont(g, `500 80px ${F_DISPLAY}`); g.fillStyle = PAPER; g.fillText('live in concert', 84, 686);
      fitLogo(g, 60, 992, 904, 270, INK, ACCENT, PAPER); // Willow sangat ramping: batasi tinggi agar tidak menabrak foto
      return c;
    }
    function sleeveBack() {
      const [c, g] = mk(1024); g.fillStyle = INK; g.fillRect(0, 0, 1024, 1024);
      g.letterSpacing = '5px'; setFont(g, `600 22px ${F_DISPLAY}`); g.fillStyle = ACCENT; g.fillText('SIDE A — SETLIST CONTOH', 70, 110);
      ['Kangen', 'Kamulah Satu-satunya', 'Pupus', 'Separuh Nafas', 'Roman Picisan'].forEach((s, i) => {
        g.letterSpacing = '2px'; setFont(g, `600 22px ${F_DISPLAY}`); g.fillStyle = '#8c8c8c'; g.fillText(String(i + 1).padStart(2, '0'), 70, 214 + i * 120);
        g.letterSpacing = '0px'; setFont(g, `600 76px ${F_DISPLAY}`); g.fillStyle = PAPER; g.fillText(s, 150, 222 + i * 120);
      });
      g.letterSpacing = '3px'; setFont(g, `600 18px ${F_DISPLAY}`); g.fillStyle = '#8c8c8c'; g.fillText('BUKAN SETLIST RESMI', 70, 950);
      return c;
    }
    function record(cover) {
      const N = 1024, R = N / 2, [c, g] = mk(N);
      g.fillStyle = '#0b0b0b'; g.beginPath(); g.arc(R, R, R, 0, 7); g.fill();
      for (let r = R * .36; r < R * .985; r += 2.2) {
        const gap = [.5, .62, .74, .86].some(t => Math.abs(r / R - t) < .008);
        g.strokeStyle = gap ? '#262626' : (r | 0) % 3 ? '#121212' : '#0e0e0e'; g.lineWidth = gap ? 3 : 1.2;
        g.beginPath(); g.arc(R, R, r, 0, 7); g.stroke();
      }
      if (cover) { // label = sampul album, dipotong bulat
        g.save(); g.beginPath(); g.arc(R, R, R * .33, 0, 7); g.clip(); g.drawImage(cover, R * .67, R * .67, R * .66, R * .66); g.restore();
        g.fillStyle = '#0b0b0b'; g.beginPath(); g.arc(R, R, 9, 0, 7); g.fill(); return c;
      }
      g.fillStyle = ACCENT; g.beginPath(); g.arc(R, R, R * .33, 0, 7); g.fill();
      fitLogo(g, R, R + 34, R * .52, 130, INK, INK, PAPER, true);
      g.fillStyle = INK; g.textAlign = 'center'; setFont(g, `500 30px ${F_DISPLAY}`); g.fillText(`live ${year} — side a`, R, R + 76);
      setFont(g, `600 15px ${F_DISPLAY}`);
      const ring = ['TIKETIN RECORDS', '33⅓ RPM', city, date].filter(Boolean).join(' · ').toUpperCase() + ' · ', rr = R * .27;
      [...ring].forEach((ch, i) => {
        const a = i / ring.length * Math.PI * 2 - Math.PI / 2;
        g.save(); g.translate(R + Math.cos(a) * rr, R + Math.sin(a) * rr); g.rotate(a + Math.PI / 2); g.fillText(ch, 0, 0); g.restore();
      });
      g.fillStyle = '#0b0b0b'; g.beginPath(); g.arc(R, R, 9, 0, 7); g.fill();
      return c;
    }
    function sheen() { // kilap statis (tidak ikut berputar), terlihat seperti pantulan lampu di alur piringan
      const N = 512, R = N / 2, [c, g] = mk(N), cg = g.createConicGradient(-.6, R, R);
      [[0, 0], [.07, .22], [.14, 0], [.5, 0], [.57, .22], [.64, 0], [1, 0]].forEach(([s, a]) => cg.addColorStop(s, `rgba(255,255,255,${a})`));
      g.fillStyle = cg; g.beginPath(); g.arc(R, R, R * .985, 0, 7); g.fill();
      g.globalCompositeOperation = 'destination-out'; g.beginPath(); g.arc(R, R, R * .34, 0, 7); g.fill();
      return c;
    }

    const img = new Image(); img.src = photo;
    await Promise.all([img.decode(), document.fonts.load(`100px ${F_LOGO}`), document.fonts.load(`600 20px ${F_DISPLAY}`)]);

    const renderer = new THREE.WebGLRenderer({canvas, antialias: true, alpha: true});
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2)); renderer.toneMapping = THREE.ACESFilmicToneMapping;
    const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(35, 1, .1, 100); camera.position.set(0, 0, 10);
    // tanpa scene.environment & tanpa directional light: keduanya bikin piringan hitam terlihat abu-abu
    scene.add(new THREE.HemisphereLight(0xffffff, 0x111111, 1.6));
    const key = new THREE.PointLight(0xffffff, 70, 30); key.position.set(-6, 5, 4); scene.add(key);
    const tex = c => { const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = renderer.capabilities.getMaxAnisotropy(); return t; };

    const S = 3.2, VR = 1.5, VD = .025, SLIDE = 2.5, root = new THREE.Group(); scene.add(root);
    const edge = new THREE.MeshStandardMaterial({color: 0xe6e6e6, roughness: .9});
    const sleeve = new THREE.Mesh(new THREE.BoxGeometry(S, S, .05), [edge, edge, edge, edge,
      new THREE.MeshStandardMaterial({map: tex(sleeveFront(img)), roughness: .85}),
      new THREE.MeshStandardMaterial({map: tex(sleeveBack()), roughness: .85})]);
    root.add(sleeve);
    const vinyl = new THREE.Group(); vinyl.rotation.order = 'YXZ'; root.add(vinyl);
    const disc = new THREE.Group(); vinyl.add(disc);
    disc.add(new THREE.Mesh(new THREE.CylinderGeometry(VR, VR, VD, 128), new THREE.MeshStandardMaterial({color: 0x0b0b0b, roughness: .28})));
    const faceGeo = new THREE.CircleGeometry(VR, 128); faceGeo.rotateX(-Math.PI / 2);
    const face = new THREE.Mesh(faceGeo, new THREE.MeshStandardMaterial({map: tex(record()), roughness: .28}));
    face.position.y = VD / 2 + .001; disc.add(face);
    const label0 = face.material.map, back = face.clone(); // back berbagi material dengan face, jadi ganti label cukup sekali
    let want = null;
    setCover = url => {
      want = url;
      if (face.material.map !== label0) face.material.map.dispose();
      if (!url) { face.material.map = label0; return; }
      const im = new Image(); im.crossOrigin = 'anonymous';
      im.onload = () => { if (want !== url) return; if (face.material.map !== label0) face.material.map.dispose(); face.material.map = tex(record(im)); };
      im.src = url; // gagal dimuat (offline): label tetap logo
    }; back.rotation.x = Math.PI; back.position.y = -VD / 2 - .001; disc.add(back);
    const gl = new THREE.Mesh(faceGeo, new THREE.MeshBasicMaterial({map: tex(sheen()), transparent: true, blending: THREE.AdditiveBlending, depthWrite: false}));
    gl.position.y = VD / 2 + .003; vinyl.add(gl);

    let upY = 0, k = 1, sideX = 0, sideY = 0, playT = 0; // seberapa tinggi piringan naik di akhir supaya setlist muat di bawahnya
    function layout() {
      const w = stage.clientWidth, h = stage.clientHeight; renderer.setSize(w, h, false); camera.aspect = w / h; camera.updateProjectionMatrix();
      const vh = 2 * camera.position.z * Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)), vw = vh * camera.aspect;
      k = Math.min(1.05, vh * .5 / S, vw * .9 / (S + 2 * SLIDE)); sideX = vw * .4; sideY = vh * .16; // sejajar tengah video // sampul + piringan yang keluar ke kanan harus muat selebar layar
      root.scale.setScalar(k); upY = vh * (w < 760 ? .2 : .14) / k;
    }
    addEventListener('resize', layout); layout();

    const m = {x: 0, y: 0}, sm = {x: 0, y: 0}, YAW = -.22, dir = [Math.cos(YAW), -Math.sin(YAW)];
    if (!reduce) addEventListener('pointermove', e => { m.x = e.clientX / innerWidth * 2 - 1; m.y = e.clientY / innerHeight * 2 - 1; });
    let spin = 0;
    draw3d = (p, dt) => {
      const a = smooth(.06, .36, p), b = smooth(.42, .72, p);
      // 1) sampul sendirian di tengah  2) piringan keluar ke kanan (sampul bergeser ke kiri supaya pasangan tetap di tengah)
      // 3) piringan ke tengah atas menghadap kamera, sampul mundur ke belakang-kanan; setlist muncul di bawahnya
      const sx = -a * SLIDE / 2;
      sleeve.position.set(lerp(sx, 1.3, b), b * (upY + .5), -b * 2.6);
      sleeve.rotation.set(0, YAW + b * .5, b * .06);
      const out = a * SLIDE, ox = sx + dir[0] * out, oz = dir[1] * out - .04;
      vinyl.position.set(lerp(ox, 0, b), b * upY, lerp(oz, .3, b));
      vinyl.rotation.set(Math.PI / 2 - b * .28, YAW * (1 - b), 0);
      if (!reduce) spin += dt * (.25 + smooth(.05, .4, p) * 3.2);
      disc.rotation.y = -spin;
      sm.x += (m.x - sm.x) * .05; sm.y += (m.y - sm.y) * .05;
      root.rotation.set(sm.y * .12, sm.x * .2, 0);
      // video diputar: seluruh 3D mengecil & bergeser ke kanan, video di tengah
      playT += ((hero.classList.contains('playing') ? 1 : 0) - playT) * (reduce ? 1 : .08);
      root.scale.setScalar(k * (1 - .5 * playT)); root.position.set(playT * sideX, playT * (sideY - upY * k * .5), 0);
      renderer.render(scene, camera);
    };
  }
}

// Video hero: tombol jeda (video bergerak >5 detik wajib bisa dihentikan) dan hormati "kurangi animasi".
// Kalau video gagal dimuat, poster (frame pertama klip) tetap tampil dan tombol tidak muncul.
const video = document.querySelector('.vm-video');
if (video) {
  const btn = document.querySelector('.vm-pause');
  const label = () => { btn.textContent = video.paused ? 'Putar video' : 'Jeda video'; };
  video.addEventListener('playing', () => { btn.hidden = false; label(); });
  video.addEventListener('pause', label);
  btn.addEventListener('click', () => { if (video.paused) video.play(); else video.pause(); });
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) { video.removeAttribute('autoplay'); video.pause(); }
}


// Galeri foto biografi: klik foto = zoom dari kotaknya ke tengah layar (lightbox). Klik di mana saja / Esc / × untuk menutup.
const lightbox = document.querySelector('.lightbox');
if (lightbox) {
  const big = lightbox.querySelector('img');
  document.querySelectorAll('.marquee .ph').forEach(ph => ph.addEventListener('click', async () => {
    big.src = ph.dataset.full; big.alt = ph.querySelector('img').alt;
    await big.decode().catch(() => {});
    lightbox.showModal();
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const a = ph.getBoundingClientRect(), b = big.getBoundingClientRect(); // mulai dari posisi & ukuran kotak kolase
    big.animate([{transform: `translate(${a.left + a.width / 2 - b.left - b.width / 2}px,${a.top + a.height / 2 - b.top - b.height / 2}px) scale(${a.width / b.width})`, opacity: .6}, {transform: 'none', opacity: 1}],
      {duration: 420, easing: 'cubic-bezier(.2,.8,.2,1)'});
  }));
  lightbox.addEventListener('click', () => lightbox.close());
}
