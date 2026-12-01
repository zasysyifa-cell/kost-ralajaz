
<?php
require_once 'db.php';

// Memastikan ID penyewaan tersedia
if (!isset($_GET['id'])) {
    header("Location: sewa.php");
    exit;
}

$sewa_id = $_GET['id'];

try {
    $conn->beginTransaction();

    // Mengambil data penyewaan yang masih berlangsung
    $query = $conn->prepare("
        SELECT KamarID
        FROM Sewa
        WHERE SewaID = ?
        AND (
            Tanggal_keluar IS NULL
            OR Tanggal_keluar > CURRENT_DATE
        )
        FOR UPDATE
    ");

    $query->execute([$sewa_id]);
    $data = $query->fetch(PDO::FETCH_ASSOC);

    // Jika penyewaan tidak ditemukan atau sudah selesai
    if (!$data) {
        throw new Exception("Penyewaan tidak ditemukan atau sudah selesai.");
    }

    $kamar_id = $data['kamarid'];

    // Mengakhiri penyewaan pada hari ini
    $update_sewa = $conn->prepare("
        UPDATE Sewa
        SET Tanggal_keluar = CURRENT_DATE
        WHERE SewaID = ?
    ");

    $update_sewa->execute([$sewa_id]);

    // Mengubah status kamar menjadi Tersedia
    // jika tidak ada penyewaan lain yang masih berlangsung
    $update_kamar = $conn->prepare("
        UPDATE Kamar
        SET Status = 'Tersedia'
        WHERE KamarID = ?
        AND NOT EXISTS (
            SELECT 1
            FROM Sewa
            WHERE KamarID = ?
            AND SewaID <> ?
            AND (
                Tanggal_keluar IS NULL
                OR Tanggal_keluar > CURRENT_DATE
            )
        )
    ");

    $update_kamar->execute([
        $kamar_id,
        $kamar_id,
        $sewa_id
    ]);

    $conn->commit();

    // Kembali ke halaman data penyewaan
    header("Location: sewa.php");
    exit;

} catch (Exception $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    die("Terjadi kesalahan: " . htmlspecialchars($e->getMessage()));
}
?>
