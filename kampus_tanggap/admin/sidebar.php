
<?php
// admin/sidebar.php

$halamanAktif = basename($_SERVER['PHP_SELF']);
$statusAktif = $_GET['status'] ?? '';

function menuAktifAdmin($halaman, $statusAktif, $target, $status = null) {
    if ($halaman !== $target) {
        return '';
    }

    if ($status === null) {
        return $statusAktif === '' ? 'active' : '';
    }

    return $statusAktif === $status ? 'active' : '';
}
?>

<style>
/* SIDEBAR ADMIN - UKURAN SERAGAM */
.admin-sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 170px;
    height: 100vh;
    padding: 16px 12px;
    background: #103d31;
    color: #fff;
    display: flex;
    flex-direction: column;
    z-index: 9999;
    overflow-y: auto;
}

.admin-sidebar,
.admin-sidebar * {
    box-sizing: border-box;
}

.admin-brand {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 29px;
    padding: 0 2px;
}

.admin-brand-icon {
    width: 29px;
    height: 29px;
    min-width: 29px;
    display: grid;
    place-items: center;
    background: #d5f58a;
    color: #173e2e;
    border-radius: 7px;
    font-size: 16px;
}

.admin-brand-name {
    font-size: 11px;
    font-weight: 700;
    line-height: 1.3;
    white-space: nowrap;
}

.admin-brand-name small {
    display: block;
    margin-top: 3px;
    font-size: 7px;
    letter-spacing: 1px;
    font-weight: 600;
}

.admin-sidebar-title {
    margin: 0 0 10px 5px;
    color: #b7d0c3;
    font-size: 9px;
    letter-spacing: 1.2px;
    white-space: nowrap;
}

.admin-sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.admin-sidebar-menu a {
    min-height: 38px;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 9px;
    border-radius: 7px;
    color: #e0eee7;
    text-decoration: none;
    font-size: 10px;
    white-space: nowrap;
    transition: background .2s ease;
}

.admin-sidebar-menu a:hover {
    background: rgba(255,255,255,.12);
}

.admin-sidebar-menu a.active {
    background: #d5f58a;
    color: #173e2e;
    font-weight: 700;
}

.admin-menu-icon {
    width: 15px;
    min-width: 15px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    line-height: 1;
}

.admin-sidebar-bottom {
    margin-top: auto;
    padding-top: 18px;
}

.admin-profile {
    padding: 10px 5px;
    margin-bottom: 5px;
    color: #fff;
    font-size: 10px;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.admin-profile small {
    color: #b7d0c3;
    font-size: 9px;
}

.admin-logout {
    display: block;
    padding: 8px 5px;
    color: #dce9e2;
    font-size: 10px;
    text-decoration: none;
}

.admin-logout:hover {
    color: #d5f58a;
}

/* Tampilan layar kecil */
@media (max-width: 600px) {
    .admin-sidebar {
        width: 62px;
        padding: 13px 6px;
    }

    .admin-brand {
        justify-content: center;
        margin-bottom: 22px;
    }

    .admin-brand-name,
    .admin-sidebar-title,
    .admin-menu-text,
    .admin-profile,
    .admin-logout-text {
        display: none;
    }

    .admin-sidebar-menu a {
        justify-content: center;
        padding: 10px 3px;
    }

    .admin-menu-icon {
        font-size: 16px;
    }

    .admin-sidebar-bottom {
        text-align: center;
    }
}
</style>

<aside class="admin-sidebar">

    <div class="admin-brand">
        <div class="admin-brand-icon">▦</div>

        <div class="admin-brand-name">
            Kampus Tanggap
            <small>LAYANAN FASILITAS</small>
        </div>
    </div>

    <div class="admin-sidebar-title">ADMIN FASILITAS</div>

    <nav class="admin-sidebar-menu">

        <a href="dashboard.php"
           class="<?= menuAktifAdmin($halamanAktif, $statusAktif, 'dashboard.php') ?>">
            <span class="admin-menu-icon">▦</span>
            <span class="admin-menu-text">Dashboard</span>
        </a>

        <a href="laporan.php"
           class="<?= menuAktifAdmin($halamanAktif, $statusAktif, 'laporan.php') ?>">
            <span class="admin-menu-icon">☷</span>
            <span class="admin-menu-text">Laporan masuk</span>
        </a>

        <a href="laporan.php?status=Menunggu%20Verifikasi"
           class="<?= menuAktifAdmin($halamanAktif, $statusAktif, 'laporan.php', 'Menunggu Verifikasi') ?>">
            <span class="admin-menu-icon">☷</span>
            <span class="admin-menu-text">Verifikasi Laporan</span>
        </a>

        <a href="laporan.php?status=Ditolak"
           class="<?= menuAktifAdmin($halamanAktif, $statusAktif, 'laporan.php', 'Ditolak') ?>">
            <span class="admin-menu-icon">☷</span>
            <span class="admin-menu-text">Tolak Laporan</span>
        </a>

        <a href="tugas_laporan.php"
           class="<?= menuAktifAdmin($halamanAktif, $statusAktif, 'tugas_laporan.php') ?>">
            <span class="admin-menu-icon">☷</span>
            <span class="admin-menu-text">Tugaskan Laporan</span>
        </a>

        <a href="petugas.php"
           class="<?= menuAktifAdmin($halamanAktif, $statusAktif, 'petugas.php') ?>">
            <span class="admin-menu-icon">♙</span>
            <span class="admin-menu-text">Petugas Teknis</span>
        </a>

        <a href="rekapitulasi.php"
           class="<?= menuAktifAdmin($halamanAktif, $statusAktif, 'rekapitulasi.php') ?>">
            <span class="admin-menu-icon">▥</span>
            <span class="admin-menu-text">Rekapitulasi</span>
        </a>

    </nav>

    <div class="admin-sidebar-bottom">
        <div class="admin-profile">
            <strong>
                <?= htmlspecialchars(
                    $_SESSION['nama'] ?? 'Administrator Kampus',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </strong>
            <br>
            <small>Admin fasilitas</small>
        </div>

        <a class="admin-logout"
           href="../logout.php"
           onclick="return confirm('Yakin ingin keluar?')">
            ⇥ <span class="admin-logout-text">Keluar</span>
        </a>
    </div>

</aside>
