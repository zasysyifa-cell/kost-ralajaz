<?php
require_once 'db.php';
require_once 'includes/layout.php';

function hitungTanggalKeluar($tanggal_masuk, $durasi) {
    $tanggal = new DateTimeImmutable($tanggal_masuk);
    $hari = (int) $tanggal->format('d');
    $bulan_tujuan = $tanggal->modify('first day of this month')->modify('+' . $durasi . ' months');
    $hari_terakhir = (int) $bulan_tujuan->format('t');
    $hari = min($hari, $hari_terakhir);

    return $bulan_tujuan
        ->setDate((int) $bulan_tujuan->format('Y'), (int) $bulan_tujuan->format('m'), $hari)
        ->format('Y-m-d');
}

$query_penghuni = $conn->query("
    SELECT P.PenghuniID, P.Nama, P.KTP
    FROM Penghuni P
    WHERE NOT EXISTS (
        SELECT 1
        FROM Sewa S
        WHERE S.PenghuniID = P.PenghuniID
        AND (S.Tanggal_keluar IS NULL OR S.Tanggal_keluar > CURRENT_DATE)
    )
    ORDER BY P.Nama
");
$data_penghuni = $query_penghuni->fetchAll(PDO::FETCH_ASSOC);

$query_kamar = $conn->query("
    SELECT K.KamarID, K.Nomor_kamar, K.Harga_sewa
    FROM Kamar K
    WHERE K.Status = 'Tersedia'
    AND NOT EXISTS (
        SELECT 1
        FROM Sewa S
        WHERE S.KamarID = K.KamarID
        AND (S.Tanggal_keluar IS NULL OR S.Tanggal_keluar > CURRENT_DATE)
    )
    ORDER BY K.Nomor_kamar
");
$data_kamar = $query_kamar->fetchAll(PDO::FETCH_ASSOC);

$pesan = '';
$tipe_penghuni = $_POST['tipe_penghuni'] ?? 'baru';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kamar_id = $_POST['kamar_id'] ?? '';
    $tanggal_masuk = $_POST['tanggal_masuk'] ?? '';
    $durasi = (int) ($_POST['durasi_bulan'] ?? 0);

    try {
        if (!in_array($tipe_penghuni, ['baru', 'lama'], true)) {
            throw new Exception("Tipe penghuni tidak valid.");
        }

        if (!in_array($durasi, [1, 2, 3, 4, 6, 12], true)) {
            throw new Exception("Pilihan lama sewa tidak valid.");
        }

        $tanggal = DateTime::createFromFormat('!Y-m-d', $tanggal_masuk);
        if (!$tanggal || $tanggal->format('Y-m-d') !== $tanggal_masuk) {
            throw new Exception("Tanggal masuk tidak valid.");
        }

        $tanggal_keluar = hitungTanggalKeluar($tanggal_masuk, $durasi);

        $conn->beginTransaction();

        if ($tipe_penghuni === 'baru') {
            $nama = trim($_POST['nama'] ?? '');
            $no_hp = trim($_POST['no_hp'] ?? '');
            $ktp = trim($_POST['ktp'] ?? '');

            if ($nama === '' || $no_hp === '' || $ktp === '') {
                throw new Exception("Nama, nomor HP, dan nomor KTP wajib diisi.");
            }

            $error_hp = validasi_no_hp($no_hp);
            if ($error_hp !== null) {
                throw new Exception($error_hp);
            }

            try {
                $insert_penghuni = $conn->prepare("
                    INSERT INTO Penghuni (Nama, No_HP, KTP)
                    VALUES (?, ?, ?)
                    RETURNING PenghuniID
                ");
                $insert_penghuni->execute([$nama, $no_hp, $ktp]);
                $penghuni_id = $insert_penghuni->fetchColumn();
            } catch (PDOException $e) {
                throw new Exception("Nomor KTP sudah terdaftar. Gunakan mode 'Penghuni Terdaftar' jika penghuni sudah ada.");
            }
        } else {
            $penghuni_id = $_POST['penghuni_id'] ?? '';
            if ($penghuni_id === '') {
                throw new Exception("Silakan pilih penghuni yang sudah terdaftar.");
            }

            $cek_penghuni = $conn->prepare("
                SELECT COUNT(*) FROM Sewa
                WHERE PenghuniID = ?
                AND (Tanggal_keluar IS NULL OR Tanggal_keluar > CURRENT_DATE)
            ");
            $cek_penghuni->execute([$penghuni_id]);

            if ($cek_penghuni->fetchColumn() > 0) {
                throw new Exception("Penghuni masih memiliki masa sewa aktif.");
            }
        }

        $cek_kamar = $conn->prepare("
            SELECT Harga_sewa FROM Kamar
            WHERE KamarID = ? AND Status = 'Tersedia'
            AND NOT EXISTS (
                SELECT 1 FROM Sewa
                WHERE Sewa.KamarID = Kamar.KamarID
                AND (Tanggal_keluar IS NULL OR Tanggal_keluar > CURRENT_DATE)
            )
            FOR UPDATE
        ");
        $cek_kamar->execute([$kamar_id]);
        $harga_sewa = $cek_kamar->fetchColumn();

        if ($harga_sewa === false) {
            throw new Exception("Kamar sudah tidak tersedia.");
        }

        $query = $conn->prepare("
            INSERT INTO Sewa (Tanggal_masuk, Tanggal_keluar, PenghuniID, KamarID)
            VALUES (?, ?, ?, ?)
            RETURNING SewaID
        ");
        $query->execute([$tanggal_masuk, $tanggal_keluar, $penghuni_id, $kamar_id]);
        $sewa_id = $query->fetchColumn();

        $buat_tagihan = $conn->prepare("
            INSERT INTO Tagihan (Nominal, Bulan, SewaID, BuktiID)
            VALUES (?, ?, ?, NULL)
        ");

        $periode = new DateTimeImmutable($tanggal_masuk);
        for ($i = 0; $i < $durasi; $i++) {
            $bulan_tagihan = $periode
                ->modify('first day of this month')
                ->modify('+' . $i . ' months')
                ->format('Y-m-d');
            $buat_tagihan->execute([$harga_sewa, $bulan_tagihan, $sewa_id]);
        }

        $update_kamar = $conn->prepare("UPDATE Kamar SET Status = 'Terisi' WHERE KamarID = ?");
        $update_kamar->execute([$kamar_id]);

        $conn->commit();
        header("Location: sewa.php");
        exit;
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $pesan = $e->getMessage();
    }
}

render_head('Tambah Penyewaan', 'sewa');
?>

<div class="page-header">
    <div>
        <h2 class="page-heading">Tambah Data Penyewaan</h2>
        <p class="page-subtitle">Input penghuni baru sekaligus kontrak sewa, atau pilih penghuni yang sudah terdaftar.</p>
    </div>
    <div class="page-actions">
        <a href="sewa.php" class="btn btn-outline">
            <?= svg_icon('arrow-left') ?>
            <span>Kembali</span>
        </a>
    </div>
</div>

<?php if ($pesan): ?>
    <div class="alert alert-danger"><?= e($pesan) ?></div>
<?php endif; ?>

<div class="form-card">
    <form method="POST" id="formTambahSewa">
        <div class="form-group">
            <label class="form-label">Status Penghuni</label>
            <div class="form-grid" style="gap: 10px;">
                <label style="display: flex; align-items: center; gap: 10px; padding: 11px 14px; border: 1px solid var(--border-strong); border-radius: var(--radius-sm); cursor: pointer;">
                    <input type="radio" name="tipe_penghuni" value="baru" <?= $tipe_penghuni === 'baru' ? 'checked' : '' ?>>
                    <span><strong>Penghuni Baru</strong></span>
                </label>
                <label style="display: flex; align-items: center; gap: 10px; padding: 11px 14px; border: 1px solid var(--border-strong); border-radius: var(--radius-sm); cursor: pointer;">
                    <input type="radio" name="tipe_penghuni" value="lama" <?= $tipe_penghuni === 'lama' ? 'checked' : '' ?>>
                    <span><strong>Penghuni Terdaftar</strong></span>
                </label>
            </div>
        </div>

        <div id="sectionPenghuniBaru">
            <div class="form-group">
                <label class="form-label" for="nama">Nama Lengkap Penghuni</label>
                <input type="text" id="nama" name="nama" class="form-control" placeholder="Masukkan nama lengkap" value="<?= e($_POST['nama'] ?? '') ?>">
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="no_hp">Nomor HP</label>
                    <input id="no_hp" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" <?= render_no_hp_attrs($_POST['no_hp'] ?? '') ?>>
                    <span class="form-hint">10–13 digit angka diawali 08 (contoh: 081234567890).</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="ktp">Nomor KTP (NIK)</label>
                    <input type="text" id="ktp" name="ktp" class="form-control" placeholder="16 digit NIK" value="<?= e($_POST['ktp'] ?? '') ?>">
                </div>
            </div>
        </div>

        <div id="sectionPenghuniLama" style="display: none;">
            <div class="form-group">
                <label class="form-label" for="penghuni_id">Pilih Penghuni Terdaftar</label>
                <select id="penghuni_id" name="penghuni_id" class="form-control">
                    <option value="">— Pilih Penghuni —</option>
                    <?php foreach ($data_penghuni as $p): ?>
                        <option value="<?= e($p['penghuniid']) ?>" <?= (($_POST['penghuni_id'] ?? '') == $p['penghuniid']) ? 'selected' : '' ?>>
                            <?= e($p['nama']) ?> (<?= e($p['ktp']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (count($data_penghuni) === 0): ?>
                    <span class="form-hint">Semua penghuni terdaftar sedang dalam masa sewa aktif.</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="kamar_id">Pilih Kamar Tersedia</label>
            <select id="kamar_id" name="kamar_id" class="form-control" required>
                <option value="">— Pilih Kamar —</option>
                <?php foreach ($data_kamar as $k): ?>
                    <option value="<?= e($k['kamarid']) ?>" <?= (($_POST['kamar_id'] ?? '') == $k['kamarid']) ? 'selected' : '' ?>>
                        Kamar <?= e($k['nomor_kamar']) ?> — <?= format_rupiah($k['harga_sewa']) ?> / bulan
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="tanggal_masuk">Tanggal Masuk</label>
                <input type="date" id="tanggal_masuk" name="tanggal_masuk" class="form-control" value="<?= e($_POST['tanggal_masuk'] ?? date('Y-m-d')) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="durasi_bulan">Durasi Sewa</label>
                <select id="durasi_bulan" name="durasi_bulan" class="form-control" required>
                    <?php foreach ([1, 2, 3, 4, 6, 12] as $d): ?>
                        <option value="<?= $d ?>" <?= (($_POST['durasi_bulan'] ?? '1') == $d) ? 'selected' : '' ?>><?= $d ?> Bulan</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan &amp; Buat Kontrak Sewa</button>
            <a href="sewa.php" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>

<script>
(function () {
    var radios = document.querySelectorAll('input[name="tipe_penghuni"]');
    var secBaru = document.getElementById('sectionPenghuniBaru');
    var secLama = document.getElementById('sectionPenghuniLama');
    var baruInputs = secBaru.querySelectorAll('input');
    var lamaSelect = document.getElementById('penghuni_id');

    function syncMode() {
        var checked = document.querySelector('input[name="tipe_penghuni"]:checked');
        var isBaru = !checked || checked.value === 'baru';

        secBaru.style.display = isBaru ? '' : 'none';
        secLama.style.display = isBaru ? 'none' : '';

        baruInputs.forEach(function (el) {
            el.disabled = !isBaru;
            el.required = isBaru;
        });

        lamaSelect.disabled = isBaru;
        lamaSelect.required = !isBaru;
    }

    radios.forEach(function (r) {
        r.addEventListener('change', syncMode);
    });

    syncMode();
})();
</script>

<?php render_foot(); ?>
