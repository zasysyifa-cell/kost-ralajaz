<?php
require_once 'db.php';
require_once 'includes/layout.php';

$query = $conn->query("
    SELECT
        T.TagihanID,
        T.SewaID,
        P.PenghuniID,
        P.Nama,
        K.KamarID,
        K.Nomor_kamar,
        T.Bulan,
        T.Nominal,
        T.BuktiID,
        T.Status_Pembayaran
    FROM V_Status_Tagihan T
    JOIN Sewa S ON T.SewaID = S.SewaID
    JOIN Penghuni P ON S.PenghuniID = P.PenghuniID
    JOIN Kamar K ON S.KamarID = K.KamarID
    ORDER BY P.Nama ASC, K.Nomor_kamar ASC, T.Bulan ASC, T.TagihanID ASC
");

$raw_tagihan = $query->fetchAll(PDO::FETCH_ASSOC);

$grouped_tagihan = [];
foreach ($raw_tagihan as $row) {
    $key = $row['penghuniid'] . '_' . $row['kamarid'];
    if (!isset($grouped_tagihan[$key])) {
        $grouped_tagihan[$key] = [
            'group_key' => $key,
            'penghuniid' => $row['penghuniid'],
            'kamarid' => $row['kamarid'],
            'nama' => $row['nama'],
            'nomor_kamar' => $row['nomor_kamar'],
            'total_bulan' => 0,
            'belum_lunas_count' => 0,
            'total_nominal' => 0.0,
            'sisa_nominal' => 0.0,
            'first_unpaid_id' => null,
            'latest_bulan' => $row['bulan'],
            'earliest_bulan' => $row['bulan'],
            'items' => [],
        ];
    }

    if ($row['bulan'] > $grouped_tagihan[$key]['latest_bulan']) {
        $grouped_tagihan[$key]['latest_bulan'] = $row['bulan'];
    }
    if ($row['bulan'] < $grouped_tagihan[$key]['earliest_bulan']) {
        $grouped_tagihan[$key]['earliest_bulan'] = $row['bulan'];
    }

    $nominal = (float) $row['nominal'];
    $is_lunas = ($row['buktiid'] !== null);

    $grouped_tagihan[$key]['total_bulan']++;
    $grouped_tagihan[$key]['total_nominal'] += $nominal;

    if (!$is_lunas) {
        $grouped_tagihan[$key]['belum_lunas_count']++;
        $grouped_tagihan[$key]['sisa_nominal'] += $nominal;
        if ($grouped_tagihan[$key]['first_unpaid_id'] === null) {
            $grouped_tagihan[$key]['first_unpaid_id'] = $row['tagihanid'];
        }
    }

    $grouped_tagihan[$key]['items'][] = $row;
}

$kamar_options = array_values(array_unique(array_column($grouped_tagihan, 'nomor_kamar')));
sort($kamar_options);

render_head('Data Tagihan', 'tagihan');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Data Tagihan</h2>
        <p class="page-subtitle">Ringkasan tagihan dikelompokkan per penghuni dan per kamar. Klik Detail untuk melihat rincian per bulan.</p>
    </div>
    <div class="page-actions">
        <a href="bukti_pembayaran.php" class="btn btn-outline">Lihat Bukti Pembayaran</a>
    </div>
</div>

<div class="table-card">
    <div class="toolbar">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px; flex: 1;">
            <div class="search-box">
                <?= svg_icon('search') ?>
                <input type="text"
                       id="cariTagihan"
                       class="search-input"
                       placeholder="Cari nama penghuni atau kamar..."
                       aria-label="Cari tagihan">
            </div>
            <select id="filterStatus" class="form-control" style="width: auto; min-width: 155px; height: 38px; padding: 6px 12px; font-size: 13.5px;" aria-label="Filter status tagihan">
                <option value="">Semua Status</option>
                <option value="Belum Lunas">Belum Lunas</option>
                <option value="Sebagian">Sebagian</option>
                <option value="Lunas">Lunas</option>
            </select>
            <select id="filterKamar" class="form-control" style="width: auto; min-width: 145px; height: 38px; padding: 6px 12px; font-size: 13.5px;" aria-label="Filter kamar">
                <option value="">Semua Kamar</option>
                <?php foreach ($kamar_options as $km): ?>
                    <option value="<?= e($km) ?>">Kamar <?= e($km) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="sortTagihan" class="form-control" style="width: auto; min-width: 170px; height: 38px; padding: 6px 12px; font-size: 13.5px;" aria-label="Urutkan waktu tagihan">
                <option value="terbaru">Waktu: Terbaru</option>
                <option value="terlama">Waktu: Terlama</option>
                <option value="nama">Nama: A - Z</option>
            </select>
        </div>
        <span id="tagihanCount" class="badge badge-neutral num"><?= count($grouped_tagihan) ?> baris</span>
    </div>

    <div class="table-wrap">
        <table id="tabelTagihan">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Penghuni</th>
                    <th>Kamar</th>
                    <th>Periode</th>
                    <th>Total Tagihan</th>
                    <th>Sisa Belum Lunas</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($grouped_tagihan) > 0): ?>
                    <?php $no = 1; ?>
                    <?php foreach ($grouped_tagihan as $g): ?>
                        <?php
                        $belum = $g['belum_lunas_count'];
                        $total_bln = $g['total_bulan'];
                        if ($belum === 0) {
                            $status_label = 'Lunas';
                            $status_class = 'badge-success';
                        } elseif ($belum < $total_bln) {
                            $status_label = 'Sebagian';
                            $status_class = 'badge-info';
                        } else {
                            $status_label = 'Belum Lunas';
                            $status_class = 'badge-warning';
                        }
                        $detail_id = 'detail-' . $g['group_key'];
                        ?>
                        <tr data-main-row
                            data-detail-id="<?= e($detail_id) ?>"
                            data-status="<?= e($status_label) ?>"
                            data-kamar="<?= e($g['nomor_kamar']) ?>"
                            data-latest="<?= e($g['latest_bulan']) ?>"
                            data-earliest="<?= e($g['earliest_bulan']) ?>"
                            data-nama="<?= e(strtolower($g['nama'])) ?>">
                            <td class="num"><?= $no++ ?></td>
                            <td><strong><?= e($g['nama']) ?></strong></td>
                            <td><span class="badge badge-info">Kamar <?= e($g['nomor_kamar']) ?></span></td>
                            <td class="num">
                                <?= $total_bln ?> bulan
                                <?php if ($belum > 0): ?>
                                    <span style="color: var(--faint); font-size: 12px;">(<?= $belum ?> belum)</span>
                                <?php endif; ?>
                            </td>
                            <td class="num"><?= format_rupiah($g['total_nominal']) ?></td>
                            <td class="num">
                                <?php if ($g['sisa_nominal'] > 0): ?>
                                    <strong style="color: var(--warning-text);"><?= format_rupiah($g['sisa_nominal']) ?></strong>
                                <?php else: ?>
                                    <span style="color: var(--faint);">Rp 0</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= $status_class ?>"><?= e($status_label) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($g['first_unpaid_id'] !== null): ?>
                                        <a href="catat_pembayaran.php?id=<?= e($g['first_unpaid_id']) ?>" class="btn btn-primary btn-sm">Catat Pembayaran</a>
                                    <?php endif; ?>
                                    <button type="button"
                                            class="btn btn-outline btn-sm btn-detail-toggle"
                                            data-target="<?= e($detail_id) ?>"
                                            aria-expanded="false">Detail</button>
                                </div>
                            </td>
                        </tr>
                        <tr id="<?= e($detail_id) ?>" data-detail-row style="display: none; background-color: var(--bg-canvas);">
                            <td colspan="8" style="padding: 12px 20px;">
                                <div style="border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg-surface); overflow: hidden;">
                                    <table style="margin: 0;">
                                        <thead>
                                            <tr>
                                                <th>Bulan Tagihan</th>
                                                <th>Kamar</th>
                                                <th>Nominal</th>
                                                <th>Status</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($g['items'] as $item): ?>
                                                <?php $item_lunas = ($item['buktiid'] !== null); ?>
                                                <tr>
                                                    <td class="num"><?= e($item['bulan']) ?></td>
                                                    <td>Kamar <?= e($item['nomor_kamar']) ?></td>
                                                    <td class="num"><?= format_rupiah($item['nominal']) ?></td>
                                                    <td>
                                                        <span class="badge <?= $item_lunas ? 'badge-success' : 'badge-warning' ?>">
                                                            <?= e($item['status_pembayaran']) ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if (!$item_lunas): ?>
                                                            <a href="catat_pembayaran.php?id=<?= e($item['tagihanid']) ?>" class="btn btn-primary btn-sm">Bayar Bulan Ini</a>
                                                        <?php else: ?>
                                                            <span class="badge badge-neutral num">Bukti #<?= e($item['buktiid']) ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr data-empty-row>
                        <td colspan="8">
                            <div class="empty-state">
                                <p class="empty-state-title">Belum ada data tagihan</p>
                                <span>Tagihan dibuat otomatis saat kontrak penyewaan baru ditambahkan.</span>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr id="tagihanTidakDitemukan" data-empty-row style="display: none;">
                    <td colspan="8">
                        <div class="empty-state">
                            <p class="empty-state-title">Tagihan tidak ditemukan</p>
                            <span>Coba ubah kata kunci atau filter status/kamar.</span>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var toggles = document.querySelectorAll('.btn-detail-toggle');
    toggles.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-target');
            var detailRow = document.getElementById(targetId);
            if (!detailRow) return;

            var isOpen = detailRow.style.display !== 'none';
            detailRow.style.display = isOpen ? 'none' : '';
            btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            btn.textContent = isOpen ? 'Detail' : 'Tutup';
        });
    });

    var inputCari = document.getElementById('cariTagihan');
    var filterStatus = document.getElementById('filterStatus');
    var filterKamar = document.getElementById('filterKamar');
    var sortTagihan = document.getElementById('sortTagihan');
    var countBadge = document.getElementById('tagihanCount');
    var emptyRow = document.getElementById('tagihanTidakDitemukan');
    var tbody = document.querySelector('#tabelTagihan tbody');
    var mainRows = Array.from(document.querySelectorAll('#tabelTagihan tr[data-main-row]'));

    function applyFilterAndSort() {
        var q = inputCari ? inputCari.value.trim().toLowerCase() : '';
        var st = filterStatus ? filterStatus.value : '';
        var km = filterKamar ? filterKamar.value : '';
        var sortBy = sortTagihan ? sortTagihan.value : 'terbaru';

        var sorted = mainRows.slice().sort(function (a, b) {
            if (sortBy === 'terbaru') {
                return (b.getAttribute('data-latest') || '').localeCompare(a.getAttribute('data-latest') || '');
            }
            if (sortBy === 'terlama') {
                return (a.getAttribute('data-earliest') || '').localeCompare(b.getAttribute('data-earliest') || '');
            }
            return (a.getAttribute('data-nama') || '').localeCompare(b.getAttribute('data-nama') || '');
        });

        var num = 0;
        sorted.forEach(function (row) {
            var detailId = row.getAttribute('data-detail-id');
            var detailRow = detailId ? document.getElementById(detailId) : null;
            if (tbody) {
                tbody.appendChild(row);
                if (detailRow) tbody.appendChild(detailRow);
            }

            var rowStatus = row.getAttribute('data-status') || '';
            var rowKamar = row.getAttribute('data-kamar') || '';

            var matchText = row.textContent.toLowerCase().indexOf(q) !== -1;
            var matchStatus = !st || rowStatus === st;
            var matchKamar = !km || rowKamar === km;

            if (matchText && matchStatus && matchKamar) {
                row.style.display = '';
                num++;
                row.cells[0].textContent = num;
            } else {
                row.style.display = 'none';
                if (detailRow) {
                    detailRow.style.display = 'none';
                }
            }
        });

        if (emptyRow && tbody) {
            tbody.appendChild(emptyRow);
            emptyRow.style.display = (mainRows.length > 0 && num === 0) ? '' : 'none';
        }
        if (countBadge) {
            countBadge.textContent = num + ' baris';
        }
    }

    if (inputCari) inputCari.addEventListener('input', applyFilterAndSort);
    if (filterStatus) filterStatus.addEventListener('change', applyFilterAndSort);
    if (filterKamar) filterKamar.addEventListener('change', applyFilterAndSort);
    if (sortTagihan) sortTagihan.addEventListener('change', applyFilterAndSort);

    applyFilterAndSort();
})();
</script>

<?php render_foot(); ?>
