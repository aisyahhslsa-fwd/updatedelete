<?php
include 'koneksi.php';
session_start();

if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php");
    exit;
}

if (isset($_GET['id'])) {
    $id_kategori = $_GET['id'];

    // Prepared Statement untuk DELETE
    $stmt = mysqli_prepare($koneksi, "DELETE FROM kategori WHERE id_kategori = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_kategori);

    if (mysqli_stmt_execute($stmt)) {
        // Berhasil dihapus
        header("location:kategori.php?status=sukses_hapus");
    } else {
        // Gagal, kemungkinan besar karena batasan FOREIGN KEY (RESTRICT)
        $error_msg = mysqli_error($koneksi);
        if (strpos($error_msg, 'Cannot delete or update a parent row') !== false) {
             header("location:kategori.php?status=gagal_fk");
        } else {
             header("location:kategori.php?status=gagal_hapus&error=" . urlencode($error_msg));
        }
    }
    mysqli_stmt_close($stmt);
} else {
    header("location:kategori.php");
}
exit;
?>