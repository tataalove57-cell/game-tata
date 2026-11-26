<?php
// ===== INSTALLER GELEMBUNG AJAIB =====
// Aman: tidak menimpa config.php, dan menolak jalan kalau database sudah ada
// (supaya data murid tidak terhapus tidak sengaja). Untuk reset total: install.php?reset=ya
// Soal bawaan ada di seed_soal.php
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . "/seed_soal.php";

$koneksi = mysqli_connect("localhost", "root", "");
$sudahAda = false;
if ($koneksi && @mysqli_select_db($koneksi, "gelembung_ajaib")) {
    $cek = mysqli_query($koneksi, "SHOW TABLES LIKE 'tb_guru'");
    $sudahAda = $cek && mysqli_num_rows($cek) > 0;
}
if ($sudahAda && ($_GET['reset'] ?? '') !== 'ya') {
    echo '<!DOCTYPE html><meta charset="utf-8"><body style="font-family:sans-serif;max-width:560px;margin:60px auto;padding:0 20px">'
       . '<h2>Database sudah terpasang ✅</h2>'
       . '<p>Menjalankan ulang installer akan <b>MENGHAPUS SEMUA DATA</b> (murid, progres, soal tambahan).</p>'
       . '<p><a href="index.php">← Kembali ke aplikasi</a> &nbsp;|&nbsp; <a href="install.php?reset=ya" onclick="return confirm(\'Yakin hapus semua data?\')" style="color:#c00">Reset total database</a></p>';
    exit;
}
if (!$koneksi) { die("Koneksi ke MySQL gagal. Pastikan MySQL di XAMPP sudah menyala."); }

// pembantu: jalankan SQL (dengan atau tanpa parameter) dan berhenti kalau error
function jalan($k, $sql, $tipe = "", ...$p) {
    if ($tipe === "") { $ok = mysqli_query($k, $sql); }
    else {
        $st = mysqli_prepare($k, $sql);
        if ($st) { mysqli_stmt_bind_param($st, $tipe, ...$p); $ok = mysqli_stmt_execute($st); }
        else { $ok = false; }
    }
    if (!$ok) { die("<pre>Instalasi berhenti karena error:\n" . htmlspecialchars(mysqli_error($k)) . "\n\nQuery:\n" . htmlspecialchars(substr($sql, 0, 300)) . "</pre>"); }
}

