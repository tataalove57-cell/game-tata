<?php
// Menu samping untuk halaman guru. Butuh: $guru (dari muat_guru) dan $menu ('dashboard'/'siswa'/'laporan'/'soal'/'profil')
$menu = $menu ?? '';
$item = [
  ['dashboard', '📊', 'Ringkasan',   'dashboard_guru.php?tab=dashboard'],
  ['siswa',     '🎒', 'Data Murid',  'dashboard_guru.php?tab=siswa'],
  ['laporan',   '📈', 'Laporan',     'dashboard_guru.php?tab=laporan'],
  ['soal',      '🧩', 'Kelola Soal', 'admin_kelola.php'],
  ['profil',    '⚙️', 'Profil',      'dashboard_guru.php?tab=profil'],
];
?>
<aside class="sisi-guru md:w-64 md:sticky md:top-0 md:h-screen text-white p-4 md:p-6 flex flex-col gap-4 md:justify-between shrink-0">
  <div>
    <div class="flex items-center gap-3 mb-4 md:mb-8">
      <img src="ikon/logo.svg" alt="" class="w-11 h-11">
      <div class="leading-tight">
        <p class="font-judul font-semibold text-lg">Panel Guru</p>
        <p class="text-[10px] font-bold uppercase tracking-widest text-white/70">Gelembung Ajaib</p>
      </div>
    </div>
    <nav class="flex md:flex-col gap-2 overflow-x-auto">
      <?php foreach ($item as [$kode, $ikon, $label, $url]): ?>
        <a href="<?= $url ?>" class="flex items-center gap-3 px-4 py-2.5 rounded-xl font-bold text-sm whitespace-nowrap transition
           <?= $menu === $kode ? 'bg-white text-violet-600 shadow-lg' : 'text-white/90 hover:bg-white/20' ?>">
          <span class="text-lg"><?= $ikon ?></span> <?= $label ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>
  <div class="flex md:flex-col gap-3 items-center md:items-stretch">
    <div class="bg-white/20 rounded-xl p-3 flex items-center gap-3 flex-1">
      <div class="w-10 h-10 rounded-full bg-white/80 overflow-hidden flex items-center justify-center"><?= avatar($guru['avatar'] ?? 'guru1', 'w-full h-full') ?></div>
      <div class="overflow-hidden leading-tight">
        <p class="font-bold text-sm truncate"><?= e($guru['nama_lengkap']) ?></p>
        <p class="text-xs text-white/70">@<?= e($guru['username']) ?></p>
      </div>
    </div>
    <a href="logout.php" class="bg-white/25 hover:bg-white/35 rounded-xl py-2.5 px-4 text-center font-bold text-sm">🚪 Keluar</a>
  </div>
</aside>
