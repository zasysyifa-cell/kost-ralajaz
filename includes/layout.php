<?php

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_rupiah($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function validasi_no_hp(string $no_hp): ?string
{
    if ($no_hp === '') {
        return 'Nomor HP wajib diisi.';
    }
    if (!preg_match('/^[0-9]+$/', $no_hp)) {
        return 'Nomor HP hanya boleh berisi angka.';
    }
    $panjang = strlen($no_hp);
    if ($panjang < 10 || $panjang > 13) {
        return 'Nomor HP harus terdiri dari 10 sampai 13 digit angka.';
    }
    if (!preg_match('/^08(?:1[1-9]|2[1-3]|3[1-38]|5[1-35-9]|7[7-9]|8[1-9]|9[5-9])[0-9]{6,9}$/', $no_hp)) {
        return 'Format nomor HP tidak valid. Gunakan nomor seluler Indonesia yang valid (contoh: 081234567890).';
    }
    if (preg_match('/(\d)\1{6,}/', $no_hp)) {
        return 'Nomor HP tidak valid karena terlalu banyak angka yang sama berulang.';
    }

    return null;
}

function render_no_hp_attrs(string $value = ''): string
{
    $pattern = '08(1[1-9]|2[1-3]|3[1-38]|5[1-35-9]|7[7-9]|8[1-9]|9[5-9])[0-9]{6,9}';
    $title = 'Nomor HP Indonesia valid: 10–13 digit angka diawali prefix 08xx yang valid (contoh: 081234567890)';
    return 'type="tel" inputmode="numeric" minlength="10" maxlength="13" pattern="' . e($pattern) . '" title="' . e($title) . '" data-no-hp value="' . e($value) . '"';
}

function svg_icon(string $name): string
{
    $icons = [
        'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>',
        'kamar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 20v-8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v8"/><path d="M5 10V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v4"/><path d="M3 16h18"/></svg>',
        'penghuni' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'sewa' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
        'tagihan' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>',
        'pembayaran' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 10h8"/><path d="M8 14h5"/></svg>',
        'keluhan' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
        'kebersihan' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
        'petugas' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>',
        'building' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01"/><path d="M9 12v.01"/><path d="M9 15v.01"/><path d="M9 18v.01"/></svg>',
        'plus' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
        'search' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
        'menu' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
        'arrow-left' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>',
    ];

    return $icons[$name] ?? '';
}

function render_head(string $title, string $active_nav = ''): void
{
    $nav_groups = [
        'Ringkasan' => [
            ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => 'index.php', 'icon' => 'dashboard'],
        ],
        'Properti & Penghuni' => [
            ['id' => 'kamar', 'label' => 'Data Kamar', 'href' => 'kamar.php', 'icon' => 'kamar'],
            ['id' => 'penghuni', 'label' => 'Data Penghuni', 'href' => 'penghuni.php', 'icon' => 'penghuni'],
            ['id' => 'sewa', 'label' => 'Data Penyewaan', 'href' => 'sewa.php', 'icon' => 'sewa'],
        ],
        'Keuangan' => [
            ['id' => 'tagihan', 'label' => 'Data Tagihan', 'href' => 'tagihan.php', 'icon' => 'tagihan'],
            ['id' => 'pembayaran', 'label' => 'Bukti Pembayaran', 'href' => 'bukti_pembayaran.php', 'icon' => 'pembayaran'],
        ],
        'Operasional' => [
            ['id' => 'keluhan', 'label' => 'Data Keluhan', 'href' => 'keluhan.php', 'icon' => 'keluhan'],
            ['id' => 'kebersihan', 'label' => 'Data Kebersihan', 'href' => 'kebersihan.php', 'icon' => 'kebersihan'],
            ['id' => 'petugas', 'label' => 'Tambah Petugas', 'href' => 'tambah_petugas.php', 'icon' => 'petugas'],
        ],
    ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> — Kost Exclusive Ralajaz</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="app-shell">
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <aside class="sidebar" id="appSidebar" aria-label="Navigasi utama">
        <div class="sidebar-brand">
            <div class="brand-mark" aria-hidden="true">
                <?= svg_icon('building') ?>
            </div>
            <div class="brand-text">
                <span class="brand-name">Kost Ralajaz</span>
                <span class="brand-sub">Sistem Pengelolaan</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <?php foreach ($nav_groups as $group_label => $items): ?>
                <div>
                    <div class="nav-group-label"><?= e($group_label) ?></div>
                    <div class="nav-list">
                        <?php foreach ($items as $item): ?>
                            <a href="<?= e($item['href']) ?>"
                               class="nav-link <?= $active_nav === $item['id'] ? 'is-active' : '' ?>">
                                <?= svg_icon($item['icon']) ?>
                                <span><?= e($item['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            Kost Exclusive Ralajaz
        </div>
    </aside>

    <div class="main-wrap">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Buka menu navigasi">
                    <?= svg_icon('menu') ?>
                </button>
                <h1 class="topbar-title"><?= e($title) ?></h1>
            </div>
            <div class="topbar-right">
                <a href="tambah_sewa.php" class="btn btn-primary btn-sm">
                    <?= svg_icon('plus') ?>
                    <span>Sewa Baru</span>
                </a>
            </div>
        </header>
        <main class="page-content">
    <?php
}

function render_foot(): void
{
    ?>
        </main>
    </div>
</div>
<script>
(function () {
    var toggle = document.getElementById('menuToggle');
    var sidebar = document.getElementById('appSidebar');
    var backdrop = document.getElementById('sidebarBackdrop');

    function closeMenu() {
        sidebar.classList.remove('is-open');
        backdrop.classList.remove('is-open');
    }

    if (toggle && sidebar && backdrop) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('is-open');
            backdrop.classList.toggle('is-open');
        });
        backdrop.addEventListener('click', closeMenu);
    }

    var searchInputs = document.querySelectorAll('[data-table-search]');
    searchInputs.forEach(function (input) {
        var targetId = input.getAttribute('data-table-search');
        var table = document.getElementById(targetId);
        if (!table) return;

        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var rows = table.querySelectorAll('tbody tr');
            rows.forEach(function (row) {
                if (row.hasAttribute('data-empty-row')) return;
                var text = row.textContent.toLowerCase();
                row.style.display = text.indexOf(q) !== -1 ? '' : 'none';
            });
        });
    });

    var noHpInputs = document.querySelectorAll('input[data-no-hp]');
    var noHpRegex = /^08(?:1[1-9]|2[1-3]|3[1-38]|5[1-35-9]|7[7-9]|8[1-9]|9[5-9])[0-9]{6,9}$/;
    var noHpRepeatRegex = /(\d)\1{6,}/;

    noHpInputs.forEach(function (input) {
        function validateNoHp() {
            var clean = input.value.replace(/\D/g, '').slice(0, 13);
            if (input.value !== clean) {
                input.value = clean;
            }
            if (clean === '') {
                input.setCustomValidity('');
                return;
            }
            if (clean.length < 10 || !noHpRegex.test(clean)) {
                input.setCustomValidity('Gunakan nomor HP Indonesia yang valid (10–13 digit, contoh: 081234567890).');
            } else if (noHpRepeatRegex.test(clean)) {
                input.setCustomValidity('Nomor HP tidak valid karena terlalu banyak angka yang sama berulang.');
            } else {
                input.setCustomValidity('');
            }
        }

        input.addEventListener('input', validateNoHp);
        input.addEventListener('blur', validateNoHp);
    });
})();
</script>
</body>
</html>
    <?php
}
