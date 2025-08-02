<?php
require 'config.php';

// --- LOGIKA FILTER (Sama seperti sebelumnya) ---
$conditions = [];
$filter_params = [];

if (isset($_GET['filter'])) {
    if (!empty($_GET['bulan'])) {
        $bulan = $_GET['bulan'];
        $conditions[] = "MONTH(tanggal) = '$bulan'";
        $filter_params['bulan'] = $bulan;
    }
    if (!empty($_GET['tahun'])) {
        $tahun = $_GET['tahun'];
        $conditions[] = "YEAR(tanggal) = '$tahun'";
        $filter_params['tahun'] = $tahun;
    }
}

$filter_condition = "";
if (!empty($conditions)) {
    $filter_condition = "WHERE " . implode(' AND ', $conditions);
}

// Membuat query string untuk link filter dan paginasi
$filter_query_string = "";
if (!empty($filter_params)) {
    // Tambahkan 'filter' agar query tetap aktif saat pindah halaman
    $filter_params['filter'] = ''; 
    $filter_query_string = '&' . http_build_query($filter_params);
}

// --- LOGIKA PAGINASI BARU ---
$limit = 10; // Jumlah data per halaman
$halaman = isset($_GET['halaman']) ? (int)$_GET['halaman'] : 1;
$offset = ($halaman - 1) * $limit;

// Query untuk menghitung total data sesuai filter (untuk paginasi)
$total_result = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM kegiatan $filter_condition");
$total_data = mysqli_fetch_assoc($total_result)['total'];
$total_halaman = ceil($total_data / $limit);
// --- AKHIR LOGIKA PAGINASI ---


// --- LOGIKA UTAMA ---
if (isset($_POST["submit"])) {
    // Kode penambahan data tetap sama
    $nama_kegiatan = htmlspecialchars($_POST["nama_kegiatan"]);
    $tanggal = $_POST["tanggal"];
    $foto = upload();
    if ($foto) {
        $query = "INSERT INTO kegiatan (nama_kegiatan, tanggal, foto) VALUES ('$nama_kegiatan', '$tanggal', '$foto')";
        $result = mysqli_query($koneksi, $query);
        if ($result) {
            echo "<script>alert('Data berhasil ditambahkan!'); document.location.href = 'index.php';</script>";
        } else {
            echo "<script>alert('Data gagal ditambahkan!'); document.location.href = 'index.php';</script>";
        }
    }
}

