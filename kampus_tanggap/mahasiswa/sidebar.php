
<?php
$halamanAktif = basename($_SERVER['PHP_SELF']);
$menuPantauAktif = (
    $halamanAktif === 'detail_laporan.php' ||
    (
        $halamanAktif === 'riwayat_laporan.php' &&
        ($_GET['menu'] ?? '') === 'pantau'
    )
);

$stmtNotif = $pdo->prepare("
    SELECT COUNT(*)
    FROM notifikasi
    WHERE id_user = ?
    AND status_baca = 'Belum Dibaca'
");
$stmtNotif->execute([$_SESSION['id_user']]);
$totalNotifikasi = (int)$stmtNotif->fetchColumn();
?>

<style>
.student-sidebar {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    width: 170px !important;
    height: 100vh !important;
    padding: 15px 10px !important;
    background: #103f32;
    color: white;
    display: flex;
    flex-direction: column;
    z-index: 9999;
    font-family: Arial, sans-serif;
    box-sizing: border-box;
}

.student-brand {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 22px;
}

.student-brand-icon {
    width: 29px;
    height: 29px;
    background: #d9f99d;
    color: #103f32;
    border-radius: 7px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
}

.student-brand strong {
    display: block;
    font-size: 11px;
}

.student-brand small {
    display: block;
    font-size: 7px;
    margin-top: 3px;
    letter-spacing: 1px;
    color: #c5d8ce;
}

.student-sidebar-label {
    font-size: 8px;
    letter-spacing: 1px;
    color: #c5d8ce;
    margin-bottom: 9px;
}

.student-menu {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.student-menu a {
    display: flex;
    align-items: center;
    gap: 7px;
    min-height: 35px;
    padding: 0 8px;
    border-radius: 6px;
    color: #e5eee9;
    text-decoration: none;
    font-size: 10px;
    box-sizing: border-box;
}

.student-menu a:hover {
    background: #245849;
}

.student-menu a.active {
    background: #d9f99d !important;
    color: #103f32 !important;
    font-weight: bold;
}

.student-menu .menu-icon {
    width: 14px;
    text-align: center;
    font-size: 13px;
    flex-shrink: 0;
}

.student-notif-count {
    margin-left: auto;
    min-width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #ef4444;
    color: white;
    font-size: 9px;
    display: flex;
    justify-content: center;
    align-items: center;
}

.student-profile {
    margin-top: auto;
    padding: 7px;
    background: #245849;
    border-radius: 7px;
    display: flex;
    align-items: center;
    gap: 6px;
    min-width: 0;
}

.student-profile-icon {
    width: 27px;
    height: 27px;
    border-radius: 6px;
    background: #326b59;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 13px;
    flex-shrink: 0;
}

.student-profile strong {
    display: block;
    font-size: 9px;
    overflow-wrap: anywhere;
}

.student-profile small {
    display: block;
    margin-top: 3px;
    color: #c5d8ce;
    font-size: 8px;
}

.student-logout {
    display: block;
    margin-top: 5px;
    padding: 8px;
    color: #e5eee9;
    text-decoration: none;
    font-size: 10px;
}

.student-content {
    margin-left: 170px !important;
    min-height: 100vh;
    box-sizing: border-box;
}

@media (max-width: 700px) {
    .student-sidebar {
        width: 150px !important;
    }

    .student-content {
        margin-left: 150px !important;
    }
}
</style>

<aside class="student-sidebar">

    <div class="student-brand">
        <div class="student-brand-icon">⌂</div>
        <div>
            <strong>Kampus Tanggap</strong>
            <small>LAYANAN FASILITAS</small>
        </div>
    </div>

    <div class="student-sidebar-label">MAHASISWA</div>

    <nav class="student-menu">

        <a href="dashboard.php"
           class="<?= $halamanAktif === 'dashboard.php' ? 'active' : '' ?>">
            <span class="menu-icon">⌂</span>
            Dashboard
        </a>

        <a href="riwayat_laporan.php"
           class="<?= (
               $halamanAktif === 'riwayat_laporan.php' &&
               !$menuPantauAktif
           ) ? 'active' : '' ?>">
            <span class="menu-icon">☷</span>
            Laporan Saya
        </a>

        <a href="buat_laporan.php"
           class="<?= $halamanAktif === 'buat_laporan.php' ? 'active' : '' ?>">
            <span class="menu-icon">＋</span>
            Buat Laporan
        </a>

        <a href="riwayat_laporan.php?menu=pantau"
           class="<?= $menuPantauAktif ? 'active' : '' ?>">
            <span class="menu-icon">◷</span>
            Pantau Status
        </a>

        <a href="notifikasi.php"
           class="<?= $halamanAktif === 'notifikasi.php' ? 'active' : '' ?>">
            <span class="menu-icon">♧</span>
            Notifikasi

            <?php if ($totalNotifikasi > 0): ?>
                <span class="student-notif-count">
                    <?= $totalNotifikasi > 99 ? '99+' : $totalNotifikasi ?>
                </span>
            <?php endif; ?>
        </a>

    </nav>

    <div class="student-profile">
        <div class="student-profile-icon">♙</div>
        <div>
            <strong>
                <?= htmlspecialchars($_SESSION['nama'] ?? 'Mahasiswa', ENT_QUOTES, 'UTF-8') ?>
            </strong>
            <small>Mahasiswa</small>
        </div>
    </div>

    <a href="../logout.php"
       class="student-logout"
       onclick="return confirm('Apakah Anda yakin ingin keluar?')">
        ⇥ Keluar
    </a>

</aside>



