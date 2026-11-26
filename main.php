<?php
include "config.php";
$m = muat_murid($koneksi);
$id_m = (int)$m['id_murid'];
$id_level = (int)($_GET['level'] ?? 0);

$level = mysqli_fetch_assoc(kueri($koneksi,
    "SELECT l.*, d.nama AS dunia, d.emoji AS emoji_dunia FROM tb_level l JOIN tb_dunia d ON l.id_dunia=d.id_dunia WHERE l.id_level=?", "i", $id_level));
if (!$level) { header("Location: peta.php"); exit; }

// Level terkunci? (level sebelumnya di dunia yang sama harus sudah dapat >= 1 bintang)
$sebelum = mysqli_fetch_assoc(kueri($koneksi, "SELECT id_level FROM tb_level WHERE id_dunia=? AND urutan<? ORDER BY urutan DESC LIMIT 1", "ii", $level['id_dunia'], $level['urutan']));
if ($sebelum) {
    $pr = mysqli_fetch_assoc(kueri($koneksi, "SELECT bintang FROM tb_progres WHERE id_murid=? AND id_level=?", "ii", $id_m, $sebelum['id_level']));
    if (!$pr || (int)$pr['bintang'] < 1) { header("Location: peta.php?terkunci=1"); exit; }
}
$berikut = mysqli_fetch_assoc(kueri($koneksi, "SELECT id_level FROM tb_level WHERE id_dunia=? AND urutan>? ORDER BY urutan ASC LIMIT 1", "ii", $level['id_dunia'], $level['urutan']));

$soal_list = [];
$rs = kueri($koneksi, "SELECT id_soal, jenis, pertanyaan, gambar_emoji, kunci_jawaban, ucapan, bahasa FROM tb_soal WHERE id_level=? ORDER BY id_soal", "i", $id_level);
while ($s = mysqli_fetch_assoc($rs)) {
    $s['pilihan'] = [];
    $rp = kueri($koneksi, "SELECT isi, benar FROM tb_pilihan WHERE id_soal=?", "i", $s['id_soal']);
    while ($pl = mysqli_fetch_assoc($rp)) { $s['pilihan'][] = $pl; }
    $soal_list[] = $s;
}
// Soal DIACAK dan diambil maksimal 8 tiap bermain, supaya main ulang tidak membosankan.
// Level urutan-bertingkat (kartu pasangan & nada ajaib) tidak diacak karena makin lama makin sulit.
$bertingkat = $soal_list && !array_filter($soal_list, function ($x) { return !in_array($x['jenis'], ['kartu', 'nada'], true); });
if (!$bertingkat) { shuffle($soal_list); $soal_list = array_slice($soal_list, 0, 8); }

