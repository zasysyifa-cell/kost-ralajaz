<?php
require_once 'db.php';
require_once 'includes/layout.php';

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama = trim($_POST["nama_petugas"] ?? '');
    $no_hp = trim($_POST["no_hp"] ?? '');

    $error_hp = validasi_no_hp($no_hp);
    if ($nama === '') {
        $pesan = "Nama petugas harus diisi.";
    } elseif ($error_hp !== null) {
        $pesan = $error_hp;
    } else {
        try {
            $insert = $conn->prepare("
                INSERT INTO Petugas (Nama_Petugas, No_HP, Status_Petugas)
                VALUES (?, ?, 'Aktif')
            ");
            $insert->execute([$nama, $no_hp]);

            header("Location: kebersihan.php");
            exit;
        } catch (PDOException $e) {
            $pesan = "Gagal menambahkan petugas: " . $e->getMessage();
        }
    }
}

render_head('Tambah Petugas', 'petugas');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Tambah Petugas Kebersihan</h2>
        <p class="page-subtitle">Daftarkan petugas kebersihan baru dengan status aktif.</p>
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
            <label class="form-label" for="nama_petugas">Nama Petugas</label>
            <input type="text" id="nama_petugas" name="nama_petugas" class="form-control" placeholder="Masukkan nama petugas" value="<?= e($_POST['nama_petugas'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="no_hp">Nomor HP</label>
            <input id="no_hp" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" <?= render_no_hp_attrs($_POST['no_hp'] ?? '') ?> required>
            <span class="form-hint">10–13 digit angka diawali 08 (contoh: 081234567890).</span>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan Petugas</button>
            <a href="kebersihan.php" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>

<?php render_foot(); ?>
