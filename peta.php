<?php
include "config.php";
$m = muat_murid($koneksi);
$id_m = (int)$m['id_murid'];
$halaman = 'peta';
$judul = "Peta Petualangan";

// hadiah login harian (diisi oleh login_siswa.php), tampil sekali saja
$bonus = $_SESSION['bonus_harian'] ?? null;
unset($_SESSION['bonus_harian']);

// progres murid: [id_level => bintang]
$prog = [];
$rp = kueri($koneksi, "SELECT id_level, bintang FROM tb_progres WHERE id_murid=?", "i", $id_m);
while ($p = mysqli_fetch_assoc($rp)) { $prog[(int)$p['id_level']] = (int)$p['bintang']; }

// semua level, dikelompokkan per dunia
$levels = [];
$rl = mysqli_query($koneksi, "SELECT * FROM tb_level ORDER BY id_dunia, urutan");
while ($l = mysqli_fetch_assoc($rl)) { $levels[(int)$l['id_dunia']][] = $l; }

$dunia_rs = mysqli_query($koneksi, "SELECT * FROM tb_dunia ORDER BY urutan");
$dunia = []; while ($d = mysqli_fetch_assoc($dunia_rs)) { $dunia[] = $d; }

// level berikutnya yang layak dimainkan = tombol "Lanjutkan"
$lanjut = null;
foreach ($dunia as $d) {
    $prev = null;
    foreach ($levels[(int)$d['id_dunia']] ?? [] as $i => $l) {
        $terbuka = ($i === 0) || (($prog[$prev] ?? 0) >= 1);
        if ($terbuka && ($prog[(int)$l['id_level']] ?? 0) === 0) { $lanjut = $l; break 2; }
        $prev = (int)$l['id_level'];
    }
}

$papan  = mysqli_query($koneksi, "SELECT m.id_murid, m.nama, m.total_skor, COALESCE(k.emoji,'🐙') AS emoji FROM tb_murid m LEFT JOIN tb_karakter k ON m.id_karakter=k.id_karakter ORDER BY m.total_skor DESC LIMIT 5");
$tint = ['150,205,250', '250,175,212', '130,226,185', '255,222,120', '194,180,250'];
$medali = ['🥇', '🥈', '🥉', '4️⃣', '5️⃣'];
$total_bintang = array_sum($prog);
?>

<!DOCTYPE html>
<html lang="id">
<head><?php include "head.php"; ?></head>
<body class="tema-anak tema-<?= e($m['kelas_tema']) ?> font-sans pb-16">
<?php include "header_siswa.php"; ?>

