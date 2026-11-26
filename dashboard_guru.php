<?php
include "config.php";
$guru = muat_guru($koneksi);
$id_guru = (int)$guru['id_guru'];
$tab = $_GET['tab'] ?? 'dashboard';
$pesan = ""; $galat = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'profil') {
        $tab = 'profil';
        $nama = trim($_POST['nama_lengkap'] ?? ''); $username = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
        $avatar = in_array($_POST['avatar'] ?? '', $AVATAR_GURU, true) ? $_POST['avatar'] : ($guru['avatar'] ?? 'guru1');
        $dobel = mysqli_num_rows(kueri($koneksi, "SELECT 1 FROM tb_guru WHERE username=? AND id_guru<>?", "si", $username, $id_guru));
        if ($nama === '' || $username === '') { $galat = "Nama dan username tidak boleh kosong."; }
        elseif ($dobel) { $galat = "Username itu sudah dipakai guru lain."; }
        else {
            kueri($koneksi, "UPDATE tb_guru SET nama_lengkap=?, username=?, avatar=? WHERE id_guru=?", "sssi", $nama, $username, $avatar, $id_guru);
            if ($pw !== '') { kueri($koneksi, "UPDATE tb_guru SET password=? WHERE id_guru=?", "si", password_hash($pw, PASSWORD_DEFAULT), $id_guru); }
            $pesan = "Profil berhasil diperbarui.";
            $guru = muat_guru($koneksi);
        }
    }
    elseif ($aksi === 'tambah_murid') {
        // Murid TIDAK memakai password. Satu nama per baris, jadi bisa menambah satu kelas sekaligus.
        $tab = 'siswa';
        $baris = preg_split('/\R/u', (string)($_POST['nama_murid'] ?? ''));
        $dibuat = 0;
        foreach ($baris as $nama) {
            $nama = trim($nama);
            if ($nama === '' || mb_strlen($nama) > 30) { continue; }
            kueri($koneksi, "INSERT INTO tb_murid (nama, username, password, id_karakter, id_tema, koin, total_skor) VALUES (?,?,'',1,1,0,0)", "ss", $nama, buat_username($koneksi, $nama));
            $dibuat++;
        }
        if ($dibuat === 0) { $galat = "Tulis minimal satu nama murid (maksimal 30 huruf)."; }
        else { $pesan = $dibuat . " murid berhasil ditambahkan."; }
    }
    elseif ($aksi === 'ubah_nama') {
        $tab = 'siswa';
        $id = (int)($_POST['id_murid'] ?? 0); $nama = trim($_POST['nama'] ?? '');
        if ($nama === '' || mb_strlen($nama) > 30) { $galat = "Nama tidak boleh kosong dan maksimal 30 huruf."; }
        else { kueri($koneksi, "UPDATE tb_murid SET nama=? WHERE id_murid=?", "si", $nama, $id); $pesan = "Nama murid diperbarui."; }
    }
    elseif ($aksi === 'reset_progres') {
        $tab = 'siswa';
        $id = (int)($_POST['id_murid'] ?? 0);
        kueri($koneksi, "DELETE FROM tb_progres WHERE id_murid=?", "i", $id);
        kueri($koneksi, "UPDATE tb_murid SET koin=0, total_skor=0, streak=0, terakhir_main=NULL WHERE id_murid=?", "i", $id);
        $pesan = "Progres murid dikembalikan dari awal.";
    }
    elseif ($aksi === 'hapus_murid') {
        $tab = 'siswa';
        $id = (int)($_POST['id_murid'] ?? 0);
        kueri($koneksi, "DELETE FROM tb_progres WHERE id_murid=?", "i", $id);
        kueri($koneksi, "DELETE FROM tb_koleksi WHERE id_murid=?", "i", $id);
        kueri($koneksi, "DELETE FROM tb_koleksi_tema WHERE id_murid=?", "i", $id);
        kueri($koneksi, "DELETE FROM tb_murid WHERE id_murid=?", "i", $id);
        $pesan = "Akun murid dihapus.";
    }
}

