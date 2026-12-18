```php
<?php
session_start();

require_once "../config/database.php";

// Memastikan petugas sudah login
if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'petugas_teknis'
) {
    header("Location: ../login.php");
    exit;
}

// Fungsi keamanan output
function e($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

// Mengambil data petugas
$stmt = $pdo->prepare(
    "SELECT
        users.nama,
        petugas_teknis.spesialisasi,
        petugas_teknis.id_petugas
     FROM petugas_teknis
     JOIN users
        ON petugas_teknis.id_user = users.id_user
     WHERE petugas_teknis.id_user = ?"
);
$stmt->execute([$_SESSION['id_user']]);
$petugas = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$petugas) {
    exit("Data petugas teknis tidak ditemukan.");
}

$idPetugas = $petugas['id_petugas'];

// Menghitung seluruh tugas
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM penugasan
     WHERE id_petugas = ?"
);
$stmt->execute([$idPetugas]);
$totalTugas = (int)$stmt->fetchColumn();

// Menghitung tugas baru
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM penugasan
     JOIN laporan
        ON penugasan.id_laporan = laporan.id_laporan
     WHERE penugasan.id_petugas = ?
       AND laporan.status = 'Ditugaskan'"
);
$stmt->execute([$idPetugas]);
$tugasBaru = (int)$stmt->fetchColumn();

// Menghitung tugas diproses
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM penugasan
     JOIN laporan
        ON penugasan.id_laporan = laporan.id_laporan
     WHERE penugasan.id_petugas = ?
       AND laporan.status = 'Diproses'"
);
$stmt->execute([$idPetugas]);
$tugasDiproses = (int)$stmt->fetchColumn();

// Menghitung tugas selesai
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM penugasan
     JOIN laporan
        ON penugasan.id_laporan = laporan.id_laporan
     WHERE penugasan.id_petugas = ?
       AND laporan.status = 'Selesai'"
);
$stmt->execute([$idPetugas]);
$tugasSelesai = (int)$stmt->fetchColumn();

// Menghitung notifikasi belum dibaca
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM notifikasi
     WHERE id_user = ?
       AND status_baca = 'Belum Dibaca'"
);
$stmt->execute([$_SESSION['id_user']]);
$jumlahNotifikasi = (int)$stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Petugas - Kampus Tanggap</title>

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
    width: 255px;
    height: 100vh;
    background: #103d31;
    color: white;
    position: fixed;
    top: 0;
    left: 0;
    padding: 24px 17px;
    display: flex;
    flex-direction: column;
    z-index: 100;
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 38px;
}

.brand-icon {
    width: 40px;
    height: 40px;
    background: #d6f58c;
    color: #174c3a;
    border-radius: 10px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    font-size: 19px;
}

.sidebar-brand strong {
    font-size: 15px;
}

.sidebar-brand small {
    display: block;
    font-size: 10px;
    letter-spacing: 1px;
    margin-top: 5px;
}

.sidebar-label {
    font-size: 11px;
    letter-spacing: 1.5px;
    color: #b7d0c3;
    margin-bottom: 13px;
}

.sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 45px;
    padding: 11px 13px;
    color: #e0eee7;
    text-decoration: none;
    font-size: 13px;
    border-radius: 9px;
    transition: .2s;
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
    width: 20px;
    min-width: 20px;
    text-align: center;
    font-size: 16px;
}

.notification-badge {
    margin-left: auto;
    background: #d5f58a;
    color: #173e2e;
    border-radius: 20px;
    min-width: 20px;
    height: 20px;
    padding: 3px 6px;
    text-align: center;
    font-size: 10px;
    font-weight: bold;
}

.sidebar-bottom {
    margin-top: auto;
    font-size: 12px;
    line-height: 1.5;
}

.petugas-profile {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 17px;
}

.profile-icon {
    width: 35px;
    height: 35px;
    background: rgba(255,255,255,.13);
    border-radius: 8px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.petugas-profile strong {
    font-size: 11px;
}

.petugas-profile small {
    display: block;
    color: #b7d0c3;
    font-size: 10px;
}

.logout-link {
    color: white;
    text-decoration: none;
    font-size: 12px;
}

/* KONTEN UTAMA */
.main {
    margin-left: 255px;
    min-height: 100vh;
}

.topbar {
    height: 65px;
    background: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 30px;
    border-bottom: 1px solid #e8ece6;
}

.breadcrumb {
    font-size: 12px;
    color: #78837c;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 15px;
    font-size: 12px;
}

.bell {
    width: 34px;
    height: 34px;
    display: grid;
    place-items: center;
    background: #eef4ed;
    border-radius: 8px;
    color: #174c3a;
    text-decoration: none;
    position: relative;
}

.bell-count {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #dc5656;
    color: white;
    min-width: 17px;
    height: 17px;
    padding: 2px 4px;
    border-radius: 20px;
    font-size: 9px;
    text-align: center;
}

/* ISI DASHBOARD */
.content {
    padding: 30px;
    max-width: 1500px;
    margin: auto;
}

.eyebrow {
    color: #527c65;
    font-size: 10px;
    letter-spacing: 1.5px;
    font-weight: bold;
    margin-bottom: 9px;
}

.page-title {
    font-size: 27px;
    margin-bottom: 8px;
    color: #20372f;
}

.welcome-text {
    font-size: 13px;
    color: #78837c;
    line-height: 1.8;
    margin-bottom: 25px;
}

.welcome-text strong {
    color: #30483a;
}

/* STATISTIK */
.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border: 1px solid #e7ebe5;
    border-left: 5px solid #8eb66d;
    border-radius: 13px;
    padding: 22px;
    min-height: 135px;
    box-shadow: 0 3px 12px rgba(24,55,40,.04);
}

.stat-card:nth-child(2) {
    border-left-color: #d5b45f;
}

.stat-card:nth-child(3) {
    border-left-color: #6d9dbb;
}

.stat-card:nth-child(4) {
    border-left-color: #65a77c;
}

.stat-card span {
    display: block;
    font-size: 13px;
    color: #58665e;
    font-weight: bold;
}

.stat-card h2 {
    font-size: 31px;
    margin-top: 14px;
    color: #174c3a;
}

.stat-card small {
    display: block;
    font-size: 10px;
    color: #929b94;
    margin-top: 5px;
}

/* MENU PETUGAS */
.menu-card {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 13px;
    padding: 23px;
    margin-bottom: 20px;
    box-shadow: 0 3px 12px rgba(24,55,40,.035);
}

.menu-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 17px;
}

.menu-heading h3 {
    font-size: 16px;
    color: #263c31;
}

.menu-heading small {
    font-size: 10px;
    color: #89938c;
}

/* TIGA FITUR DI DASHBOARD */
.menu-links {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 13px;
}

.feature-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 17px;
    min-height: 85px;
    background: #f0f5ed;
    border: 1px solid #dfeadd;
    border-radius: 10px;
    color: #214b37;
    text-decoration: none;
    transition: .2s;
}

.feature-card:hover {
    background: #e4efd9;
    border-color: #b9d4ae;
    transform: translateY(-2px);
}

.feature-icon {
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    background: white;
    border-radius: 8px;
    font-size: 17px;
}

.feature-info {
    flex: 1;
    min-width: 0;
}

.feature-info strong {
    display: block;
    font-size: 12px;
    margin-bottom: 5px;
}

.feature-info small {
    display: block;
    font-size: 10px;
    color: #78837c;
    line-height: 1.5;
}

.feature-arrow {
    font-size: 17px;
    color: #71927b;
}

.menu-count {
    background: #d5f58a;
    color: #173e2e;
    border-radius: 20px;
    padding: 3px 8px;
    font-size: 10px;
}

/* INFORMASI */
.info-card {
    background: #edf4e9;
    border: 1px solid #dce9d8;
    border-radius: 11px;
    padding: 18px;
    margin-bottom: 20px;
}

.info-card strong {
    display: block;
    font-size: 13px;
    color: #315a40;
    margin-bottom: 7px;
}

.info-card p {
    font-size: 11px;
    line-height: 1.7;
    color: #64776a;
}

/* FOOTER */
.footer {
    text-align: center;
    color: #89938c;
    margin: 30px 0 15px;
    font-size: 11px;
}

/* RESPONSIVE */
@media (max-width: 1000px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 700px) {
    .sidebar {
        width: 75px;
        padding: 15px 8px;
    }

    .sidebar-brand {
        justify-content: center;
    }

    .sidebar-brand > div:last-child,
    .sidebar-label,
    .sidebar-menu a .menu-text,
    .petugas-profile > div:last-child,
    .logout-text {
        display: none;
    }

    .sidebar-menu a {
        justify-content: center;
        padding: 13px 4px;
        position: relative;
    }

    .notification-badge {
        position: absolute;
        top: 2px;
        right: 1px;
    }

    .petugas-profile {
        justify-content: center;
    }

    .main {
        margin-left: 75px;
    }

    .topbar {
        padding: 0 12px;
    }

    .content {
        padding: 18px 12px;
    }

    .page-title {
        font-size: 22px;
    }

    .stats {
        gap: 9px;
    }

    .stat-card {
        padding: 14px;
        min-height: 110px;
    }

    .stat-card h2 {
        font-size: 24px;
    }

    .menu-links {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">

    <div class="sidebar-brand">
        <div class="brand-icon">⌂</div>

        <div>
            <strong>Kampus Tanggap</strong>
            <small>LAYANAN FASILITAS</small>
        </div>
    </div>

    <div class="sidebar-label">PETUGAS TEKNIS</div>

    <nav class="sidebar-menu">

        <a href="dashboard.php" class="active">
            <span class="menu-icon">▦</span>
            <span class="menu-text">Dashboard</span>
        </a>

        <a href="tugas.php">
            <span class="menu-icon">▦</span>
            <span class="menu-text">Daftar Penugasan</span>
        </a>

        <a href="tugas.php">
            <span class="menu-icon">▣</span>
            <span class="menu-text">Perbarui Penanganan</span>
        </a>

        <a href="notifikasi.php">
            <span class="menu-icon">▤</span>
            <span class="menu-text">Ringkasan Pembaruan</span>

            <?php if ($jumlahNotifikasi > 0): ?>
                <span class="notification-badge">
                    <?= $jumlahNotifikasi > 99 ? '99+' : $jumlahNotifikasi ?>
                </span>
            <?php endif; ?>
        </a>

    </nav>

    <div class="sidebar-bottom">

        <div class="petugas-profile">
            <div class="profile-icon">♙</div>

            <div>
                <strong><?= e($petugas['nama']) ?></strong>
                <small>Petugas teknis</small>
            </div>
        </div>

        <a href="../logout.php"
           class="logout-link"
           onclick="return confirm('Apakah Anda yakin ingin keluar?')">
            ⇥ <span class="logout-text">Keluar</span>
        </a>

    </div>

</aside>

<!-- KONTEN UTAMA -->
<main class="main">

    <header class="topbar">

        <div class="breadcrumb">
            Portal fasilitas &nbsp; / &nbsp; Dashboard
        </div>

        <div class="topbar-right">
            <strong>Petugas teknis</strong>

            <a href="notifikasi.php" class="bell" title="Notifikasi">
                ♧

                <?php if ($jumlahNotifikasi > 0): ?>
                    <span class="bell-count">
                        <?= $jumlahNotifikasi > 99 ? '99+' : $jumlahNotifikasi ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>

    </header>

    <section class="content">

        <div class="eyebrow">
            KAMPUS TANGGAP / PETUGAS TEKNIS
        </div>

        <h1 class="page-title">
            Dashboard Petugas Teknis
        </h1>

        <div class="welcome-text">
            Selamat datang,
            <strong><?= e($petugas['nama']) ?></strong>.
            <br>
            Spesialisasi:
            <strong><?= e($petugas['spesialisasi'] ?: '-') ?></strong>
        </div>

        <!-- STATISTIK -->
        <div class="stats">

            <div class="stat-card">
                <span>Total Tugas</span>
                <h2><?= $totalTugas ?></h2>
                <small>Seluruh tugas yang diberikan</small>
            </div>

            <div class="stat-card">
                <span>Tugas Baru</span>
                <h2><?= $tugasBaru ?></h2>
                <small>Menunggu pengerjaan</small>
            </div>

            <div class="stat-card">
                <span>Sedang Diproses</span>
                <h2><?= $tugasDiproses ?></h2>
                <small>Pengerjaan berlangsung</small>
            </div>

            <div class="stat-card">
                <span>Tugas Selesai</span>
                <h2><?= $tugasSelesai ?></h2>
                <small>Perbaikan telah selesai</small>
            </div>

        </div>

        <!-- MENU PETUGAS -->
        <div class="menu-card">

            <div class="menu-heading">
                <h3>Menu Petugas</h3>
                <small>Akses fitur petugas teknis</small>
            </div>

            <div class="menu-links">

                <!-- FITUR 1: DAFTAR PENUGASAN -->
                <a href="tugas.php" class="feature-card">

                    <span class="feature-icon">▦</span>

                    <span class="feature-info">
                        <strong>Daftar Penugasan</strong>
                        <small>
                            Lihat seluruh laporan yang ditugaskan kepada Anda.
                        </small>
                    </span>

                    <span class="feature-arrow">→</span>

                </a>

                <!-- FITUR 2: PERBARUI PENANGANAN -->
                <a href="tugas.php" class="feature-card">

                    <span class="feature-icon">▣</span>

                    <span class="feature-info">
                        <strong>Perbarui Penanganan</strong>
                        <small>
                            Perbarui status dan catatan pengerjaan laporan.
                        </small>
                    </span>

                    <span class="feature-arrow">→</span>

                </a>

                <!-- FITUR 3: RINGKASAN PEMBARUAN -->
                <a href="notifikasi.php" class="feature-card">

                    <span class="feature-icon">▤</span>

                    <span class="feature-info">
                        <strong>Ringkasan Pembaruan</strong>
                        <small>
                            Lihat informasi dan pemberitahuan terbaru.
                        </small>
                    </span>

                    <?php if ($jumlahNotifikasi > 0): ?>
                        <span class="menu-count">
                            <?= $jumlahNotifikasi > 99 ? '99+' : $jumlahNotifikasi ?>
                        </span>
                    <?php endif; ?>

                    <span class="feature-arrow">→</span>

                </a>

            </div>

        </div>

        <!-- INFORMASI -->
        <div class="info-card">

            <strong>Informasi Penanganan Tugas</strong>

            <p>
                Periksa daftar penugasan secara berkala. Pilih Perbarui
                Penanganan untuk membuka daftar laporan yang ditugaskan
                kepada Anda. Perbarui status menjadi Diproses ketika
                pengerjaan dimulai dan Selesai setelah perbaikan rampung.
            </p>

        </div>

        <div class="footer">
            Sistem Pengaduan Fasilitas Kampus Tanggap
        </div>

    </section>

</main>

</body>
</html>