'use strict';

// ---------- Suara ----------
let audio;
function siapkanSuara() {
  audio ??= new (window.AudioContext || window.webkitAudioContext)();
  audio.resume();
}
function bunyikan() {
  if (!audio) return;
  [[0, 659], [.22, 523]].forEach(([mulai, nada]) => {
    const o = audio.createOscillator(), g = audio.createGain(), t = audio.currentTime + mulai;
    o.frequency.value = nada;
    g.gain.setValueAtTime(.0001, t);
    g.gain.exponentialRampToValueAtTime(.4, t + .02);
    g.gain.exponentialRampToValueAtTime(.0001, t + .7);
    o.connect(g).connect(audio.destination);
    o.start(t);
    o.stop(t + .75);
  });
}
// Hanya bicara bila perangkat punya suara Indonesia; suara bahasa lain membuat nomor sulit dipahami.
function ucapkan(kalimat) {
  const suara = window.speechSynthesis?.getVoices().find(v => /^(id|in)\b/i.test(v.lang));
  if (!audio || !suara) return;
  const u = new SpeechSynthesisUtterance(kalimat);
  u.voice = suara;
  u.lang = suara.lang;
  u.rate = .9;
  setTimeout(() => speechSynthesis.speak(u), 900);
}
window.speechSynthesis?.getVoices();

// ---------- Panggilan baru: di layar TV dan di tiket pelanggan ----------
const pernah = new Set();
function periksaPanggilan(pertama) {
  document.querySelectorAll('[data-panggilan]').forEach(p => {
    const id = p.dataset.panggilan;
    if (!id || pernah.has(id)) return;
    pernah.add(id);
    if (pertama) return;
    bunyikan();
    if (p.dataset.ucap) ucapkan(p.dataset.ucap);
    else navigator.vibrate?.([400, 150, 400, 150, 400]);
  });
  const judul = document.querySelector('[data-judul]');
  if (judul) document.title = judul.dataset.judul;
}
periksaPanggilan(true);

// ---------- Bagian yang memperbarui diri ----------
document.querySelectorAll('[data-segar]').forEach(k => {
  const alamat = new URL(location.href);
  alamat.searchParams.set('bagian', '1');
  const putus = k.nextElementSibling;
  const jeda = k.dataset.segar * 1000;
  let lama = null, status = k.querySelector('[data-status]')?.dataset.status;
  async function segarkan() {
    try {
      const r = await fetch(alamat, { cache: 'no-store', signal: AbortSignal.timeout(10000) });
      if (r.redirected) return location.reload(); // sesi habis
      if (!r.ok) throw new Error(r.status);
      const isi = await r.text();
      putus.hidden = true;
      // Jangan mengganti tombol yang sedang dikonfirmasi.
      if (isi !== lama && !document.querySelector('dialog[open]')) {
        const fokus = k.contains(document.activeElement) ? document.activeElement.id : '';
        k.innerHTML = isi;
        lama = isi;
        if (fokus) document.getElementById(fokus)?.focus();
        periksaPanggilan(false);
        const kini = k.querySelector('[data-status]')?.dataset.status;
        if (kini !== status && ['selesai', 'lewat', 'batal'].includes(kini)) return location.reload();
        if (kini !== status) document.querySelector('.tiket-aksi form')?.toggleAttribute('hidden', kini !== 'menunggu');
        status = kini;
      }
    } catch {
      putus.hidden = false;
    }
    setTimeout(segarkan, jeda);
  }
  setTimeout(segarkan, jeda);
});

// ---------- Layar TV ----------
document.querySelector('[data-mulai]')?.addEventListener('click', async e => {
  siapkanSuara();
  bunyikan();
  e.currentTarget.hidden = true;
  document.documentElement.requestFullscreen?.().catch(() => {});
  const jagaLayar = () => navigator.wakeLock?.request('screen').catch(() => {});
  jagaLayar();
  document.addEventListener('visibilitychange', () => { if (!document.hidden) jagaLayar(); });
});
const jam = document.querySelector('[data-jam]');
if (jam) setInterval(() => { jam.textContent = new Date().toLocaleTimeString('en-GB', { timeZone: jam.dataset.jam, hour: '2-digit', minute: '2-digit' }); }, 1000);

document.querySelector('[data-bunyi]')?.addEventListener('click', e => {
  siapkanSuara();
  bunyikan();
  e.currentTarget.lastChild.textContent = 'Bunyi aktif';
  e.currentTarget.classList.add('dikirim');
});

// ---------- Modal dan konfirmasi ----------
document.addEventListener('click', e => {
  const buka = e.target.closest('[data-modal]');
  if (buka) document.getElementById(buka.dataset.modal).showModal();
  e.target.closest('[data-tutup]')?.closest('dialog').close();
});

// Pengganti confirm(): kalimat pertama menjadi judul, sisanya penjelasan.
function yakin(tanya, tombol) {
  return new Promise(selesai => {
    const [, judul, isi] = tanya.match(/^(.*?\?)\s*(.*)$/s) ?? [, tanya, ''];
    const d = document.createElement('dialog');
    d.className = 'modal konfirmasi';
    d.innerHTML = '<form method="dialog"><h2></h2><p class="redup"></p><div class="aksi"><button value="">Kembali</button><button class="bahaya penuh" value="ya"></button></div></form>';
    d.querySelector('h2').textContent = judul;
    d.querySelector('p').textContent = isi;
    d.querySelector('.penuh').textContent = tombol;
    d.addEventListener('close', () => { selesai(d.returnValue === 'ya'); d.remove(); });
    document.body.append(d);
    d.showModal();
  });
}
document.addEventListener('click', async e => {
  const t = e.target.closest('[data-yakin],[data-salin],[data-cetak],[data-terkirim]');
  if (!t) return;
  if (t.dataset.yakin && !t.disetujui) {
    e.preventDefault();
    if (await yakin(t.dataset.yakin, t.dataset.tombol)) {
      t.disetujui = true;
      t.click();
      t.disetujui = false;
    }
    return;
  }
  if ('cetak' in t.dataset) print();
  if ('terkirim' in t.dataset) t.classList.add('dikirim');
  if ('salin' in t.dataset) {
    const isi = t.parentElement.querySelector('input');
    try { await navigator.clipboard.writeText(isi.value); } catch { isi.select(); document.execCommand('copy'); }
    t.textContent = 'Tersalin';
    setTimeout(() => { t.textContent = 'Salin'; }, 2000);
  }
});

// Cegah nomor terambil dua kali karena tombol ditekan berulang.
document.querySelectorAll('[data-sekali]').forEach(f => {
  const b = f.querySelector('button:not([type=button])');
  f.addEventListener('submit', () => setTimeout(() => { b.disabled = true; }));
  addEventListener('pageshow', () => { b.disabled = false; });
});

// Menu akun menutup saat mengetuk di luar atau menekan Escape.
const akun = document.querySelector('details.akun');
if (akun) {
  document.addEventListener('click', e => { if (!akun.contains(e.target)) akun.open = false; });
  akun.addEventListener('keydown', e => { if (e.key === 'Escape') { akun.open = false; akun.querySelector('summary').focus(); } });
}
for (const [induk, pilih] of [['.menu', '[aria-current]'], ['.tanggal', '[aria-current]']]) {
  const m = document.querySelector(induk), kini = m?.querySelector(pilih);
  if (kini) m.scrollLeft = kini.offsetLeft - m.offsetLeft - (m.clientWidth - kini.offsetWidth) / 2;
}
