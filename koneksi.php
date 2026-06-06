<?php
// Pengaturan koneksi database bawaan XAMPP
$host = "localhost";
$user = "root";     // Username default MySQL XAMPP
$pass = "";         // Password default MySQL XAMPP (kosong)
$db   = "db_mentalhealth"; // Nama database sesuai file SQL kamu

// Membuat koneksi
$koneksi = mysqli_connect($host, $user, $pass, $db);

// Mengecek apakah koneksi berhasil
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>