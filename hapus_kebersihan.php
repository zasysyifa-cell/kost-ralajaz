
<?php
require_once 'db.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    die("ID kegiatan kebersihan tidak ditemukan.");
}

// Mengambil status kegiatan berdasarkan ID
$query = $conn->prepare("
    SELECT Status
    FROM Kebersihan
    WHERE KebersihanID = ?
");

$query->execute([$id]);
$kebersihan = $query->fetch(PDO::FETCH_ASSOC);

if (!$kebersihan) {
    die("Data kegiatan kebersihan tidak ditemukan.");
}

// Memastikan kegiatan sudah selesai
if ($kebersihan['status'] != 'Selesai') {
    die("Kegiatan belum selesai dan tidak dapat dihapus.");
}

// Menghapus kegiatan yang sudah selesai
$hapus = $conn->prepare("
    DELETE FROM Kebersihan
    WHERE KebersihanID = ?
    AND Status = 'Selesai'
");

$hapus->execute([$id]);

header("Location: kebersihan.php");
exit;
?>
