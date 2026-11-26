<?php
include "config.php";
if (!empty($_SESSION['id_murid'])) { header("Location: peta.php"); exit; }

// Murid TIDAK perlu password: cukup ketuk nama / gambar dirinya.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_murid'] ?? 0);
    $m = mysqli_fetch_assoc(kueri($koneksi, "SELECT id_murid FROM tb_murid WHERE id_murid=? LIMIT 1", "i", $id));
    if ($m) {
        session_regenerate_id(true);
        $_SESSION['id_murid'] = (int)$m['id_murid'];
        [$streak, $bonus] = bonus_harian($koneksi, (int)$m['id_murid']);
        if ($bonus > 0) { $_SESSION['bonus_harian'] = ['streak' => $streak, 'koin' => $bonus]; }
        header("Location: peta.php");
        exit;
    }
}

$daftar = mysqli_query($koneksi,
    "SELECT m.id_murid, m.nama, COALESCE(k.emoji,'🐙') AS emoji
     FROM tb_murid m LEFT JOIN tb_karakter k ON m.id_karakter=k.id_karakter ORDER BY m.nama");
$murid = []; while ($r = mysqli_fetch_assoc($daftar)) { $murid[] = $r; }
$warna = ['#ffe9f1', '#e4f3ff', '#e6f8ec', '#fff3d9', '#efe9ff'];
$judul = "Masuk Murid";
?>
<!DOCTYPE html>
<html lang="id">
<head><?php include "head.php"; ?></head>
<body class="tema-anak font-sans">
<main class="relative z-10 min-h-screen max-w-5xl mx-auto px-5 py-8 lg:py-12 flex flex-col items-center">

  <div class="text-center mb-6">
    <img src="ikon/logo.svg" alt="" class="w-28 h-28 lg:w-40 lg:h-40 mx-auto melayang drop-shadow-lg">
    <h1 class="font-judul font-bold text-4xl lg:text-6xl judul-latar mt-4 leading-tight">Siapa kamu?</h1>
    <p class="font-extrabold text-lg lg:text-2xl teks-lembut mt-1">Ketuk gambar namamu untuk mulai main!</p>
  </div>

  <?php if (count($murid) > 8): ?>
    <input id="cari" type="search" class="isian-anak max-w-sm text-center mb-5" placeholder="🔍 Cari namamu..." autocomplete="off">
  <?php endif; ?>

  <form method="POST" class="w-full">
    <div id="daftar" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 lg:gap-6">
      <?php foreach ($murid as $i => $r): ?>
        <button type="submit" name="id_murid" value="<?= (int)$r['id_murid'] ?>" data-nama="<?= e(strtolower($r['nama'])) ?>"
                class="kartu kartu-hover masuk p-4 lg:p-6 flex flex-col items-center gap-2 active:scale-95" style="animation-delay:<?= min($i, 12) * .05 ?>s">
          <span class="w-24 h-24 lg:w-32 lg:h-32 rounded-full flex items-center justify-center melayang p-2" style="background:<?= $warna[$i % 5] ?>;animation-delay:<?= ($i % 5) * .3 ?>s"><?= avatar($r['emoji'], 'w-full h-full') ?></span>
          <span class="font-judul font-semibold text-xl lg:text-2xl truncate max-w-full"><?= e($r['nama']) ?></span>
        </button>
      <?php endforeach; ?>
    </div>
  </form>

  <?php if (!$murid): ?>
    <div class="kartu p-8 text-center max-w-md"><p class="font-extrabold text-lg">Belum ada murid 😅<br><span class="text-sm teks-lembut">Minta Bu Guru menambahkan namamu di Panel Guru ya!</span></p></div>
  <?php endif; ?>

  <a href="index.php" class="tombol t-abu mt-8 !py-2 text-base">← Kembali</a>
</main>

<script>
  const cari = document.getElementById('cari');
  if (cari) cari.addEventListener('input', () => {
    const q = cari.value.trim().toLowerCase();
    document.querySelectorAll('#daftar button').forEach(b => { b.style.display = b.dataset.nama.includes(q) ? '' : 'none'; });
  });
</script>
</body>
</html>
