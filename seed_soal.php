<?php
// =====================================================
// seed_soal.php -> DATA dunia, level, dan soal bawaan.
// Dipakai oleh install.php. Mau menambah / mengubah soal bawaan? Cukup edit file ini
// lalu jalankan install.php?reset=ya  (perhatian: reset menghapus data murid).
// Soal tambahan sebaiknya dibuat lewat Panel Guru > Kelola Soal.
//
// Satu soal = array:
//   'jenis'  pop | baca | dengar | ingat | suara | tulis | gambar | kartu | nada
//   'q'      pertanyaan yang tampil
//   'e'      emoji / gambar besar di atas soal
//   'k'      kunci jawaban (untuk tulis, suara, gambar-jiplak, nada)
//   'p'      pilihan gelembung: [[teks, 1 jika benar], ...]
//   'u'      kalimat yang dibacakan suara (kalau kosong: pertanyaan dibacakan)
//   'b'      bahasa suara: id-ID atau en-US
// =====================================================

// ---------- fungsi kecil pembantu ----------
function S($jenis, $q, $e = '', $k = '', $p = [], $u = '', $b = 'id-ID') {
    return ['jenis' => $jenis, 'q' => $q, 'e' => $e, 'k' => $k, 'p' => $p, 'u' => $u, 'b' => $b];
}
// pilihan angka: 1 benar + 2 pengecoh yang dekat nilainya
function p_angka($ans, $min = 0, $max = 12) {
    $c = [];
    foreach ([1, -1, 2, -2, 3, -3] as $d) { $v = $ans + $d; if ($v >= $min && $v <= $max && $v != $ans) { $c[] = $v; } }
    shuffle($c);
    return [[(string)$ans, 1], [(string)$c[0], 0], [(string)$c[1], 0]];
}
// pilihan teks: 1 benar + beberapa salah
function p_teks($benar, ...$salah) {
    $r = [[$benar, 1]];
    foreach ($salah as $s) { $r[] = [$s, 0]; }
    return $r;
}
// ambil $n pengecoh acak dari $daftar selain $benar
function pengecoh($daftar, $benar, $n = 2) {
    $sisa = array_values(array_filter($daftar, function ($x) use ($benar) { return $x !== $benar; }));
    shuffle($sisa);
    return array_slice($sisa, 0, $n);
}

