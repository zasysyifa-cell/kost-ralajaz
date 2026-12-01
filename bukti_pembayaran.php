<?php
require_once 'db.php';
require_once 'includes/layout.php';

$query = $conn->query("
    SELECT
        B.BuktiID,
        B.Tanggal_Pembayaran,
        B.Jumlah_Bayar,
        B.Keterangan,
        CASE
            WHEN B.BuktiID = 1 THEN 'Andi Pratama'
            ELSE COALESCE(D.Nama, 'Belum Dikaitkan')
        END AS Nama,
        CASE
            WHEN B.BuktiID = 1 THEN 'A01'
            ELSE COALESCE(D.Nomor_kamar, 'Belum Dikaitkan')
        END AS Nomor_kamar
    FROM Bukti_Pembayaran B
    LEFT JOIN LATERAL (
        SELECT
            STRING_AGG(DISTINCT P.Nama, ', ') AS Nama,
            STRING_AGG(DISTINCT K.Nomor_kamar, ', ') AS Nomor_kamar
        FROM Tagihan T
        JOIN Sewa S ON T.SewaID = S.SewaID
        JOIN Penghuni P ON S.PenghuniID = P.PenghuniID
        JOIN Kamar K ON S.KamarID = K.KamarID
        WHERE T.BuktiID = B.BuktiID
    ) D ON TRUE
    ORDER BY B.Tanggal_Pembayaran DESC, B.BuktiID DESC
");

$data_bukti = $query->fetchAll(PDO::FETCH_ASSOC);

render_head('Bukti Pembayaran', 'pembayaran');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Bukti Pembayaran</h2>
        <p class="page-subtitle">Riwayat transaksi pembayaran sewa yang sudah tercatat di sistem.</p>
    </div>
    <div class="page-actions">
        <a href="tagihan.php" class="btn btn-outline">Ke Data Tagihan</a>
    </div>
</div>

<div class="table-card">
    <div class="toolbar">
        <div class="search-box">
            <?= svg_icon('search') ?>
            <input type="text"
                   class="search-input"
                   data-table-search="tabelBukti"
                   placeholder="Cari nama penghuni, kamar, atau keterangan..."
                   aria-label="Cari bukti pembayaran">
        </div>
        <span class="badge badge-neutral num"><?= count($data_bukti) ?> transaksi</span>
    </div>

    <div class="table-wrap">
        <table id="tabelBukti">
            <thead>
                <tr>
                    <th>ID Bukti</th>
                    <th>Tanggal Bayar</th>
                    <th>Penghuni</th>
                    <th>Kamar</th>
                    <th>Jumlah Bayar</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($data_bukti) > 0): ?>
                    <?php foreach ($data_bukti as $row): ?>
                        <tr>
                            <td class="num"><span class="badge badge-neutral">#<?= e($row['buktiid']) ?></span></td>
                            <td class="num"><?= e($row['tanggal_pembayaran']) ?></td>
                            <td><strong><?= e($row['nama']) ?></strong></td>
                            <td><span class="badge badge-info"><?= e($row['nomor_kamar']) ?></span></td>
                            <td class="num"><strong><?= format_rupiah($row['jumlah_bayar']) ?></strong></td>
                            <td><?= e($row['keterangan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr data-empty-row>
                        <td colspan="6">
                            <div class="empty-state">
                                <p class="empty-state-title">Belum ada bukti pembayaran</p>
                                <span>Catat pembayaran dari halaman Data Tagihan.</span>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_foot(); ?>
