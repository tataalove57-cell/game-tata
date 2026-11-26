<?php
include "config.php";
if (!empty($_SESSION['id_guru'])) { header("Location: dashboard_guru.php"); exit; }

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $g = mysqli_fetch_assoc(kueri($koneksi, "SELECT id_guru, password FROM tb_guru WHERE username=? LIMIT 1", "s", $username));
    if ($g && password_cocok($password, $g['password'], $lama)) {
        if ($lama) { kueri($koneksi, "UPDATE tb_guru SET password=? WHERE id_guru=?", "si", password_hash($password, PASSWORD_DEFAULT), $g['id_guru']); }
        session_regenerate_id(true);
        $_SESSION['id_guru'] = (int)$g['id_guru'];   // nama ini HARUS sama dengan yang dicek wajib_guru()
        header("Location: dashboard_guru.php");
        exit;
    }
    $error = "Username atau password salah.";
}
$judul = "Masuk Guru";
?>
<!DOCTYPE html>
<html lang="id">
<head><?php include "head.php"; ?></head>
<body class="tema-guru font-sans">
<main class="min-h-screen grid lg:grid-cols-2">

  <!-- panel kiri (desktop) -->
  <section class="hidden lg:flex flex-col justify-between sisi-guru text-white p-14">
    <div class="flex items-center gap-3">
      <img src="ikon/logo.svg" alt="" class="w-12 h-12">
      <span class="font-judul font-semibold text-2xl text-white">Gelembung Ajaib</span>
    </div>
    <div>
      <h1 class="font-judul font-semibold text-5xl leading-tight">Panel Guru</h1>
      <p class="text-white/85 font-bold text-lg mt-3 max-w-md">Atur soal, kelola akun murid, dan pantau perkembangan belajar mereka di satu tempat.</p>
      <ul class="mt-8 space-y-3 font-bold text-white/90">
        <li class="flex items-center gap-3"><span class="text-2xl">🧩</span> Tambah &amp; hapus soal per level</li>
        <li class="flex items-center gap-3"><span class="text-2xl">🎒</span> Tambah murid cukup dengan nama (tanpa password)</li>
        <li class="flex items-center gap-3"><span class="text-2xl">🏆</span> Lihat peringkat dan progres murid</li>
      </ul>
    </div>
    <p class="text-sm text-white/70 font-bold">Permainan edukasi untuk anak TK</p>
  </section>

  <!-- form -->
  <section class="flex items-center justify-center p-6 lg:p-14">
    <div class="w-full max-w-md">
      <div class="lg:hidden text-center mb-6">
        <img src="ikon/logo.svg" alt="" class="w-16 h-16 mx-auto">
        <p class="font-judul font-semibold text-2xl text-violet-600 mt-2">Panel Guru</p>
      </div>
      <h2 class="font-judul font-semibold text-3xl hidden lg:block">Selamat datang kembali</h2>
      <p class="text-slate-500 font-bold mb-6 hidden lg:block">Masuk untuk mengelola permainan.</p>

      <?php if ($error): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-700 font-bold text-sm px-4 py-3 rounded-xl mb-5"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" class="space-y-5">
        <div>
          <label class="block font-bold text-sm text-slate-700 mb-1.5">Username</label>
          <input class="isian" type="text" name="username" required autofocus autocomplete="username">
        </div>
        <div>
          <label class="block font-bold text-sm text-slate-700 mb-1.5">Password</label>
          <input class="isian" type="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="w-full tombol-guru text-lg py-3">Masuk</button>
      </form>
      <a href="index.php" class="block text-center font-bold text-violet-500 mt-6 text-sm">← Kembali ke halaman utama</a>
    </div>
  </section>
</main>
</body>
</html>
