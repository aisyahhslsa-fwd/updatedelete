<?php
// list_pesanan.php
// --- DEBUGGING ON ---
error_reporting(E_ALL); // Aktifkan error reporting agar lebih mudah mendeteksi masalah
ini_set('display_errors', 1);
// --- DEBUGGING ON ---

include 'koneksi.php'; 
session_start();

// Cek autentikasi ADMIN (Asumsi: status login Admin adalah "login")
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php");
    exit;
}

// Menggunakan JOIN untuk mengambil nama user yang melakukan pesanan
// Kolom tanggal_pesan dan STATUS harus sesuai dengan database
$query = "
    SELECT p.*, u.USERNAME AS nama_pemesan 
    FROM pesanan p
    JOIN users u ON p.id_user = u.ID
    ORDER BY p.tanggal_pesan DESC
";
$result = mysqli_query($koneksi, $query);

if (!$result) {
    die("<div class='container mt-5 alert alert-danger'>Query Gagal: " . mysqli_error($koneksi) . "</div>");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pesanan | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <h2 class="mb-4 text-primary"><i class="fas fa-file-invoice"></i> Daftar Pesanan Masuk</h2>
        
        <a href="admin_dashboard.php" class="btn btn-secondary mb-3">Kembali ke Dashboard</a>

        <?php if (mysqli_num_rows($result) == 0): ?>
            <div class="alert alert-info">Belum ada transaksi di database.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-danger">
                        <tr>
                            <th>ID Pesanan</th>
                            <th>Pemesan</th>
                            <th>Tanggal Pesan</th>
                            <th>Total Harga</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): 
                            // 🛑 PERBAIKAN: Menggunakan $row['STATUS'] (huruf kapital)
                            $current_status = strtoupper($row['STATUS'] ?? 'UNKNOWN'); // Mengatasi Warning jika status NULL/kosong

                            // Logika untuk menentukan warna badge berdasarkan STATUS
                            $status_class = 'bg-secondary'; // Default
                            if ($current_status == 'PENDING') {
                                $status_class = 'bg-warning text-dark';
                            } elseif ($current_status == 'DIPROSES') {
                                $status_class = 'bg-info text-white';
                            } elseif ($current_status == 'SELESAI') {
                                $status_class = 'bg-success';
                            } elseif ($current_status == 'DIBATALKAN') {
                                $status_class = 'bg-danger';
                            }
                        ?>
                        <tr>
                            <td><?php echo $row['id_pesanan']; ?></td>
                            <td><?php echo htmlspecialchars($row['nama_pemesan']); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal_pesan'])); ?></td>
                            <td class="fw-bold text-danger">Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></td>
                            <td><span class="badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($current_status); ?></span></td>
                            <td>
                                <a href="detail_pesanan.php?id=<?php echo $row['id_pesanan']; ?>" class="btn btn-info btn-sm text-white">Detail</a>
                                </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>