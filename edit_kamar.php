<?php
require_once 'db.php';
require_once 'includes/layout.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    die("ID kamar tidak ditemukan.");
}

$query = $conn->prepare("
    SELECT
        K.KamarID,
        K.Nomor_kamar,
        K.Harga_sewa,
        K.Status,
        CASE
            WHEN AC.KamarID IS NOT NULL THEN 'AC'
            WHEN NAC.KamarID IS NOT NULL THEN 'Non-AC'
            ELSE ''
        END AS Tipe_Kamar
    FROM Kamar K
    LEFT JOIN Kamar_AC AC ON K.KamarID = AC.KamarID
    LEFT JOIN Kamar_Non_AC NAC ON K.KamarID = NAC.KamarID
    WHERE K.KamarID = ?
");
$query->execute([$id]);
$kamar = $query->fetch(PDO::FETCH_ASSOC);

if (!$kamar) {
    die("Data kamar tidak ditemukan.");
}

$pesan = '';
if (isset($_POST['update'])) {
    $nomor = trim($_POST['nomor_kamar']);
    $tipe = $_POST['tipe_kamar'];
    $status = $_POST['status'];
    $harga = ($tipe == 'AC') ? 1100000 : 900000;

    if (!in_array($status, ['Tersedia', 'Terisi', 'Perbaikan'], true)) {
        $pesan = "Status kamar tidak valid.";
    } else {
    try {
        $conn->beginTransaction();

        $update = $conn->prepare("
            UPDATE Kamar
            SET Nomor_kamar = ?, Harga_sewa = ?, Status = ?
            WHERE KamarID = ?
        ");
        $update->execute([$nomor, $harga, $status, $id]);

        if ($tipe == 'AC') {
            $conn->prepare("DELETE FROM Kamar_Non_AC WHERE KamarID = ?")->execute([$id]);
            $cek = $conn->prepare("SELECT COUNT(*) FROM Kamar_AC WHERE KamarID = ?");
            $cek->execute([$id]);
            if ($cek->fetchColumn() == 0) {
                $conn->prepare("
                    INSERT INTO Kamar_AC (KamarID, Daya_AC, Jenis_AC)
                    VALUES (?, 350, 'Split Wall AC 1/2 PK')
                ")->execute([$id]);
            }
        } else {
            $conn->prepare("DELETE FROM Kamar_AC WHERE KamarID = ?")->execute([$id]);
            $cek = $conn->prepare("SELECT COUNT(*) FROM Kamar_Non_AC WHERE KamarID = ?");
            $cek->execute([$id]);
            if ($cek->fetchColumn() == 0) {
                $conn->prepare("INSERT INTO Kamar_Non_AC (KamarID) VALUES (?)")->execute([$id]);
            }
        }

        $conn->commit();
        header("Location: kamar.php");
        exit;
    } catch (PDOException $e) {
        $conn->rollBack();
        $pesan = "Gagal memperbarui kamar: " . $e->getMessage();
    }
    }
}

render_head('Edit Data Kamar', 'kamar');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Edit Data Kamar</h2>
        <p class="page-subtitle">Perbarui nomor unit, tipe fasilitas, atau status ketersediaan kamar.</p>
    </div>
    <div class="page-actions">
        <a href="kamar.php" class="btn btn-outline">
            <?= svg_icon('arrow-left') ?>
            <span>Kembali</span>
        </a>
    </div>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-danger"><?= e($pesan) ?></div>
<?php endif; ?>

<div class="form-card">
    <form method="POST">
        <div class="form-group">
            <label class="form-label" for="nomor_kamar">Nomor Kamar</label>
            <input type="text" id="nomor_kamar" name="nomor_kamar" class="form-control" value="<?= e($kamar['nomor_kamar']) ?>" required>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="tipe_kamar">Tipe Kamar</label>
                <select id="tipe_kamar" name="tipe_kamar" class="form-control" required>
                    <option value="AC" <?= $kamar['tipe_kamar'] == 'AC' ? 'selected' : '' ?>>AC (Rp 1.100.000)</option>
                    <option value="Non-AC" <?= $kamar['tipe_kamar'] == 'Non-AC' ? 'selected' : '' ?>>Non-AC (Rp 900.000)</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="status">Status Kamar</label>
                <select id="status" name="status" class="form-control" required>
                    <option value="Tersedia" <?= $kamar['status'] == 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>
                    <option value="Terisi" <?= $kamar['status'] == 'Terisi' ? 'selected' : '' ?>>Terisi</option>
                    <option value="Perbaikan" <?= $kamar['status'] == 'Perbaikan' ? 'selected' : '' ?>>Perbaikan</option>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
            <a href="kamar.php" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>

<?php render_foot(); ?>
