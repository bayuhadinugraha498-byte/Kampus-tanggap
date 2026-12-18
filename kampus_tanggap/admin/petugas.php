```php
<?php
session_start();

require_once "../config/database.php";

// Periksa login admin
if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// Fungsi keamanan output
function e($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

// Ambil daftar petugas teknis
$sql = "SELECT
            petugas_teknis.id_petugas,
            petugas_teknis.spesialisasi,
            users.nama,
            users.username
        FROM petugas_teknis
        JOIN users
            ON petugas_teknis.id_user = users.id_user
        ORDER BY petugas_teknis.id_petugas DESC";

$stmt = $pdo->query($sql);
$petugas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung jumlah petugas
$totalPetugas = count($petugas);

// Halaman aktif
$halamanAktif = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kelola Petugas - Kampus Tanggap</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f7f2;
    color: #20372f;
}

/* SIDEBAR */
.sidebar {
    width: 170px;
    height: 100vh;
    background: #103d31;
    color: white;
    position: fixed;
    top: 0;
    left: 0;
    padding: 16px 11px;
    display: flex;
    flex-direction: column;
    z-index: 100;
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 27px;
}

.brand-icon {
    width: 27px;
    height: 27px;
    background: #d6f58c;
    color: #174c3a;
    border-radius: 7px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.sidebar-brand strong {
    font-size: 11px;
}

.sidebar-brand small {
    display: block;
    font-size: 7px;
    letter-spacing: 1px;
    margin-top: 4px;
}

.sidebar-label {
    font-size: 9px;
    letter-spacing: 1.1px;
    color: #b7d0c3;
    margin-bottom: 10px;
}

.sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 36px;
    padding: 8px;
    color: #e0eee7;
    text-decoration: none;
    font-size: 10px;
    border-radius: 7px;
}

.sidebar-menu a:hover {
    background: rgba(255,255,255,.12);
}

.sidebar-menu a.active {
    background: #d5f58a;
    color: #173e2e;
    font-weight: bold;
}

.menu-icon {
    width: 17px;
    min-width: 17px;
    text-align: center;
    font-size: 14px;
}

.sidebar-bottom {
    margin-top: auto;
    font-size: 10px;
    line-height: 1.5;
}

.admin-info small {
    display: block;
    color: #b7d0c3;
}

.logout-link {
    display: inline-block;
    margin-top: 15px;
    color: white;
    text-decoration: none;
    font-size: 11px;
}

/* KONTEN UTAMA */
.main {
    margin-left: 170px;
    min-height: 100vh;
}

.topbar {
    height: 51px;
    background: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 28px;
    font-size: 10px;
    border-bottom: 1px solid #e8ece6;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 15px;
}

.bell {
    background: #eef4ed;
    padding: 8px;
    border-radius: 7px;
}

/* ISI HALAMAN */
.content {
    padding: 28px;
    max-width: 1450px;
    margin: auto;
}

.eyebrow {
    color: #527c65;
    font-size: 9px;
    letter-spacing: 1.4px;
    font-weight: bold;
    margin-bottom: 7px;
}

.page-title {
    font-size: 25px;
    margin-bottom: 7px;
}

.subtitle {
    font-size: 11px;
    color: #78837c;
    margin-bottom: 22px;
}

/* STATISTIK */
.stat-card {
    background: white;
    border: 1px solid #e7ebe5;
    border-radius: 12px;
    padding: 15px 18px;
    width: 220px;
    margin-bottom: 18px;
}

.stat-card span {
    font-size: 10px;
    color: #58665e;
}

.stat-card h2 {
    font-size: 25px;
    margin-top: 7px;
    color: #174c3a;
}

.stat-card small {
    display: block;
    font-size: 9px;
    color: #929b94;
    margin-top: 4px;
}

/* KARTU TABEL */
.table-card {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 12px;
    padding: 20px;
    overflow: hidden;
}

.table-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
}

.table-heading h3 {
    font-size: 14px;
    color: #263c31;
}

.table-heading span {
    font-size: 10px;
    color: #89938c;
}

.tabel-wrapper {
    width: 100%;
    overflow-x: auto;
}

.tabel-petugas {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

.tabel-petugas thead {
    background: #edf3eb;
}

.tabel-petugas th {
    color: #53665a;
    padding: 13px 12px;
    text-align: left;
    font-size: 10px;
    font-weight: bold;
}

.tabel-petugas td {
    padding: 14px 12px;
    border-bottom: 1px solid #e9ece8;
    font-size: 11px;
    color: #58645d;
}

.tabel-petugas tbody tr:hover {
    background: #f8faf6;
}

.nomor {
    color: #87928a;
    width: 55px;
}

.nama-petugas {
    font-weight: bold;
    color: #263c31 !important;
}

.spesialisasi {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    background: #e5f2e7;
    color: #286b49;
    font-size: 9px;
    font-weight: bold;
}

.empty {
    text-align: center;
    padding: 35px !important;
    color: #87928a !important;
}

/* TOMBOL KEMBALI */
.footer-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 17px;
}

.footer-info span {
    color: #818b83;
    font-size: 10px;
}

.back-link {
    display: inline-block;
    padding: 9px 14px;
    background: #103d31;
    color: white;
    border-radius: 7px;
    text-decoration: none;
    font-size: 10px;
    font-weight: bold;
}

.back-link:hover {
    background: #245849;
}

/* RESPONSIVE */
@media (max-width: 800px) {
    .sidebar {
        width: 145px;
    }

    .main {
        margin-left: 145px;
    }

    .content {
        padding: 18px;
    }
}

@media (max-width: 520px) {
    .sidebar {
        width: 65px;
        padding: 12px 7px;
    }

    .sidebar-brand {
        justify-content: center;
    }

    .sidebar-brand > div:last-child,
    .sidebar-label,
    .sidebar-menu a .menu-text,
    .admin-info,
    .logout-link {
        display: none;
    }

    .sidebar-menu a {
        justify-content: center;
        padding: 12px 4px;
    }

    .main {
        margin-left: 65px;
    }

    .content {
        padding: 16px;
    }

    .topbar {
        padding: 0 12px;
    }

    .footer-info {
        align-items: flex-start;
        flex-direction: column;
        gap: 12px;
    }
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">

    <div class="sidebar-brand">
        <div class="brand-icon">▦</div>

        <div>
            <strong>Kampus Tanggap</strong>
            <small>LAYANAN FASILITAS</small>
        </div>
    </div>

    <div class="sidebar-label">ADMIN FASILITAS</div>

    <nav class="sidebar-menu">

        <a href="dashboard.php">
            <span class="menu-icon">▦</span>
            <span class="menu-text">Dashboard</span>
        </a>

        <a href="laporan.php">
            <span class="menu-icon">☷</span>
            <span class="menu-text">Laporan Masuk</span>
        </a>

        <a href="laporan.php?status=Menunggu%20Verifikasi">
            <span class="menu-icon">☷</span>
            <span class="menu-text">Verifikasi Laporan</span>
        </a>

        <a href="laporan.php?status=Ditolak">
            <span class="menu-icon">☷</span>
            <span class="menu-text">Tolak Laporan</span>
        </a>

        <a href="tugas_laporan.php">
            <span class="menu-icon">☷</span>
            <span class="menu-text">Tugaskan Laporan</span>
        </a>

        <a href="petugas.php" class="active">
            <span class="menu-icon">♙</span>
            <span class="menu-text">Petugas Teknis</span>
        </a>

        <a href="rekapitulasi.php">
            <span class="menu-icon">▤</span>
            <span class="menu-text">Rekapitulasi</span>
        </a>

    </nav>

    <div class="sidebar-bottom">

        <div class="admin-info">
            <strong><?= e($_SESSION['nama'] ?? 'Administrator') ?></strong>
            <small>Admin Fasilitas</small>
        </div>

        <a href="../logout.php"
           class="logout-link"
           onclick="return confirm('Yakin ingin keluar?')">
            ⇥ Keluar
        </a>

    </div>

</aside>

<!-- KONTEN UTAMA -->
<main class="main">

    <header class="topbar">

        <div>
            Portal fasilitas &nbsp; / &nbsp; Petugas teknis
        </div>

        <div class="topbar-right">
            <strong>Admin fasilitas</strong>
            <span class="bell">♧</span>
        </div>

    </header>

    <section class="content">

        <div class="eyebrow">
            ADMIN FASILITAS &nbsp; / &nbsp; PENGELOLAAN
        </div>

        <h1 class="page-title">
            Kelola Petugas Teknis
        </h1>

        <p class="subtitle">
            Berikut daftar petugas teknis yang terdaftar dalam sistem Kampus Tanggap.
        </p>

        <!-- STATISTIK PETUGAS -->
        <div class="stat-card">

            <span>Total Petugas Teknis</span>

            <h2><?= $totalPetugas ?></h2>

            <small>Petugas yang terdaftar dalam sistem</small>

        </div>

        <!-- TABEL PETUGAS -->
        <div class="table-card">

            <div class="table-heading">

                <h3>Daftar Petugas Teknis</h3>

                <span>
                    <?= $totalPetugas ?> petugas terdaftar
                </span>

            </div>

            <div class="tabel-wrapper">

                <table class="tabel-petugas">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Petugas</th>
                            <th>Username</th>
                            <th>Spesialisasi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($totalPetugas > 0): ?>

                        <?php foreach ($petugas as $i => $item): ?>

                            <tr>

                                <td class="nomor">
                                    <?= $i + 1 ?>
                                </td>

                                <td class="nama-petugas">
                                    <?= e($item['nama']) ?>
                                </td>

                                <td>
                                    <?= e($item['username']) ?>
                                </td>

                                <td>
                                    <span class="spesialisasi">
                                        <?= e($item['spesialisasi']) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty">
                                Belum ada petugas teknis yang terdaftar.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <div class="footer-info">

            <span>
                Data petugas teknis Kampus Tanggap
            </span>

            <a href="dashboard.php" class="back-link">
                ← Kembali ke Dashboard
            </a>

        </div>

    </section>

</main>

</body>
</html>

