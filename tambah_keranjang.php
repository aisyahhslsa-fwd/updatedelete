<?php
// tambah_keranjang.php

include 'koneksi.php'; 
session_start(); 

// --- DEBUGGING ON (Opsional) ---
error_reporting(E_ALL);
ini_set('display_errors', 1);
// --- DEBUGGING ON ---

// 1. Cek apakah ID buku tersedia di URL (dari index.php)
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    // Jika ID tidak valid, kembalikan ke halaman katalog
    header("location: index.php");
    exit;
}

$id_buku = (int)$_GET['id'];

// 2. Inisialisasi keranjang jika belum ada
// Keranjang disimpan sebagai array: [id_buku => kuantitas]
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// 3. Tambahkan (atau tambah kuantitas) buku ke keranjang
if (isset($_SESSION['keranjang'][$id_buku])) {
    // Jika buku sudah ada, tambah kuantitasnya 1
    $_SESSION['keranjang'][$id_buku] += 1;
} else {
    // Jika buku belum ada, tambahkan dengan kuantitas 1
    $_SESSION['keranjang'][$id_buku] = 1;
}

// 4. Redirect kembali ke halaman katalog
header("location: index.php?status=ditambah");
exit;

// Pastikan tidak ada karakter apapun setelah tag penutup ini
?>