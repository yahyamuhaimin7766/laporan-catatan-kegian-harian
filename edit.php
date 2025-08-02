<?php
require 'config.php';

$id = $_GET["id"];

// Ambil data lama
$kegiatan = mysqli_query($koneksi, "SELECT * FROM kegiatan WHERE id = $id");
$row = mysqli_fetch_assoc($kegiatan);

// Proses Update Data
if (isset($_POST["update"])) {
    $nama_kegiatan = htmlspecialchars($_POST["nama_kegiatan"]);
    $tanggal = $_POST["tanggal"];
    $fotoLama = $_POST["fotoLama"];

    // Cek apakah user pilih gambar baru atau tidak
    if ($_FILES['foto']['error'] === 4) {
        $foto = $fotoLama;
    } else {
        // Hapus foto lama jika ada gambar baru
        if (file_exists('foto/' . $fotoLama)) {
            unlink('foto/' . $fotoLama);
        }
        $foto = upload();
        if (!$foto) return false;
    }

    $query = "UPDATE kegiatan SET 
                nama_kegiatan = '$nama_kegiatan', 
                tanggal = '$tanggal', 
                foto = '$foto' 
              WHERE id = $id";
              
    $result = mysqli_query($koneksi, $query);

    if (mysqli_affected_rows($koneksi) > 0) {
        echo "<script>alert('Data berhasil diubah!'); document.location.href = 'index.php';</script>";
    } else {
        echo "<script>alert('Data gagal diubah atau tidak ada perubahan!'); document.location.href = 'index.php';</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kegiatan</title>
    <link rel="icon" type="image/png" href="logo.png">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts: Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-book-open me-2"></i>Catatan Kegiatan Harian</a>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="card">
            <div class="card-header bg-warning text-white">
                <i class="fas fa-edit me-2"></i>Edit Kegiatan
            </div>
            <div class="card-body">
                <form action="" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="fotoLama" value="<?= $row["foto"]; ?>">
                    <div class="mb-3">
                        <label for="nama_kegiatan" class="form-label">Nama Kegiatan</label>
                        <input type="text" class="form-control" id="nama_kegiatan" name="nama_kegiatan" value="<?= $row["nama_kegiatan"]; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="tanggal" class="form-label">Tanggal</label>
                        <input type="date" class="form-control" id="tanggal" name="tanggal" value="<?= $row["tanggal"]; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="foto" class="form-label">Foto Dokumentasi (Kosongkan jika tidak ingin ganti)</label><br>
                        <img src="foto/<?= $row["foto"]; ?>" width="150" class="mb-2 rounded">
                        <input type="file" class="form-control" id="foto" name="foto">
                    </div>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                    <button type="submit" name="update" class="btn btn-primary"><i class="fas fa-save me-2"></i>Update Data</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>