<main class="relative z-10 max-w-6xl mx-auto px-4 mt-2 grid lg:grid-cols-[1fr_320px] gap-6 items-start">

  <?php if (isset($_GET['terkunci'])): ?>
    <div class="lg:col-span-2 kartu !rounded-2xl px-5 py-3 font-black text-center !bg-amber-100/90">Level itu masih terkunci. Selesaikan level sebelumnya dulu ya! 🔒</div>
  <?php endif; ?>

  <?php if ($lanjut): ?>
    <a href="main.php?level=<?= (int)$lanjut['id_level'] ?>" class="lg:col-span-2 kartu kartu-hover px-5 py-4 flex items-center gap-4 denyut">
      <?= ikon('logo', 'w-12 h-12 melayang') ?>
      <span class="flex-1 leading-tight"><span class="block font-black text-sm teks-lembut">Lanjutkan petualangan</span><span class="font-judul font-semibold text-xl lg:text-2xl"><?= e($lanjut['judul']) ?></span></span>
      <span class="tombol t-hijau !py-2">Main ▶</span>
    </a>
  <?php endif; ?>

  <!-- Dunia & level -->
  <div class="space-y-6 lg:order-1 order-2">
    <?php foreach ($dunia as $d):
        $daftar = $levels[(int)$d['id_dunia']] ?? [];
        $dapat = 0; foreach ($daftar as $l) { $dapat += $prog[(int)$l['id_level']] ?? 0; }
        $maks = max(1, count($daftar) * 3);
    ?>
    <section class="kartu p-5 lg:p-8">
      <div class="flex items-center gap-4 mb-5">
        <?= ikon_dunia($d['emoji'], 'w-14 h-14 lg:w-20 lg:h-20 shrink-0') ?>
        <div class="flex-1">
          <h2 class="font-judul font-semibold text-2xl lg:text-3xl leading-tight"><?= e($d['nama']) ?></h2>
          <div class="h-3 bg-sky-100 rounded-full mt-2 overflow-hidden"><div class="h-full bg-gradient-to-r from-emerald-300 to-lime-300 rounded-full transition-all" style="width:<?= round($dapat / $maks * 100) ?>%"></div></div>
        </div>
        <span class="font-judul font-semibold text-amber-500 text-lg">★ <?= $dapat ?>/<?= $maks ?></span>
      </div>

      <div class="flex flex-wrap justify-center gap-x-6 gap-y-7">
        <?php
        $prevId = null;
        foreach ($daftar as $i => $l):
            $id_l = (int)$l['id_level'];
            $bintang = $prog[$id_l] ?? 0;
            $terbuka = ($i === 0) || (($prog[$prevId] ?? 0) >= 1);
            $sekarang = $terbuka && $bintang === 0;
            $prevId = $id_l;
        ?>
          <div class="w-28 lg:w-32 text-center">
          <?php if ($terbuka): ?>
            <a href="main.php?level=<?= $id_l ?>" class="gelembung flex flex-col items-center justify-center mx-auto leading-none <?= $sekarang ? 'w-28 h-28 lg:w-32 lg:h-32 melayang ring-4 ring-amber-200' : 'w-24 h-24 lg:w-28 lg:h-28' ?>" style="--tint:<?= $tint[(int)$l['urutan'] % 5] ?>">
              <span class="text-4xl lg:text-5xl"><?= (int)$l['urutan'] ?></span>
              <span class="text-sm mt-1 tracking-tight"><span class="text-amber-400"><?= str_repeat('★', $bintang) ?></span><span class="text-white/80"><?= str_repeat('★', 3 - $bintang) ?></span></span>
            </a>
            <?php if ($sekarang): ?><span class="inline-block -mt-3 relative bg-pink-400 text-white font-judul font-semibold text-xs px-3 py-0.5 rounded-full border-2 border-white shadow">MULAI!</span><?php endif; ?>
          <?php else: ?>
            <div class="w-24 h-24 lg:w-28 lg:h-28 mx-auto rounded-full bg-indigo-100/80 border-2 border-white flex items-center justify-center text-4xl shadow-inner" title="Terkunci">🔒</div>
          <?php endif; ?>
            <p class="text-xs lg:text-sm font-black mt-2 leading-tight"><?= e($l['judul']) ?></p>
          </div>
        <?php endforeach; ?>
        <?php if (!$daftar): ?><p class="font-bold teks-lembut">Level belum tersedia 🚀</p><?php endif; ?>
      </div>
    </section>
    <?php endforeach; ?>
  </div>

  <!-- Papan skor -->
  <aside class="lg:order-2 order-1 lg:sticky lg:top-28 space-y-4">
    <section class="kartu p-5 !bg-amber-50/90">
      <h2 class="font-judul font-semibold text-xl text-center text-amber-700 mb-3">🏆 Juara Gelembung</h2>
      <div class="space-y-2">
        <?php $no = 0; while ($lb = mysqli_fetch_assoc($papan)): ?>
          <div class="flex items-center justify-between bg-white rounded-2xl px-4 py-2 shadow-sm font-black text-sm <?= (int)$lb['id_murid'] === $id_m ? 'ring-2 ring-sky-300' : '' ?>">
            <span class="flex items-center gap-2 truncate"><span class="text-lg"><?= $medali[$no] ?></span><?= avatar($lb['emoji'], 'w-8 h-8') ?><span class="truncate"><?= e($lb['nama']) ?></span></span>
            <span class="text-amber-600 bg-amber-50 rounded-xl px-2 py-0.5"><?= ikon('bintang', 'w-4 h-4 -mt-0.5') ?> <?= (int)$lb['total_skor'] ?></span>
          </div>
        <?php $no++; endwhile; ?>
        <?php if ($no === 0): ?><p class="text-center font-bold text-amber-800 text-sm">Belum ada skor 😅</p><?php endif; ?>
      </div>
    </section>
    <section class="kartu p-5 text-center hidden lg:block">
      <p class="font-black teks-lembut">Bintang kamu</p>
      <p class="font-judul font-bold text-5xl text-amber-400">★ <?= $total_bintang ?></p>
      <?php if ((int)$m['streak'] > 0): ?><p class="font-black text-orange-400 mt-1">🔥 <?= (int)$m['streak'] ?> hari berturut-turut</p><?php endif; ?>
    </section>
  </aside>
</main>

<?php if ($bonus): ?>
<div id="bonus" class="fixed inset-0 z-50 bg-indigo-900/30 backdrop-blur-sm flex items-center justify-center p-4">
  <div class="kartu p-8 text-center max-w-sm w-full muncul">
    <?= ikon('koin', 'w-24 h-24 mb-2 melayang') ?>
    <h2 class="font-judul font-bold text-3xl">Selamat datang kembali!</h2>
    <p class="font-extrabold text-orange-400 mt-1 text-lg">🔥 <?= (int)$bonus['streak'] ?> hari berturut-turut</p>
    <p class="font-judul font-semibold text-2xl text-amber-500 mt-3">+<?= (int)$bonus['koin'] ?> koin hadiah harian</p>
    <p class="text-sm font-bold teks-lembut mt-2">Main setiap hari supaya hadiahnya makin besar!</p>
    <button class="tombol t-hijau mt-5 text-xl" onclick="document.getElementById('bonus').remove()">Yeay, terima kasih!</button>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
<script>window.addEventListener('load', () => { if (window.confetti) confetti({ particleCount: 120, spread: 80, origin: { y: .5 } }); });</script>
<?php endif; ?>
</body>
</html>
