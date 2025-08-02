<?php
require 'config.php';
require_once 'vendor/autoload.php';

// --- LOGIKA FILTER BARU ---
$conditions = [];
$periode_parts = [];

if (!empty($_GET['bulan'])) {
    $bulan = $_GET['bulan'];
    $conditions[] = "MONTH(tanggal) = '$bulan'";
    $periode_parts[] = date('F', mktime(0,0,0,$bulan,1));
}
if (!empty($_GET['tahun'])) {
    $tahun = $_GET['tahun'];
    $conditions[] = "YEAR(tanggal) = '$tahun'";
    $periode_parts[] = $tahun;
}

$filter_condition = "";
if (!empty($conditions)) {
    $filter_condition = "WHERE " . implode(' AND ', $conditions);
}

$laporan_periode = "Semua Periode";
if (!empty($periode_parts)) {
    $laporan_periode = "Periode: " . implode(' ', $periode_parts);
}

// Ambil data kegiatan sesuai dengan filter
$kegiatan = mysqli_query($koneksi, "SELECT * FROM kegiatan $filter_condition ORDER BY tanggal ASC");

// === MEMBUAT DOKUMEN WORD ===
$phpWord = new \PhpOffice\PhpWord\PhpWord();
$section = $phpWord->addSection(['headerHeight' => 500]);

$header = $section->addHeader();
$table = $header->addTable(['width' => 100 * 50, 'unit' => 'pct']);
$table->addRow();

$cell1 = $table->addCell(2000); 
$cell1->addImage(__DIR__ . '/logo.png', ['width' => 60, 'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::START]);

$cell2 = $table->addCell(8000, ['vAlign' => 'center']);
$cell2->addText('Laporan Kegiatan Harian', ['name' => 'Times New Roman', 'size' => 14, 'bold' => true], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::START]);
$cell2->addText($laporan_periode, ['name' => 'Times New Roman', 'size' => 12], ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::START]);

$section->addTextBreak(1);

$tableStyle = [
    'borderColor' => '000000', 'borderSize'  => 6, 'cellMargin'  => 50,
    'alignment'   => \PhpOffice\PhpWord\SimpleType\JcTable::CENTER
];
$phpWord->addTableStyle('MyTable', $tableStyle);
$table = $section->addTable('MyTable');
$headerCellStyle = ['valign' => 'center', 'bgColor' => 'E0E0E0'];
$headerFontStyle = ['bold' => true, 'name' => 'Times New Roman', 'size' => 11];
$table->addRow();
$table->addCell(1000, $headerCellStyle)->addText('No', $headerFontStyle, ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
$table->addCell(4500, $headerCellStyle)->addText('Nama Kegiatan', $headerFontStyle, ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
$table->addCell(2000, $headerCellStyle)->addText('Tanggal', $headerFontStyle, ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
$table->addCell(2500, $headerCellStyle)->addText('Dokumentasi', $headerFontStyle, ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
$cellStyle = ['valign' => 'center'];
$fontStyle = ['name' => 'Times New Roman', 'size' => 11];
if (mysqli_num_rows($kegiatan) > 0) {
    $no = 1;
    foreach ($kegiatan as $row) {
        $table->addRow();
        $table->addCell(1000, $cellStyle)->addText($no++, $fontStyle, ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        $table->addCell(4500, $cellStyle)->addText(htmlspecialchars($row["nama_kegiatan"]), $fontStyle);
        $table->addCell(2000, $cellStyle)->addText($row["tanggal"], $fontStyle, ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        $imageCell = $table->addCell(2500, $cellStyle);
        $imagePath = 'foto/' . $row["foto"];
        if (file_exists($imagePath)) {
            $imageCell->addImage($imagePath, ['width' => 120, 'height' => 90, 'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        } else {
            $imageCell->addText('No Image', $fontStyle, ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
        }
    }
} else {
    $table->addRow();
    $table->addCell(10000, ['gridSpan' => 4, 'valign' => 'center'])->addText('Data tidak ditemukan untuk periode ini.', $fontStyle, ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
}
$filename = "Laporan_Kegiatan_Harian.docx";
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
$objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
$objWriter->save('php://output');
exit;