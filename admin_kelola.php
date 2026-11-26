<?php
include "config.php";
$guru = muat_guru($koneksi);
$menu = 'soal';
$pesan = ""; $galat = "";

// jenis soal => [nama tampil, bentuk jawaban]  (pilihan = gelembung, kunci = diketik/diucapkan/urutan, opsional = boleh kosong)
$jenis_info = [
  'pop'    => ['🫧 Gelembung pilihan', 'pilihan'],
  'baca'   => ['📖 Membaca',           'pilihan'],
  'ingat'  => ['🧠 Mengingat gambar',  'pilihan'],
  'dengar' => ['🎧 Mendengar',         'pilihan'],
  'suara'  => ['🎙️ Berbicara (mic)',   'kunci'],
  'tulis'  => ['⌨️ Menulis',           'kunci'],
  'kartu'  => ['🃏 Kartu pasangan',    'kunci'],
  'nada'   => ['🎵 Nada ajaib',        'kunci'],
  'gambar' => ['🎨 Menggambar',        'opsional'],
];
// petunjuk singkat yang tampil di form untuk tiap jenis
$bantuan = [
  'pop'    => 'Murid memecahkan gelembung yang benar.',
  'baca'   => 'Tulis kalimat bacaan di Pertanyaan, lalu pilihan jawabannya.',
  'ingat'  => 'Isi Gambar/emoji (misalnya 🍎🐶). Gambar tampil 3 detik lalu hilang, baru pertanyaan muncul.',
  'dengar' => 'Isi "Teks yang dibacakan" (cerita atau kata). Murid hanya mendengar, lalu memilih jawaban.',
  'suara'  => 'Murid mengucapkan kata kunci ke mikrofon (pakai Chrome).',
  'tulis'  => 'Murid mengetik kata kunci. Kotak huruf ditampilkan sebagai petunjuk.',
  'kartu'  => 'Isi emoji dipisah koma di kolom kunci, contoh: 🐶,🐱,🐸 (2 sampai 6 pasang).',
  'nada'   => 'Isi urutan gelembung 1-4 dengan tanda strip, contoh: 1-3-2-4.',
  'gambar' => 'Kosongkan kunci untuk gambar bebas. Isi satu huruf/angka besar (A, 7) atau circle, square, triangle, star, heart, diamond agar murid menjiplak garis putus-putus.',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $id = (int)($_POST['id_soal'] ?? 0);
        kueri($koneksi, "DELETE FROM tb_pilihan WHERE id_soal=?", "i", $id);
        kueri($koneksi, "DELETE FROM tb_soal WHERE id_soal=?", "i", $id);
        $pesan = "Soal dihapus.";
    }
    elseif ($aksi === 'tambah') {
        $id_level = (int)($_POST['id_level'] ?? 0);
        $jenis = $_POST['jenis'] ?? '';
        $tanya = trim($_POST['pertanyaan'] ?? '');
        $emoji = trim($_POST['gambar_emoji'] ?? '');
        $kunci = trim($_POST['kunci_jawaban'] ?? '');
        $pil = [trim($_POST['p1'] ?? ''), trim($_POST['p2'] ?? ''), trim($_POST['p3'] ?? ''), trim($_POST['p4'] ?? '')];
        $ucapan = trim($_POST['ucapan'] ?? '');
        $bahasa = ($_POST['bahasa'] ?? 'id-ID') === 'en-US' ? 'en-US' : 'id-ID';
        $benar = (int)($_POST['pilihan_benar'] ?? 1);

        if (!isset($jenis_info[$jenis])) { $galat = "Jenis soal tidak valid."; }
        elseif ($tanya === '') { $galat = "Pertanyaan wajib diisi."; }
        else {
            $bentuk = $jenis_info[$jenis][1];
            if ($bentuk === 'pilihan') {
                if ($pil[0] === '' || $pil[1] === '') { $galat = "Isi minimal Pilihan 1 dan Pilihan 2."; }
                elseif (!isset($pil[$benar - 1]) || $pil[$benar - 1] === '') { $galat = "Jawaban yang benar harus berisi teks."; }
                else { $kunci = $pil[$benar - 1]; }
            } elseif ($bentuk === 'kunci' && $kunci === '') { $galat = "Kata kunci jawaban wajib diisi."; }
            elseif ($bentuk === 'opsional') { /* kunci boleh kosong */ }

            if (!$galat) {
                kueri($koneksi, "INSERT INTO tb_soal (id_level, jenis, pertanyaan, gambar_emoji, kunci_jawaban, ucapan, bahasa) VALUES (?,?,?,?,?,?,?)", "issssss", $id_level, $jenis, $tanya, $emoji, $kunci, $ucapan, $bahasa);
                $id_baru = mysqli_insert_id($koneksi);
                if ($bentuk === 'pilihan') {
                    foreach ($pil as $i => $teks) {
                        if ($teks === '') continue;
                        $b = ($i + 1 === $benar) ? 1 : 0;
                        kueri($koneksi, "INSERT INTO tb_pilihan (id_soal, isi, benar) VALUES (?,?,?)", "isi", $id_baru, $teks, $b);
                    }
                }
                $pesan = "Soal baru berhasil ditambahkan.";
            }
        }
    }
}

