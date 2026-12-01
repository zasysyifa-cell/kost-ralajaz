<?php
require_once 'db.php';
require_once 'includes/layout.php';

$query = $conn->query("
    SELECT
        K.KamarID,
        K.Nomor_kamar,
        K.Harga_sewa,
        K.Status,
        CASE
            WHEN AC.KamarID IS NOT NULL THEN 'AC'
            WHEN NAC.KamarID IS NOT NULL THEN 'Non-AC'
            ELSE 'Belum Ditentukan'
        END AS Tipe_Kamar
    FROM Kamar K
    LEFT JOIN Kamar_AC AC ON K.KamarID = AC.KamarID
    LEFT JOIN Kamar_Non_AC NAC ON K.KamarID = NAC.KamarID
    ORDER BY K.Nomor_kamar
");

$data_kamar = $query->fetchAll(PDO::FETCH_ASSOC);

render_head('Data Kamar', 'kamar');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Data Kamar</h2>
        <p class="page-subtitle">Daftar seluruh unit kamar, tipe fasilitas, harga sewa bulanan, dan status ketersediaan.</p>
    </div>
    <div class="page-actions">
        <a href="tambah_kamar.php" class="btn btn-primary">
            <?= svg_icon('plus') ?>
            <span>Tambah Kamar</span>
        </a>
    </div>
</div>

<div class="table-card">
    <div class="toolbar">
        <div class="search-box">
            <?= svg_icon('search') ?>
            <input type="text"
                   id="cariKamar"
                   class="search-input"
                   placeholder="Cari nomor kamar, AC / Non-AC, status..."
                   aria-label="Cari kamar">
        </div>
        <span class="badge badge-neutral num"><?= count($data_kamar) ?> unit</span>
    </div>

    <div class="table-wrap">
        <table id="tabelKamar">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nomor Kamar</th>
                    <th>Tipe</th>
                    <th>Harga Sewa</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($data_kamar) > 0): ?>
                    <?php $no = 1; ?>
                    <?php foreach ($data_kamar as $row): ?>
                        <?php
                        $status = $row['status'];
                        $status_class = $status === 'Tersedia' ? 'badge-success' : ($status === 'Terisi' ? 'badge-info' : ($status === 'Perbaikan' ? 'badge-warning' : 'badge-neutral'));
                        $tipe_class = $row['tipe_kamar'] === 'AC' ? 'badge-info' : 'badge-neutral';
                        ?>
                        <tr data-row>
                            <td class="num"><?= $no++ ?></td>
                            <td><strong><?= e($row['nomor_kamar']) ?></strong></td>
                            <td><span class="badge <?= $tipe_class ?>"><?= e($row['tipe_kamar']) ?></span></td>
                            <td class="num"><?= format_rupiah($row['harga_sewa']) ?></td>
                            <td><span class="badge <?= $status_class ?>"><?= e($status) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="edit_kamar.php?id=<?= e($row['kamarid']) ?>" class="btn btn-outline btn-sm">Edit</a>
                                    <a href="hapus_kamar.php?id=<?= e($row['kamarid']) ?>"
                                       class="btn btn-danger-ghost btn-sm"
                                       onclick="return confirm('Yakin ingin menghapus data kamar ini?');">Hapus</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr data-empty-row>
                        <td colspan="6">
                            <div class="empty-state">
                                <p class="empty-state-title">Belum ada data kamar</p>
                                <span>Tambahkan unit kamar pertama melalui tombol Tambah Kamar.</span>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr id="tidakDitemukan" data-empty-row style="display: none;">
                    <td colspan="6">
                        <div class="empty-state">
                            <p class="empty-state-title">Kamar tidak ditemukan</p>
                            <span>Coba ubah kata kunci pencarian Anda.</span>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var inputCari = document.getElementById('cariKamar');
    var barisKamar = document.querySelectorAll('#tabelKamar tr[data-row]');
    var pesanKosong = document.getElementById('tidakDitemukan');
    if (!inputCari) return;

    inputCari.addEventListener('input', function () {
        var kataKunci = inputCari.value.toLowerCase().trim();
        var jumlahTampil = 0;

        barisKamar.forEach(function (baris) {
            var nomorKamar = baris.cells[1].textContent.toLowerCase().trim();
            var tipeKamar = baris.cells[2].textContent.toLowerCase().trim();
            var hargaSewa = baris.cells[3].textContent.toLowerCase().trim();
            var statusKamar = baris.cells[4].textContent.toLowerCase().trim();

            var cocok;
            if (kataKunci === 'ac') {
                cocok = tipeKamar === 'ac';
            } else if (kataKunci === 'non-ac') {
                cocok = tipeKamar === 'non-ac';
            } else {
                cocok = nomorKamar.includes(kataKunci) ||
                    tipeKamar.includes(kataKunci) ||
                    hargaSewa.includes(kataKunci) ||
                    statusKamar.includes(kataKunci);
            }

            if (cocok) {
                baris.style.display = '';
                jumlahTampil++;
                baris.cells[0].textContent = jumlahTampil;
            } else {
                baris.style.display = 'none';
            }
        });

        if (pesanKosong) {
            pesanKosong.style.display = jumlahTampil === 0 ? '' : 'none';
        }
    });
})();
</script>

<?php render_foot(); ?>
