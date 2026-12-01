<?php
require_once 'db.php';
require_once 'includes/layout.php';

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = trim($_POST['nama']);
    $no_hp = trim($_POST['no_hp']);
    $ktp = trim($_POST['ktp']);

    try {
        $query = $conn->prepare("
            INSERT INTO Penghuni (Nama, No_HP, KTP)
            VALUES (?, ?, ?)
        ");
        $query->execute([$nama, $no_hp, $ktp]);

        header("Location: penghuni.php");
        exit;
    } catch (PDOException $e) {
        $pesan = "Gagal menambahkan penghuni. Pastikan nomor KTP belum terdaftar.";
    }
}

render_head('Tambah Penghuni', 'penghuni');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Tambah Data Penghuni</h2>
        <p class="page-subtitle">Daftarkan data diri penghuni baru kost.</p>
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
            <input type="text" id="nama" name="nama" class="form-control" placeholder="Masukkan nama lengkap" required>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="no_hp">Nomor HP</label>
                <input type="text" id="no_hp" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="ktp">Nomor KTP (NIK)</label>
                <input type="text" id="ktp" name="ktp" class="form-control" placeholder="16 digit NIK" required>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan Penghuni</button>
            <a href="penghuni.php" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>

<?php render_foot(); ?>