$filter = (int)($_GET['level'] ?? 0);
$level_opsi = mysqli_query($koneksi, "SELECT l.id_level, l.urutan, l.judul, d.nama AS dunia FROM tb_level l JOIN tb_dunia d ON l.id_dunia=d.id_dunia ORDER BY d.urutan, l.urutan");
$opsi = []; while ($r = mysqli_fetch_assoc($level_opsi)) { $opsi[] = $r; }

$sql = "SELECT s.*, l.judul, l.urutan, d.nama AS dunia FROM tb_soal s JOIN tb_level l ON s.id_level=l.id_level JOIN tb_dunia d ON l.id_dunia=d.id_dunia";
$soal = $filter > 0 ? kueri($koneksi, $sql . " WHERE s.id_level=? ORDER BY s.id_soal DESC", "i", $filter)
                    : mysqli_query($koneksi, $sql . " ORDER BY s.id_soal DESC LIMIT 100");
$judul = "Kelola Soal";
?>
<!DOCTYPE html>
<html lang="id">
<head><?php include "head.php"; ?></head>
<body class="tema-guru font-sans">
<div class="md:flex">
  <?php include "sidebar_guru.php"; ?>

  <main class="flex-1 min-w-0 p-5 md:p-10">
    <h1 class="font-judul font-semibold text-3xl md:text-4xl">🧩 Kelola Soal</h1>
    <p class="text-slate-500 font-bold mb-6">Tambah soal baru dan atur soal yang sudah ada.</p>

    <?php if ($pesan): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold px-4 py-3 rounded-xl mb-6">✅ <?= e($pesan) ?></div><?php endif; ?>
    <?php if ($galat): ?><div class="bg-rose-50 border border-rose-200 text-rose-600 font-bold px-4 py-3 rounded-xl mb-6">⚠️ <?= e($galat) ?></div><?php endif; ?>

    <div class="grid xl:grid-cols-[430px_1fr] gap-6 items-start">

      <!-- FORM TAMBAH -->
      <section class="kartu-guru p-5 xl:sticky xl:top-6">
        <h2 class="font-judul font-semibold text-lg mb-4">➕ Tambah Soal Baru</h2>
        <form method="POST" class="space-y-3">
          <input type="hidden" name="aksi" value="tambah">
          <div>
            <label class="block text-sm font-bold mb-1">Dunia &amp; level</label>
            <select name="id_level" class="isian" required>
              <?php foreach ($opsi as $o): ?>
                <option value="<?= (int)$o['id_level'] ?>" <?= $filter === (int)$o['id_level'] ? 'selected' : '' ?>><?= e($o['dunia']) ?> · Level <?= (int)$o['urutan'] ?> · <?= e($o['judul']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-sm font-bold mb-1">Jenis soal</label>
            <select name="jenis" id="jenis" class="isian" onchange="atur()">
              <?php foreach ($jenis_info as $k => [$nama, $bentuk]): ?><option value="<?= $k ?>"><?= $nama ?></option><?php endforeach; ?>
            </select>
          </div>
          <div><label class="block text-sm font-bold mb-1">Pertanyaan</label><input class="isian" name="pertanyaan" placeholder="Contoh: Ada berapa bintang di layar?" required></div>
          <div><label class="block text-sm font-bold mb-1">Gambar / emoji <span class="font-normal text-slate-400">(opsional)</span></label><input class="isian" name="gambar_emoji" placeholder="Contoh: ⭐⭐⭐ atau 🐱"></div>

          <div id="blok-pilihan" class="p-3 bg-sky-50 border border-sky-200 rounded-xl space-y-2">
            <p class="text-sm font-bold text-sky-800">Pilihan jawaban (gelembung)</p>
            <input class="isian" name="p1" placeholder="Pilihan 1"><input class="isian" name="p2" placeholder="Pilihan 2"><input class="isian" name="p3" placeholder="Pilihan 3 (opsional)"><input class="isian" name="p4" placeholder="Pilihan 4 (opsional)">
            <label class="block text-sm font-bold text-sky-800">Yang benar:</label>
            <select name="pilihan_benar" class="isian"><option value="1">Pilihan 1</option><option value="2">Pilihan 2</option><option value="3">Pilihan 3</option><option value="4">Pilihan 4</option></select>
          </div>
          <div id="blok-kunci" class="hidden p-3 bg-rose-50 border border-rose-200 rounded-xl space-y-2">
            <label class="block text-sm font-bold text-rose-800" id="label-kunci">Kata kunci jawaban</label>
            <input class="isian" name="kunci_jawaban" placeholder="Contoh: cat  /  1-3-2  /  🐶,🐱">
            <p class="text-xs text-rose-600 font-bold">Isi sesuai petunjuk jenis soal di atas.</p>
          </div>
          <p id="bantuan" class="text-sm font-bold text-violet-600 bg-violet-50 rounded-xl p-3"></p>
          <div class="p-3 bg-slate-50 border rounded-xl space-y-2">
            <label class="block text-sm font-bold">Teks yang dibacakan <span class="font-normal text-slate-400">(opsional, kosong = Pertanyaan yang dibacakan)</span></label>
            <input class="isian" name="ucapan" placeholder="Contoh: Bobi si kelinci makan wortel.">
            <label class="block text-sm font-bold">Bahasa suara</label>
            <select name="bahasa" class="isian"><option value="id-ID">Indonesia</option><option value="en-US">English</option></select>
          </div>

          <button class="w-full tombol-guru py-3">Simpan Soal</button>
        </form>
      </section>

      <!-- DAFTAR SOAL -->
      <section class="kartu-guru p-5 min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
          <h2 class="font-judul font-semibold text-lg">📋 Daftar Soal</h2>
          <form method="GET" class="flex gap-2">
            <select name="level" class="isian !py-1.5 !text-sm" onchange="this.form.submit()">
              <option value="0">Semua level (100 terbaru)</option>
              <?php foreach ($opsi as $o): ?><option value="<?= (int)$o['id_level'] ?>" <?= $filter === (int)$o['id_level'] ? 'selected' : '' ?>>Lv <?= (int)$o['urutan'] ?> · <?= e($o['judul']) ?></option><?php endforeach; ?>
            </select>
          </form>
        </div>
        <div class="space-y-2">
          <?php $n = 0; while ($s = mysqli_fetch_assoc($soal)): $n++; ?>
            <div class="flex items-center gap-3 p-3 bg-slate-50 border rounded-xl">
              <div class="text-3xl w-12 text-center shrink-0"><?= e($s['gambar_emoji'] ?: '❔') ?></div>
              <div class="flex-1 min-w-0">
                <p class="flex flex-wrap gap-1 mb-1">
                  <span class="text-[10px] font-black uppercase bg-violet-100 text-violet-600 px-2 py-0.5 rounded-full">Lv <?= (int)$s['urutan'] ?> · <?= e($s['judul']) ?></span>
                  <span class="text-[10px] font-black uppercase bg-sky-100 text-sky-700 px-2 py-0.5 rounded-full"><?= e($s['jenis']) ?></span>
                </p>
                <p class="font-bold text-sm leading-snug"><?= e($s['pertanyaan']) ?></p>
                <?php if ($s['kunci_jawaban'] !== '' && $s['kunci_jawaban'] !== null): ?><p class="text-xs text-emerald-600 font-bold">Jawaban: <?= e($s['kunci_jawaban']) ?></p><?php endif; ?>
              </div>
              <form method="POST" onsubmit="return confirm('Hapus soal ini?')">
                <input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_soal" value="<?= (int)$s['id_soal'] ?>">
                <button class="bg-rose-100 hover:bg-rose-200 text-rose-700 rounded-lg px-3 py-1.5 text-xs font-bold">Hapus</button>
              </form>
            </div>
          <?php endwhile; ?>
          <?php if ($n === 0): ?><p class="text-center text-slate-400 font-bold py-8">Belum ada soal di sini.</p><?php endif; ?>
        </div>
      </section>
    </div>
  </main>
</div>

<script>
  const BENTUK = <?= json_encode(array_map(fn($x) => $x[1], $jenis_info)) ?>;
  const BANTUAN = <?= json_encode($bantuan, JSON_UNESCAPED_UNICODE) ?>;
  function atur() {
    const j = document.getElementById('jenis').value, b = BENTUK[j];
    document.getElementById('blok-pilihan').classList.toggle('hidden', b !== 'pilihan');
    document.getElementById('blok-kunci').classList.toggle('hidden', b === 'pilihan');
    document.getElementById('label-kunci').textContent = b === 'opsional' ? 'Kunci / panduan jiplak (boleh kosong)' : 'Kata kunci / isi jawaban';
    document.getElementById('bantuan').textContent = BANTUAN[j] || '';
  }
  atur();
</script>
</body>
</html>
