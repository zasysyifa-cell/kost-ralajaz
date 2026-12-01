<?php
require_once 'db.php';
require_once 'includes/layout.php';

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nomor = trim($_POST['nomor_kamar']);
    $tipe = $_POST['tipe_kamar'];
    $harga = ($tipe == 'AC') ? 1100000 : 900000;

    try {
        $conn->beginTransaction();

        $query = $conn->prepare("
            INSERT INTO Kamar (Nomor_kamar, Harga_sewa, Status)
            VALUES (?, ?, 'Tersedia')
            RETURNING KamarID
        ");
        $query->execute([$nomor, $harga]);
        $kamar_id = $query->fetchColumn();

        if ($tipe == 'AC') {
            $detail = $conn->prepare("
                INSERT INTO Kamar_AC (KamarID, Daya_AC, Jenis_AC)
                VALUES (?, 350, 'Split Wall AC 1/2 PK')
            ");
        } else {
            $detail = $conn->prepare("
                INSERT INTO Kamar_Non_AC (KamarID)
                VALUES (?)
            ");
        }
        $detail->execute([$kamar_id]);

        $conn->commit();
        header("Location: kamar.php");
        exit;
    } catch (PDOException $e) {
        $conn->rollBack();
        $pesan = "Gagal menambahkan kamar: " . $e->getMessage();
    }
}

render_head('Tambah Kamar', 'kamar');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Tambah Data Kamar</h2>
        <p class="page-subtitle">Daftarkan unit kamar baru beserta tipe fasilitasnya.</p>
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
            <input type="text" id="nomor_kamar" name="nomor_kamar" class="form-control" placeholder="Contoh: A06" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="tipe_kamar">Tipe Kamar</label>
            <select id="tipe_kamar" name="tipe_kamar" class="form-control" required>
                <option value="AC">AC — Rp 1.100.000 / bulan</option>
                <option value="Non-AC">Non-AC — Rp 900.000 / bulan</option>
            </select>
            <span class="form-hint">Harga sewa otomatis mengikuti tipe kamar yang dipilih.</span>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan Kamar</button>
            <a href="kamar.php" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>

<?php render_foot(); ?>
