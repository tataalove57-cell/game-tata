<?php
// Halaman PROFIL murid (ganti nama, teman, lihat lencana). Murid tidak memakai password.
include "config.php";
$m = muat_murid($koneksi);
$id_m = (int)$m['id_murid'];
$pesan = ""; $galat = "";

// karakter yang boleh dipilih = yang gratis + yang sudah dibeli
$boleh = [];
$rb = kueri($koneksi, "SELECT * FROM tb_karakter WHERE harga_koin=0 OR id_karakter IN (SELECT id_karakter FROM tb_koleksi WHERE id_murid=?) ORDER BY id_karakter", "i", $id_m);
while ($k = mysqli_fetch_assoc($rb)) { $boleh[(int)$k['id_karakter']] = $k; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $id_k = (int)($_POST['id_karakter'] ?? 0);
    if ($nama === '') { $galat = "Namanya jangan kosong ya!"; }
    elseif (mb_strlen($nama) > 30) { $galat = "Namanya terlalu panjang."; }
    elseif (!isset($boleh[$id_k])) { $galat = "Teman itu belum kamu punya. Beli dulu di toko ya!"; }
    else {
        kueri($koneksi, "UPDATE tb_murid SET nama=?, id_karakter=? WHERE id_murid=?", "sii", $nama, $id_k, $id_m);
        $pesan = "Hore! Profilmu sudah diperbarui 🎉";
        $m = muat_murid($koneksi);
    }
}
$selesai = (int)mysqli_fetch_row(kueri($koneksi, "SELECT COUNT(*) FROM tb_progres WHERE id_murid=? AND bintang>0", "i", $id_m))[0];
$bintang = (int)mysqli_fetch_row(kueri($koneksi, "SELECT COALESCE(SUM(bintang),0) FROM tb_progres WHERE id_murid=?", "i", $id_m))[0];
$lencana = lencana_murid($koneksi, $id_m);
$dapat = count(array_filter($lencana, function ($x) { return $x[3]; }));
$halaman = 'profil';
$judul = "Profilku";
?>
<!DOCTYPE html>
<html lang="id">
<head><?php include "head.php"; ?></head>
<body class="tema-anak tema-<?= e($m['kelas_tema']) ?> font-sans pb-16">
<?php include "header_siswa.php"; ?>

<main class="relative z-10 max-w-5xl mx-auto px-4 mt-4 grid lg:grid-cols-[320px_1fr] gap-6 items-start">

  <section class="kartu p-6 text-center">
    <div class="gelembung w-36 h-36 lg:w-44 lg:h-44 mx-auto flex items-center justify-center p-4 melayang"><?= avatar($m['emoji'], 'w-full h-full') ?></div>
    <h1 class="font-judul font-bold text-3xl mt-3"><?= e($m['nama']) ?></h1>
    <p class="font-bold text-sky-500"><?= e($m['nama_karakter']) ?></p>
    <div class="grid grid-cols-3 gap-2 mt-5">
      <div class="bg-amber-50 rounded-2xl p-2"><p class="font-judul font-semibold text-2xl"><?= ikon('koin', 'w-6 h-6 -mt-1') ?> <?= (int)$m['koin'] ?></p><p class="text-xs font-black text-amber-600">Koin</p></div>
      <div class="bg-emerald-50 rounded-2xl p-2"><p class="font-judul font-semibold text-2xl">★ <?= $bintang ?></p><p class="text-xs font-black text-emerald-600">Bintang</p></div>
      <div class="bg-sky-50 rounded-2xl p-2"><p class="font-judul font-semibold text-2xl">✔ <?= $selesai ?></p><p class="text-xs font-black text-sky-600">Level</p></div>
    </div>
    <?php if ((int)$m['streak'] > 0): ?><p class="mt-4 font-black text-orange-400">🔥 <?= (int)$m['streak'] ?> hari berturut-turut</p><?php endif; ?>
  </section>

  <div class="space-y-6">
    <section class="kartu p-6 lg:p-8">
      <h2 class="font-judul font-semibold text-2xl lg:text-3xl mb-1">🏅 Lencanaku</h2>
      <p class="font-bold teks-lembut mb-4 text-sm"><?= $dapat ?> dari <?= count($lencana) ?> lencana sudah kamu dapat</p>
      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        <?php foreach ($lencana as [$em, $nama, $ket, $buka]): ?>
          <div class="lencana <?= $buka ? '' : 'kunci' ?>" title="<?= e($ket) ?>">
            <div class="text-4xl"><?= $buka ? e($em) : '🔒' ?></div>
            <p class="font-judul font-semibold text-sm mt-1 leading-tight"><?= e($nama) ?></p>
            <p class="text-[11px] font-bold teks-lembut leading-tight"><?= e($ket) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="kartu p-6 lg:p-8">
      <h2 class="font-judul font-semibold text-2xl lg:text-3xl mb-4">⚙️ Pengaturan Profil</h2>
      <?php if ($pesan): ?><div class="bg-emerald-50 border-2 border-emerald-200 text-emerald-700 font-black p-3 rounded-2xl mb-4 loncat"><?= e($pesan) ?></div><?php endif; ?>
      <?php if ($galat): ?><div class="bg-rose-50 border-2 border-rose-200 text-rose-600 font-black p-3 rounded-2xl mb-4 goyang"><?= e($galat) ?></div><?php endif; ?>

      <form method="POST" class="space-y-5">
        <div>
          <label class="block font-black mb-1">Namaku</label>
          <input class="isian-anak" type="text" name="nama" maxlength="30" value="<?= e($m['nama']) ?>" required>
        </div>
        <div>
          <label class="block font-black mb-2">Temanku</label>
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <?php foreach ($boleh as $id_k => $k): ?>
              <label class="border-2 border-sky-100 rounded-2xl p-3 flex items-center gap-3 cursor-pointer bg-white has-[:checked]:border-sky-400 has-[:checked]:bg-sky-50 transition">
                <input type="radio" name="id_karakter" value="<?= $id_k ?>" class="hidden" <?= (int)$m['id_karakter'] === $id_k ? 'checked' : '' ?>>
                <?= avatar($k['emoji'], 'w-12 h-12') ?>
                <span class="font-judul font-semibold"><?= e($k['nama']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <p class="text-xs font-bold teks-lembut mt-2">Mau teman atau warna baru? Beli di <a href="toko.php" class="underline text-sky-500">Toko</a> ya!</p>
        </div>
        <button class="tombol t-hijau w-full text-2xl !py-4">💾 Simpan</button>
      </form>
    </section>
  </div>
</main>
</body>
</html>