mysqli_query($koneksi, "DROP DATABASE IF EXISTS gelembung_ajaib");
mysqli_query($koneksi, "CREATE DATABASE gelembung_ajaib CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
mysqli_select_db($koneksi, "gelembung_ajaib");
mysqli_set_charset($koneksi, "utf8mb4");

$hGuru = password_hash('guru123', PASSWORD_DEFAULT);

// ---------- TABEL ----------
$tabel = [
  "CREATE TABLE tb_guru (
      id_guru INT AUTO_INCREMENT PRIMARY KEY,
      nama_lengkap VARCHAR(50) NOT NULL,
      username VARCHAR(50) NOT NULL UNIQUE,
      password VARCHAR(255) NOT NULL,
      avatar VARCHAR(16) NOT NULL DEFAULT 'guru1'
   ) ENGINE=InnoDB",

  "CREATE TABLE tb_karakter (
      id_karakter INT AUTO_INCREMENT PRIMARY KEY,
      nama VARCHAR(30) NOT NULL,
      emoji VARCHAR(10) NOT NULL,
      deskripsi VARCHAR(100),
      harga_koin INT DEFAULT 0
   ) ENGINE=InnoDB",

  // tema latar warna yang bisa dibeli murid
  "CREATE TABLE tb_tema (
      id_tema INT AUTO_INCREMENT PRIMARY KEY,
      nama VARCHAR(30) NOT NULL,
      emoji VARCHAR(10) NOT NULL,
      kelas VARCHAR(20) NOT NULL,
      deskripsi VARCHAR(100),
      harga_koin INT DEFAULT 0
   ) ENGINE=InnoDB",

  // Murid TIDAK memakai password. kolom password dibiarkan kosong demi kompatibilitas.
  "CREATE TABLE tb_murid (
      id_murid INT AUTO_INCREMENT PRIMARY KEY,
      nama VARCHAR(50) NOT NULL,
      username VARCHAR(50) NOT NULL UNIQUE,
      password VARCHAR(255) NOT NULL DEFAULT '',
      id_karakter INT DEFAULT 1,
      id_tema INT DEFAULT 1,
      koin INT DEFAULT 0,
      total_skor INT DEFAULT 0,
      streak INT DEFAULT 0,
      terakhir_main DATE NULL
   ) ENGINE=InnoDB",

  "CREATE TABLE tb_dunia (
      id_dunia INT AUTO_INCREMENT PRIMARY KEY,
      nama VARCHAR(50) NOT NULL,
      emoji VARCHAR(10) NOT NULL,
      urutan INT NOT NULL
   ) ENGINE=InnoDB",

  "CREATE TABLE tb_level (
      id_level INT AUTO_INCREMENT PRIMARY KEY,
      id_dunia INT NOT NULL,
      urutan INT NOT NULL,
      judul VARCHAR(50) NOT NULL,
      fokus_keterampilan VARCHAR(50) NOT NULL
   ) ENGINE=InnoDB",

  "CREATE TABLE tb_soal (
      id_soal INT AUTO_INCREMENT PRIMARY KEY,
      id_level INT NOT NULL,
      jenis ENUM('pop','suara','tulis','dengar','baca','ingat','gambar','kartu','nada') DEFAULT 'pop',
      pertanyaan VARCHAR(255) NOT NULL,
      gambar_emoji VARCHAR(100),
      kunci_jawaban VARCHAR(100),
      ucapan VARCHAR(400) NULL,
      bahasa VARCHAR(8) NOT NULL DEFAULT 'id-ID'
   ) ENGINE=InnoDB",

  "CREATE TABLE tb_pilihan (
      id_pilihan INT AUTO_INCREMENT PRIMARY KEY,
      id_soal INT NOT NULL,
      isi VARCHAR(100) NOT NULL,
      benar TINYINT(1) DEFAULT 0
   ) ENGINE=InnoDB",

  "CREATE TABLE tb_koleksi (
      id_murid INT NOT NULL,
      id_karakter INT NOT NULL,
      PRIMARY KEY (id_murid, id_karakter)
   ) ENGINE=InnoDB",

  "CREATE TABLE tb_koleksi_tema (
      id_murid INT NOT NULL,
      id_tema INT NOT NULL,
      PRIMARY KEY (id_murid, id_tema)
   ) ENGINE=InnoDB",

  // bintang tertinggi tiap murid di tiap level (dipakai untuk membuka level berikutnya)
  "CREATE TABLE tb_progres (
      id_progres INT AUTO_INCREMENT PRIMARY KEY,
      id_murid INT NOT NULL,
      id_level INT NOT NULL,
      bintang TINYINT NOT NULL DEFAULT 0,
      skor INT NOT NULL DEFAULT 0,
      UNIQUE KEY uk_progres (id_murid, id_level)
   ) ENGINE=InnoDB",
];
foreach ($tabel as $sql) { jalan($koneksi, $sql); }

// ---------- DATA AWAL ----------
jalan($koneksi, "INSERT INTO tb_guru (nama_lengkap, username, password) VALUES ('Guru Admin', 'guru', ?)", "s", $hGuru);