function data_game() {
    mt_srand(2026);   // supaya hasil install selalu sama

    $dunia = [
        [1, 'Dunia Berhitung',          '🔢', 1],
        [2, 'English World',            '🔤', 2],
        [3, 'Dunia Huruf & Cerita',     '📖', 3],
        [4, 'Dunia Seni & Gambar',      '🎨', 4],
        [5, 'Dunia Daya Ingat',         '🧠', 5],
        [6, 'Dunia Alam & Sains',       '🦁', 6],
    ];
    $level = [];   // [id_dunia, judul, fokus, soal[]]

    // =============== DUNIA 1: BERHITUNG ===============
    $benda = [['🍎', 'apel'], ['🐥', 'anak ayam'], ['⭐', 'bintang'], ['🎈', 'balon'], ['🍪', 'kue'], ['🌸', 'bunga'],
              ['🐟', 'ikan'], ['🚗', 'mobil'], ['🍓', 'stroberi'], ['🦋', 'kupu-kupu'], ['🍩', 'donat'], ['🐞', 'kepik']];

    // L1 Hitung Gambar
    $soal = []; $jumlah = [2, 3, 5, 4, 1, 6, 7, 8, 9, 10, 3, 5];
    foreach ($jumlah as $i => $n) {
        $soal[] = S('pop', 'Ada berapa ' . $benda[$i][1] . '?', str_repeat($benda[$i][0], $n), (string)$n, p_angka($n, 1, 10));
    }
    $level[] = [1, 'Hitung Gambar', 'Berhitung', $soal];

    // L2 Tambah-tambah
    $soal = []; $pasang = [[1, 1], [2, 1], [1, 3], [2, 2], [3, 2], [4, 1], [3, 3], [2, 5], [4, 3], [5, 3], [4, 4], [6, 3]];
    foreach ($pasang as $i => [$a, $b]) {
        $em = $benda[$i][0];
        $soal[] = S('pop', "Berapa $a tambah $b?", str_repeat($em, $a) . ' + ' . str_repeat($em, $b), (string)($a + $b), p_angka($a + $b, 1, 10));
    }
    $level[] = [1, 'Tambah-Tambah', 'Berhitung', $soal];

    // L3 Kurang-kurang
    $soal = []; $pasang = [[3, 1], [4, 2], [5, 1], [5, 3], [6, 2], [7, 3], [6, 4], [8, 5], [9, 4], [10, 3], [8, 2], [7, 5]];
    foreach ($pasang as $i => [$a, $b]) {
        $soal[] = S('pop', "Ada $a {$benda[$i][1]}, diambil $b. Sisa berapa?", str_repeat($benda[$i][0], $a), (string)($a - $b), p_angka($a - $b, 1, 10));
    }
    $level[] = [1, 'Kurang-Kurang', 'Berhitung', $soal];

    // L4 Pola & urutan
    $soal = [];
    $angka = [[[1, 2, 3], 4], [[2, 4, 6], 8], [[5, 4, 3], 2], [[10, 9, 8], 7], [[1, 3, 5], 7], [[2, 3, 4], 5]];
    foreach ($angka as [$d, $ans]) {
        $soal[] = S('pop', 'Angka berikutnya apa?', implode('  ', $d) . '  ❓', (string)$ans, p_angka($ans, 0, 12));
    }
    $pola = [
        ['🔴🔵🔴🔵🔴', '🔵', '🔴', '🟢'],
        ['🍎🍌🍎🍌🍎', '🍌', '🍎', '🍇'],
        ['⭐🌙⭐🌙⭐', '🌙', '⭐', '☀️'],
        ['🐶🐱🐶🐱🐶', '🐱', '🐶', '🐰'],
        ['🔺🔺🟦🔺🔺', '🟦', '🔺', '🟢'],
        ['🌸🌸🌼🌸🌸', '🌼', '🌸', '🌳'],
    ];
    foreach ($pola as [$tampil, $benar, $s1, $s2]) {
        $soal[] = S('pop', 'Gambar berikutnya apa?', $tampil . '❓', $benar, p_teks($benar, $s1, $s2));
    }
    $level[] = [1, 'Pola & Urutan', 'Berpikir', $soal];

    // L5 Banyak atau sedikit
    $soal = []; $trio = [[3, 1, 2], [5, 2, 4], [4, 1, 3], [2, 5, 3], [5, 3, 1], [4, 2, 5], [1, 4, 2], [3, 5, 4], [2, 4, 1], [5, 1, 3]];
    foreach ($trio as $i => [$x, $y, $z]) {
        $em = $benda[$i][0];
        $paling = ($i % 2 === 0) ? 'banyak' : 'sedikit';
        $semua = [$x, $y, $z];
        $benar = ($paling === 'banyak') ? max($semua) : min($semua);
        $p = [];
        foreach ($semua as $n) { $p[] = [str_repeat($em, $n), $n === $benar ? 1 : 0]; }
        $soal[] = S('pop', "Mana yang paling $paling?", '⚖️', '', $p);
    }
    $level[] = [1, 'Banyak atau Sedikit', 'Berhitung', $soal];

    // =============== DUNIA 2: ENGLISH ===============
    $hewan = [['dog', '🐶'], ['cat', '🐱'], ['duck', '🦆'], ['lion', '🦁'], ['frog', '🐸'], ['cow', '🐄'],
              ['bird', '🐦'], ['elephant', '🐘'], ['monkey', '🐒'], ['fish', '🐟']];
    $kata_hewan = array_column($hewan, 0);

    // L6 Listen: animals
    $soal = [];
    foreach ($hewan as [$w, $em]) {
        $p = p_teks($w, ...pengecoh($kata_hewan, $w, 2));
        $soal[] = S('dengar', 'Dengarkan, lalu pilih kata yang benar!', $em, $w, $p, $w, 'en-US');
    }
    $level[] = [2, 'Listen: Animals', 'Mendengar', $soal];

    // L7 Say it: fruits
    $soal = [];
    $buah = [['apple', '🍎'], ['banana', '🍌'], ['orange', '🍊'], ['grape', '🍇'], ['mango', '🥭'],
             ['melon', '🍈'], ['lemon', '🍋'], ['strawberry', '🍓'], ['cherry', '🍒'], ['watermelon', '🍉']];
    foreach ($buah as [$w, $em]) {
        $soal[] = S('suara', 'Ucapkan kata ini: ' . strtoupper($w), $em, $w, [], $w, 'en-US');
    }
    $level[] = [2, 'Say It: Fruits', 'Berbicara', $soal];

    // L8 Spell it
    $soal = [];
    $benda_en = [['book', '📚'], ['car', '🚗'], ['sun', '☀️'], ['milk', '🥛'], ['ball', '⚽'], ['hat', '🎩'],
                 ['bag', '🎒'], ['door', '🚪'], ['star', '⭐'], ['cake', '🎂']];
    foreach ($benda_en as [$w, $em]) {
        $soal[] = S('tulis', 'Ketik nama gambar ini dalam bahasa Inggris!', $em, $w, [], $w, 'en-US');
    }
    $level[] = [2, 'Spell It!', 'Menulis', $soal];

    // L9 Colors
    $soal = [];
    $warna_en = ['red', 'yellow', 'green', 'blue', 'orange', 'purple', 'pink', 'white', 'brown', 'black'];
    $objek = [['🍎', 'red'], ['🍌', 'yellow'], ['🥦', 'green'], ['🌊', 'blue'], ['🍊', 'orange'],
              ['🍇', 'purple'], ['🌸', 'pink'], ['☁️', 'white'], ['🍫', 'brown'], ['🎩', 'black']];
    foreach ($objek as [$em, $w]) {
        $soal[] = S('pop', 'What color is it?', $em, $w, p_teks($w, ...pengecoh($warna_en, $w, 2)), 'What color is it?', 'en-US');
    }
    $level[] = [2, 'Colors', 'Mendengar', $soal];

    // L10 Read it
    $baca_en = [
        ['The sky is blue.', 'What color is the sky?', 'Blue', 'Red', 'Green', '🌤️'],
        ['The cat is sleeping.', 'What is the cat doing?', 'Sleeping', 'Running', 'Eating', '🐱'],
        ['I have three apples.', 'How many apples do I have?', 'Three', 'Two', 'Five', '🍎'],
        ['The sun is warm.', 'How does the sun feel?', 'Warm', 'Cold', 'Wet', '☀️'],
        ['Dogs like to bark.', 'Which animal barks?', 'Dog', 'Cat', 'Bird', '🐶'],
        ['Rabbits love carrots.', 'What do rabbits love?', 'Carrots', 'Fish', 'Cake', '🐰'],
        ['Birds can fly high.', 'What can birds do?', 'Fly', 'Swim', 'Climb', '🐦'],
        ['Fish live in water.', 'Where do fish live?', 'Water', 'Tree', 'Cave', '🐟'],
        ['Ice is very cold.', 'How does ice feel?', 'Cold', 'Hot', 'Sweet', '🧊'],
        ['Monkeys love bananas.', 'What do monkeys love?', 'Bananas', 'Apples', 'Grapes', '🐒'],
    ];
    $soal = [];
    foreach ($baca_en as [$kal, $tanya, $b, $s1, $s2, $em]) {
        $soal[] = S('baca', "$kal $tanya", $em, $b, p_teks($b, $s1, $s2), "$kal $tanya", 'en-US');
    }
    $level[] = [2, 'Read It!', 'Membaca', $soal];

    // =============== DUNIA 3: HURUF & CERITA ===============
    // L11 Huruf pertama
    $kata = [['Apel', '🍎', 'A'], ['Bebek', '🦆', 'B'], ['Kucing', '🐱', 'K'], ['Domba', '🐑', 'D'], ['Gajah', '🐘', 'G'], ['Ikan', '🐟', 'I'],
             ['Jeruk', '🍊', 'J'], ['Lampu', '💡', 'L'], ['Mobil', '🚗', 'M'], ['Nanas', '🍍', 'N'], ['Pisang', '🍌', 'P'], ['Topi', '🎩', 'T']];
    $huruf = range('A', 'Z');
    $soal = [];
    foreach ($kata as [$k, $em, $h]) {
        $soal[] = S('pop', "$k diawali huruf apa?", $em, $h, p_teks($h, ...pengecoh($huruf, $h, 2)));
    }
    $level[] = [3, 'Huruf Pertama', 'Membaca', $soal];

    // L12 Membaca kalimat
    $baca_id = [
        ['Kambing makan rumput.', 'Apa yang dimakan kambing?', 'Rumput', 'Daging', 'Batu', '🐐'],
        ['Ibu memasak di dapur.', 'Di mana ibu memasak?', 'Dapur', 'Kamar', 'Taman', '👩‍🍳'],
        ['Budi naik sepeda merah.', 'Apa warna sepeda Budi?', 'Merah', 'Biru', 'Kuning', '🚲'],
        ['Ayam bertelur di kandang.', 'Hewan apa yang bertelur?', 'Ayam', 'Kucing', 'Anjing', '🐔'],
        ['Adik minum susu hangat.', 'Apa yang diminum adik?', 'Susu', 'Teh', 'Kopi', '🥛'],
        ['Matahari terbit di timur.', 'Di mana matahari terbit?', 'Timur', 'Barat', 'Utara', '🌅'],
        ['Gajah berbadan besar.', 'Bagaimana badan gajah?', 'Besar', 'Kecil', 'Tipis', '🐘'],
        ['Ikan berenang dengan sirip.', 'Ikan berenang dengan apa?', 'Sirip', 'Kaki', 'Sayap', '🐟'],
        ['Burung terbang di udara.', 'Di mana burung terbang?', 'Udara', 'Air', 'Tanah', '🐦'],
        ['Sepatu dipakai di kaki.', 'Sepatu dipakai di mana?', 'Kaki', 'Tangan', 'Kepala', '👟'],
        ['Nenek membaca buku.', 'Apa yang dibaca nenek?', 'Buku', 'Koran', 'Surat', '👵'],
        ['Kakak bermain bola di lapangan.', 'Di mana kakak bermain bola?', 'Lapangan', 'Kamar', 'Dapur', '⚽'],
    ];
    $soal = [];
    foreach ($baca_id as [$kal, $tanya, $b, $s1, $s2, $em]) {
        $soal[] = S('baca', "$kal $tanya", $em, $b, p_teks($b, $s1, $s2));
    }
    $level[] = [3, 'Membaca Kalimat', 'Membaca', $soal];

    // L13 Mengeja kata
    $eja = [['buku', '📚'], ['bola', '⚽'], ['rumah', '🏠'], ['bunga', '🌼'], ['topi', '🎩'],
            ['mobil', '🚗'], ['pisang', '🍌'], ['sepeda', '🚲'], ['kucing', '🐱'], ['pelangi', '🌈']];
    $soal = [];
    foreach ($eja as [$w, $em]) { $soal[] = S('tulis', 'Ketik nama gambar ini!', $em, $w); }
    $level[] = [3, 'Mengeja Kata', 'Menulis', $soal];

    // L14 Dengar cerita (ceritanya hanya terdengar, tidak ditulis)
    $cerita = [
        ['Bobi si kelinci pergi ke kebun. Ia makan wortel yang manis.', 'Apa yang dimakan Bobi?', 'Wortel', 'Rumput', 'Roti', '🐰'],
        ['Cici si burung terbang tinggi di langit biru. Ia bernyanyi dengan riang.', 'Di mana Cici terbang?', 'Di langit', 'Di laut', 'Di kolam', '🐦'],
        ['Dodi membawa payung merah karena hari sedang hujan.', 'Apa warna payung Dodi?', 'Merah', 'Biru', 'Kuning', '☔'],
        ['Ibu membeli tiga buah apel di pasar.', 'Berapa apel yang dibeli ibu?', 'Tiga', 'Dua', 'Lima', '🍎'],
        ['Kiko si rubah suka bermain bola bersama teman-temannya.', 'Apa yang dimainkan Kiko?', 'Bola', 'Layang-layang', 'Boneka', '🦊'],
        ['Nina menyiram bunga di taman setiap pagi.', 'Kapan Nina menyiram bunga?', 'Pagi', 'Malam', 'Siang', '🌷'],
        ['Pipi si ayam punya lima anak. Anak-anaknya kecil dan berbulu kuning.', 'Apa warna bulu anak ayam?', 'Kuning', 'Hitam', 'Biru', '🐥'],
        ['Ayah mengajak Nisa naik kapal ke pulau. Mereka melihat banyak ikan.', 'Nisa naik apa ke pulau?', 'Kapal', 'Pesawat', 'Sepeda', '⛴️'],
    ];
    $soal = [];
    foreach ($cerita as [$isi, $tanya, $b, $s1, $s2, $em]) {
        $soal[] = S('dengar', 'Dengarkan ceritanya, lalu jawab: ' . $tanya, $em, $b, p_teks($b, $s1, $s2), "$isi $tanya");
    }
    $level[] = [3, 'Dengar Cerita', 'Mendengar', $soal];

    // =============== DUNIA 4: SENI & GAMBAR ===============
    // L15 Menggambar huruf & angka (murid menjiplak garis putus-putus)
    $soal = [];
    foreach (['A', 'O', 'T', 'L', 'E', 'M', '1', '2', '7', '8'] as $ch) {
        $jenis = ctype_digit($ch) ? 'angka' : 'huruf';
        $soal[] = S('gambar', "Ikuti garis putus-putus: $jenis $ch", '✏️', $ch);
    }
    $level[] = [4, 'Menggambar Huruf & Angka', 'Menggambar', $soal];

    // L16 Menggambar bentuk
    $soal = [];
    foreach ([['circle', 'lingkaran', '⭕'], ['square', 'persegi', '🟦'], ['triangle', 'segitiga', '🔺'],
              ['star', 'bintang', '⭐'], ['heart', 'hati', '❤️'], ['diamond', 'belah ketupat', '🔷']] as [$kode, $nama, $em]) {
        $soal[] = S('gambar', "Ikuti garis putus-putus: $nama", $em, $kode);
    }
    $level[] = [4, 'Menggambar Bentuk', 'Menggambar', $soal];

    // L17 Warna-warni (gelembung berwarna sesuai namanya)
    $warna_id = ['Merah', 'Kuning', 'Hijau', 'Biru', 'Jingga', 'Ungu', 'Merah muda', 'Putih', 'Cokelat', 'Hitam'];
    $objek = [['🍎', 'Apel', 'Merah'], ['🍌', 'Pisang', 'Kuning'], ['🍃', 'Daun', 'Hijau'], ['🌤️', 'Langit cerah', 'Biru'],
              ['🍊', 'Jeruk', 'Jingga'], ['🍇', 'Anggur', 'Ungu'], ['🌸', 'Bunga sakura', 'Merah muda'], ['☁️', 'Awan', 'Putih'],
              ['🍫', 'Cokelat', 'Cokelat'], ['🐜', 'Semut', 'Hitam']];
    $soal = [];
    foreach ($objek as [$em, $nama, $w]) {
        $soal[] = S('pop', "$nama berwarna apa?", $em, $w, p_teks($w, ...pengecoh($warna_id, $w, 2)));
    }
    $level[] = [4, 'Warna-Warni', 'Mengenal Warna', $soal];

    // L18 Gambar bebas (ada palet warna)
    $soal = [];
    foreach ([['rumah', '🏠'], ['matahari', '☀️'], ['bunga', '🌷'], ['pohon', '🌳'], ['kucing', '🐱'],
              ['mobil', '🚗'], ['ikan', '🐟'], ['balon', '🎈'], ['awan', '☁️'], ['pelangi', '🌈']] as [$nama, $em]) {
        $soal[] = S('gambar', "Ayo gambar $nama!", $em);
    }
    $level[] = [4, 'Gambar Bebas', 'Kreativitas', $soal];

    // =============== DUNIA 5: DAYA INGAT ===============
    // L19 Ingat gambar (gambar tampil 3 detik lalu hilang)
    $soal = [];
    $semua_emoji = ['🍎', '🍌', '🐶', '🐱', '🚗', '🚲', '⭐', '🌙', '🌸', '🌳', '🐟', '🐦', '🍇', '🎈'];
    foreach (['🍎', '🐶', '🚗', '⭐', '🌸'] as $em) {
        $soal[] = S('ingat', 'Gambar apa yang tadi muncul?', $em, $em, p_teks($em, ...pengecoh($semua_emoji, $em, 2)));
    }
    foreach ([['🍎', '🐶', '🚗'], ['🍌', '🐱', '⭐'], ['🌸', '🐟', '🎈'], ['🚲', '🍇', '🌙'], ['🐦', '🌳', '🍎']] as $tiga) {
        $luar = pengecoh($semua_emoji, '', 20);
        $asing = null;
        foreach ($luar as $x) { if (!in_array($x, $tiga, true)) { $asing = $x; break; } }
        $soal[] = S('ingat', 'Mana yang TIDAK ada tadi?', implode('', $tiga), $asing,
                    [[$tiga[0], 0], [$tiga[1], 0], [$asing, 1]]);
    }
    $level[] = [5, 'Ingat Gambar', 'Mengingat', $soal];

    // L20 Kartu pasangan (emoji dipisah koma)
    $soal = [];
    foreach (['🐶,🐱', '🍎,🍌,🍇', '⭐,🌙,☀️', '🐸,🐢,🐙,🦋', '🚗,🚲,✈️,🚀'] as $set) {
        $soal[] = S('kartu', 'Cari pasangan yang sama!', '🃏', $set);
    }
    $level[] = [5, 'Kartu Pasangan', 'Mengingat', $soal];

    // L21 Nada ajaib (kunci = urutan gelembung 1-4)
    $soal = [];
    foreach (['1-2', '2-3', '1-3-2', '3-1-2', '2-4-1', '4-2-3', '1-4-2-3', '3-2-4-1'] as $urut) {
        $soal[] = S('nada', 'Perhatikan urutannya, lalu ulangi!', '🎵', $urut);
    }
    $level[] = [5, 'Nada Ajaib', 'Mengingat', $soal];

    // L22 Cari yang beda
    $soal = [];
    foreach ([['🍎', '🍌'], ['🐶', '🐱'], ['🚗', '🚲'], ['⭐', '🌙'], ['🌸', '🌳'],
              ['🐟', '🐦'], ['🍓', '🍇'], ['🔴', '🔵'], ['😀', '😢'], ['☀️', '☁️']] as [$sama, $beda]) {
        $soal[] = S('pop', 'Mana yang berbeda sendiri?', '🔍', $beda, [[$sama, 0], [$sama, 0], [$sama, 0], [$beda, 1]]);
    }
    $level[] = [5, 'Cari yang Beda', 'Fokus', $soal];

    // =============== DUNIA 6: ALAM & SAINS ===============
    // L23 Suara hewan (suara ditiru oleh pembaca suara)
    $suara = [['Kucing', '🐱', 'meong meong'], ['Anjing', '🐶', 'guk guk guk'], ['Ayam', '🐔', 'kukuruyuk'], ['Bebek', '🦆', 'kwek kwek kwek'],
              ['Sapi', '🐄', 'moooo'], ['Kambing', '🐐', 'mbeeek mbeeek'], ['Kodok', '🐸', 'krok krok krok'], ['Burung', '🐦', 'cuit cuit cuit']];
    $nama_h = array_map(function ($x) { return $x[1] . ' ' . $x[0]; }, $suara);
    $soal = [];
    foreach ($suara as $i => [$n, $em, $bunyi]) {
        $soal[] = S('dengar', 'Suara siapakah itu? Tekan 🔊 kalau mau dengar lagi.', '🔊', $em . ' ' . $n,
                    p_teks($em . ' ' . $n, ...pengecoh($nama_h, $em . ' ' . $n, 2)), $bunyi);
    }
    $level[] = [6, 'Suara Hewan', 'Mendengar', $soal];

    // L24 Tebak buah & sayur
    $tebak = [
        ['Aku kuning dan melengkung. Monyet suka makan aku.', 'Pisang', 'Apel', 'Jeruk'],
        ['Aku bulat dan merah. Rasaku manis dan renyah.', 'Apel', 'Pisang', 'Timun'],
        ['Aku berwarna jingga. Kelinci suka memakanku.', 'Wortel', 'Kentang', 'Terong'],
        ['Aku besar, hijau di luar dan merah di dalam. Aku banyak airnya.', 'Semangka', 'Nanas', 'Melon'],
        ['Aku kecil, bulat, dan ungu. Aku tumbuh bergerombol.', 'Anggur', 'Cabai', 'Wortel'],
        ['Aku punya mahkota daun di kepalaku. Rasaku manis dan asam.', 'Nanas', 'Pisang', 'Apel'],
        ['Aku hijau dan panjang. Aku sering dimakan sebagai lalapan.', 'Timun', 'Pisang', 'Jagung'],
        ['Aku merah kecil dan bijiku ada di luar.', 'Stroberi', 'Anggur', 'Tomat'],
        ['Aku kuning dan asam. Aku dibuat jadi minuman segar.', 'Lemon', 'Pisang', 'Mangga'],
        ['Aku tumbuh di dalam tanah. Kamu bisa membuatku jadi kentang goreng.', 'Kentang', 'Apel', 'Jeruk'],
    ];
    $soal = [];
    foreach ($tebak as [$teka, $b, $s1, $s2]) {
        $soal[] = S('baca', "$teka Siapakah aku?", '🤔', $b, p_teks($b, $s1, $s2));
    }
    $level[] = [6, 'Tebak Buah & Sayur', 'Membaca', $soal];

    // L25 Alam & cuaca
    $alam = [
        ['Kalau hujan turun, kita memakai apa?', 'Payung', 'Kipas', 'Topi pantai', '🌧️'],
        ['Kapan matahari bersinar terang?', 'Siang hari', 'Malam hari', 'Tengah malam', '☀️'],
        ['Bulan dan bintang terlihat saat?', 'Malam hari', 'Siang hari', 'Pagi hari', '🌙'],
        ['Tumbuhan butuh air dan apa supaya tumbuh?', 'Cahaya matahari', 'Permen', 'Mainan', '🌱'],
        ['Ikan hidup di mana?', 'Di air', 'Di pohon', 'Di udara', '🐟'],
        ['Pelangi muncul saat hujan dan ada apa?', 'Matahari', 'Bulan', 'Bintang', '🌈'],
        ['Es batu rasanya apa?', 'Dingin', 'Panas', 'Pedas', '🧊'],
        ['Hewan apa yang bertelur?', 'Ayam', 'Kucing', 'Sapi', '🥚'],
        ['Sapi menghasilkan apa?', 'Susu', 'Telur', 'Madu', '🐄'],
        ['Lebah menghasilkan apa?', 'Madu', 'Susu', 'Garam', '🐝'],
    ];
    $soal = [];
    foreach ($alam as [$tanya, $b, $s1, $s2, $em]) { $soal[] = S('pop', $tanya, $em, $b, p_teks($b, $s1, $s2)); }
    $level[] = [6, 'Alam & Cuaca', 'Pengetahuan', $soal];

    // L26 Nama hewan
    $soal = [];
    foreach ([['gurita', '🐙'], ['gajah', '🐘'], ['jerapah', '🦒'], ['kelinci', '🐰'], ['bebek', '🦆'],
              ['kuda', '🐴'], ['ikan', '🐟'], ['sapi', '🐄'], ['buaya', '🐊'], ['katak', '🐸']] as [$w, $em]) {
        $soal[] = S('tulis', 'Ketik nama hewan ini!', $em, $w);
    }
    $level[] = [6, 'Nama Hewan', 'Menulis', $soal];

    // L27 Tantangan super (campuran, dunia 6 supaya jadi penutup petualangan)
    $soal = [
        S('pop', 'Berapa 4 + 3?', '🧮', '7', p_angka(7, 1, 12)),
        S('pop', 'Berapa 9 - 4?', '🧮', '5', p_angka(5, 1, 12)),
        S('pop', 'Ada berapa bintang?', '⭐⭐⭐⭐⭐⭐', '6', p_angka(6, 1, 10)),
        S('pop', 'Angka berikutnya apa?', '2  4  6  ❓', '8', p_angka(8, 1, 12)),
        S('baca', 'Kuda makan rumput. Apa yang dimakan kuda?', '🐴', 'Rumput', p_teks('Rumput', 'Batu', 'Kertas')),
        S('dengar', 'Dengarkan, lalu pilih kata yang benar!', '🍎', 'apple', p_teks('apple', 'banana', 'orange'), 'apple', 'en-US'),
        S('pop', 'Daun berwarna apa?', '🍃', 'Hijau', p_teks('Hijau', 'Ungu', 'Merah muda')),
        S('tulis', 'Ketik nama hewan ini!', '🐱', 'kucing'),
        S('ingat', 'Gambar apa yang tadi muncul?', '🌈', '🌈', p_teks('🌈', '🌙', '🌸')),
        S('nada', 'Perhatikan urutannya, lalu ulangi!', '🎵', '2-4-1-3'),
    ];
    $level[] = [6, 'Tantangan Super', 'Campuran', $soal];

    return ['dunia' => $dunia, 'level' => $level];
}
