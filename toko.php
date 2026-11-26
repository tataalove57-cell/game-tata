<?php
include "config.php";
$m = muat_murid($koneksi);
$id_m = (int)$m['id_murid'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis = ($_POST['jenis'] ?? '') === 'tema' ? 'tema' : 'karakter';
    $id_b  = (int)($_POST['id_barang'] ?? 0);

    if ($jenis === 'karakter') { $tb = 'tb_karakter'; $pk = 'id_karakter'; $kol = 'tb_koleksi';       $kolom_pakai = 'id_karakter'; }
    else                       { $tb = 'tb_tema';     $pk = 'id_tema';     $kol = 'tb_koleksi_tema';  $kolom_pakai = 'id_tema'; }

    $b = mysqli_fetch_assoc(kueri($koneksi, "SELECT * FROM $tb WHERE $pk=?", "i", $id_b));
    if (!$b) { header("Location: toko.php"); exit; }
    $punya = ((int)$b['harga_koin'] === 0) ||
             mysqli_num_rows(kueri($koneksi, "SELECT 1 FROM $kol WHERE id_murid=? AND $pk=?", "ii", $id_m, $id_b)) > 0;
    $tab = "&tab=" . $jenis;
    if ($punya) {
        kueri($koneksi, "UPDATE tb_murid SET $kolom_pakai=? WHERE id_murid=?", "ii", $id_b, $id_m);
        header("Location: toko.php?pesan=dipakai$tab"); exit;
    }
    if ((int)$m['koin'] >= (int)$b['harga_koin']) {
        kueri($koneksi, "UPDATE tb_murid SET koin = koin - ?, $kolom_pakai=? WHERE id_murid=?", "iii", $b['harga_koin'], $id_b, $id_m);
        kueri($koneksi, "INSERT IGNORE INTO $kol (id_murid, $pk) VALUES (?,?)", "ii", $id_m, $id_b);
        header("Location: toko.php?pesan=berhasil$tab"); exit;
    }
    header("Location: toko.php?pesan=gagal$tab"); exit;
}

$tab = ($_GET['tab'] ?? 'karakter') === 'tema' ? 'tema' : 'karakter';
$milik = []; $milik_tema = [];
$rk = kueri($koneksi, "SELECT id_karakter FROM tb_koleksi WHERE id_murid=?", "i", $id_m);
while ($x = mysqli_fetch_assoc($rk)) { $milik[(int)$x['id_karakter']] = true; }
$rt = kueri($koneksi, "SELECT id_tema FROM tb_koleksi_tema WHERE id_murid=?", "i", $id_m);
while ($x = mysqli_fetch_assoc($rt)) { $milik_tema[(int)$x['id_tema']] = true; }

$daftar = ($tab === 'tema')
    ? mysqli_query($koneksi, "SELECT id_tema AS id, nama, emoji, deskripsi, harga_koin, kelas FROM tb_tema ORDER BY harga_koin, id_tema")
    : mysqli_query($koneksi, "SELECT id_karakter AS id, nama, emoji, deskripsi, harga_koin, '' AS kelas FROM tb_karakter ORDER BY harga_koin, id_karakter");
$dipakai_id = ($tab === 'tema') ? (int)$m['id_tema'] : (int)$m['id_karakter'];
$pesan = $_GET['pesan'] ?? '';
$halaman = 'toko';
$judul = "Toko";
?>

<!DOCTYPE html>
<html lang="id">
<head><?php include "head.php"; ?></head>
<body class="tema-anak tema-<?= e($m['kelas_tema']) ?> font-sans pb-16">
<?php include "header_siswa.php"; ?>

<main class="relative z-10 max-w-6xl mx-auto px-4 mt-4">
  <div class="text-center mb-5">
    <h1 class="font-judul font-bold text-4xl lg:text-6xl judul-latar">🛍️ Toko Ajaib</h1>
    <p class="font-extrabold teks-lembut lg:text-xl mt-1">Kumpulkan koin, lalu pilih yang kamu suka!</p>
  </div>

  <div class="flex justify-center gap-3 mb-6">
    <a href="toko.php?tab=karakter" class="tombol <?= $tab === 'karakter' ? 't-ungu' : 't-abu' ?>">🐾 Teman</a>
    <a href="toko.php?tab=tema"     class="tombol <?= $tab === 'tema' ? 't-ungu' : 't-abu' ?>">🎨 Warna Latar</a>
  </div>

  <?php if ($pesan === 'berhasil'): ?><div class="kartu !rounded-2xl !bg-emerald-50 px-5 py-3 font-black text-center mb-5 loncat">YAY! Berhasil dibeli dan langsung dipakai! 🎉</div>
  <?php elseif ($pesan === 'dipakai'): ?><div class="kartu !rounded-2xl !bg-sky-50 px-5 py-3 font-black text-center mb-5">Berhasil diganti! 😊</div>
  <?php elseif ($pesan === 'gagal'): ?><div class="kartu !rounded-2xl !bg-rose-50 px-5 py-3 font-black text-center mb-5 goyang">Aduh, koinmu belum cukup. Ayo main lagi!</div><?php endif; ?>

  <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 lg:gap-6">
    <?php $no = 0; while ($k = mysqli_fetch_assoc($daftar)):
        $id_k = (int)$k['id'];
        $punya = ((int)$k['harga_koin'] === 0) || isset(($tab === 'tema' ? $milik_tema : $milik)[$id_k]);
        $dipakai = $dipakai_id === $id_k;
        $cukup = (int)$m['koin'] >= (int)$k['harga_koin'];
    ?>
      <div class="kartu masuk p-4 lg:p-5 text-center flex flex-col justify-between <?= $dipakai ? 'ring-4 ring-emerald-300' : '' ?>" style="animation-delay:<?= $no++ * .04 ?>s">
        <div>
          <?php if ($tab === 'tema'): ?>
            <div class="tema-anak tema-<?= e($k['kelas']) ?> h-20 rounded-2xl mb-2 flex items-center justify-center text-5xl !min-h-0" style="-webkit-user-select:none"><?= e($k['emoji']) ?></div>
          <?php else: ?>
            <div class="w-24 h-24 lg:w-28 lg:h-28 mx-auto <?= $dipakai ? 'melayang' : '' ?>"><?= avatar($k['emoji'], 'w-full h-full') ?></div>
          <?php endif; ?>
          <h3 class="font-judul font-semibold text-xl mt-1"><?= e($k['nama']) ?></h3>
          <p class="text-xs lg:text-sm font-bold teks-lembut leading-tight"><?= e($k['deskripsi']) ?></p>
        </div>
        <div class="mt-4">
          <?php if ($dipakai): ?>
            <p class="font-judul font-semibold text-emerald-500">✔ Sedang dipakai</p>
          <?php else: ?>
            <form method="POST">
              <input type="hidden" name="jenis" value="<?= $tab ?>">
              <input type="hidden" name="id_barang" value="<?= $id_k ?>">
              <?php if ($punya): ?>
                <button class="tombol t-biru w-full !py-2 text-base">Pakai</button>
              <?php else: ?>
                <p class="font-judul font-semibold text-amber-500 mb-2"><?= ikon('koin', 'w-5 h-5 -mt-1') ?> <?= (int)$k['harga_koin'] ?></p>
                <button class="tombol w-full !py-2 text-base <?= $cukup ? 't-kuning' : 't-abu' ?>">Beli</button>
              <?php endif; ?>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</main>
</body>
</html>
