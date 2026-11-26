<?php
// Dipanggil game (main.php) saat level selesai. Membalas JSON.
include "config.php";
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['id_murid'])) {
    http_response_code(403); echo json_encode(['ok' => false]); exit;
}
$id_m     = (int)$_SESSION['id_murid'];
$id_level = (int)($_POST['id_level'] ?? 0);
$bintang  = max(1, min(3, (int)($_POST['bintang'] ?? 1)));
$koin     = (int)($_POST['koin'] ?? 0);
$total    = max(1, (int)($_POST['total'] ?? 1));      // jumlah soal pada permainan ini (soal diacak, jadi dikirim dari game)

// Validasi di server: koin tidak boleh lebih dari 15 per soal (10 dasar + bonus beruntun)
$jml = (int)mysqli_fetch_row(kueri($koneksi, "SELECT COUNT(*) FROM tb_soal WHERE id_level=?", "i", $id_level))[0];
if ($jml < 1) { echo json_encode(['ok' => false]); exit; }
$total = min($total, $jml);
$koin = max(0, min($koin, $total * 15));

$lama = mysqli_fetch_assoc(kueri($koneksi, "SELECT bintang FROM tb_progres WHERE id_murid=? AND id_level=?", "ii", $id_m, $id_level));
$bintangLama = $lama ? (int)$lama['bintang'] : 0;
$hadiah = 0;
$sebelum = lencana_murid($koneksi, $id_m);

// Hadiah hanya diberikan kalau ini pertama kali, atau bintangnya bertambah (mencegah ngulang-ngulang demi koin)
if ($bintang > $bintangLama) {
    $hadiah = $lama ? ($bintang - $bintangLama) * 5 : $koin;
    if ($lama) {
        kueri($koneksi, "UPDATE tb_progres SET bintang=?, skor=? WHERE id_murid=? AND id_level=?", "iiii", $bintang, $koin, $id_m, $id_level);
    } else {
        kueri($koneksi, "INSERT INTO tb_progres (id_murid, id_level, bintang, skor) VALUES (?,?,?,?)", "iiii", $id_m, $id_level, $bintang, $koin);
    }
    kueri($koneksi, "UPDATE tb_murid SET koin = koin + ?, total_skor = total_skor + ? WHERE id_murid=?", "iii", $hadiah, $hadiah, $id_m);
}

// lencana yang baru saja didapat
$baru = [];
foreach (lencana_murid($koneksi, $id_m) as $kode => $x) {
    if ($x[3] && empty($sebelum[$kode][3])) { $baru[] = ['emoji' => $x[0], 'nama' => $x[1], 'ket' => $x[2]]; }
}
echo json_encode(['ok' => true, 'koin' => $hadiah, 'bintang' => $bintang, 'naik' => $bintang > $bintangLama, 'lencana' => $baru], JSON_UNESCAPED_UNICODE);
