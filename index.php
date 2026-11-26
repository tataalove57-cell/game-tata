<?php
include "config.php";
$judul = "Selamat Datang";
$r = mysqli_query($koneksi, "SHOW TABLES LIKE 'tb_guru'");
$terpasang = $r && mysqli_num_rows($r) > 0;
?>
<!DOCTYPE html>
<html lang="id">
<head><?php include "head.php"; ?></head>
<body class="tema-anak font-sans">
<main class="relative z-10 min-h-screen flex flex-col items-center justify-center px-5 py-10 gap-8 lg:gap-12">

  <?php if (!$terpasang): ?>
    <a href="install.php" class="kartu px-5 py-3 font-black text-sm !bg-amber-100">Database belum dipasang. Klik di sini untuk menjalankan install.php 🛠️</a>
  <?php endif; ?>

  <div class="text-center">
    <div class="flex justify-center items-end gap-3 lg:gap-5 mb-5">
      <img src="ikon/dunia1.svg" alt="" class="w-16 h-16 lg:w-28 lg:h-28 melayang drop-shadow-md">
      <img src="ikon/logo.svg" alt="" class="w-24 h-24 lg:w-40 lg:h-40 melayang drop-shadow-lg" style="animation-delay:.4s">
      <img src="ikon/dunia2.svg" alt="" class="w-16 h-16 lg:w-28 lg:h-28 melayang drop-shadow-md" style="animation-delay:.8s">
    </div>
    <h1 class="font-judul font-bold text-5xl sm:text-6xl lg:text-8xl judul-latar leading-none">Gelembung Ajaib</h1>
    <p class="mt-4 font-extrabold text-lg lg:text-2xl teks-lembut">Belajar sambil memecahkan gelembung!</p>
  </div>

  <div class="grid md:grid-cols-2 gap-5 lg:gap-8 w-full max-w-3xl">
    <a href="login_siswa.php" class="kartu kartu-hover p-6 lg:p-8 flex items-center gap-5 active:scale-95 denyut">
      <img src="avatar/pipi.svg" alt="" class="w-20 h-20 lg:w-24 lg:h-24 melayang">
      <div class="flex-1">
        <h2 class="font-judul font-bold text-3xl lg:text-4xl text-sky-500 leading-tight">Aku Murid</h2>
        <p class="font-bold teks-lembut">Ayo mulai bermain!</p>
      </div>
      <span class="text-3xl">▶️</span>
    </a>
    <a href="login_guru.php" class="kartu kartu-hover p-6 lg:p-8 flex items-center gap-5 active:scale-95">
      <img src="avatar/guru1.svg" alt="" class="w-20 h-20 lg:w-24 lg:h-24">
      <div class="flex-1">
        <h2 class="font-judul font-bold text-3xl lg:text-4xl text-violet-500 leading-tight">Aku Guru</h2>
        <p class="font-bold teks-lembut">Kelola soal &amp; murid</p>
      </div>
      <span class="text-3xl">🔒</span>
    </a>
  </div>
</main>
</body>
</html>
