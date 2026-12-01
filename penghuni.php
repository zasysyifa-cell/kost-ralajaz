<?php
require_once 'db.php';
require_once 'includes/layout.php';

$query = $conn->query("
    SELECT *
    FROM (
        SELECT DISTINCT ON (P.PenghuniID)
            P.PenghuniID,
            P.Nama,
            P.No_HP,
            P.KTP,
            K.Nomor_kamar,
            CASE
                WHEN S.SewaID IS NULL THEN 'Belum Sewa'
                WHEN S.Tanggal_keluar IS NULL OR S.Tanggal_keluar > CURRENT_DATE THEN 'Aktif'
                ELSE 'Berakhir'
            END AS Status_Penghuni
        FROM Penghuni P
        LEFT JOIN Sewa S ON P.PenghuniID = S.PenghuniID
        LEFT JOIN Kamar K ON S.KamarID = K.KamarID
        ORDER BY
            P.PenghuniID,
            CASE
                WHEN S.SewaID IS NOT NULL AND (S.Tanggal_keluar IS NULL OR S.Tanggal_keluar > CURRENT_DATE) THEN 0
                ELSE 1
            END,
            S.Tanggal_masuk DESC NULLS LAST,
            S.SewaID DESC NULLS LAST
    ) sub
    ORDER BY
        CASE Status_Penghuni
            WHEN 'Aktif' THEN 0
            WHEN 'Belum Sewa' THEN 1
            ELSE 2
        END,
        PenghuniID
");

$data_penghuni = $query->fetchAll(PDO::FETCH_ASSOC);

render_head('Data Penghuni', 'penghuni');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Data Penghuni</h2>
        <p class="page-subtitle">Daftar penghuni terdaftar beserta nomor kontak, identitas KTP, dan kamar yang ditempati.</p>
    </div>
    <div class="page-actions">
        <a href="tambah_penghuni.php" class="btn btn-primary">
            <?= svg_icon('plus') ?>
            <span>Tambah Penghuni</span>
        </a>
    </div>
</div>

<div class="table-card">
    <div class="toolbar">
        <div class="search-box">
            <?= svg_icon('search') ?>
            <input type="text"
                   class="search-input"
                   data-table-search="tabelPenghuni"
                   placeholder="Cari nama, nomor HP, KTP, kamar, atau status..."
                   aria-label="Cari penghuni">
        </div>
        <span class="badge badge-neutral num"><?= count($data_penghuni) ?> penghuni</span>
    </div>

    <div class="table-wrap">
        <table id="tabelPenghuni">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Penghuni</th>
                    <th>Nomor HP</th>
                    <th>Nomor KTP</th>
                    <th>Kamar</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($data_penghuni) > 0): ?>
                    <?php $no = 1; ?>
                    <?php foreach ($data_penghuni as $row): ?>
                        <?php $is_aktif = $row['status_penghuni'] === 'Aktif'; ?>
                        <tr>
                            <td class="num"><?= $no++ ?></td>
                            <td><strong><?= e($row['nama']) ?></strong></td>
                            <td class="num"><?= e($row['no_hp']) ?></td>
                            <td class="num"><?= e($row['ktp']) ?></td>
                            <td>
                                <?php if (!empty($row['nomor_kamar'])): ?>
                                    <span class="badge badge-info">Kamar <?= e($row['nomor_kamar']) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-neutral">Belum Sewa</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $is_aktif ? 'badge-success' : 'badge-neutral' ?>">
                                    <?= e($row['status_penghuni']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="edit_penghuni.php?id=<?= e($row['penghuniid']) ?>" class="btn btn-outline btn-sm">Edit</a>
                                    <a href="hapus_penghuni.php?id=<?= e($row['penghuniid']) ?>"
                                       class="btn btn-danger-ghost btn-sm"
                                       onclick="return confirm('Yakin ingin menghapus data penghuni ini?');">Hapus</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr data-empty-row>
                        <td colspan="7">
                            <div class="empty-state">
                                <p class="empty-state-title">Belum ada data penghuni</p>
                                <span>Tambahkan penghuni baru melalui tombol Tambah Penghuni.</span>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_foot(); ?>
