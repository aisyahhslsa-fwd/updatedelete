<?php
include 'koneksi.php';
session_start();

if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php");
    exit;
}

$pesan = '';
$id_kategori = $_GET['id'] ?? null;

if (!$id_kategori) {
    header("location:kategori.php");
    exit;
}

// 1. Ambil data kategori yang akan diedit
$stmt_select = mysqli_prepare($koneksi, "SELECT * FROM kategori WHERE id_kategori = ?");
mysqli_stmt_bind_param($stmt_select, "i", $id_kategori);
mysqli_stmt_execute($stmt_select);
$result_select = mysqli_stmt_get_result($stmt_select);
$data_kategori = mysqli_fetch_assoc($result_select);
mysqli_stmt_close($stmt_select);

// Jika ID tidak ditemukan
if (!$data_kategori) {
    header("location:kategori.php");
    exit;
}

if (isset($_POST['submit'])) {
    $nama_kategori_baru = $_POST['nama_kategori'];

    // Prepared Statement untuk UPDATE
    $stmt_update = mysqli_prepare($koneksi, "UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?");
    mysqli_stmt_bind_param($stmt_update, "si", $nama_kategori_baru, $id_kategori);

    if (mysqli_stmt_execute($stmt_update)) {
        $pesan = "<div class='alert alert-success'>Kategori berhasil diubah menjadi **$nama_kategori_baru**!</div>";
        header("refresh:2;url=kategori.php");
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal mengubah kategori. Error: " . mysqli_error($koneksi) . "</div>";
    }
    mysqli_stmt_close($stmt_update);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Ubah Kategori</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5" style="max-width: 500px;">
        <h2 class="mb-4">Ubah Kategori</h2>
        <?php echo $pesan; ?>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label for="nama_kategori" class="form-label">Nama Kategori</label>
                <input type="text" class="form-control" id="nama_kategori" name="nama_kategori" 
                       value="<?php echo htmlspecialchars($data_kategori['nama_kategori']); ?>" required>
            </div>
            <button type="submit" name="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="kategori.php" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</body>
</html>