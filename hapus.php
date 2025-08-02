<?php
require 'config.php';

$id = $_GET["id"];

// Ambil nama file foto sebelum dihapus dari DB
$result = mysqli_query($koneksi, "SELECT foto FROM kegiatan WHERE id = $id");
if ($row = mysqli_fetch_assoc($result)) {
    $fotoFile = $row['foto'];
    
    // Hapus file foto dari folder 'foto/'
    if (file_exists('foto/' . $fotoFile)) {
        unlink('foto/' . $fotoFile);
    }
}

// Hapus data dari database
$query = "DELETE FROM kegiatan WHERE id = $id";
mysqli_query($koneksi, $query);

if (mysqli_affected_rows($koneksi) > 0) {
    echo "<script>alert('Data berhasil dihapus!'); document.location.href = 'index.php';</script>";
} else {
    echo "<script>alert('Data gagal dihapus!'); document.location.href = 'index.php';</script>";
}
?>