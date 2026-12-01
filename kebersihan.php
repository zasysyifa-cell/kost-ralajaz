<?php
require_once 'db.php';
require_once 'includes/layout.php';

$pesan_error = '';

if (isset($_POST["ubah_status_petugas"])) {
    $petugas_id = $_POST["petugas_id"];
    $status_baru = $_POST["status_baru"];
    $daftar_status = ["Aktif", "Tidak Aktif"];

    if (in_array($status_baru, $daftar_status)) {
        if ($status_baru == "Tidak Aktif") {
            $jumlah_aktif = $conn->query("SELECT COUNT(*) FROM Petugas WHERE Status_Petugas = 'Aktif'")->fetchColumn();
            if ($jumlah_aktif <= 1) {
                $pesan_error = "Minimal harus ada satu petugas aktif.";
            }
        }

        if ($pesan_error === '') {
            $update = $conn->prepare("UPDATE Petugas SET Status_Petugas = ? WHERE PetugasID = ?");
            $update->execute([$status_baru, $petugas_id]);
            header("Location: kebersihan.php");
            exit;
        }
    }
}

if (isset($_POST["kebersihan_id"], $_POST["status"])) {
    $id = $_POST["kebersihan_id"];
    $status_baru = $_POST["status"];
    $daftar_status = ["Dijadwalkan", "Selesai"];

    if (in_array($status_baru, $daftar_status)) {
        $update = $conn->prepare("UPDATE Kebersihan SET Status = ? WHERE KebersihanID = ?");
        $update->execute([$status_baru, $id]);
        header("Location: kebersihan.php");
        exit;
    }
}

$data_kebersihan = $conn->query("
    SELECT K.KebersihanID, K.Tanggal_Kebersihan, K.Deskripsi, K.Status, P.Nama_Petugas
    FROM Kebersihan K
    JOIN Petugas P ON K.PetugasID = P.PetugasID
    ORDER BY K.Tanggal_Kebersihan DESC, K.KebersihanID DESC
")->fetchAll(PDO::FETCH_ASSOC);

$daftar_petugas = $conn->query("
    SELECT PetugasID, Nama_Petugas, Status_Petugas
    FROM Petugas
    WHERE Status_Petugas = 'Aktif'
    ORDER BY PetugasID
")->fetchAll(PDO::FETCH_ASSOC);

render_head('Data Kebersihan', 'kebersihan');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Data Kebersihan</h2>
        <p class="page-subtitle">Jadwal kegiatan kebersihan kost dan daftar petugas yang bertugas.</p>
    </div>
    <div class="page-actions">
        <a href="tambah_petugas.php" class="btn btn-outline">Tambah Petugas</a>
        <a href="tambah_kebersihan.php" class="btn btn-primary">
            <?= svg_icon('plus') ?>
            <span>Tambah Kegiatan</span>
        </a>
    </div>
</div>

<?php if ($pesan_error): ?>
    <div class="alert alert-danger"><?= e($pesan_error) ?></div>
<?php endif; ?>

<div class="split-grid" style="grid-template-columns: 320px minmax(0, 1fr);">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Petugas Aktif</h3>
            <span class="badge badge-success num"><?= count($daftar_petugas) ?> aktif</span>
        </div>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <?php foreach ($daftar_petugas as $pt): ?>
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
                    <div>
                        <strong style="font-size: 13.5px; color: var(--ink);"><?= e($pt['nama_petugas']) ?></strong>
                        <div style="font-size: 12px; color: var(--faint);"><?= e($pt['status_petugas']) ?></div>
                    </div>
                    <form method="POST" style="margin: 0;">
                        <input type="hidden" name="petugas_id" value="<?= e($pt['petugasid']) ?>">
                        <input type="hidden" name="status_baru" value="Tidak Aktif">
                        <button type="submit"
                                name="ubah_status_petugas"
                                class="btn btn-outline btn-sm"
                                onclick="return confirm('Nonaktifkan petugas ini?');">Nonaktifkan</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="table-card">
        <div class="toolbar">
            <div class="search-box">
                <?= svg_icon('search') ?>
                <input type="text"
                       class="search-input"
                       data-table-search="tabelKebersihan"
                       placeholder="Cari kegiatan, petugas, atau status..."
                       aria-label="Cari kegiatan kebersihan">
            </div>
            <span class="badge badge-neutral num"><?= count($data_kebersihan) ?> kegiatan</span>
        </div>

        <div class="table-wrap">
            <table id="tabelKebersihan">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Deskripsi Kegiatan</th>
                        <th>Petugas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($data_kebersihan) > 0): ?>
                        <?php foreach ($data_kebersihan as $row): ?>
                            <?php $selesai = $row['status'] === 'Selesai'; ?>
                            <tr>
                                <td class="num" style="white-space: nowrap;"><?= e($row['tanggal_kebersihan']) ?></td>
                                <td><?= e($row['deskripsi']) ?></td>
                                <td><strong><?= e($row['nama_petugas']) ?></strong></td>
                                <td>
                                    <form method="POST" style="margin: 0;">
                                        <input type="hidden" name="kebersihan_id" value="<?= e($row['kebersihanid']) ?>">
                                        <select name="status"
                                                class="form-control"
                                                style="padding: 6px 10px; font-size: 12.5px; min-width: 125px;"
                                                onchange="this.form.submit()"
                                                aria-label="Status kegiatan kebersihan">
                                            <option value="Dijadwalkan" <?= !$selesai ? 'selected' : '' ?>>Dijadwalkan</option>
                                            <option value="Selesai" <?= $selesai ? 'selected' : '' ?>>Selesai</option>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="edit_kebersihan.php?id=<?= e($row['kebersihanid']) ?>" class="btn btn-outline btn-sm">Edit</a>
                                        <a href="hapus_kebersihan.php?id=<?= e($row['kebersihanid']) ?>"
                                           class="btn btn-danger-ghost btn-sm"
                                           onclick="return confirm('Yakin ingin menghapus kegiatan ini?');">Hapus</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr data-empty-row>
                            <td colspan="5">
                                <div class="empty-state">
                                    <p class="empty-state-title">Belum ada jadwal kebersihan</p>
                                    <span>Tambahkan jadwal kegiatan baru melalui tombol Tambah Kegiatan.</span>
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
