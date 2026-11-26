<?php
// head.php = isi <head> yang dipakai SEMUA halaman (font, Tailwind, gaya khusus).
// Mau ubah warna/font se-aplikasi? Cukup ubah file ini.
// Warna latar murid diatur lewat variabel --a --b --c pada kelas tema-* di bawah.
$judul = $judul ?? 'Gelembung Ajaib';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#dff0ff">
<link rel="icon" type="image/svg+xml" href="favicon.svg">
<link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png">
<link rel="apple-touch-icon" href="apple-touch-icon.png">
<title><?= e($judul) ?> - Gelembung Ajaib</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = { theme: { extend: { fontFamily: {
    sans:   ['Nunito', 'system-ui', 'sans-serif'],
    judul:  ['Fredoka', 'Nunito', 'sans-serif']
  } } } }
</script>
<style>
  body { font-family: 'Nunito', system-ui, sans-serif; }
  .font-judul { font-family: 'Fredoka', 'Nunito', system-ui, sans-serif; }

  /* ===== WARNA TEMA MURID (pastel). Murid bisa membeli tema baru di Toko ===== */
  .tema-anak            { --a:#d4ecff; --b:#e6e0ff; --c:#ffe4f2; --ink:#3f4f8f; --ink2:#6b78b3; }
  .tema-anak.tema-senja { --a:#ffe5cf; --b:#ffd6e6; --c:#e4d9ff; --ink:#8a4a63; --ink2:#b57b92; }
  .tema-anak.tema-hutan { --a:#d9f5e4; --b:#eaf7cf; --c:#d3f0f3; --ink:#3b6b57; --ink2:#6fa08a; }
  .tema-anak.tema-laut  { --a:#cdf0fb; --b:#c2e4f8; --c:#dcd8ff; --ink:#2f6288; --ink2:#5f93b8; }
  .tema-anak.tema-bunga { --a:#ffe2ef; --b:#fff0d9; --c:#e8e2ff; --ink:#94476f; --ink2:#bf7fa0; }
  .tema-anak.tema-malam { --a:#b7bff0; --b:#c9b8ec; --c:#f1c4e0; --ink:#38387a; --ink2:#6a68ad; }

  /* ===== TEMA ANAK (murid): langit pastel dengan gelembung lembut ===== */
  .tema-anak { min-height: 100vh; color: var(--ink); position: relative;
    background: linear-gradient(180deg, var(--a) 0%, var(--b) 55%, var(--c) 100%) fixed;
    -webkit-user-select: none; user-select: none; }
  .tema-anak::before { content: ""; position: fixed; inset: 0; pointer-events: none; z-index: 0;
    background-image:
      radial-gradient(circle, rgba(255,255,255,.55) 0 12px, transparent 13px),
      radial-gradient(circle, rgba(255,255,255,.38) 0 26px, transparent 27px),
      radial-gradient(circle, rgba(255,255,255,.48) 0 7px,  transparent 8px);
    background-size: 190px 230px, 350px 310px, 130px 170px;
    animation: naik 60s linear infinite; }
  /* awan lembut di pojok */
  .tema-anak::after { content: ""; position: fixed; inset: 0; pointer-events: none; z-index: 0;
    background:
      radial-gradient(ellipse 380px 130px at 8% 92%,  rgba(255,255,255,.55), transparent 70%),
      radial-gradient(ellipse 460px 150px at 95% 8%,  rgba(255,255,255,.5),  transparent 70%),
      radial-gradient(ellipse 300px 110px at 78% 96%, rgba(255,255,255,.4),  transparent 70%),
      url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1440 200' preserveAspectRatio='none'%3E%3Cpath fill='%23ffffff' fill-opacity='.32' d='M0 120 Q240 40 480 110 T960 100 T1440 80 V200 H0Z'/%3E%3Cpath fill='%23ffffff' fill-opacity='.38' d='M0 165 Q300 95 600 152 T1200 138 T1440 150 V200 H0Z'/%3E%3C/svg%3E") bottom / 100% 150px no-repeat; }
  @keyframes naik {
    from { background-position: 20px 40px,   150px 120px, 80px 10px; }
    to   { background-position: 20px -190px, 150px -190px, 80px -160px; }
  }
  .judul-latar { color: var(--ink); text-shadow: 0 2px 0 rgba(255,255,255,.85), 0 8px 24px rgba(255,255,255,.7); }
  .teks-lembut { color: var(--ink2); }

  /* kartu kaca putih lembut */
  .kartu { background: rgba(255,255,255,.80); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
    border: 2px solid rgba(255,255,255,.95); border-radius: 1.75rem; box-shadow: 0 10px 34px rgba(110,120,190,.16); }
  .kartu-hover { transition: transform .2s, box-shadow .2s; }
  .kartu-hover:hover { transform: translateY(-4px); box-shadow: 0 16px 40px rgba(110,120,190,.24); }

  /* tombol besar ala game: tekan = turun. Warna pastel lewat kelas t-* */
  .tombol { display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
    font-family: 'Fredoka', sans-serif; font-weight: 600; color: #fff; cursor: pointer; text-shadow: 0 1px 0 rgba(0,0,0,.12);
    border: 2px solid rgba(255,255,255,.9); border-radius: 1.25rem; padding: .7rem 1.3rem;
    box-shadow: 0 5px 0 rgba(70,80,140,.18), 0 10px 20px rgba(70,80,140,.12); transition: transform .08s, box-shadow .08s, filter .15s; }
  .tombol:hover { filter: brightness(1.05); }
  .tombol:active { transform: translateY(4px); box-shadow: 0 1px 0 rgba(70,80,140,.18); }
  .tombol:disabled { opacity: .5; cursor: not-allowed; }
  .t-hijau  { background: linear-gradient(180deg,#6fd4ab,#4dbb92); }
  .t-biru   { background: linear-gradient(180deg,#79c0f5,#5aa4e6); }
  .t-kuning { background: linear-gradient(180deg,#ffd479,#ffbb55); color: #6b4a10; text-shadow: none; }
  .t-pink   { background: linear-gradient(180deg,#ff9db4,#f57d9c); }
  .t-ungu   { background: linear-gradient(180deg,#b3a6f7,#9283ea); }
  .t-abu    { background: linear-gradient(180deg,#b3bdd8,#98a4c6); }

  /* GELEMBUNG kaca pastel. Warna diatur lewat --tint (r,g,b) */
  .gelembung { border-radius: 9999px; color: #3b4a86; font-family: 'Fredoka', sans-serif; font-weight: 600;
    background: radial-gradient(circle at 30% 26%, rgba(255,255,255,.96) 0 8%, rgba(255,255,255,.38) 9% 30%,
                rgba(var(--tint,150,205,250),.42) 62%, rgba(var(--tint,150,205,250),.72) 100%);
    border: 2px solid rgba(255,255,255,.95);
    box-shadow: inset -7px -9px 16px rgba(var(--tint,150,205,250),.35), 0 10px 22px rgba(110,120,190,.22);
    cursor: pointer; transition: filter .15s, transform .15s; }
  .gelembung:hover { filter: brightness(1.05); transform: scale(1.05); }
  .gelembung:active { transform: scale(.94); }

  .isian-anak { border: 2px solid #d3e4fb; border-radius: 1.2rem; padding: .85rem 1.1rem; font-weight: 800;
    font-size: 1.1rem; background: rgba(255,255,255,.95); color: #3b4a86; width: 100%; }
  .isian-anak:focus { outline: none; border-color: #79c0f5; box-shadow: 0 0 0 4px rgba(121,192,245,.3); }

  input,textarea,select{-webkit-user-select:text;user-select:text}

  /* lencana */
  .lencana { border-radius: 1.2rem; padding: .7rem .5rem; text-align: center; background: rgba(255,255,255,.9); border: 2px solid #fff;
    box-shadow: 0 4px 14px rgba(110,120,190,.12); }
  .lencana.kunci { filter: grayscale(1); opacity: .45; }

  /* animasi */
  @keyframes melayang { 0%,100% { transform: translateY(0) rotate(0); } 50% { transform: translateY(-10px) rotate(1.5deg); } }
  .melayang { animation: melayang 3.4s ease-in-out infinite; }
  @keyframes goyang { 0%,100% { transform: translateX(0); } 20% { transform: translateX(-9px); } 40% { transform: translateX(9px); } 60% { transform: translateX(-5px); } 80% { transform: translateX(5px); } }
  .goyang { animation: goyang .45s; }
  @keyframes loncat { 0% { transform: scale(1); } 40% { transform: scale(1.25) rotate(-5deg); } 100% { transform: scale(1); } }
  .loncat { animation: loncat .5s; }
  @keyframes muncul { from { opacity: 0; transform: scale(.8) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
  .muncul { animation: muncul .35s ease-out both; }
  @keyframes denyut { 0%,100% { box-shadow: 0 0 0 0 rgba(255,190,90,.55); } 50% { box-shadow: 0 0 0 14px rgba(255,190,90,0); } }
  .denyut { animation: denyut 1.8s infinite; }
  @keyframes kilau { 0%,100% { opacity: .2; transform: scale(.7) rotate(0); } 50% { opacity: 1; transform: scale(1.1) rotate(20deg); } }
  .kilau { animation: kilau 2.4s ease-in-out infinite; }
  @keyframes pecah { 0% { transform: scale(1); opacity: 1; } 60% { transform: scale(1.5); opacity: .6; } 100% { transform: scale(2); opacity: 0; } }
  .pecah { animation: pecah .35s ease-out forwards; pointer-events: none; }
  @keyframes bergetar { 0%,100% { transform: rotate(0); } 25% { transform: rotate(-4deg); } 75% { transform: rotate(4deg); } }
  .bergetar { animation: bergetar .6s ease-in-out infinite; }
  /* gelembung yang muncul satu per satu */
  .masuk { animation: muncul .45s cubic-bezier(.2,1.4,.4,1) both; }
  @media (prefers-reduced-motion: reduce) { * { animation: none !important; } }

  /* ===== TEMA GURU: tenang, lembut, mudah dibaca ===== */
  .tema-guru { background: linear-gradient(180deg,#f4f6ff,#faf5ff); color: #2d3358; min-height: 100vh; }
  .kartu-guru { background: #fff; border: 1px solid #e8eafa; border-radius: 1.25rem; box-shadow: 0 6px 24px rgba(110,120,190,.10); }
  .isian { width: 100%; padding: .65rem .9rem; border: 1.5px solid #d9dcf3; border-radius: .9rem; font-weight: 700; background: #fff; }
  .isian:focus { outline: none; border-color: #8f86ee; box-shadow: 0 0 0 3px rgba(143,134,238,.22); }
  .sisi-guru { background: linear-gradient(180deg,#7f76e6,#9c8ff0 70%,#b6a8f5); }
  .tombol-guru { background: linear-gradient(180deg,#8d84ee,#7468e0); color:#fff; font-family:'Fredoka',sans-serif; font-weight:600;
    border-radius:.9rem; box-shadow: 0 6px 16px rgba(116,104,224,.3); transition: filter .15s, transform .1s; }
  .tombol-guru:hover { filter: brightness(1.06); }
  .tombol-guru:active { transform: translateY(1px); }
</style>