$karakter = [
  ['Bubo', '🐙', 'Gurita Ceria', 0],
  ['Kuku', '🐢', 'Kura-kura Santai', 20],
  ['Pipi', '🐥', 'Anak Ayam Pintar', 30],
  ['Lulu', '🐰', 'Kelinci Manis', 40],
  ['Kiko', '🦊', 'Rubah Cerdik', 50],
  ['Momo', '🐻', 'Beruang Pelukan', 70],
  ['Zizi', '🦋', 'Kupu-kupu Cantik', 90],
  ['Nino', '🦄', 'Kuda Poni Ajaib', 100],
  ['Leo',  '🦁', 'Singa Pemberani', 120],
  ['Milo', '🐼', 'Panda Bijak', 150],
];
foreach ($karakter as [$n, $e, $d, $h]) {
    jalan($koneksi, "INSERT INTO tb_karakter (nama, emoji, deskripsi, harga_koin) VALUES (?,?,?,?)", "sssi", $n, $e, $d, $h);
}

$tema = [
  ['Langit Pagi', '☁️', 'langit', 'Biru muda yang tenang', 0],
  ['Senja', '🌇', 'senja', 'Jingga dan merah muda', 40],
  ['Hutan', '🌿', 'hutan', 'Hijau segar', 60],
  ['Laut', '🌊', 'laut', 'Biru laut yang sejuk', 80],
  ['Taman Bunga', '🌷', 'bunga', 'Merah muda manis', 100],
  ['Malam Bintang', '🌌', 'malam', 'Ungu lembut', 150],
];
foreach ($tema as [$n, $e, $kls, $d, $h]) {
    jalan($koneksi, "INSERT INTO tb_tema (nama, emoji, kelas, deskripsi, harga_koin) VALUES (?,?,?,?,?)", "ssssi", $n, $e, $kls, $d, $h);
}

// murid contoh (tanpa password). Bisa dihapus / ditambah lewat Panel Guru.
foreach ([['Tata', 'tata', 1, 100, 150], ['Budi', 'budi', 3, 50, 80], ['Siti', 'siti', 5, 200, 300]] as [$n, $u, $k, $koin, $skor]) {
    jalan($koneksi, "INSERT INTO tb_murid (nama, username, id_karakter, koin, total_skor) VALUES (?,?,?,?,?)", "ssiii", $n, $u, $k, $koin, $skor);
}
jalan($koneksi, "INSERT INTO tb_koleksi (id_murid, id_karakter) VALUES (2,3),(3,5)");

// ---------- DUNIA, LEVEL, SOAL dari seed_soal.php ----------
$data = data_game();
foreach ($data['dunia'] as [$id, $nama, $emoji, $urut]) {
    jalan($koneksi, "INSERT INTO tb_dunia (id_dunia, nama, emoji, urutan) VALUES (?,?,?,?)", "issi", $id, $nama, $emoji, $urut);
}
$urutDunia = [];
foreach ($data['level'] as [$id_dunia, $judul, $fokus, $daftarSoal]) {
    $urutDunia[$id_dunia] = ($urutDunia[$id_dunia] ?? 0) + 1;
    jalan($koneksi, "INSERT INTO tb_level (id_dunia, urutan, judul, fokus_keterampilan) VALUES (?,?,?,?)", "iiss", $id_dunia, $urutDunia[$id_dunia], $judul, $fokus);
    $id_level = mysqli_insert_id($koneksi);
    foreach ($daftarSoal as $s) {
        jalan($koneksi, "INSERT INTO tb_soal (id_level, jenis, pertanyaan, gambar_emoji, kunci_jawaban, ucapan, bahasa) VALUES (?,?,?,?,?,?,?)",
              "issssss", $id_level, $s['jenis'], $s['q'], $s['e'], $s['k'], $s['u'], $s['b']);
        $id_soal = mysqli_insert_id($koneksi);
        foreach ($s['p'] as [$isi, $benar]) {
            jalan($koneksi, "INSERT INTO tb_pilihan (id_soal, isi, benar) VALUES (?,?,?)", "isi", $id_soal, $isi, $benar);
        }
    }
}

header("Location: index.php");
exit;
