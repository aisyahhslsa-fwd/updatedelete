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
$id_buku = $_GET['id'] ?? null;

if (!$id_buku || !is_numeric($id_buku)) {
    header("location:buku.php");
    exit;
}

// 1. Ambil data kategori untuk dropdown
$kategori_result = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori");

// 2. Ambil data buku yang akan diedit
$stmt_select = mysqli_prepare($koneksi, "SELECT * FROM buku WHERE id_buku = ?");
mysqli_stmt_bind_param($stmt_select, "i", $id_buku);
mysqli_stmt_execute($stmt_select);
$result_select = mysqli_stmt_get_result($stmt_select);
$data = mysqli_fetch_assoc($result_select);

if (!$data) {
    die("<div class='container mt-5 alert alert-danger'>Buku tidak ditemukan!</div>");
}
mysqli_stmt_close($stmt_select);

$cover_lama = $data['COVER']; 


// --- LOGIKA UPDATE DATA BUKU ---
if (isset($_POST['submit'])) {
    $judul = $_POST['JUDUL'];
    $penulis = $_POST['PENULIS'];
    $id_kategori = $_POST['ID_KATEGORI'];
    $stok = $_POST['STOK'];
    $harga = $_POST['HARGA'];
    $deskripsi = $_POST['DESKRIPSI'];
    
    $nama_file_cover = $cover_lama; 
    $target_dir = "uploads/covers/"; 

    // --- A. LOGIKA MENGHAPUS COVER ---
    if (isset($_POST['hapus_cover']) && $cover_lama) {
        $file_path = $target_dir . $cover_lama;
        if (file_exists($file_path)) {
            unlink($file_path); 
        }
        $nama_file_cover = null; 
    }
    
    // --- B. LOGIKA MENGGANTI/UPLOAD COVER BARU (dengan Debugging) ---
    if (isset($_FILES['COVER']) && $_FILES['COVER']['error'] != UPLOAD_ERR_NO_FILE) {
        
        // Cek ekstensi file sebelum memproses
        $imageFileType = strtolower(pathinfo(basename($_FILES["COVER"]["name"]), PATHINFO_EXTENSION));
        $allowed_ext = array("jpg", "jpeg", "png", "gif");
        
        if (!in_array($imageFileType, $allowed_ext)) {
            $pesan = "<div class='alert alert-danger'>Hanya file JPG, JPEG, PNG & GIF yang diizinkan untuk cover.</div>";
            goto end_of_submit;
        }

        // Cek apakah ada error di level PHP (misal size limit)
        if ($_FILES['COVER']['error'] !== UPLOAD_ERR_OK) {
            $error_code = $_FILES["COVER"]["error"];
            $error_messages = [
                UPLOAD_ERR_INI_SIZE   => "Ukuran file melebihi batas di php.ini (upload_max_filesize).",
                UPLOAD_ERR_FORM_SIZE  => "Ukuran file melebihi batas form HTML.",
                UPLOAD_ERR_PARTIAL    => "File hanya terunggah sebagian.",
                UPLOAD_ERR_NO_TMP_DIR => "Folder temporary PHP tidak ada.",
                UPLOAD_ERR_CANT_WRITE => "Gagal menulis file ke disk (Izin/disk penuh).",
                UPLOAD_ERR_EXTENSION  => "Ekstensi PHP menghentikan upload file.",
            ];
            
            $pesan_detail = $error_messages[$error_code] ?? "Kode error tidak diketahui: {$error_code}";
            $pesan = "<div class='alert alert-danger'>Gagal mengupload cover baru. Detail: {$pesan_detail}</div>";
            goto end_of_submit;
        }
        
        // Pindahkan file jika tidak ada error PHP
        $file_name = basename($_FILES["COVER"]["name"]);
        $target_file = $target_dir . uniqid() . "_" . $file_name; 

        if (move_uploaded_file($_FILES["COVER"]["tmp_name"], $target_file)) {
            
            // Hapus cover lama (jika upload file baru berhasil)
            if ($cover_lama) {
                $file_path_lama = $target_dir . $cover_lama;
                if (file_exists($file_path_lama)) {
                    unlink($file_path_lama);
                }
            }
            $nama_file_cover = basename($target_file); 
        } else {
            // Jika move_uploaded_file gagal (kemungkinan besar karena Izin Folder)
            $pesan_izin = !is_writable($target_dir) ? " (PERIKSA Izin Tulis folder 'uploads/covers/')." : "";
            $pesan = "<div class='alert alert-danger'>Gagal mengupload cover baru: Tidak dapat memindahkan file.{$pesan_izin}</div>";
            goto end_of_submit;
        }
    }
    
    // 3. Prepared Statement untuk UPDATE
    $stmt = mysqli_prepare($koneksi, 
        "UPDATE buku 
        SET JUDUL=?, PENULIS=?, id_kategori=?, STOK=?, HARGA=?, DESKRIPSI=?, COVER=? 
        WHERE id_buku=?"
    );
    
    // Tipe data binding: s s i i d s s i
    mysqli_stmt_bind_param($stmt, "ssisdssi", 
        $judul, 
        $penulis, 
        $id_kategori, 
        $stok, 
        $harga, 
        $deskripsi, 
        $nama_file_cover, 
        $id_buku 
    ); 

    if (mysqli_stmt_execute($stmt)) {
        $pesan = "<div class='alert alert-success'>Buku berhasil diupdate!</div>";
        // Redirect ke halaman yang sama untuk menampilkan data terbaru
        header("refresh:1;url=edit_buku.php?id=$id_buku");
        exit;
    } else {
        $pesan = "<div class='alert alert-danger'>Gagal mengupdate buku: " . mysqli_error($koneksi) . "</div>";
    }
    mysqli_stmt_close($stmt);

    end_of_submit: 
}