// Query untuk mengambil data dengan LIMIT dan OFFSET
$kegiatan = mysqli_query($koneksi, "SELECT * FROM kegiatan $filter_condition ORDER BY tanggal DESC LIMIT $limit OFFSET $offset");
$tahun_list = mysqli_query($koneksi, "SELECT DISTINCT YEAR(tanggal) as tahun FROM kegiatan ORDER BY tahun DESC");

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catatan Kegiatan Harian</title>
     <link rel="icon" type="image/png" href="logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <style> body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; } .navbar-brand { font-weight: 600; } .card-header { font-weight: 500; } .table img { width: 100px; height: auto; object-fit: cover; border-radius: 5px; } .btn-action { width: 40px; } </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="logo.png" alt="Logo Instansi" style="height: 40px;" class="me-3">
                <span>Catatan Kegiatan Harian</span>
            </a>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Form Input & Form Filter (Tidak Berubah) -->
        <div class="card mb-4">
            <div class="card-header bg-light"><i class="fas fa-plus-circle me-2"></i>Tambah Kegiatan Baru</div>
            <div class="card-body">
                <form action="" method="POST" enctype="multipart/form-data"><div class="row"><div class="col-md-4 mb-3"><label for="nama_kegiatan" class="form-label">Nama Kegiatan</label><input type="text" class="form-control" id="nama_kegiatan" name="nama_kegiatan" required></div><div class="col-md-3 mb-3"><label for="tanggal" class="form-label">Tanggal</label><input type="date" class="form-control" id="tanggal" name="tanggal" required></div><div class="col-md-5 mb-3"><label for="foto" class="form-label">Foto Dokumentasi (.jpg, .png)</label><input type="file" class="form-control" id="foto" name="foto" required></div></div><button type="submit" name="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Simpan</button></form>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header bg-light"><i class="fas fa-filter me-2"></i>Filter Data</div>
            <div class="card-body">
                <form action="" method="GET"><div class="row align-items-end"><div class="col-md-4"><label for="bulan" class="form-label">Bulan (Opsional)</label><select name="bulan" id="bulan" class="form-select"><option value="">-- Pilih Bulan --</option><?php for($i=1; $i<=12; $i++): ?><option value="<?= $i; ?>" <?= (isset($_GET['bulan']) && $_GET['bulan'] == $i) ? 'selected' : ''; ?>><?= date('F', mktime(0,0,0,$i,1)); ?></option><?php endfor; ?></select></div><div class="col-md-4"><label for="tahun" class="form-label">Tahun (Opsional)</label><select name="tahun" id="tahun" class="form-select"><option value="">-- Pilih Tahun --</option><?php foreach($tahun_list as $t): ?><option value="<?= $t['tahun']; ?>" <?= (isset($_GET['tahun']) && $_GET['tahun'] == $t['tahun']) ? 'selected' : ''; ?>><?= $t['tahun']; ?></option><?php endforeach; ?></select></div><div class="col-md-4"><button type="submit" name="filter" class="btn btn-info"><i class="fas fa-search me-1"></i> Terapkan</button><a href="index.php" class="btn btn-secondary">Reset</a></div></div></form>
            </div>
        </div>

        <!-- Tabel Data -->
        <div class="card">
            <div class="card-header bg-light">
                <i class="fas fa-list-alt me-2"></i>Daftar Kegiatan
                <div class="float-end">
                    <!-- Link ekspor TIDAK berubah, karena kita ingin ekspor semua data yang terfilter -->
                    <a href="export_word.php<?= str_replace('&filter=', '', $filter_query_string); ?>" class="btn btn-primary btn-sm"><i class="fas fa-file-word me-1"></i> Ekspor ke Word</a>
                    <a href="export_pdf.php<?= str_replace('&filter=', '', $filter_query_string); ?>" class="btn btn-danger btn-sm"><i class="fas fa-file-pdf me-1"></i> Ekspor ke PDF</a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-primary text-center"><tr><th>No.</th><th>Nama Kegiatan</th><th>Tanggal</th><th>Foto</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php if(mysqli_num_rows($kegiatan) > 0): 
                                // Nomor urut dimulai dari offset + 1
                                $no = $offset + 1; 
                                foreach ($kegiatan as $row): ?>
                                <tr>
                                    <td class="text-center"><?= $no++; ?></td><td><?= htmlspecialchars($row["nama_kegiatan"]); ?></td><td class="text-center"><?= date('d M Y', strtotime($row["tanggal"])); ?></td><td class="text-center"><img src="foto/<?= $row["foto"]; ?>" alt="Foto Kegiatan"></td>
                                    <td class="text-center"><a href="edit.php?id=<?= $row["id"]; ?>" class="btn btn-warning btn-sm btn-action" title="Edit"><i class="fas fa-edit"></i></a><a href="hapus.php?id=<?= $row["id"]; ?>" class="btn btn-danger btn-sm btn-action" title="Hapus" onclick="return confirm('Yakin ingin menghapus data ini?');"><i class="fas fa-trash"></i></a></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center">Data tidak ditemukan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- === NAVIGASI PAGINASI BARU === -->
                <?php if($total_halaman > 1): ?>
                <nav aria-label="Navigasi Halaman">
                    <ul class="pagination justify-content-center">
                        <!-- Tombol Previous -->
                        <li class="page-item <?= ($halaman <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?halaman=<?= $halaman - 1; ?><?= $filter_query_string; ?>">Previous</a>
                        </li>

                        <!-- Link Nomor Halaman -->
                        <?php for($i = 1; $i <= $total_halaman; $i++): ?>
                        <li class="page-item <?= ($i == $halaman) ? 'active' : ''; ?>">
                            <a class="page-link" href="?halaman=<?= $i; ?><?= $filter_query_string; ?>"><?= $i; ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <!-- Tombol Next -->
                        <li class="page-item <?= ($halaman >= $total_halaman) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?halaman=<?= $halaman + 1; ?><?= $filter_query_string; ?>">Next</a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
                <!-- ============================ -->

            </div>
        </div>
    </div>
</body>
</html>