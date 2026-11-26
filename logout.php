<?php
include "config.php";
// tentukan tujuan SEBELUM session dihancurkan
$tujuan = !empty($_SESSION['id_guru']) ? "login_guru.php" : "login_siswa.php";
$_SESSION = [];
session_destroy();
header("Location: $tujuan");
exit;
