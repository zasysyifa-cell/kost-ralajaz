<?php
require_once 'db.php';
require_once 'includes/layout.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    die("ID penghuni tidak ditemukan.");
}

try {
    $cek = $conn->prepare("SELECT COUNT(*) FROM Sewa WHERE PenghuniID = ?");
    $cek->execute([$id]);

    if ($cek->fetchColumn() > 0) {
        render_head('Penghapusan Ditolak', 'penghuni');
        ?>
        <div class="card" style="max-width: 520px; margin: 24px auto;">
            <div class="alert alert-danger" style="margin-bottom: 16px;">
                <strong>Penghapusan Ditolak:</strong> Penghuni masih memiliki riwayat penyewaan di sistem.
            </div>
            <p style="margin: 0 0 20px; color: var(--muted);">
                Demi menjaga integritas data transaksi, penghuni yang sudah pernah menyewa kamar tidak dapat dihapus langsung.
            </p>
            <a href="penghuni.php" class="btn btn-primary">Kembali ke Data Penghuni</a>
        </div>
        <?php
        render_foot();
        exit;
    }

    $hapus = $conn->prepare("DELETE FROM Penghuni WHERE PenghuniID = ?");
    $hapus->execute([$id]);

    header("Location: penghuni.php");
    exit;
} catch (PDOException $e) {
    die("Gagal menghapus penghuni: " . $e->getMessage());
}
