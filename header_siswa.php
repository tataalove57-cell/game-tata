<?php
// Bilah atas untuk halaman siswa. Butuh: $m (data murid dari muat_murid) dan $halaman ('peta'/'toko'/'profil')
$halaman = $halaman ?? '';
function menu_aktif($a, $b) { return $a === $b ? 't-biru' : 't-abu'; }
?>
<header class="sticky top-0 z-30 p-3">
  <div class="kartu !rounded-2xl max-w-4xl mx-auto px-3 py-2 flex flex-wrap items-center justify-between gap-2">
    <a href="dashboard_siswa.php" class="flex items-center gap-2">
      <div class="w-12 h-12 rounded-2xl bg-white/80 flex items-center justify-center p-0.5 melayang"><?= avatar($m['emoji'], 'w-full h-full') ?></div>
      <div class="leading-tight">
        <p class="font-judul font-semibold text-lg"><?= e($m['nama']) ?></p>
        <p class="text-xs font-black text-sky-500"><?= ikon('bintang', 'w-4 h-4 -mt-0.5') ?> <?= (int)$m['total_skor'] ?> poin<?php if ((int)$m['streak'] > 1): ?> · 🔥 <?= (int)$m['streak'] ?> hari<?php endif; ?></p>
      </div>
    </a>
    <div class="flex items-center gap-2 flex-wrap">
      <span class="font-judul font-semibold bg-amber-100 text-amber-700 rounded-full px-3 py-1 shadow-sm"><?= ikon('koin', 'w-5 h-5 -mt-0.5') ?> <?= (int)$m['koin'] ?></span>
      <a href="peta.php"            class="tombol <?= menu_aktif($halaman,'peta') ?>  !px-3 !py-1.5 text-sm !border-0 !shadow-none">🗺️ Peta</a>
      <a href="toko.php"            class="tombol <?= menu_aktif($halaman,'toko') ?>  !px-3 !py-1.5 text-sm !border-0 !shadow-none">🛍️ Toko</a>
      <a href="dashboard_siswa.php" class="tombol <?= menu_aktif($halaman,'profil') ?> !px-3 !py-1.5 text-sm !border-0 !shadow-none">🏅 Profil</a>
      <a href="logout.php"          class="tombol t-pink !px-3 !py-1.5 text-sm !border-0 !shadow-none" title="Keluar">🚪</a>
    </div>
  </div>
</header>
