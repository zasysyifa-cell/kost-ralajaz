<?php
require_once 'db.php';
require_once 'includes/layout.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    die("ID kegiatan kebersihan tidak ditemukan.");
}

$query = $conn->prepare("
    SELECT KebersihanID, Tanggal_Kebersihan, Deskripsi
    FROM Kebersihan
    WHERE KebersihanID = ?
");
$query->execute([$id]);
$kebersihan = $query->fetch(PDO::FETCH_ASSOC);

if (!$kebersihan) {
    die("Data kegiatan kebersihan tidak ditemukan.");
}

$pesan = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tanggal = $_POST["tanggal_kebersihan"];
    $deskripsi = trim($_POST["deskripsi"]);

    if ($tanggal == "" || $deskripsi == "") {
        $pesan = "Tanggal dan deskripsi harus diisi.";
    } else {
        $update = $conn->prepare("
            UPDATE Kebersihan
            SET Tanggal_Kebersihan = ?, Deskripsi = ?
            WHERE KebersihanID = ?
        ");
        $update->execute([$tanggal, $deskripsi, $id]);

        header("Location: kebersihan.php");
        exit;
    }
}

render_head('Edit Kegiatan Kebersihan', 'kebersihan');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Edit Kegiatan Kebersihan</h2>
        <p class="page-subtitle">Perbarui tanggal atau deskripsi jadwal kebersihan.</p>
    </div>
    <div class="page-actions">
        <a href="kebersihan.php" class="btn btn-outline">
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
            <label class="form-label" for="tanggal_kebersihan">Tanggal Kebersihan</label>
            <input type="date" id="tanggal_kebersihan" name="tanggal_kebersihan" class="form-control" value="<?= e($kebersihan['tanggal_kebersihan']) ?>" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="deskripsi">Deskripsi Kegiatan</label>
            <textarea id="deskripsi" name="deskripsi" class="form-control" required><?= e($kebersihan['deskripsi']) ?></textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="kebersihan.php" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>

<?php render_foot(); ?>
