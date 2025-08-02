<?php
require_once 'config.php';
require_once __DIR__ . '/vendor/fpdf186/fpdf.php';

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

$GLOBALS['laporan_periode'] = "Semua Periode";
if (!empty($periode_parts)) {
    $GLOBALS['laporan_periode'] = "Periode: " . implode(' ', $periode_parts);
}

class PDF extends FPDF
{
    function Header()
    {
        $logoPath = __DIR__ . '/logo.png'; $logoX = 10; $logoY = 9; $logoWidth = 18;
        list($imageWidth, $imageHeight) = getimagesize($logoPath);
        $logoHeight = $logoWidth * ($imageHeight / $imageWidth);
        $textBlockX = 32; $titleLineHeight = 8; $subtitleLineHeight = 7;
        $totalTextBlockHeight = $titleLineHeight + $subtitleLineHeight;
        $logoCenterY = $logoY + ($logoHeight / 2);
        $textBlockStartY = $logoCenterY - ($totalTextBlockHeight / 2);

        $this->Image($logoPath, $logoX, $logoY, $logoWidth);
        $this->SetFont('Arial', 'B', 15);
        $this->SetXY($textBlockX, $textBlockStartY);
        $this->Cell(0, $titleLineHeight, 'Laporan Kegiatan Harian', 0, 1, 'L');
        $this->SetFont('Arial','',11);
        $this->SetX($textBlockX);
        $this->Cell(0, $subtitleLineHeight, $GLOBALS['laporan_periode'], 0, 1, 'L');
        $this->Line(10, $logoY + $logoHeight + 4, 200, $logoY + $logoHeight + 4);
        $this->Ln(10);
        $this->DrawTableHeader();
    }
    
    function DrawTableHeader() {
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(230, 230, 230);
        $this->Cell(15, 10, 'No.', 1, 0, 'C', true);
        $this->Cell(85, 10, 'Nama Kegiatan', 1, 0, 'C', true);
        $this->Cell(35, 10, 'Tanggal', 1, 0, 'C', true);
        $this->Cell(45, 10, 'Foto', 1, 1, 'C', true);
    }
    function Footer() { $this->SetY(-15); $this->SetFont('Arial', 'I', 8); $this->Cell(0, 10, 'Halaman ' . $this->PageNo() . '/{nb}', 0, 0, 'C'); }
    function NbLines($w, $txt) { $cw = &$this->CurrentFont['cw']; if ($w == 0) $w = $this->w - $this->rMargin - $this->x; $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize; $s = str_replace("\r", '', $txt); $nb = strlen($s); if ($nb > 0 and $s[$nb - 1] == "\n") $nb--; $sep = -1; $i = 0; $j = 0; $l = 0; $nl = 1; while ($i < $nb) { $c = $s[$i]; if ($c == "\n") { $i++; $sep = -1; $j = $i; $l = 0; $nl++; continue; } if ($c == ' ') $sep = $i; $l += $cw[$c]; if ($l > $wmax) { if ($sep == -1) { if ($i == $j) $i++; } else $i = $sep + 1; $sep = -1; $j = $i; $l = 0; $nl++; } else $i++; } return $nl; }
    function CheckPageBreak($h) { if($this->GetY() + $h > $this->PageBreakTrigger) $this->AddPage($this->CurOrientation); }
}

$pdf = new PDF('P', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$col_width_no = 15; $col_width_kegiatan = 85; $col_width_tanggal = 35; $col_width_foto = 45;
$pdf->SetFont('Arial', '', 10);
$line_height = 7; $image_cell_height = 35;
$kegiatan = mysqli_query($koneksi, "SELECT * FROM kegiatan $filter_condition ORDER BY tanggal ASC");
$no = 1;
if (mysqli_num_rows($kegiatan) > 0) {
    while ($row = mysqli_fetch_array($kegiatan)) {
        $nb = $pdf->NbLines($col_width_kegiatan, $row['nama_kegiatan']);
        $text_height = $nb * $line_height;
        $row_height = max($text_height, $image_cell_height);
        $pdf->CheckPageBreak($row_height);
        $y_start = $pdf->GetY(); $x_start = $pdf->GetX();
        $pdf->Cell($col_width_no, $row_height, $no++, 1, 0, 'C');
        $pdf->Cell($col_width_kegiatan, $row_height, '', 1, 0); 
        $pdf->Cell($col_width_tanggal, $row_height, date('d M Y', strtotime($row['tanggal'])), 1, 0, 'C');
        $pdf->Cell($col_width_foto, $row_height, '', 1, 1);
        $y_after_border = $pdf->GetY();
        $y_text_kegiatan = $y_start + ($row_height - $text_height) / 2;
        $pdf->SetXY($x_start + $col_width_no, $y_text_kegiatan);
        $pdf->MultiCell($col_width_kegiatan, $line_height, $row['nama_kegiatan'], 0, 'L');
        $imagePath = 'foto/' . $row['foto'];
        if (file_exists($imagePath)) {
            $image_size = 33;
            $x_image = $x_start + $col_width_no + $col_width_kegiatan + $col_width_tanggal + ($col_width_foto - $image_size) / 2;
            $y_image = $y_start + ($row_height - $image_size) / 2;
            $pdf->Image($imagePath, $x_image, $y_image, $image_size, $image_size);
        }
        $pdf->SetY($y_after_border);
    }
} else {
    $pdf->Cell(0, 10, 'Data tidak ditemukan untuk periode ini.', 1, 1, 'C');
}
if (ob_get_contents()) ob_end_clean();
$pdf->Output('D', 'Laporan_Kegiatan_Harian.pdf');