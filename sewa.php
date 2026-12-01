<?php
require_once 'db.php';
require_once 'includes/layout.php';

$query = $conn->query("
    SELECT
        S.SewaID,
        P.Nama,
        K.Nomor_kamar,
        K.Harga_sewa,
        S.Tanggal_masuk,
        S.Tanggal_keluar,
        CASE
            WHEN S.Tanggal_keluar IS NULL
                OR S.Tanggal_keluar > CURRENT_DATE
            THEN 'Aktif'
            ELSE 'Berakhir'
        END AS Status_Sewa
    FROM Sewa S
    JOIN Penghuni P ON S.PenghuniID = P.PenghuniID
    JOIN Kamar K ON S.KamarID = K.KamarID
    ORDER BY
        CASE
            WHEN S.Tanggal_keluar IS NULL
                OR S.Tanggal_keluar > CURRENT_DATE
            THEN 0
            ELSE 1
        END,
        S.SewaID
");

$data_sewa = $query->fetchAll(PDO::FETCH_ASSOC);

render_head('Data Penyewaan', 'sewa');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Data Penyewaan</h2>
        <p class="page-subtitle">Daftar kontrak sewa kamar, tanggal masuk/keluar, dan status masa sewa.</p>
    </div>
    <div class="page-actions">
        <a href="tambah_sewa.php" class="btn btn-primary">
            <?= svg_icon('plus') ?>
            <span>Tambah Penyewaan</span>
        </a>
    </div>
</div>

<div class="table-card">
    <div class="toolbar">
        <div class="search-box">
            <?= svg_icon('search') ?>
            <input type="text"
                   class="search-input"
                   data-table-search="tabelSewa"
                   placeholder="Cari penghuni, kamar, atau status sewa..."
                   aria-label="Cari penyewaan">
        </div>
        <span class="badge badge-neutral num"><?= count($data_sewa) ?> kontrak</span>
    </div>

    <div class="table-wrap">
        <table id="tabelSewa">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Penghuni</th>
                    <th>Kamar</th>
                    <th>Harga Sewa</th>
                    <th>Tanggal Masuk</th>
                    <th>Tanggal Keluar</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($data_sewa) > 0): ?>
                    <?php $no = 1; ?>
                    <?php foreach ($data_sewa as $row): ?>
                        <?php $is_aktif = $row['status_sewa'] === 'Aktif'; ?>
                        <tr>
                            <td class="num"><?= $no++ ?></td>
                            <td><strong><?= e($row['nama']) ?></strong></td>
                            <td><span class="badge badge-info">Kamar <?= e($row['nomor_kamar']) ?></span></td>
                            <td class="num"><?= format_rupiah($row['harga_sewa']) ?></td>
                            <td class="num"><?= e($row['tanggal_masuk']) ?></td>
                            <td class="num"><?= e($row['tanggal_keluar'] ?: '-') ?></td>
                            <td>
                                <span class="badge <?= $is_aktif ? 'badge-success' : 'badge-neutral' ?>">
                                    <?= e($row['status_sewa']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($is_aktif): ?>
                                        <a href="akhiri_sewa.php?id=<?= e($row['sewaid']) ?>"
                                           class="btn btn-danger-ghost btn-sm"
                                           onclick="return confirm('Yakin ingin mengakhiri penyewaan ini?');">Akhiri Sewa</a>
                                    <?php else: ?>
                                        <span class="badge badge-neutral">Selesai</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr data-empty-row>
                        <td colspan="8">
                            <div class="empty-state">
                                <p class="empty-state-title">Belum ada data penyewaan</p>
                                <span>Buat kontrak sewa baru melalui tombol Tambah Penyewaan.</span>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_foot(); ?>
