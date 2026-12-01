<?php
require_once 'db.php';
require_once 'includes/layout.php';

$id = $_GET['id'] ?? null;
if (!$id || !ctype_digit((string)$id)) {
    die("ID tagihan tidak valid.");
}

$query = $conn->prepare("
    SELECT T.TagihanID, T.SewaID, T.Nominal, T.Bulan, T.BuktiID, P.Nama, K.Nomor_kamar
    FROM Tagihan T
    JOIN Sewa S ON T.SewaID = S.SewaID
    JOIN Penghuni P ON S.PenghuniID = P.PenghuniID
    JOIN Kamar K ON S.KamarID = K.KamarID
    WHERE T.TagihanID = ?
");
$query->execute([$id]);
$tagihan = $query->fetch(PDO::FETCH_ASSOC);

if (!$tagihan) {
    die("Data tagihan tidak ditemukan.");
}

if ($tagihan['buktiid'] !== null) {
    die("Tagihan ini sudah memiliki bukti pembayaran.");
}

$sewa_id = $tagihan['sewaid'];
$pesan = "";
$ids_seleksi = [(int)$id];

$query_tagihan = $conn->prepare("
    SELECT TagihanID, Nominal, Bulan
    FROM Tagihan
    WHERE SewaID = ? AND BuktiID IS NULL
    ORDER BY Bulan
");
$query_tagihan->execute([$sewa_id]);
$data_tagihan = $query_tagihan->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tanggal = $_POST["tanggal_pembayaran"] ?? '';
    $keterangan = trim($_POST["keterangan"] ?? '');
    $ids_seleksi = $_POST["tagihan_ids"] ?? [];

    try {
        if (!is_array($ids_seleksi) || count($ids_seleksi) == 0) {
            throw new Exception("Pilih minimal satu tagihan.");
        }

        $tanggal_valid = DateTime::createFromFormat('!Y-m-d', $tanggal);
        if (!$tanggal_valid || $tanggal_valid->format('Y-m-d') !== $tanggal) {
            throw new Exception("Tanggal pembayaran tidak valid.");
        }

        foreach ($ids_seleksi as $tagihan_id) {
            if (!ctype_digit((string)$tagihan_id) || (int)$tagihan_id <= 0) {
                throw new Exception("ID tagihan tidak valid.");
            }
        }

        $ids_seleksi = array_values(array_unique(array_map('intval', $ids_seleksi)));

        $conn->beginTransaction();

        $placeholder = implode(',', array_fill(0, count($ids_seleksi), '?'));
        $cek = $conn->prepare("
            SELECT TagihanID, Nominal FROM Tagihan
            WHERE TagihanID IN ($placeholder) AND SewaID = ? AND BuktiID IS NULL
            FOR UPDATE
        ");
        $cek->execute(array_merge($ids_seleksi, [$sewa_id]));
        $tagihan_dipilih = $cek->fetchAll(PDO::FETCH_ASSOC);

        if (count($tagihan_dipilih) !== count($ids_seleksi)) {
            throw new Exception("Ada tagihan yang sudah dibayar atau tidak valid. Silakan periksa kembali.");
        }

        $total_pembayaran = 0;
        foreach ($tagihan_dipilih as $item) {
            $total_pembayaran += (float)$item['nominal'];
        }

        $insert = $conn->prepare("
            INSERT INTO Bukti_Pembayaran (Tanggal_Pembayaran, Jumlah_Bayar, Keterangan)
            VALUES (?, ?, ?)
            RETURNING BuktiID
        ");
        $insert->execute([$tanggal, $total_pembayaran, $keterangan]);
        $bukti_id = $insert->fetchColumn();

        $update = $conn->prepare("
            UPDATE Tagihan SET BuktiID = ?
            WHERE TagihanID IN ($placeholder) AND SewaID = ? AND BuktiID IS NULL
        ");
        $update->execute(array_merge([$bukti_id], $ids_seleksi, [$sewa_id]));

        if ($update->rowCount() !== count($ids_seleksi)) {
            throw new Exception("Gagal menghubungkan bukti pembayaran dengan seluruh tagihan.");
        }

        $conn->commit();
        header("Location: tagihan.php");
        exit;
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $pesan = $e->getMessage();
    }
}

$total_tampilan = 0;
foreach ($data_tagihan as $item) {
    if (in_array((int)$item['tagihanid'], $ids_seleksi, true)) {
        $total_tampilan += (float)$item['nominal'];
    }
}

render_head('Catat Pembayaran', 'tagihan');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Catat Pembayaran</h2>
        <p class="page-subtitle">Pilih satu atau beberapa bulan tagihan untuk digabungkan dalam satu bukti pembayaran.</p>
    </div>
    <div class="page-actions">
        <a href="tagihan.php" class="btn btn-outline">
            <?= svg_icon('arrow-left') ?>
            <span>Kembali</span>
        </a>
    </div>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-danger"><?= e($pesan) ?></div>
<?php endif; ?>

<div class="form-card" style="max-width: 720px;">
    <div class="info-strip">
        <div class="info-strip-item">
            <span>Penghuni</span>
            <strong><?= e($tagihan['nama']) ?></strong>
        </div>
        <div class="info-strip-item">
            <span>Kamar</span>
            <strong>Kamar <?= e($tagihan['nomor_kamar']) ?></strong>
        </div>
        <div class="info-strip-item">
            <span>Total Dipilih</span>
            <strong id="totalBayarText" class="num"><?= format_rupiah($total_tampilan) ?></strong>
        </div>
    </div>

    <form method="POST">
        <div class="form-group">
            <label class="form-label">Pilih Tagihan yang Dibayar</label>
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <?php foreach ($data_tagihan as $item): ?>
                    <?php $checked = in_array((int)$item['tagihanid'], $ids_seleksi, true); ?>
                    <label style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 14px; border: 1px solid var(--border); border-radius: var(--radius-sm); cursor: pointer;">
                        <span style="display: flex; align-items: center; gap: 10px;">
                            <input type="checkbox"
                                   class="tagihan-checkbox"
                                   name="tagihan_ids[]"
                                   value="<?= e($item['tagihanid']) ?>"
                                   data-nominal="<?= e($item['nominal']) ?>"
                                   <?= $checked ? 'checked' : '' ?>>
                            <span>Bulan <strong class="num"><?= e($item['bulan']) ?></strong></span>
                        </span>
                        <strong class="num"><?= format_rupiah($item['nominal']) ?></strong>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="tanggal_pembayaran">Tanggal Pembayaran</label>
                <input type="date" id="tanggal_pembayaran" name="tanggal_pembayaran" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="keterangan">Keterangan / Metode</label>
                <input type="text" id="keterangan" name="keterangan" class="form-control" placeholder="Contoh: Transfer BCA / Tunai" required>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan Pembayaran</button>
            <a href="tagihan.php" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>

<script>
(function () {
    var checkboxes = document.querySelectorAll('.tagihan-checkbox');
    var totalEl = document.getElementById('totalBayarText');
    if (!totalEl) return;

    function updateTotal() {
        var total = 0;
        checkboxes.forEach(function (cb) {
            if (cb.checked) {
                total += parseFloat(cb.getAttribute('data-nominal') || '0');
            }
        });
        totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
    }

    checkboxes.forEach(function (cb) {
        cb.addEventListener('change', updateTotal);
    });
})();
</script>

<?php render_foot(); ?>
