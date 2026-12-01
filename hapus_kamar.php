<?php
require_once 'db.php';
require_once 'includes/layout.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    die("ID kamar tidak ditemukan.");
}

function render_hapus_ditolak(string $judul_pesan, string $keterangan): void
{
    render_head('Penghapusan Ditolak', 'kamar');
    ?>
    <div class="card" style="max-width: 520px; margin: 24px auto;">
        <div class="alert alert-danger" style="margin-bottom: 16px;">
            <strong>Penghapusan Ditolak:</strong> <?= e($judul_pesan) ?>
        </div>
        <p style="margin: 0 0 20px; color: var(--muted);">
            <?= e($keterangan) ?>
        </p>
        <a href="kamar.php" class="btn btn-primary">Kembali ke Data Kamar</a>
    </div>
    <?php
    render_foot();
    exit;
}

try {
    $query = $conn->prepare("SELECT KamarID, Nomor_kamar, Status FROM Kamar WHERE KamarID = ?");
    $query->execute([$id]);
    $kamar = $query->fetch(PDO::FETCH_ASSOC);

    if (!$kamar) {
        die("Data kamar tidak ditemukan.");
    }

    $cek = $conn->prepare("SELECT COUNT(*) FROM Sewa WHERE KamarID = ?");
    $cek->execute([$id]);

    if ($cek->fetchColumn() > 0) {
        render_hapus_ditolak(
            'Kamar masih memiliki riwayat penyewaan di sistem.',
            'Demi menjaga integritas data transaksi, kamar yang sudah pernah disewa tidak dapat dihapus langsung.'
        );
    }

    if ($kamar['status'] === 'Terisi') {
        render_hapus_ditolak(
            'Kamar sedang berstatus Terisi.',
            'Pastikan kamar tidak sedang terisi sebelum menghapus data kamar.'
        );
    }

    $conn->beginTransaction();
    $conn->prepare("DELETE FROM Kamar_AC WHERE KamarID = ?")->execute([$id]);
    $conn->prepare("DELETE FROM Kamar_Non_AC WHERE KamarID = ?")->execute([$id]);
    $conn->prepare("DELETE FROM Kamar WHERE KamarID = ?")->execute([$id]);
    $conn->commit();

    header("Location: kamar.php");
    exit;
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    die("Gagal menghapus kamar: " . e($e->getMessage()));
}
