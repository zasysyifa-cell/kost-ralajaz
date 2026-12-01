<?php
require_once 'db.php';
require_once 'includes/layout.php';

$daftar_petugas = $conn->query("
    SELECT PetugasID, Nama_Petugas
    FROM Petugas
    WHERE Status_Petugas = 'Aktif'
    ORDER BY PetugasID
")->fetchAll(PDO::FETCH_ASSOC);

if (count($daftar_petugas) == 0) {
    die("Belum ada petugas kebersihan yang aktif.");
}

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tanggal = $_POST["tanggal_kebersihan"];
    $deskripsi = trim($_POST["deskripsi"]);
    $status = $_POST["status"];
    $petugas_id = $_POST["petugas_id"];

    $daftar_status = ["Dijadwalkan", "Selesai"];

    if (!in_array($status, $daftar_status)) {
        $pesan = "Status kegiatan tidak valid.";
    } elseif ($deskripsi == "") {
        $pesan = "Deskripsi kegiatan harus diisi.";
    } else {
        $insert = $conn->prepare("
            INSERT INTO Kebersihan (Tanggal_Kebersihan, Deskripsi, Status, PetugasID)
            VALUES (?, ?, ?, ?)
        ");
        $insert->execute([$tanggal, $deskripsi, $status, $petugas_id]);

        header("Location: kebersihan.php");
        exit;
    }
}

render_head('Tambah Kegiatan Kebersihan', 'kebersihan');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Tambah Kegiatan Kebersihan</h2>
        <p class="page-subtitle">Jadwalkan tugas kebersihan baru dan tugaskan petugas aktif.</p>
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
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="tanggal_kebersihan">Tanggal Kebersihan</label>
                <input type="date" id="tanggal_kebersihan" name="tanggal_kebersihan" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="petugas_id">Petugas</label>
                <select id="petugas_id" name="petugas_id" class="form-control" required>
                    <?php foreach ($daftar_petugas as $pt): ?>
                        <option value="<?= e($pt['petugasid']) ?>"><?= e($pt['nama_petugas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="deskripsi">Deskripsi Kegiatan</label>
            <textarea id="deskripsi" name="deskripsi" class="form-control" placeholder="Contoh: Pembersihan koridor lantai 1 dan area parkir" required></textarea>
        </div>

        <div class="form-group">
            <label class="form-label" for="status">Status Awal</label>
            <select id="status" name="status" class="form-control" required>
                <option value="Dijadwalkan">Dijadwalkan</option>
                <option value="Selesai">Selesai</option>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan Kegiatan</button>
            <a href="kebersihan.php" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>

<?php render_foot(); ?>
