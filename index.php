<?php
require_once 'db.php';
require_once 'includes/layout.php';

$total_kamar = (int) $conn->query("SELECT COUNT(*) FROM Kamar")->fetchColumn();
$kamar_tersedia = (int) $conn->query("SELECT COUNT(*) FROM Kamar WHERE Status = 'Tersedia'")->fetchColumn();
$total_penghuni = (int) $conn->query("SELECT COUNT(*) FROM Penghuni")->fetchColumn();
$penghuni_aktif = (int) $conn->query("SELECT COUNT(DISTINCT PenghuniID) FROM Sewa WHERE Tanggal_keluar IS NULL OR Tanggal_keluar > CURRENT_DATE")->fetchColumn();
$total_sewa = (int) $conn->query("SELECT COUNT(*) FROM Sewa")->fetchColumn();
$sewa_aktif = (int) $conn->query("SELECT COUNT(*) FROM Sewa WHERE Tanggal_keluar IS NULL OR Tanggal_keluar > CURRENT_DATE")->fetchColumn();
$total_tagihan = (int) $conn->query("SELECT COUNT(*) FROM Tagihan")->fetchColumn();
$tagihan_belum_lunas = (int) $conn->query("SELECT COUNT(*) FROM Tagihan WHERE BuktiID IS NULL")->fetchColumn();
$keluhan_terbuka = (int) $conn->query("SELECT COUNT(*) FROM Keluhan WHERE Status <> 'Selesai'")->fetchColumn();

render_head('Dashboard', 'dashboard');
?>

<div class="hero-banner">
    <div>
        <h2>Ringkasan Operasional</h2>
        <p>Pantau okupansi kamar, penghuni, tagihan, dan aktivitas harian Kost Exclusive Ralajaz.</p>
    </div>
    <div class="page-actions">
        <a href="kamar.php" class="btn btn-outline" style="background: rgba(255,255,255,0.14); border-color: rgba(255,255,255,0.32); color: #FFFFFF;">Kelola Kamar</a>
        <a href="tagihan.php" class="btn btn-primary">Lihat Tagihan</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Total Kamar</span>
            <div class="stat-icon is-teal"><?= svg_icon('kamar') ?></div>
        </div>
        <div class="stat-value"><?= $total_kamar ?></div>
        <div class="stat-meta num"><?= $kamar_tersedia ?> kamar tersedia</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Total Penghuni</span>
            <div class="stat-icon is-blue"><?= svg_icon('penghuni') ?></div>
        </div>
        <div class="stat-value"><?= $penghuni_aktif ?></div>
        <div class="stat-meta num">Penghuni aktif dari <?= $total_penghuni ?> riwayat penghuni</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Penyewaan</span>
            <div class="stat-icon is-purple"><?= svg_icon('sewa') ?></div>
        </div>
        <div class="stat-value"><?= $sewa_aktif ?></div>
        <div class="stat-meta num">Aktif dari <?= $total_sewa ?> total kontrak</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Tagihan</span>
            <div class="stat-icon is-amber"><?= svg_icon('tagihan') ?></div>
        </div>
        <div class="stat-value"><?= $tagihan_belum_lunas ?></div>
        <div class="stat-meta num">Belum lunas dari <?= $total_tagihan ?> tagihan</div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Akses Cepat Modul</h3>
        </div>
        <div class="quick-links">
            <a href="kamar.php" class="quick-link-item">
                <div class="quick-link-icon"><?= svg_icon('kamar') ?></div>
                <div>
                    <span class="quick-link-title">Data Kamar</span>
                    <span class="quick-link-desc">Unit AC, Non-AC, &amp; status</span>
                </div>
            </a>
            <a href="penghuni.php" class="quick-link-item">
                <div class="quick-link-icon is-blue"><?= svg_icon('penghuni') ?></div>
                <div>
                    <span class="quick-link-title">Data Penghuni</span>
                    <span class="quick-link-desc">Profil, KTP, &amp; kontak</span>
                </div>
            </a>
            <a href="sewa.php" class="quick-link-item">
                <div class="quick-link-icon is-purple"><?= svg_icon('sewa') ?></div>
                <div>
                    <span class="quick-link-title">Data Penyewaan</span>
                    <span class="quick-link-desc">Kontrak masuk &amp; keluar</span>
                </div>
            </a>
            <a href="tagihan.php" class="quick-link-item">
                <div class="quick-link-icon is-amber"><?= svg_icon('tagihan') ?></div>
                <div>
                    <span class="quick-link-title">Data Tagihan</span>
                    <span class="quick-link-desc">Pembayaran &amp; status lunas</span>
                </div>
            </a>
            <a href="bukti_pembayaran.php" class="quick-link-item">
                <div class="quick-link-icon is-blue"><?= svg_icon('pembayaran') ?></div>
                <div>
                    <span class="quick-link-title">Bukti Pembayaran</span>
                    <span class="quick-link-desc">Riwayat transaksi masuk</span>
                </div>
            </a>
            <a href="kebersihan.php" class="quick-link-item">
                <div class="quick-link-icon is-rose"><?= svg_icon('kebersihan') ?></div>
                <div>
                    <span class="quick-link-title">Data Kebersihan</span>
                    <span class="quick-link-desc">Jadwal &amp; petugas kebersihan</span>
                </div>
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Perlu Perhatian</h3>
        </div>
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <div class="info-strip" style="margin-bottom: 0; grid-template-columns: 1fr;">
                <div class="info-strip-item">
                    <span>Tagihan Belum Lunas</span>
                    <strong class="num"><?= $tagihan_belum_lunas ?> tagihan</strong>
                </div>
                <div class="info-strip-item">
                    <span>Keluhan Belum Selesai</span>
                    <strong class="num"><?= $keluhan_terbuka ?> keluhan</strong>
                </div>
                <div class="info-strip-item">
                    <span>Kamar Siap Huni</span>
                    <strong class="num"><?= $kamar_tersedia ?> unit tersedia</strong>
                </div>
            </div>
            <a href="keluhan.php" class="btn btn-outline" style="width: 100%;">Buka Daftar Keluhan</a>
        </div>
    </div>
</div>

<?php render_foot(); ?>
