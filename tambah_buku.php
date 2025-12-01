<?php
// --- DEBUGGING ON ---
error_reporting(E_ALL);
ini_set('display_errors', 1);
// --- DEBUGGING ON ---

include 'koneksi.php';
session_start();

// Cek status login admin
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php");
    exit;
}

$pesan = '';

// 1. Ambil data kategori untuk dropdown
$kategori_result = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC");

if (!$kategori_result) {
    die("Gagal mengambil data kategori: " . mysqli_error($koneksi));
}

// --- LOGIKA SUBMIT FORM ---
if (isset($_POST['submit'])) {
    $judul = $_POST['JUDUL'];
    $penulis = $_POST['PENULIS'];
    $id_kategori = $_POST['ID_KATEGORI'];
    $stok = $_POST['STOK'];
    $harga = $_POST['HARGA'];
    $deskripsi = $_POST['DESKRIPSI']; // ⬅️ Ambil Deskripsi

    $nama_file_cover = null; // Default: tidak ada cover
    $target_dir = "uploads/covers/"; 

    // --- LOGIKA UPLOAD FILE ---
    if (isset($_FILES['COVER']) && $_FILES['COVER']['error'] == UPLOAD_ERR_OK) {
        
        // Buat folder jika belum ada (walaupun sudah seharusnya dibuat manual)
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_name = basename($_FILES["COVER"]["name"]);
        // Buat nama file unik untuk menghindari konflik
        $target_file = $target_dir . uniqid() . "_" . $file_name; 
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Cek ekstensi file
        $allowed_ext = array("jpg", "jpeg", "png", "gif");
        if (!in_array($imageFileType, $allowed_ext)) {
            $pesan = "<div class='alert alert-danger'>Hanya file JPG, JPEG, PNG & GIF yang diizinkan untuk cover.</div>";
            goto end_of_submit; 
        }

        // Pindahkan file yang diupload
        if (move_uploaded_file($_FILES["COVER"]["tmp_name"], $target_file)) {
            $nama_file_cover = basename($target_file); // Simpan nama file saja ke database
        } else {
            // Logika error yang diperbarui (sama seperti di edit_buku.php)
            $pesan_izin = !is_writable($target_dir) ? " (PERIKSA Izin Tulis folder 'uploads/covers/')." : "";
            $pesan = "<div class='alert alert-danger'>Gagal mengupload cover: Tidak dapat memindahkan file.{$pesan_izin}</div>";
            goto end_of_submit;
        }
    }
    // --- AKHIR LOGIKA UPLOAD FILE ---

    // Prepared Statement untuk INSERT (TAMBAHKAN COVER dan DESKRIPSI)
    $stmt = mysqli_prepare($koneksi, 
        "INSERT INTO buku (JUDUL, PENULIS, id_kategori, STOK, HARGA, DESKRIPSI, COVER) 
        VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    
    // Tipe data binding: s s i i d s s (string, string, int, int, double, string, string)
    mysqli_stmt_bind_param($stmt, "ssisdss", 
        $judul, 
        $penulis, 
        $id_kategori, 
        $stok, 
        $harga, 
        $deskripsi, // ⬅️ Bind Deskripsi
        $nama_file_cover // ⬅️ Bind Cover
    ); 

    if (mysqli_stmt_execute($stmt)) {
        $pesan = "<div class='alert alert-success'>Buku berhasil ditambahkan!</div>";
        header("refresh:2;url=buku.php");
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal menambahkan buku: " . mysqli_error($koneksi) . "</div>";
    }
    mysqli_stmt_close($stmt);

    end_of_submit: // Label untuk goto
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Buku</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5" style="max-width: 600px;">
        <h2 class="mb-4">Tambah Data Buku Baru</h2>
        <?php echo $pesan; ?>
        
        <form method="POST" action="" enctype="multipart/form-data"> 
            
            <div class="mb-3">
                <label for="JUDUL" class="form-label">Judul Buku</label>
                <input type="text" class="form-control" id="JUDUL" name="JUDUL" required>
            </div>
            
            <div class="mb-3">
                <label for="PENULIS" class="form-label">Penulis</label>
                <input type="text" class="form-control" id="PENULIS" name="PENULIS" required>
            </div>

            <div class="mb-3">
                <label for="DESKRIPSI" class="form-label">Deskripsi Buku</label>
                <textarea class="form-control" id="DESKRIPSI" name="DESKRIPSI" rows="5" required></textarea>
            </div>
            
            <div class="mb-3">
                <label for="ID_KATEGORI" class="form-label">Kategori</label>
                <select class="form-select" id="ID_KATEGORI" name="ID_KATEGORI" required>
                    <option value="">Pilih Kategori</option>
                    <?php 
                    // Reset pointer jika diperlukan (tapi di sini seharusnya tidak perlu)
                    mysqli_data_seek($kategori_result, 0); 
                    
                    while ($row = mysqli_fetch_assoc($kategori_result)): ?>
                        <option value="<?php echo $row['id_kategori']; ?>">
                            <?php echo htmlspecialchars($row['nama_kategori']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <?php if (mysqli_num_rows($kategori_result) == 0): ?>
                    <div class="form-text text-danger">Tidak ada kategori ditemukan. Mohon tambahkan kategori terlebih dahulu.</div>
                <?php endif; ?>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="STOK" class="form-label">Stok</label>
                    <input type="number" class="form-control" id="STOK" name="STOK" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="HARGA" class="form-label">Harga (Decimal)</label>
                    <input type="number" step="0.01" class="form-control" id="HARGA" name="HARGA" required>
                </div>
            </div>

            <div class="mb-3">
                <label for="COVER" class="form-label">Cover Buku (JPG, PNG, GIF)</label>
                <input type="file" class="form-control" id="COVER" name="COVER" accept="image/jpeg, image/png, image/gif">
                <div class="form-text">Ukuran file maksimal 2MB.</div>
            </div>
            
            <button type="submit" name="submit" class="btn btn-primary">Simpan Buku</button>
            <a href="buku.php" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</body>
</html>