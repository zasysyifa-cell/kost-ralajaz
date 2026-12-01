<?php
require_once 'db.php';
require_once 'includes/layout.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    die("ID penghuni tidak ditemukan.");
}

$query = $conn->prepare("
    SELECT PenghuniID, Nama, No_HP, KTP
    FROM Penghuni
    WHERE PenghuniID = ?
");
$query->execute([$id]);
$penghuni = $query->fetch(PDO::FETCH_ASSOC);

if (!$penghuni) {
    die("Data penghuni tidak ditemukan.");
}

$pesan = '';
if (isset($_POST['update'])) {
    $nama = trim($_POST['nama']);
    $no_hp = trim($_POST['no_hp']);
    $ktp = trim($_POST['ktp']);

    try {
        $update = $conn->prepare("
            UPDATE Penghuni
            SET Nama = ?, No_HP = ?, KTP = ?
            WHERE PenghuniID = ?
        ");
        $update->execute([$nama, $no_hp, $ktp, $id]);

        header("Location: penghuni.php");
        exit;
    } catch (PDOException $e) {
        $pesan = "Gagal memperbarui data penghuni. Pastikan nomor KTP belum digunakan penghuni lain.";
    }
}

render_head('Edit Data Penghuni', 'penghuni');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Edit Data Penghuni</h2>
        <p class="page-subtitle">Perbarui informasi kontak atau identitas penghuni.</p>
    </div>
    <div class="page-actions">
        <a href="penghuni.php" class="btn btn-outline">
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
            <label class="form-label" for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" class="form-control" value="<?= e($penghuni['nama']) ?>" required>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="no_hp">Nomor HP</label>
                <input type="text" id="no_hp" name="no_hp" class="form-control" value="<?= e($penghuni['no_hp']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="ktp">Nomor KTP (NIK)</label>
                <input type="text" id="ktp" name="ktp" class="form-control" value="<?= e($penghuni['ktp']) ?>" required>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
            <a href="penghuni.php" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>

<?php render_foot(); ?>
