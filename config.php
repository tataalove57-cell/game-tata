<?php
// =====================================================
// config.php  -> dimuat PALING PERTAMA oleh setiap halaman
// Isinya: session, koneksi database, dan fungsi bantu.
// =====================================================

// Session dimulai di sini, jadi semua halaman yang include config.php otomatis punya session
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$host = "localhost";
$user = "root";
$pass = "";
$db   = "gelembung_ajaib";

$koneksi = mysqli_connect($host, $user, $pass);
if (!$koneksi) { die("Koneksi gagal: " . mysqli_connect_error()); }

mysqli_query($koneksi, "CREATE DATABASE IF NOT EXISTS $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
mysqli_select_db($koneksi, $db);
mysqli_set_charset($koneksi, "utf8mb4");

// Migrasi otomatis: database lama belum punya kolom avatar guru -> ditambahkan sendiri (data tidak hilang)
$cekGuru = mysqli_query($koneksi, "SHOW TABLES LIKE 'tb_guru'");
if ($cekGuru && mysqli_num_rows($cekGuru) > 0) {
    $cekKolom = mysqli_query($koneksi, "SHOW COLUMNS FROM tb_guru LIKE 'avatar'");
    if ($cekKolom && mysqli_num_rows($cekKolom) === 0) {
        mysqli_query($koneksi, "ALTER TABLE tb_guru ADD avatar VARCHAR(16) NOT NULL DEFAULT 'guru1'");
    }
}

// Pilihan emoji avatar untuk guru
$AVATAR_GURU = ['guru1', 'guru2', 'guru3', 'guru4', 'guru5', 'guru6'];

// ---------- FUNGSI BANTU ----------

// e() = aman menampilkan teks di HTML (mencegah XSS)
function e($teks) { return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8'); }

// kueri() = menjalankan SQL dengan prepared statement (aman dari SQL Injection)
// Contoh: kueri($koneksi, "SELECT * FROM tb_murid WHERE id_murid=?", "i", $id);
// "i" = angka, "s" = teks. Isi tanda ? diberikan berurutan setelahnya.
function kueri($koneksi, $sql, $tipe = "", ...$param) {
    $st = mysqli_prepare($koneksi, $sql);
    if ($tipe !== "") { mysqli_stmt_bind_param($st, $tipe, ...$param); }
    mysqli_stmt_execute($st);
    return mysqli_stmt_get_result($st);   // untuk SELECT = hasil, untuk INSERT/UPDATE = false
}

// Cek password. Mengerti password baru (hash) dan password lama (teks biasa).
// $lama jadi true kalau password masih teks biasa -> sebaiknya di-hash ulang.
function password_cocok($input, $tersimpan, &$lama = false) {
    $lama = false;
    if (!empty(password_get_info($tersimpan)['algo'])) {
        return password_verify($input, $tersimpan);
    }
    if (hash_equals((string)$tersimpan, (string)$input)) { $lama = true; return true; }
    return false;
}

// Penjaga halaman: kalau belum login, lempar ke halaman login
function wajib_guru()  { if (empty($_SESSION['id_guru']))  { header("Location: login_guru.php");  exit; } return (int)$_SESSION['id_guru']; }
function wajib_murid() { if (empty($_SESSION['id_murid'])) { header("Location: login_siswa.php"); exit; } return (int)$_SESSION['id_murid']; }

function muat_guru($koneksi) {
    $id = wajib_guru();
    $g = mysqli_fetch_assoc(kueri($koneksi, "SELECT * FROM tb_guru WHERE id_guru=?", "i", $id));
    if (!$g) { unset($_SESSION['id_guru']); header("Location: login_guru.php"); exit; }
    return $g;
}

function muat_murid($koneksi) {
    $id = wajib_murid();
    $m = mysqli_fetch_assoc(kueri($koneksi,
        "SELECT m.*, COALESCE(k.emoji,'🐙') AS emoji, COALESCE(k.nama,'Bubo') AS nama_karakter,
                COALESCE(t.kelas,'langit') AS kelas_tema
         FROM tb_murid m LEFT JOIN tb_karakter k ON m.id_karakter = k.id_karakter
                         LEFT JOIN tb_tema t ON m.id_tema = t.id_tema
         WHERE m.id_murid=?", "i", $id));
    if (!$m) { unset($_SESSION['id_murid']); header("Location: login_siswa.php"); exit; }
    return $m;
}

// ---------- FUNGSI BANTU TAMBAHAN ----------

// Membuat username unik otomatis dari nama murid (murid tidak perlu mengetik username lagi)
function buat_username($koneksi, $nama) {
    $dasar = strtolower(preg_replace('/[^a-z0-9]+/i', '', iconv('UTF-8', 'ASCII//TRANSLIT', $nama) ?: $nama));
    if ($dasar === '') { $dasar = 'murid'; }
    $u = $dasar; $i = 1;
    while (mysqli_num_rows(kueri($koneksi, "SELECT 1 FROM tb_murid WHERE username=?", "s", $u)) > 0) { $i++; $u = $dasar . $i; }
    return $u;
}

// Bonus login harian: dipanggil saat murid masuk. Mengembalikan [streak, bonus_koin] (bonus 0 kalau sudah diambil hari ini)
function bonus_harian($koneksi, $id_murid) {
    $m = mysqli_fetch_assoc(kueri($koneksi, "SELECT streak, terakhir_main FROM tb_murid WHERE id_murid=?", "i", $id_murid));
    $hari = date('Y-m-d'); $kemarin = date('Y-m-d', strtotime('-1 day'));
    if (($m['terakhir_main'] ?? '') === $hari) { return [(int)$m['streak'], 0]; }
    $streak = (($m['terakhir_main'] ?? '') === $kemarin) ? (int)$m['streak'] + 1 : 1;
    $bonus  = min(5 + ($streak - 1) * 2, 20);          // 5, 7, 9 ... maksimal 20 koin
    kueri($koneksi, "UPDATE tb_murid SET streak=?, terakhir_main=?, koin=koin+? WHERE id_murid=?", "isii", $streak, $hari, $bonus, $id_murid);
    return [$streak, $bonus];
}

// Daftar lencana (penghargaan). Dihitung langsung dari data, jadi tidak butuh tabel tambahan.
// Mengembalikan [kode => [emoji, nama, keterangan, terbuka(bool)]]
function lencana_murid($koneksi, $id_murid) {
    $m = mysqli_fetch_assoc(kueri($koneksi, "SELECT koin, total_skor, streak FROM tb_murid WHERE id_murid=?", "i", $id_murid));
    $p = mysqli_fetch_assoc(kueri($koneksi, "SELECT COUNT(*) AS selesai, COALESCE(SUM(bintang),0) AS bintang, COALESCE(SUM(bintang=3),0) AS sempurna FROM tb_progres WHERE id_murid=? AND bintang>0", "i", $id_murid));
    $k = (int)mysqli_fetch_row(kueri($koneksi, "SELECT COUNT(*) FROM tb_koleksi WHERE id_murid=?", "i", $id_murid))[0];
    $dunia = (int)mysqli_fetch_row(kueri($koneksi,
        "SELECT COUNT(*) FROM tb_dunia d WHERE EXISTS (SELECT 1 FROM tb_level l WHERE l.id_dunia=d.id_dunia)
           AND NOT EXISTS (SELECT 1 FROM tb_level l WHERE l.id_dunia=d.id_dunia
                           AND NOT EXISTS (SELECT 1 FROM tb_progres g WHERE g.id_level=l.id_level AND g.id_murid=? AND g.bintang>0))", "i", $id_murid))[0];
    $selesai = (int)$p['selesai']; $bintang = (int)$p['bintang']; $sempurna = (int)$p['sempurna'];
    return [
        'pemula'   => ['🌱', 'Pemula',          'Selesaikan 1 level',            $selesai >= 1],
        'penjelajah'=> ['🧭', 'Penjelajah',     'Selesaikan 5 level',            $selesai >= 5],
        'bintang10' => ['⭐', 'Pengumpul Bintang','Kumpulkan 10 bintang',         $bintang >= 10],
        'bintang30' => ['🌟', 'Bintang Terang',  'Kumpulkan 30 bintang',          $bintang >= 30],
        'sempurna'  => ['🏅', 'Sempurna!',       'Dapat 3 bintang di 1 level',    $sempurna >= 1],
        'sempurna5' => ['👑', 'Raja Sempurna',   'Dapat 3 bintang di 5 level',    $sempurna >= 5],
        'kaya'      => ['💰', 'Si Kaya',         'Punya 100 koin',                (int)$m['koin'] >= 100],
        'kolektor'  => ['🎁', 'Kolektor',        'Beli 1 teman baru di toko',     $k >= 1],
        'rajin'     => ['🔥', 'Rajin Main',      'Main 3 hari berturut-turut',    (int)$m['streak'] >= 3],
        'dunia'     => ['🌍', 'Taklukkan Dunia', 'Selesaikan semua level 1 dunia',$dunia >= 1],
    ];
}

// ---------- GAMBAR (avatar & ikon ilustrasi, ada di folder avatar/ dan ikon/) ----------
// avatar(): menampilkan gambar karakter. Menerima kode (bubo, guru1, ...) atau emoji lama dari database.
function avatar($v, $kelas = '') {
    static $peta = ['🐙' => 'bubo', '🐢' => 'kuku', '🐥' => 'pipi', '🐰' => 'lulu', '🦊' => 'kiko', '🐻' => 'momo',
                    '🦋' => 'zizi', '🦄' => 'nino', '🦁' => 'leo', '🐼' => 'milo', '👩‍🏫' => 'guru1', '👨‍🏫' => 'guru2'];
    $f = $peta[$v] ?? $v;
    if (preg_match('/^[a-z0-9]+$/', (string)$f) && is_file(__DIR__ . '/avatar/' . $f . '.svg')) {
        return '<img src="avatar/' . $f . '.svg" alt="" draggable="false" class="object-contain ' . e($kelas) . '">';
    }
    return e($v);
}
// ikon_dunia(): gambar untuk dunia petualangan (dari emoji di tabel tb_dunia)
function ikon_dunia($v, $kelas = '') {
    static $peta = ['🔢' => 'dunia1', '🔤' => 'dunia2', '📖' => 'dunia3', '🎨' => 'dunia4', '🧠' => 'dunia5', '🦁' => 'dunia6'];
    if (isset($peta[$v])) { return '<img src="ikon/' . $peta[$v] . '.svg" alt="" draggable="false" class="object-contain ' . e($kelas) . '">'; }
    return e($v);
}
function ikon($nama, $kelas = '') {
    return '<img src="ikon/' . e($nama) . '.svg" alt="" draggable="false" class="inline-block object-contain align-middle ' . e($kelas) . '">';
}
function path_ikon_dunia($v) {
    $peta = ['🔢' => 'dunia1', '🔤' => 'dunia2', '📖' => 'dunia3', '🎨' => 'dunia4', '🧠' => 'dunia5', '🦁' => 'dunia6'];
    return isset($peta[$v]) ? 'ikon/' . $peta[$v] . '.svg' : '';
}