function hitung($koneksi, $tabel) { return (int)mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM $tabel"))[0]; }
$aktif_hari_ini = (int)mysqli_fetch_row(kueri($koneksi, "SELECT COUNT(*) FROM tb_murid WHERE terakhir_main=?", "s", date('Y-m-d')))[0];
$stat = [
  ['🎒', 'Total Murid',    hitung($koneksi, 'tb_murid'), 'from-violet-300 to-indigo-300'],
  ['🌤️', 'Main Hari Ini', $aktif_hari_ini,              'from-sky-300 to-cyan-300'],
  ['🧩', 'Total Soal',     hitung($koneksi, 'tb_soal'),  'from-amber-300 to-orange-300'],
  ['🗺️', 'Total Level',   hitung($koneksi, 'tb_level'), 'from-emerald-300 to-teal-300'],
];
$daftar = mysqli_query($koneksi,
  "SELECT m.*, COALESCE(k.emoji,'👤') AS emoji,
          (SELECT COUNT(*) FROM tb_progres p WHERE p.id_murid=m.id_murid AND p.bintang>0) AS selesai,
          (SELECT COALESCE(SUM(bintang),0) FROM tb_progres p WHERE p.id_murid=m.id_murid) AS bintang
   FROM tb_murid m LEFT JOIN tb_karakter k ON m.id_karakter=k.id_karakter ORDER BY m.total_skor DESC, m.nama");
$murid = []; while ($r = mysqli_fetch_assoc($daftar)) { $murid[] = $r; }

// data untuk tab Laporan: matriks murid x level
$lap_level = []; $lap_prog = [];
if ($tab === 'laporan') {
    $rl = mysqli_query($koneksi, "SELECT l.id_level, l.urutan, l.judul, d.nama AS dunia, d.emoji AS emoji_dunia, d.id_dunia
                                  FROM tb_level l JOIN tb_dunia d ON l.id_dunia=d.id_dunia ORDER BY d.urutan, l.urutan");
    while ($l = mysqli_fetch_assoc($rl)) { $lap_level[] = $l; }
    $rp = mysqli_query($koneksi, "SELECT id_murid, id_level, bintang FROM tb_progres");
    while ($p = mysqli_fetch_assoc($rp)) { $lap_prog[(int)$p['id_murid']][(int)$p['id_level']] = (int)$p['bintang']; }
}

$menu = in_array($tab, ['siswa', 'laporan', 'profil'], true) ? $tab : 'dashboard';
$judul = "Panel Guru";
?>
<!DOCTYPE html>
<html lang="id">
<head><?php include "head.php"; ?></head>
<body class="tema-guru font-sans">
<div class="md:flex">
  <?php include "sidebar_guru.php"; ?>

  <main class="flex-1 min-w-0 p-5 md:p-10">
    <div class="max-w-6xl">

    <?php if ($pesan): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold px-4 py-3 rounded-xl mb-6">✅ <?= e($pesan) ?></div><?php endif; ?>
    <?php if ($galat): ?><div class="bg-rose-50 border border-rose-200 text-rose-600 font-bold px-4 py-3 rounded-xl mb-6">⚠️ <?= e($galat) ?></div><?php endif; ?>

    <?php if ($menu === 'dashboard'): ?>
      <h1 class="font-judul font-semibold text-3xl md:text-4xl">Halo, <?= e($guru['nama_lengkap']) ?>! 👋</h1>
      <p class="text-slate-500 font-bold mb-6">Pantau perkembangan belajar murid di sini.</p>

      <div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
        <?php foreach ($stat as [$ikon, $label, $nilai, $warna]): ?>
          <div class="rounded-2xl p-5 text-white bg-gradient-to-br <?= $warna ?> shadow-md">
            <div class="flex items-start justify-between"><p class="font-bold text-sm text-white/95"><?= $label ?></p><span class="text-3xl"><?= $ikon ?></span></div>
            <p class="font-judul font-bold text-5xl mt-2"><?= $nilai ?></p>
          </div>
        <?php endforeach; ?>
      </div>

      <section class="kartu-guru p-5 md:p-7">
        <h2 class="font-judul font-semibold text-xl mb-4">🏆 Peringkat Murid</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead><tr class="text-slate-400 text-xs uppercase tracking-wider border-b">
              <th class="py-3 pr-3">#</th><th class="py-3 pr-3">Murid</th><th class="py-3 pr-3">Level selesai</th><th class="py-3 pr-3">Bintang</th><th class="py-3 pr-3">Koin</th><th class="py-3 pr-3">Beruntun</th><th class="py-3">Total poin</th></tr></thead>
            <tbody class="divide-y">
              <?php foreach ($murid as $i => $r): ?>
                <tr class="hover:bg-violet-50/40">
                  <td class="py-3 pr-3 font-black text-violet-500"><?= ['🥇','🥈','🥉'][$i] ?? ($i + 1) ?></td>
                  <td class="py-3 pr-3 font-bold"><?= avatar($r['emoji'], 'inline-block w-9 h-9 mr-2 align-middle') ?><?= e($r['nama']) ?></td>
                  <td class="py-3 pr-3 font-bold"><?= (int)$r['selesai'] ?></td>
                  <td class="py-3 pr-3 font-bold text-amber-500">★ <?= (int)$r['bintang'] ?></td>
                  <td class="py-3 pr-3 font-bold">🪙 <?= (int)$r['koin'] ?></td>
                  <td class="py-3 pr-3 font-bold text-orange-400"><?= (int)$r['streak'] > 0 ? '🔥 ' . (int)$r['streak'] . ' hari' : '-' ?></td>
                  <td class="py-3 font-black text-emerald-500">⭐ <?= (int)$r['total_skor'] ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$murid): ?><tr><td colspan="7" class="py-6 text-center text-slate-400 font-bold">Belum ada murid.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

    <?php elseif ($menu === 'siswa'): ?>
      <h1 class="font-judul font-semibold text-3xl md:text-4xl mb-1">🎒 Data Murid</h1>
      <p class="text-slate-500 font-bold mb-6">Murid masuk dengan mengetuk namanya, jadi tidak perlu password.</p>
      <div class="grid xl:grid-cols-[340px_1fr] gap-6 items-start">

        <section class="kartu-guru p-5">
          <h2 class="font-judul font-semibold text-lg mb-1">➕ Tambah Murid</h2>
          <p class="text-xs font-bold text-slate-400 mb-3">Satu nama per baris. Boleh langsung satu kelas!</p>
          <form method="POST" class="space-y-3">
            <input type="hidden" name="aksi" value="tambah_murid">
            <textarea class="isian" name="nama_murid" rows="6" placeholder="Contoh:&#10;Ayu&#10;Bima&#10;Citra" required></textarea>
            <button class="w-full tombol-guru py-2.5">Simpan Murid</button>
          </form>
        </section>

        <section class="kartu-guru p-5 overflow-x-auto">
          <h2 class="font-judul font-semibold text-lg mb-4">Daftar Murid (<?= count($murid) ?>)</h2>
          <table class="w-full text-left text-sm">
            <thead><tr class="text-slate-400 text-xs uppercase tracking-wider border-b"><th class="py-3 pr-3">Murid</th><th class="py-3 pr-3">Level</th><th class="py-3 pr-3">Poin</th><th class="py-3">Aksi</th></tr></thead>
            <tbody class="divide-y">
              <?php foreach ($murid as $r): ?>
                <tr>
                  <td class="py-3 pr-3 whitespace-nowrap">
                    <form method="POST" class="flex items-center gap-2">
                      <input type="hidden" name="aksi" value="ubah_nama"><input type="hidden" name="id_murid" value="<?= (int)$r['id_murid'] ?>">
                      <?= avatar($r['emoji'], 'w-9 h-9') ?>
                      <input class="isian !py-1.5 !text-sm !w-36" name="nama" value="<?= e($r['nama']) ?>" maxlength="30" required>
                      <button class="bg-violet-100 hover:bg-violet-200 text-violet-600 rounded-lg px-2.5 py-1.5 text-xs font-bold" title="Simpan nama">💾</button>
                    </form>
                  </td>
                  <td class="py-3 pr-3 font-bold"><?= (int)$r['selesai'] ?> ✔ · <span class="text-amber-500">★<?= (int)$r['bintang'] ?></span></td>
                  <td class="py-3 pr-3 font-bold text-emerald-500"><?= (int)$r['total_skor'] ?></td>
                  <td class="py-3">
                    <div class="flex gap-2 items-center">
                      <form method="POST" onsubmit="return confirm('Kembalikan progres <?= e(addslashes($r['nama'])) ?> dari awal? Koin dan bintang akan hilang.')">
                        <input type="hidden" name="aksi" value="reset_progres"><input type="hidden" name="id_murid" value="<?= (int)$r['id_murid'] ?>">
                        <button class="bg-amber-100 hover:bg-amber-200 text-amber-700 rounded-lg px-2.5 py-1.5 text-xs font-bold">Reset progres</button>
                      </form>
                      <form method="POST" onsubmit="return confirm('Hapus murid <?= e(addslashes($r['nama'])) ?> beserta progresnya?')">
                        <input type="hidden" name="aksi" value="hapus_murid"><input type="hidden" name="id_murid" value="<?= (int)$r['id_murid'] ?>">
                        <button class="bg-rose-100 hover:bg-rose-200 text-rose-600 rounded-lg px-2.5 py-1.5 text-xs font-bold">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$murid): ?><tr><td colspan="4" class="py-6 text-center text-slate-400 font-bold">Belum ada murid. Tambahkan lewat form di samping.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </section>
      </div>

    <?php elseif ($menu === 'laporan'): ?>
      <h1 class="font-judul font-semibold text-3xl md:text-4xl mb-1">📈 Laporan Progres</h1>
      <p class="text-slate-500 font-bold mb-6">Bintang tiap murid di setiap level. Tanda “–” berarti belum diselesaikan. Level dengan banyak “–” mungkin perlu dibantu.</p>
      <section class="kartu-guru p-5 overflow-x-auto">
        <table class="text-center text-sm">
          <thead>
            <tr class="text-xs text-slate-400">
              <th class="py-2 pr-4 text-left sticky left-0 bg-white">Murid</th>
              <?php
              $kelompok = [];
              foreach ($lap_level as $l) { $kelompok[$l['id_dunia']]['nama'] = $l['dunia']; $kelompok[$l['id_dunia']]['jumlah'] = ($kelompok[$l['id_dunia']]['jumlah'] ?? 0) + 1; }
              foreach ($kelompok as $kel): ?>
                <th colspan="<?= (int)$kel['jumlah'] ?>" class="py-2 px-1 border-l border-slate-100 font-bold text-violet-500 whitespace-nowrap"><?= e($kel['nama']) ?></th>
              <?php endforeach; ?>
            </tr>
            <tr class="text-xs text-slate-400 border-b">
              <th class="py-2 pr-4 text-left sticky left-0 bg-white"></th>
              <?php foreach ($lap_level as $l): ?><th class="py-2 px-1.5 font-bold" title="<?= e($l['judul']) ?>">L<?= (int)$l['urutan'] ?></th><?php endforeach; ?>
            </tr>
          </thead>
          <tbody class="divide-y">
            <?php foreach ($murid as $r): ?>
              <tr>
                <td class="py-2.5 pr-4 text-left font-bold whitespace-nowrap sticky left-0 bg-white"><?= avatar($r['emoji'], 'inline-block w-7 h-7 mr-1 align-middle') ?><?= e($r['nama']) ?></td>
                <?php foreach ($lap_level as $l):
                    $b = $lap_prog[(int)$r['id_murid']][(int)$l['id_level']] ?? 0; ?>
                  <td class="py-2.5 px-1.5 font-bold <?= $b === 3 ? 'text-amber-400' : ($b > 0 ? 'text-sky-400' : 'text-slate-300') ?>" title="<?= e($l['judul']) ?>"><?= $b > 0 ? str_repeat('★', $b) : '–' ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
            <?php if (!$murid): ?><tr><td colspan="<?= count($lap_level) + 1 ?>" class="py-6 text-center text-slate-400 font-bold">Belum ada murid.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </section>

    <?php else: ?>
      <h1 class="font-judul font-semibold text-3xl md:text-4xl mb-6">⚙️ Profil Guru</h1>
      <section class="kartu-guru p-6 max-w-xl">
        <form method="POST" class="space-y-4">
          <input type="hidden" name="aksi" value="profil">
          <div>
            <label class="block text-sm font-bold mb-2">Avatar</label>
            <div class="flex flex-wrap gap-2">
              <?php foreach ($AVATAR_GURU as $av): ?>
                <label class="cursor-pointer">
                  <input type="radio" name="avatar" value="<?= e($av) ?>" class="hidden peer" <?= ($guru['avatar'] ?? 'guru1') === $av ? 'checked' : '' ?>>
                  <span class="w-16 h-16 rounded-2xl bg-white border-2 border-slate-200 flex items-center justify-center p-1 peer-checked:border-violet-400 peer-checked:bg-violet-50 transition"><?= avatar($av, 'w-full h-full') ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
          <div><label class="block text-sm font-bold mb-1">Nama lengkap</label><input class="isian" name="nama_lengkap" value="<?= e($guru['nama_lengkap']) ?>" required></div>
          <div><label class="block text-sm font-bold mb-1">Username</label><input class="isian" name="username" value="<?= e($guru['username']) ?>" required></div>
          <div><label class="block text-sm font-bold mb-1">Password baru <span class="font-normal text-slate-400">(kosongkan jika tidak diubah)</span></label><input class="isian" type="password" name="password" autocomplete="new-password"></div>
          <button class="w-full tombol-guru py-3">Simpan Perubahan</button>
        </form>
      </section>
    <?php endif; ?>

    </div>
  </main>
</div>
</body>
</html>