$flag = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;  // aman ditempel di <script>
$judul = "Level " . $level['urutan'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include "head.php"; ?>
  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
  <style>
    /* kartu pasangan */
    .kt { aspect-ratio: 1; border-radius: 1.2rem; display: flex; align-items: center; justify-content: center; font-size: 2.2rem; cursor: pointer;
          background: linear-gradient(160deg, #cfc4fb, #a99cf2); color: #fff; border: 2px solid #fff; box-shadow: 0 6px 14px rgba(110,100,200,.25); transition: transform .15s, background .2s; }
    .kt:active { transform: scale(.94); }
    .kt.buka  { background: #fff; transform: rotateY(0); }
    .kt.cocok { background: #e3f9ec; border-color: #86dfb8; }
    @media (min-width: 1024px) { .kt { font-size: 3rem; } }
    .teks-melayang { position: fixed; z-index: 70; pointer-events: none; font-family: 'Fredoka', sans-serif; font-weight: 700; font-size: 1.6rem; color: #f5a623; text-shadow: 0 2px 0 #fff; }
  </style>
</head>
<body class="tema-anak tema-<?= e($m['kelas_tema']) ?> font-sans flex flex-col">

<!-- BAR ATAS -->
<header class="relative z-10 p-3 lg:p-5">
  <div class="kartu !rounded-2xl max-w-4xl mx-auto px-3 py-2 lg:px-5 lg:py-3 flex flex-wrap items-center gap-x-3 gap-y-1">
    <button class="tombol t-abu !py-1.5 !px-3 text-sm lg:text-base" onclick="jeda()" title="Berhenti">✖</button>
    <div class="flex-1 min-w-[120px]">
      <div class="h-4 lg:h-5 bg-sky-100 rounded-full overflow-hidden">
        <div id="bar" class="h-full bg-gradient-to-r from-emerald-300 to-lime-300 transition-all duration-500" style="width:0%"></div>
      </div>
      <p class="text-[11px] lg:text-sm font-black text-center mt-0.5">Soal <span id="no">1</span> / <span id="total">1</span></p>
    </div>
    <div id="nyawa" class="text-base lg:text-2xl whitespace-nowrap"></div>
    <div id="beruntun" class="font-judul font-semibold text-orange-400 text-sm lg:text-xl min-w-[2.5rem]"></div>
    <div class="font-judul font-semibold bg-rose-100 text-rose-500 rounded-xl px-2.5 py-1 text-sm lg:text-xl">⏱️ <span id="waktu">15</span></div>
    <div class="font-judul font-semibold bg-amber-100 text-amber-700 rounded-xl px-2.5 py-1 text-sm lg:text-xl"><img src="ikon/koin.svg" alt="" class="inline-block w-5 h-5 -mt-1"> <span id="skor">0</span></div>
    <button id="btnSuara" class="text-xl lg:text-2xl" onclick="ganti()" title="Suara">🔊</button>
  </div>
</header>

<!-- AREA SOAL -->
<main class="relative z-10 flex-1 flex flex-col items-center justify-center px-4 pb-36 text-center">
  <div id="emoji" class="text-8xl sm:text-9xl lg:text-[10rem] leading-none melayang drop-shadow-sm max-w-3xl break-words"></div>
  <div id="tanya" class="kartu px-6 py-4 lg:px-10 lg:py-6 mt-4 max-w-3xl font-judul text-2xl lg:text-4xl font-semibold leading-snug"></div>
  <div class="flex gap-3 mt-4 flex-wrap justify-center">
    <button class="tombol t-biru text-base lg:text-xl" onclick="ucapkanSoal(true)">🔊 Dengarkan</button>
    <button id="btnHint" class="tombol t-kuning text-base lg:text-xl" onclick="pakaiPetunjuk()">💡 Petunjuk (1)</button>
  </div>
  <div id="area" class="mt-7 w-full max-w-3xl flex flex-wrap gap-5 lg:gap-8 justify-center items-center"></div>
</main>

<!-- KARAKTER PENDAMPING -->
<div class="fixed bottom-3 left-3 lg:bottom-6 lg:left-8 z-20 flex items-end gap-2 lg:gap-4 pointer-events-none">
  <div id="tokoh" class="w-20 h-20 lg:w-32 lg:h-32 melayang"><?= avatar($m['emoji'], 'w-full h-full') ?></div>
  <div id="ucap" class="kartu !rounded-2xl px-3 py-2 lg:px-5 lg:py-3 text-sm lg:text-xl font-black max-w-[190px] lg:max-w-xs mb-2">Ayo kita mulai!</div>
</div>

<!-- MODAL -->
<div id="modal" class="fixed inset-0 z-50 bg-indigo-900/30 backdrop-blur-sm items-center justify-center p-4" style="display:none">
  <div class="kartu p-8 lg:p-12 text-center max-w-md w-full muncul">
    <div id="m-emoji" class="text-7xl lg:text-8xl mb-2"></div>
    <h2 id="m-judul" class="font-judul text-3xl lg:text-4xl font-bold leading-tight"></h2>
    <p id="m-teks" class="font-bold teks-lembut mt-2 lg:text-lg"></p>
    <div id="m-extra" class="mt-3"></div>
    <div id="m-tombol" class="mt-6 flex flex-col gap-3"></div>
  </div>
</div>

<script>
const SOAL  = <?= json_encode($soal_list, $flag) ?>;
const LEVEL = <?= json_encode(['id' => (int)$level['id_level'], 'judul' => $level['judul'], 'emoji' => $level['emoji_dunia'], 'ikon' => path_ikon_dunia($level['emoji_dunia']), 'berikut' => $berikut ? (int)$berikut['id_level'] : 0], $flag) ?>;
const NYAWA_MAKS = 5;
let idx = 0, koin = 0, nyawa = NYAWA_MAKS, kesalahan = 0, beruntun = 0;
let waktu = 15, durasi = 15, timer = null, kunci = false, petunjukSisa = 1, aktif = {};
const $ = id => document.getElementById(id);
const acak = a => [...a].sort(() => Math.random() - .5);
const seg = (window.Intl && Intl.Segmenter) ? new Intl.Segmenter('id', { granularity: 'grapheme' }) : null;
const hitungHuruf = s => seg ? [...seg.segment(String(s))].length : Array.from(String(s)).length;

let suaraOn = true;
try { suaraOn = (localStorage.getItem('ga_suara') ?? '1') === '1'; } catch (e) {}
function ganti() {
  suaraOn = !suaraOn;
  try { localStorage.setItem('ga_suara', suaraOn ? '1' : '0'); } catch (e) {}
  $('btnSuara').textContent = suaraOn ? '🔊' : '🔇';
  if (!suaraOn && 'speechSynthesis' in window) speechSynthesis.cancel();
}

/* ---------- warna gelembung untuk soal tentang warna ---------- */
const WARNA = {
  'red': '255,130,145', 'yellow': '255,226,110', 'green': '120,215,160', 'blue': '120,175,245', 'orange': '255,176,100',
  'purple': '182,152,240', 'pink': '255,170,205', 'white': '255,255,255', 'brown': '196,146,112', 'black': '100,105,125',
  'merah': '255,130,145', 'kuning': '255,226,110', 'hijau': '120,215,160', 'biru': '120,175,245', 'jingga': '255,176,100',
  'ungu': '182,152,240', 'merah muda': '255,170,205', 'putih': '255,255,255', 'cokelat': '196,146,112', 'hitam': '100,105,125'
};

/* ---------- efek suara (WebAudio, tanpa file) ---------- */
let audioCtx;
function bunyi(daftar, paksa) {
  if (!suaraOn && !paksa) return;
  try {
    audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
    let t = audioCtx.currentTime;
    daftar.forEach(([f, d]) => {
      const o = audioCtx.createOscillator(), g = audioCtx.createGain();
      o.type = 'sine'; o.frequency.value = f;
      g.gain.setValueAtTime(.18, t); g.gain.exponentialRampToValueAtTime(.001, t + d);
      o.connect(g); g.connect(audioCtx.destination); o.start(t); o.stop(t + d); t += d * .9;
    });
  } catch (e) {}
}
const sfx = {
  pop:    () => bunyi([[700, .08], [950, .08]]),
  benar:  () => bunyi([[523, .12], [659, .12], [784, .22]]),
  salah:  () => bunyi([[260, .15], [200, .28]]),
  menang: () => bunyi([[523, .12], [659, .12], [784, .12], [1046, .35]])
};
const konfeti = o => { if (window.confetti) confetti(Object.assign({ colors: ['#ffb3c6', '#b3d9ff', '#c8f2d4', '#ffe8a3', '#d9c7ff'] }, o)); };

/* ---------- suara bicara (Web Speech API) ---------- */
function bicara(teks, bahasa = 'id-ID', paksa = false) {
  if (!('speechSynthesis' in window) || (!suaraOn && !paksa)) return;
  speechSynthesis.cancel();
  const u = new SpeechSynthesisUtterance(teks);
  u.lang = bahasa; u.rate = .85; u.pitch = 1.15;
  speechSynthesis.speak(u);
}
function ucapkanSoal(paksa) {
  const s = SOAL[idx]; if (!s) return;
  bicara(s.ucapan || s.pertanyaan, s.bahasa || 'id-ID', paksa);
}

/* ---------- karakter, nyawa, waktu, modal ---------- */
function ucap(teks, anim) {
  $('ucap').textContent = teks;
  if (anim) { const t = $('tokoh'); t.classList.remove('loncat', 'goyang'); void t.offsetWidth; t.classList.add(anim); }
}
function gambarNyawa() {
  const h = (f) => '<img src="ikon/' + f + '.svg" alt="" class="inline-block w-5 h-5 lg:w-7 lg:h-7">';
  $('nyawa').innerHTML = h('hati').repeat(nyawa) + h('hati-kosong').repeat(NYAWA_MAKS - nyawa);
}
function gambarBeruntun() { $('beruntun').textContent = beruntun >= 2 ? '🔥 x' + beruntun : ''; }
function setEmoji(t) {
  const e = $('emoji'), n = hitungHuruf(String(t).replace(/\s/g, ''));
  e.textContent = t;
  e.className = 'leading-none drop-shadow-sm max-w-3xl break-words melayang ' +
    (n <= 2 ? 'text-8xl sm:text-9xl lg:text-[10rem]' : (n <= 6 ? 'text-6xl sm:text-7xl lg:text-8xl' : 'text-4xl sm:text-5xl lg:text-6xl'));
}
function hentiWaktu() { clearInterval(timer); timer = null; }
function mulaiWaktu(detik) {
  hentiWaktu(); waktu = detik; $('waktu').textContent = waktu;
  timer = setInterval(() => {
    waktu--; $('waktu').textContent = waktu;
    if (waktu <= 0) { hentiWaktu(); salah('Waktunya habis!'); }
  }, 1000);
}
function modal(emoji, judul, teks, tombol, extra) {
  const me = $('m-emoji'); me.innerHTML = '';
  if (String(emoji).startsWith('img:')) { const im = new Image(); im.src = emoji.slice(4); im.className = 'w-24 h-24 lg:w-28 lg:h-28 mx-auto'; me.appendChild(im); } else { me.textContent = emoji; }
  $('m-judul').textContent = judul; $('m-teks').textContent = teks;
  const ex = $('m-extra'); ex.innerHTML = ''; if (extra) ex.appendChild(extra);
  const box = $('m-tombol'); box.innerHTML = '';
  tombol.forEach(t => {
    const b = document.createElement('button');
    b.className = 'tombol ' + t.warna + ' text-xl lg:text-2xl';
    b.textContent = t.label;
    b.onclick = () => { $('modal').style.display = 'none'; t.aksi(); };
    box.appendChild(b);
  });
  $('modal').style.display = 'flex';
}
function jeda() {
  const jalan = timer !== null; hentiWaktu();
  modal('⏸️', 'Mau berhenti?', 'Tidak apa-apa, kamu boleh istirahat dulu.', [
    { label: '▶ Lanjut main', warna: 't-hijau', aksi: () => { if (jalan && !kunci) mulaiWaktu(Math.max(waktu, 5)); } },
    { label: '🗺️ Ke peta',    warna: 't-biru',  aksi: () => location.href = 'peta.php' }]);
}
function melayangTeks(teks, el) {
  const r = (el || $('tokoh')).getBoundingClientRect();
  const t = document.createElement('div'); t.className = 'teks-melayang'; t.textContent = teks;
  t.style.left = (r.left + r.width / 2 - 30) + 'px'; t.style.top = r.top + 'px';
  document.body.appendChild(t);
  t.animate([{ transform: 'translateY(0)', opacity: 1 }, { transform: 'translateY(-70px)', opacity: 0 }], { duration: 1100, easing: 'ease-out' }).onfinish = () => t.remove();
}
function percik(el) {
  const r = el.getBoundingClientRect(), cx = r.left + r.width / 2, cy = r.top + r.height / 2;
  for (let i = 0; i < 10; i++) {
    const p = document.createElement('span');
    p.textContent = ['✨', '🫧', '💫'][i % 3];
    p.style.cssText = 'position:fixed;pointer-events:none;z-index:60;left:' + cx + 'px;top:' + cy + 'px;font-size:' + (16 + Math.random() * 16) + 'px';
    document.body.appendChild(p);
    const a = Math.PI * 2 * i / 10, d = 60 + Math.random() * 60;
    p.animate([{ transform: 'translate(-50%,-50%) scale(1)', opacity: 1 },
               { transform: 'translate(calc(-50% + ' + Math.cos(a) * d + 'px), calc(-50% + ' + Math.sin(a) * d + 'px)) scale(.4)', opacity: 0 }],
              { duration: 650, easing: 'ease-out' }).onfinish = () => p.remove();
  }
}

/* ---------- alur permainan ---------- */
function intro() {
  gambarNyawa(); $('btnSuara').textContent = suaraOn ? '🔊' : '🔇';
  if (!SOAL.length) {
    modal('🛠️', 'Belum ada soal', 'Minta Bu Guru menambahkan soal ya!', [{ label: '🗺️ Ke peta', warna: 't-biru', aksi: () => location.href = 'peta.php' }]);
    return;
  }
  modal(LEVEL.ikon ? 'img:' + LEVEL.ikon : LEVEL.emoji, LEVEL.judul, SOAL.length + ' soal menantimu! Kamu punya ' + NYAWA_MAKS + ' nyawa.',
        [{ label: '▶ Mulai!', warna: 't-hijau', aksi: () => { bunyi([[600, .06]]); muat(); } }]);
}

function muat() {
  kunci = false; aktif = {};
  if (idx >= SOAL.length) return selesai();
  const s = SOAL[idx], area = $('area'), pil = s.pilihan || [];
  $('no').textContent = idx + 1; $('total').textContent = SOAL.length;
  $('bar').style.width = (idx / SOAL.length * 100) + '%';
  gambarNyawa(); gambarBeruntun();
  setEmoji(s.gambar_emoji || '🫧');
  $('tanya').textContent = s.pertanyaan;
  area.innerHTML = '';
  $('btnHint').textContent = '💡 Petunjuk (' + petunjukSisa + ')';
  $('btnHint').disabled = petunjukSisa <= 0;
  durasi = (s.jenis === 'baca' || s.jenis === 'dengar') ? 25 : 15;
  let urusSendiri = false;       // true = pembuat soal mengatur sendiri kapan waktu mulai
  let bacaSoal = true;

  if (s.jenis === 'suara')       { durasi = 25; buatMic(area, s); }
  else if (s.jenis === 'tulis')  { durasi = 40; buatTulis(area, s); }
  else if (s.jenis === 'kartu')  { durasi = 60; buatKartu(area, s); urusSendiri = true; bacaSoal = false; }
  else if (s.jenis === 'nada')   { buatNada(area, s); urusSendiri = true; bacaSoal = false; }
  else if (s.jenis === 'gambar' && pil.length === 0) { durasi = 90; buatKanvas(area, s); }
  else if (pil.length > 0) {
    if (s.jenis === 'ingat' && s.gambar_emoji) { buatIngat(area, s, pil); urusSendiri = true; bacaSoal = false; }
    else buatGelembung(area, pil);
  }
  else buatKonfirmasi(area);

  if (bacaSoal) ucapkanSoal(false);
  ucap('Ayo, kamu pasti bisa!');
  if (!urusSendiri) mulaiWaktu(durasi);
}

/* ===== soal: gelembung pilihan ===== */
function buatGelembung(area, pil) {
  const tint = ['150,205,250', '250,175,212', '130,226,185', '255,222,120'];
  area.innerHTML = '';
  acak(pil).forEach((p, i) => {
    const b = document.createElement('button');
    const g = hitungHuruf(p.isi);
    const ukuran = g <= 2 ? 'w-28 h-28 lg:w-40 lg:h-40 text-5xl lg:text-7xl'
                 : g <= 5 ? 'w-32 h-32 lg:w-44 lg:h-44 text-3xl lg:text-5xl'
                 : g <= 9 ? 'w-36 h-36 lg:w-48 lg:h-48 text-2xl lg:text-3xl'
                          : 'w-40 h-40 lg:w-52 lg:h-52 text-lg lg:text-2xl';
    b.className = 'gelembung masuk flex items-center justify-center px-3 leading-tight text-center ' + ukuran;
    b.style.setProperty('--tint', WARNA[String(p.isi).toLowerCase()] || tint[i % 4]);
    b.style.animationDelay = (i * .09) + 's';
    b.dataset.benar = Number(p.benar) === 1 ? '1' : '0';
    b.textContent = p.isi;
    setTimeout(() => { if (!b.classList.contains('pecah')) { b.classList.remove('masuk'); b.classList.add('melayang'); b.style.animationDelay = (i * .4) + 's'; } }, 700 + i * 90);
    b.onclick = () => {
      if (kunci || b.disabled) return;
      sfx.pop();
      if (b.dataset.benar === '1') benar(b); else salah('Belum tepat!', b);
    };
    area.appendChild(b);
  });
  aktif.hint = () => {
    const salahan = [...area.children].filter(x => !x.disabled && x.dataset.benar === '0');
    if (!salahan.length) return false;
    const x = salahan[Math.floor(Math.random() * salahan.length)];
    x.disabled = true; x.style.opacity = '.25'; x.style.pointerEvents = 'none'; x.classList.remove('melayang');
    return true;
  };
}

/* ===== soal: ingat gambar (gambar tampil sebentar lalu hilang) ===== */
function buatIngat(area, s, pil) {
  const lama = hitungHuruf(String(s.gambar_emoji).replace(/\s/g, '')) > 2 ? 4500 : 3000;
  kunci = true;
  $('tanya').textContent = '👀 Lihat baik-baik dan ingat ya...';
  ucap('Ingat gambarnya ya! 🧠');
  setTimeout(() => {
    if (idx >= SOAL.length || SOAL[idx] !== s) return;
    kunci = false;
    setEmoji('❓'); $('tanya').textContent = s.pertanyaan;
    buatGelembung(area, pil);
    ucapkanSoal(false); ucap('Gambar apa tadi? 🤔');
    mulaiWaktu(durasi);
  }, lama);
}

/* ===== soal: ketik jawaban ===== */
function buatTulis(area, s) {
  const jawab = (s.kunci_jawaban || '').trim().toLowerCase();
  let ungkap = 0;
  area.innerHTML = '<div id="kotak" class="w-full flex justify-center gap-2 flex-wrap"></div>' +
    '<input id="isi" type="text" autocomplete="off" autocapitalize="none" spellcheck="false" class="isian-anak text-center text-2xl lg:text-4xl font-judul" style="max-width:20rem" placeholder="Ketik di sini...">' +
    '<button id="cek" class="tombol t-hijau text-xl lg:text-2xl">✔ Cek</button>';
  const gambarKotak = () => {
    const kotak = $('kotak'); kotak.innerHTML = '';
    [...jawab].forEach((c, i) => {
      const sp = document.createElement('span');
      if (c === ' ') { sp.style.width = '1rem'; }
      else { sp.className = 'inline-block w-9 lg:w-12 text-center border-b-4 border-sky-300 font-judul font-semibold text-3xl lg:text-5xl'; sp.textContent = i < ungkap ? c.toUpperCase() : '\u00a0'; }
      kotak.appendChild(sp);
    });
  };
  gambarKotak();
  const cek = () => {
    const v = $('isi').value.trim().toLowerCase();
    if (!v) return ucap('Ketik jawabanmu dulu ya!');
    if (v === jawab) benar();
    else { ungkap = Math.max(ungkap, 1); gambarKotak(); salah('Hampir benar!'); }
  };
  $('cek').onclick = cek;
  $('isi').addEventListener('keydown', e => { if (e.key === 'Enter') cek(); });
  $('isi').focus();
  aktif.hint = () => { if (ungkap >= jawab.length - 1) return false; ungkap = Math.min(ungkap + 1, jawab.length - 1); gambarKotak(); return true; };
}

/* ===== soal: ucapkan lewat mikrofon ===== */
function buatMic(area, s) {
  const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!SR) {
    area.innerHTML = '<p class="kartu px-4 py-2 font-bold text-sm w-full">Browser ini belum mendukung mikrofon. Pakai Chrome ya!</p>';
    buatKonfirmasi(area, 'Aku sudah mengucapkan ✔');
    return;
  }
  area.innerHTML = '<button id="mic" class="tombol t-pink !w-28 !h-28 lg:!w-36 lg:!h-36 !rounded-full text-5xl lg:text-6xl melayang">🎙️</button><p id="statusMic" class="w-full font-black text-lg">Tekan mic lalu bicara!</p><div id="cadangan" class="w-full"></div>';
  const pesanGalat = {
    'not-allowed':           'Izin mikrofon ditolak. Klik ikon gembok di alamat web, lalu izinkan mikrofon.',
    'service-not-allowed':   'Browser ini memblokir pengenalan suara. Coba pakai Google Chrome.',
    'network':               'Pengenalan suara butuh internet. Cek koneksi internet, lalu coba lagi.',
    'no-speech':             'Aku belum mendengar suaramu. Coba bicara lebih keras ya!',
    'audio-capture':         'Mikrofon tidak terbaca. Cek mikrofon di pengaturan komputer.',
    'aborted':               'Mendengarkan dihentikan. Tekan mic lagi ya.',
    'language-not-supported':'Bahasa ini belum didukung browser.'
  };
  let mendengar = false, cadanganAda = false;
  const bikinCadangan = () => {
    if (cadanganAda) return; cadanganAda = true;
    const b = document.createElement('button');
    b.className = 'tombol t-hijau text-lg mt-3'; b.textContent = 'Aku sudah mengucapkan ✔';
    b.onclick = () => benar(); $('cadangan').appendChild(b);
  };
  $('mic').onclick = () => {
    if (kunci || mendengar) return;
    const r = new SR();
    r.lang = s.bahasa || 'en-US'; r.interimResults = false; r.maxAlternatives = 3;
    mendengar = true;
    $('statusMic').textContent = 'Aku mendengarkan... 👂';
    r.onresult = ev => {
      const hasil = Array.from(ev.results[0]).map(a => a.transcript.toLowerCase());
      const kata = (s.kunci_jawaban || '').toLowerCase();
      $('statusMic').textContent = 'Aku dengar: "' + hasil[0] + '"';
      if (hasil.some(t => t.includes(kata))) benar(); else salah('Aku dengar "' + hasil[0] + '". Belum pas!');
    };
    r.onerror = ev => {
      $('statusMic').textContent = (pesanGalat[ev.error] || 'Mic belum bisa dipakai.') + ' (kode: ' + ev.error + ')';
      if (ev.error !== 'no-speech' && ev.error !== 'aborted') bikinCadangan();   // supaya anak tidak "terjebak"
    };
    r.onend = () => { mendengar = false; };
    try { r.start(); } catch (e) { mendengar = false; $('statusMic').textContent = 'Mic belum siap, coba lagi sebentar ya.'; }
  };
  aktif.hint = () => { bikinCadangan(); return true; };
}

/* ===== soal: kartu pasangan ===== */
function buatKartu(area, s) {
  const jenis = (s.kunci_jawaban || '').split(',').map(x => x.trim()).filter(Boolean);
  if (jenis.length < 2) { buatKonfirmasi(area); mulaiWaktu(15); return; }
  const kartu = acak([...jenis, ...jenis]);
  const grid = document.createElement('div');
  grid.className = 'grid gap-3 lg:gap-4 mx-auto w-full';
  grid.style.gridTemplateColumns = 'repeat(' + (kartu.length <= 4 ? 2 : 4) + ', minmax(0, 1fr))';
  grid.style.maxWidth = kartu.length <= 4 ? '220px' : (kartu.length <= 6 ? '340px' : '440px');
  area.innerHTML = ''; area.appendChild(grid);
  let terbuka = [], cocok = 0, tahan = true;
  const tampil = (b, buka) => { b.textContent = buka ? b.dataset.e : '🫧'; b.classList.toggle('buka', buka); };
  const semua = kartu.map((e, i) => {
    const b = document.createElement('button');
    b.className = 'kt masuk'; b.dataset.e = e; b.style.animationDelay = (i * .05) + 's'; b.textContent = '🫧';
    b.onclick = () => {
      if (kunci || tahan || b.classList.contains('buka')) return;
      tampil(b, true); sfx.pop(); terbuka.push(b);
      if (terbuka.length < 2) return;
      tahan = true;
      const [p, q] = terbuka;
      if (p.dataset.e === q.dataset.e) {
        p.classList.add('cocok'); q.classList.add('cocok'); sfx.benar(); percik(p); percik(q); ucap('Pasangan ketemu! 🎉', 'loncat');
        terbuka = []; tahan = false; cocok++;
        if (cocok === jenis.length) setTimeout(() => benar(), 500);
      } else {
        setTimeout(() => { tampil(p, false); tampil(q, false); terbuka = []; tahan = false; }, 800);
      }
    };
    grid.appendChild(b); return b;
  });
  // intip semua kartu sebentar supaya murid bisa mengingat
  ucap('Ingat letaknya ya! 👀');
  semua.forEach(b => tampil(b, true));
  setTimeout(() => { semua.forEach(b => tampil(b, false)); tahan = false; ucap('Cari pasangan yang sama!'); mulaiWaktu(durasi); }, 1800);
  aktif.hint = () => {
    if (tahan) return false;
    tahan = true;
    const tutup = semua.filter(b => !b.classList.contains('cocok') && !terbuka.includes(b));
    tutup.forEach(b => tampil(b, true));
    setTimeout(() => { tutup.forEach(b => tampil(b, false)); tahan = false; }, 1500);
    return true;
  };
}

/* ===== soal: nada ajaib (ulangi urutan gelembung) ===== */
const NADA = [262, 330, 392, 523], HIAS = ['🐱', '🐶', '🐸', '🐥'], TINT_NADA = ['250,175,212', '150,205,250', '130,226,185', '255,222,120'];
function buatNada(area, s) {
  const urut = (s.kunci_jawaban || '1-2').split('-').map(n => parseInt(n, 10) - 1).filter(n => n >= 0 && n < 4);
  area.innerHTML = '';
  const grid = document.createElement('div'); grid.className = 'grid grid-cols-2 gap-4 lg:gap-6 mx-auto'; area.appendChild(grid);
  let giliran = false, pos = 0;
  const tombol = [0, 1, 2, 3].map(i => {
    const b = document.createElement('button');
    b.className = 'gelembung flex items-center justify-center w-28 h-28 lg:w-40 lg:h-40 text-5xl lg:text-7xl';
    b.style.setProperty('--tint', TINT_NADA[i]); b.textContent = HIAS[i];
    b.onclick = () => {
      if (!giliran || kunci) return;
      nyala(i);
      if (i === urut[pos]) { pos++; if (pos === urut.length) { giliran = false; benar(); } }
      else { giliran = false; salah('Urutannya belum pas!'); }
    };
    grid.appendChild(b); return b;
  });
  const nyala = i => {
    bunyi([[NADA[i], .35]], true);
    const b = tombol[i]; b.style.transform = 'scale(1.25)'; b.style.filter = 'brightness(1.12)';
    setTimeout(() => { b.style.transform = ''; b.style.filter = ''; }, 350);
  };
  const putar = () => {
    if (kunci) return;
    giliran = false; pos = 0; hentiWaktu();
    ucap('Perhatikan baik-baik! 👂');
    urut.forEach((n, k) => setTimeout(() => nyala(n), 900 + k * 750));
    setTimeout(() => { if (kunci) return; giliran = true; ucap('Giliranmu! 👆'); mulaiWaktu(20 + urut.length * 6); }, 900 + urut.length * 750);
  };
  aktif.ulang = putar;           // dipanggil lagi setelah salah / waktu habis
  aktif.hint = () => { if (!giliran) return false; putar(); return true; };
  putar();
}

/* ===== soal: menggambar / menjiplak ===== */
const PALET = ['#6b7bd6', '#f06a8a', '#ffb347', '#5fcf9c', '#4aa8f0', '#a07ae8', '#8b6b4a', '#2f3550'];
const BENTUK = ['circle', 'square', 'triangle', 'star', 'heart', 'diamond'];
function jalurBentuk(c, kode) {
  c.beginPath();
  if (kode === 'circle') { c.arc(240, 150, 105, 0, Math.PI * 2); }
  else if (kode === 'square') { c.rect(140, 55, 200, 200); }
  else if (kode === 'triangle') { c.moveTo(240, 40); c.lineTo(362, 250); c.lineTo(118, 250); c.closePath(); }
  else if (kode === 'diamond') { c.moveTo(240, 35); c.lineTo(355, 150); c.lineTo(240, 265); c.lineTo(125, 150); c.closePath(); }
  else if (kode === 'star') {
    for (let i = 0; i < 10; i++) {
      const r = i % 2 === 0 ? 125 : 52, a = -Math.PI / 2 + i * Math.PI / 5;
      const x = 240 + r * Math.cos(a), y = 162 + r * Math.sin(a);
      if (i === 0) c.moveTo(x, y); else c.lineTo(x, y);
    }
    c.closePath();
  } else if (kode === 'heart') {
    c.moveTo(240, 250); c.bezierCurveTo(95, 160, 120, 40, 195, 60); c.bezierCurveTo(222, 66, 235, 85, 240, 100);
    c.bezierCurveTo(245, 85, 258, 66, 285, 60); c.bezierCurveTo(360, 40, 385, 160, 240, 250); c.closePath();
  }
}
// isi: warnai bagian dalam; garis: tebal garis tepi (0 = tidak)
function gambarBentuk(c, kode, isi, garis, warna) {
  c.fillStyle = warna; c.strokeStyle = warna; c.lineJoin = 'round'; c.lineCap = 'round';
  if (/^[A-Z0-9]$/.test(kode)) {
    c.font = 'bold 250px Nunito, Arial, sans-serif'; c.textAlign = 'center'; c.textBaseline = 'middle';
    if (isi) c.fillText(kode, 240, 160);
    if (garis) { c.lineWidth = garis; c.strokeText(kode, 240, 160); }
  } else {
    jalurBentuk(c, kode);
    if (isi) c.fill();
    if (garis) { c.lineWidth = garis; c.stroke(); }
  }
}
function buatKanvas(area, s) {
  const kode = (s.kunci_jawaban || '').trim();
  const huruf = /^[A-Z0-9]$/.test(kode), bentuk = BENTUK.includes(kode), pandu = huruf || bentuk;
  area.innerHTML =
    '<div class="relative w-full rounded-3xl overflow-hidden shadow-lg border-2 border-white" style="max-width:480px;background:#fff">' +
      '<canvas id="pandu" width="480" height="300" class="absolute inset-0 w-full h-full"></canvas>' +
      '<canvas id="kanvas" width="480" height="300" class="relative w-full touch-none" style="cursor:crosshair;display:block"></canvas></div>' +
    '<div id="palet" class="w-full flex flex-wrap gap-2 justify-center"></div>' +
    '<div class="w-full flex gap-3 justify-center"><button id="hapus" class="tombol t-abu">🧽 Ulang</button><button id="selesaiGambar" class="tombol t-hijau">✔ Selesai</button></div>';
  const W = 480, H = 300;
  const c = $('kanvas'), g = c.getContext('2d');
  const hit = document.createElement('canvas'); hit.width = W; hit.height = H; const gh = hit.getContext('2d');
  let warna = PALET[0], sedang = false, goresan = 0, gagal = 0;
  const tebal = pandu ? 16 : 12;

  // garis panduan (kalau soal menjiplak huruf / angka / bentuk)
  let target, allow;
  if (pandu) {
    const pg = $('pandu').getContext('2d');
    gambarBentuk(pg, kode, true, 0, 'rgba(170,185,240,.30)');
    pg.setLineDash([12, 10]); gambarBentuk(pg, kode, false, 5, '#8f9fe0'); pg.setLineDash([]);
    const buatMask = (isi, garis) => { const cv = document.createElement('canvas'); cv.width = W; cv.height = H; const x = cv.getContext('2d'); gambarBentuk(x, kode, isi, garis, '#000'); return x.getImageData(0, 0, W, H).data; };
    target = huruf ? buatMask(true, 0)  : buatMask(false, 10);   // bagian yang harus tertutup coretan
    allow  = huruf ? buatMask(true, 46) : buatMask(false, 64);   // coretan sebaiknya tidak keluar dari sini
  }
  const palet = $('palet');
  PALET.forEach(w => {
    const b = document.createElement('button');
    b.className = 'w-9 h-9 rounded-full border-2 border-white shadow'; b.style.background = w;
    b.onclick = () => { warna = w; [...palet.children].forEach(x => x.style.outline = ''); b.style.outline = '3px solid #8f86ee'; };
    palet.appendChild(b);
  });
  palet.children[0].style.outline = '3px solid #8f86ee';

  g.lineWidth = tebal; g.lineCap = 'round'; g.lineJoin = 'round';
  gh.lineWidth = huruf ? 46 : 40; gh.lineCap = 'round'; gh.lineJoin = 'round'; gh.strokeStyle = '#000';
  const pos = e => { const r = c.getBoundingClientRect(); return [(e.clientX - r.left) * W / r.width, (e.clientY - r.top) * H / r.height]; };
  c.onpointerdown = e => {
    sedang = true; const p = pos(e); goresan++;
    g.strokeStyle = warna; g.beginPath(); g.moveTo(...p); g.lineTo(p[0] + .1, p[1] + .1); g.stroke(); g.beginPath(); g.moveTo(...p);
    gh.beginPath(); gh.moveTo(...p); gh.lineTo(p[0] + .1, p[1] + .1); gh.stroke(); gh.beginPath(); gh.moveTo(...p);
    c.setPointerCapture(e.pointerId);
  };
  c.onpointermove = e => { if (!sedang) return; const p = pos(e); g.lineTo(...p); g.stroke(); gh.lineTo(...p); gh.stroke(); };
  c.onpointerup = () => { sedang = false; };
  $('hapus').onclick = () => { g.clearRect(0, 0, W, H); gh.clearRect(0, 0, W, H); goresan = 0; };

  const nilai = () => {
    const tinta = g.getImageData(0, 0, W, H).data, kena = gh.getImageData(0, 0, W, H).data;
    let t = 0, tutup = 0, n = 0, dalam = 0;
    for (let i = 3; i < tinta.length; i += 4) {
      if (target[i] > 100) { t++; if (kena[i] > 100) tutup++; }
      if (tinta[i] > 100) { n++; if (allow[i] > 100) dalam++; }
    }
    return { tutup: t ? tutup / t : 0, dalam: n ? dalam / n : 0, n };
  };
  $('selesaiGambar').onclick = () => {
    if (goresan === 0) return ucap('Gambar dulu ya! ✏️');
    if (!pandu) return benar();
    const v = nilai(), ambang = Math.max(.3, .5 - .1 * gagal);
    if (v.tutup >= ambang && v.dalam >= .5) return benar();
    gagal++;
    ucap(v.tutup > .3 ? 'Hampir! Ikuti garis putus-putus sampai selesai ya.' : 'Coba ikuti garis putus-putus ya! ✏️', 'goyang');
    bicara('Ikuti garis putus-putus ya');
  };
  if (pandu) aktif.hint = () => { gagal += 2; ucap('Aku bantu ya, tidak perlu pas sekali!'); return true; };
}

/* ===== soal tanpa pilihan: tombol konfirmasi ===== */
function buatKonfirmasi(area, label = 'Aku sudah coba! ✔') {
  const b = document.createElement('button');
  b.className = 'tombol t-hijau text-2xl lg:text-3xl';
  b.textContent = label; b.onclick = () => benar();
  area.appendChild(b);
}

/* ---------- petunjuk (1x tiap level) ---------- */
function pakaiPetunjuk() {
  if (kunci || petunjukSisa <= 0) return;
  if (!aktif.hint) return ucap('Petunjuk belum bisa dipakai sekarang.');
  if (aktif.hint()) {
    petunjukSisa--; ucap('Ini petunjuknya! 💡', 'loncat');
    $('btnHint').textContent = '💡 Petunjuk (' + petunjukSisa + ')'; $('btnHint').disabled = petunjukSisa <= 0;
  } else { ucap('Soal ini belum butuh petunjuk.'); }
}

/* ---------- benar / salah / selesai ---------- */
function benar(el) {
  if (kunci) return; kunci = true; hentiWaktu();
  if (el) { percik(el); el.classList.remove('melayang', 'masuk'); el.classList.add('pecah'); }
  beruntun++;
  const dapat = beruntun >= 3 ? 15 : 10;     // 3 benar berturut-turut = bonus 5 koin
  koin += dapat; $('skor').textContent = koin; gambarBeruntun();
  melayangTeks('+' + dapat + ' koin', $('skor'));
  sfx.benar(); konfeti({ particleCount: 70, spread: 70, origin: { y: .6 } });
  const puji = ['Hebat sekali!', 'Yeay, benar!', 'Pintar!', 'Keren banget!', 'Mantap!'];
  const p = beruntun >= 3 ? 'Beruntun ' + beruntun + 'x! Bonus koin! 🔥' : puji[Math.floor(Math.random() * puji.length)];
  ucap(p, 'loncat'); bicara(beruntun >= 3 ? 'Hebat sekali, beruntun!' : p); setEmoji('🎉');
  setTimeout(() => { idx++; muat(); }, 1600);
}

function salah(pesan, el) {
  if (kunci) return;
  sfx.salah(); nyawa--; kesalahan++; beruntun = 0; gambarNyawa(); gambarBeruntun();
  if (el) { el.disabled = true; el.classList.remove('melayang', 'masuk'); el.classList.add('goyang'); el.style.opacity = '.3'; }
  if (nyawa <= 0) {
    kunci = true; hentiWaktu(); ucap('Yah...', 'goyang');
    return modal('🥺', 'Nyawa habis', 'Tidak apa-apa, ayo coba lagi!', [
      { label: '🔁 Coba lagi', warna: 't-hijau', aksi: () => location.reload() },
      { label: '🗺️ Ke peta',   warna: 't-biru',  aksi: () => location.href = 'peta.php' }]);
  }
  ucap(pesan + ' Coba lagi ya!', 'goyang'); bicara('Coba lagi ya!');
  mulaiWaktu(durasi);
  if (aktif.ulang) setTimeout(aktif.ulang, 1200);
}

function selesai() {
  kunci = true; hentiWaktu(); $('bar').style.width = '100%';
  const bintang = kesalahan <= 1 ? 3 : (kesalahan <= 3 ? 2 : 1);
  sfx.menang(); konfeti({ particleCount: 180, spread: 90, origin: { y: .6 } });
  setEmoji('🏆'); ucap('Level selesai! 🎉', 'loncat');
  const data = new URLSearchParams({ id_level: LEVEL.id, koin: koin, bintang: bintang, total: SOAL.length });
  fetch('simpan_progres.php', { method: 'POST', body: data })
    .then(r => r.json()).catch(() => ({ ok: false, koin: 0, naik: false, lencana: [] }))
    .then(h => {
      const teks = h.koin > 0 ? 'Kamu dapat ' + h.koin + ' koin' : 'Kamu sudah pernah selesai. Coba cari 3 bintang ya!';
      const tombol = [];
      if (LEVEL.berikut) tombol.push({ label: '➡️ Level Berikutnya', warna: 't-hijau', aksi: () => location.href = 'main.php?level=' + LEVEL.berikut });
      tombol.push({ label: '🗺️ Ke peta', warna: 't-biru', aksi: () => location.href = 'peta.php' });
      tombol.push({ label: '🔁 Main lagi', warna: 't-kuning', aksi: () => location.reload() });
      let extra = null;
      if (h.lencana && h.lencana.length) {
        extra = document.createElement('div'); extra.className = 'bg-amber-50 rounded-2xl p-3 muncul';
        const jd = document.createElement('p'); jd.className = 'font-judul font-semibold text-amber-600'; jd.textContent = '🎖️ Lencana baru!'; extra.appendChild(jd);
        h.lencana.forEach(l => { const x = document.createElement('p'); x.className = 'font-bold'; x.textContent = l.emoji + ' ' + l.nama + ' — ' + l.ket; extra.appendChild(x); });
      }
      modal('⭐'.repeat(bintang) + '🤍'.repeat(3 - bintang), 'Hebat sekali!', teks, tombol, extra);
    });
}

window.onload = intro;
</script>
</body>
</html>
