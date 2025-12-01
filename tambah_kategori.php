<?php
include 'koneksi.php';
session_start();

if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php");
    exit;
}

$pesan = '';

if (isset($_POST['submit'])) {
    $nama_kategori = $_POST['nama_kategori'];

    // Prepared Statement untuk INSERT
    $stmt = mysqli_prepare($koneksi, "INSERT INTO kategori (nama_kategori) VALUES (?)");
    mysqli_stmt_bind_param($stmt, "s", $nama_kategori);

    if (mysqli_stmt_execute($stmt)) {
        $pesan = "<div class='alert alert-success'>Kategori **$nama_kategori** berhasil ditambahkan!</div>";
        header("refresh:2;url=kategori.php"); // Redirect setelah 2 detik
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal menambahkan kategori. Error: " . mysqli_error($koneksi) . "</div>";
    }
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Tambah Kategori</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5" style="max-width: 500px;">
        <h2 class="mb-4">Tambah Kategori Baru</h2>
        <?php echo $pesan; ?>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label for="nama_kategori" class="form-label">Nama Kategori</label>
                <input type="text" class="form-control" id="nama_kategori" name="nama_kategori" required>
            </div>
            <button type="submit" name="submit" class="btn btn-primary">Simpan</button>
            <a href="kategori.php" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</body>
</html>