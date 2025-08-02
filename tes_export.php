<?php
// Memanggil autoloader dari Composer
require_once 'vendor/autoload.php';

// Coba buat dokumen Word yang paling simpel
try {
    $phpWord = new \PhpOffice\PhpWord\PhpWord();
    $section = $phpWord->addSection();
    $section->addText('Hello World! Jika file ini bisa dibuka, maka PHPWord berfungsi.');

    // Menyiapkan proses download file
    $filename = "tes_berhasil.docx";
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
    $objWriter->save('php://output');
    exit;

} catch (Exception $e) {
    // Jika ada error internal dari PHPWord, tampilkan
    die('Error creating Word document: ' . $e->getMessage());
}