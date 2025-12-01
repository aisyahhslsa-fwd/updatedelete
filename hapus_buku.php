<?php
include 'koneksi.php';
session_start();
// Cek autentikasi...

if (isset($_GET['id'])) {
    $id_buku = $_GET['id'];

    $stmt = mysqli_prepare($koneksi, "DELETE FROM buku WHERE id_buku = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_buku);

    if (mysqli_stmt_execute($stmt)) {
        header("location:buku.php?status=sukses_hapus");
    } else {
        header("location:buku.php?status=gagal_hapus&error=" . urlencode(mysqli_error($koneksi)));
    }
    mysqli_stmt_close($stmt);
} else {
    header("location:buku.php");
}
exit;
?>