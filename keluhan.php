<?php
require_once 'db.php';
require_once 'includes/layout.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["keluhan_id"], $_POST["status"])) {
    $id = $_POST["keluhan_id"];
    $status_baru = $_POST["status"];
    $daftar_status = ["Diajukan", "Diproses", "Selesai"];

    if (in_array($status_baru, $daftar_status)) {
        $update = $conn->prepare("UPDATE Keluhan SET Status = ? WHERE KeluhanID = ?");
        $update->execute([$status_baru, $id]);
    }

    header("Location: keluhan.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["tambah_keluhan"])) {
    $penghuni_id = $_POST["penghuni_id"];
    $isi_keluhan = trim($_POST["isi_keluhan"]);

    if ($penghuni_id != "" && $isi_keluhan != "") {
        $insert = $conn->prepare("
            INSERT INTO Keluhan (Tanggal, Isi_keluhan, Status, PenghuniID)
            VALUES (CURRENT_DATE, ?, 'Diajukan', ?)
        ");
        $insert->execute([$isi_keluhan, $penghuni_id]);

        header("Location: keluhan.php");
        exit;
    }
}

$data_penghuni = $conn->query("SELECT PenghuniID, Nama FROM Penghuni ORDER BY Nama")->fetchAll(PDO::FETCH_ASSOC);

$data_keluhan = $conn->query("
    SELECT K.KeluhanID, P.Nama, K.Tanggal, K.Isi_keluhan, K.Status
    FROM Keluhan K
    JOIN Penghuni P ON K.PenghuniID = P.PenghuniID
    ORDER BY K.Tanggal DESC, K.KeluhanID DESC
")->fetchAll(PDO::FETCH_ASSOC);

render_head('Data Keluhan', 'keluhan');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Data Keluhan Penghuni</h2>
        <p class="page-subtitle">Catat keluhan baru dan perbarui progres penanganannya.</p>
    </div>
</div>

<div class="split-grid">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Catat Keluhan Baru</h3>
        </div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label" for="penghuni_id">Penghuni</label>
                <select id="penghuni_id" name="penghuni_id" class="form-control" required>
                    <option value="">— Pilih Penghuni —</option>
                    <?php foreach ($data_penghuni as $p): ?>
                        <option value="<?= e($p['penghuniid']) ?>"><?= e($p['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="isi_keluhan">Isi Keluhan</label>
                <textarea id="isi_keluhan" name="isi_keluhan" class="form-control" placeholder="Tuliskan detail keluhan penghuni..." required></textarea>
            </div>

            <button type="submit" name="tambah_keluhan" class="btn btn-primary" style="width: 100%;">
                Kirim Keluhan
            </button>
        </form>
    </div>

    <div class="table-card">
        <div class="toolbar">
            <div class="search-box">
                <?= svg_icon('search') ?>
                <input type="text"
                       class="search-input"
                       data-table-search="tabelKeluhan"
                       placeholder="Cari nama penghuni, isi keluhan, status..."
                       aria-label="Cari keluhan">
            </div>
            <span class="badge badge-neutral num"><?= count($data_keluhan) ?> keluhan</span>
        </div>

        <div class="table-wrap">
            <table id="tabelKeluhan">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Penghuni</th>
                        <th>Isi Keluhan</th>
                        <th>Status</th>
                        <th>Ubah Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($data_keluhan) > 0): ?>
                        <?php foreach ($data_keluhan as $row): ?>
                            <?php
                            $st = $row['status'];
                            $badge = $st === 'Selesai' ? 'badge-success' : ($st === 'Diproses' ? 'badge-info' : 'badge-warning');
                            ?>
                            <tr>
                                <td class="num" style="white-space: nowrap;"><?= e($row['tanggal']) ?></td>
                                <td><strong><?= e($row['nama']) ?></strong></td>
                                <td><?= e($row['isi_keluhan']) ?></td>
                                <td><span class="badge <?= $badge ?>"><?= e($st) ?></span></td>
                                <td>
                                    <form method="POST" style="margin: 0;">
                                        <input type="hidden" name="keluhan_id" value="<?= e($row['keluhanid']) ?>">
                                        <select name="status"
                                                class="form-control"
                                                style="padding: 6px 10px; font-size: 12.5px; min-width: 120px;"
                                                onchange="this.form.submit()"
                                                aria-label="Ubah status keluhan">
                                            <option value="Diajukan" <?= $st === 'Diajukan' ? 'selected' : '' ?>>Diajukan</option>
                                            <option value="Diproses" <?= $st === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                                            <option value="Selesai" <?= $st === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr data-empty-row>
                            <td colspan="5">
                                <div class="empty-state">
                                    <p class="empty-state-title">Belum ada keluhan</p>
                                    <span>Semua berjalan lancar tanpa laporan keluhan.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php render_foot(); ?>