// Ambil data terbaru untuk ditampilkan di form
$data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM buku WHERE id_buku = $id_buku"));
// Ambil data kategori lagi untuk dropdown (karena $kategori_result sudah habis)
$kategori_result = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Buku: <?php echo htmlspecialchars($data['JUDUL']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5" style="max-width: 700px;">
        <h2 class="mb-4">Edit Data Buku</h2>
        <?php echo $pesan; ?>
        
        <form method="POST" action="" enctype="multipart/form-data"> 
            
            <div class="mb-3">
                <label for="JUDUL" class="form-label">Judul Buku</label>
                <input type="text" class="form-control" id="JUDUL" name="JUDUL" value="<?php echo htmlspecialchars($data['JUDUL']); ?>" required>
            </div>
            
            <div class="mb-3">
                <label for="PENULIS" class="form-label">Penulis</label>
                <input type="text" class="form-control" id="PENULIS" name="PENULIS" value="<?php echo htmlspecialchars($data['PENULIS']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="DESKRIPSI" class="form-label">Deskripsi Buku</label>
                <textarea class="form-control" id="DESKRIPSI" name="DESKRIPSI" rows="5" required><?php echo htmlspecialchars($data['DESKRIPSI']); ?></textarea>
            </div>
            
            <div class="mb-3">
                <label for="ID_KATEGORI" class="form-label">Kategori</label>
                <select class="form-select" id="ID_KATEGORI" name="ID_KATEGORI" required>
                    <option value="">Pilih Kategori</option>
                    <?php 
                    mysqli_data_seek($kategori_result, 0); 
                    while ($row = mysqli_fetch_assoc($kategori_result)): ?>
                        <option value="<?php echo $row['id_kategori']; ?>"
                            <?php echo ($row['id_kategori'] == $data['id_kategori']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($row['nama_kategori']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="STOK" class="form-label">Stok</label>
                    <input type="number" class="form-control" id="STOK" name="STOK" value="<?php echo $data['STOK']; ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="HARGA" class="form-label">Harga (Decimal)</label>
                    <input type="number" step="0.01" class="form-control" id="HARGA" name="HARGA" value="<?php echo $data['HARGA']; ?>" required>
                </div>
            </div>

            <hr>

            <div class="mb-3">
                <label class="form-label d-block">Cover Buku Saat Ini</label>
                <?php if ($data['COVER']): ?>
                    <img src="uploads/covers/<?php echo htmlspecialchars($data['COVER']); ?>" alt="Cover Buku" style="max-width: 150px; height: auto; border: 1px solid #ddd; padding: 5px;">
                    
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="hapus_cover" id="hapus_cover" value="1">
                        <label class="form-check-label" for="hapus_cover">
                            Hapus Cover (Atau ganti di bawah)
                        </label>
                    </div>
                <?php else: ?>
                    <p class="text-danger">Belum ada cover.</p>
                <?php endif; ?>
            </div>
            
            <div class="mb-3">
                <label for="COVER" class="form-label">Ganti Cover Baru (Opsional)</label>
                <input type="file" class="form-control" id="COVER" name="COVER" accept="image/jpeg, image/png, image/gif">
                <div class="form-text">Pilih file baru jika ingin mengganti cover.</div>
            </div>
            
            <button type="submit" name="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="buku.php" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</body>
</html>