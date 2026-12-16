// Alur beli: pilih area (stadion 3D / daftar) → panel kursi naik dari bawah (atau jumlah orang untuk area berdiri) → ringkasan → bayar dengan hitung mundur.
// Validasi akhir tetap di server (BookingService); di sini hanya bantuan tampilan.
const form = document.querySelector('form.booking');
if (form) {
  const radios = [...form.querySelectorAll('input[name=ticket_id]')];
  const maps = [...form.querySelectorAll('.seatmap')], sheet = form.querySelector('dialog.sheet');
  const standing = form.querySelector('.standing'), qtyInput = standing.querySelector('input');
  const out = k => form.querySelector(`[data-out="${k}"]`);
  const rupiah = n => 'Rp' + n.toLocaleString('id-ID');

  function update() {
    const r = radios.find(x => x.checked), seated = r?.dataset.seated === '1', max = r ? +r.dataset.max : 0;
    maps.forEach(m => {
      const on = !!r && m.dataset.ticket === r.value; m.hidden = !on;
      if (!on) m.querySelectorAll('input:checked').forEach(i => { i.checked = false; });
    });
    standing.hidden = !r || seated;
    const picked = seated ? [...form.querySelectorAll('.seatmap:not([hidden]) input:checked')] : [];
    // batasi jumlah kursi sesuai max_qty; kursi yang sudah terisi tetap terkunci
    form.querySelectorAll('.seatmap:not([hidden]) input:not(:checked)').forEach(i => { i.disabled = i.dataset.taken === '1' || picked.length >= max; });
    qtyInput.max = max || 1;
    const qty = !r ? 0 : seated ? picked.length : Math.min(max, Math.max(0, +qtyInput.value || 0));
    out('area').textContent = out('zone').textContent = r ? r.dataset.name : '—';
    out('seats').textContent = !r ? '—' : seated ? (picked.map(i => i.dataset.code).join(', ') || `pilih maks. ${max}`) : 'Berdiri bebas';
    out('qty').textContent = qty;
    out('total').textContent = qty ? rupiah(qty * +r.dataset.price + 5000) : '—';
    const btn = out('submit'); if (btn) btn.disabled = !qty;
  }

  // Memilih area (klik di stadion 3D atau di daftar) membuka panel kursi; tutup dengan × atau Esc, pilihan tetap tersimpan
  form.addEventListener('click', e => { if (e.target.matches('input[name=ticket_id]') && !sheet.open) { update(); sheet.showModal(); } });
  sheet.querySelector('.sheet-close').addEventListener('click', () => sheet.close());
  sheet.addEventListener('click', e => { if (e.target === sheet) sheet.close(); }); // klik di luar panel
  form.addEventListener('change', update);
  form.addEventListener('input', update);
  update();
}

// Hitung mundur batas pembayaran (sisa detik dihitung server, jadi tidak bergantung jam perangkat)
document.querySelectorAll('[data-remaining]').forEach(el => {
  let s = +el.dataset.remaining;
  const btn = el.closest('form')?.querySelector('button');
  const tick = () => {
    el.textContent = s > 0 ? `${String(s / 60 | 0).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}` : 'habis';
    if (s <= 0) { if (btn) { btn.disabled = true; btn.textContent = 'Waktu bayar habis'; } clearInterval(timer); }
    s--;
  };
  const timer = setInterval(tick, 1000); tick();
});
