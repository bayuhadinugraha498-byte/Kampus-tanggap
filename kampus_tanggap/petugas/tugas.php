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

// Keamanan output
function e($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

// Mengambil data petugas
$stmt = $pdo->prepare(
    "SELECT
        users.nama,
        petugas_teknis.id_petugas,
        petugas_teknis.spesialisasi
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

$idPetugas = (int)$petugas['id_petugas'];

// Mengambil seluruh penugasan petugas
$stmt = $pdo->prepare(
    "SELECT
        l.id_laporan,
        l.judul,
        l.lokasi,
        l.status,
        l.tanggal,
        m.nim,
        u.nama AS nama_mahasiswa,
        p.tanggal_penugasan
     FROM penugasan p
     JOIN laporan l
        ON p.id_laporan = l.id_laporan
     JOIN mahasiswa m
        ON l.id_mahasiswa = m.id_mahasiswa
     JOIN users u
        ON m.id_user = u.id_user
     WHERE p.id_petugas = ?
     ORDER BY p.tanggal_penugasan DESC"
);
$stmt->execute([$idPetugas]);
$laporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Menghitung statistik
$totalTugas = count($laporan);
$tugasBaru = 0;
$tugasDiproses = 0;
$tugasSelesai = 0;

foreach ($laporan as $item) {
    if ($item['status'] === 'Ditugaskan') {
        $tugasBaru++;
    } elseif ($item['status'] === 'Diproses') {
        $tugasDiproses++;
    } elseif ($item['status'] === 'Selesai') {
        $tugasSelesai++;
    }
}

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
<title>Daftar Penugasan - Kampus Tanggap</title>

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
    padding: 18px 12px;
    display: flex;
    flex-direction: column;
    z-index: 100;
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 30px;
}

.brand-icon {
    width: 34px;
    height: 34px;
    background: #d5f58a;
    color: #174c3a;
    border-radius: 8px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    font-size: 17px;
}

.sidebar-brand strong {
    font-size: 11px;
}

.sidebar-brand small {
    display: block;
    font-size: 8px;
    letter-spacing: .7px;
    margin-top: 4px;
}

.sidebar-label {
    font-size: 9px;
    letter-spacing: 1px;
    color: #b7d0c3;
    margin-bottom: 10px;
}

.sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 37px;
    padding: 9px 8px;
    color: #e0eee7;
    text-decoration: none;
    font-size: 10px;
    border-radius: 7px;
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
    width: 17px;
    min-width: 17px;
    text-align: center;
    font-size: 14px;
}

.notification-badge {
    margin-left: auto;
    background: #d5f58a;
    color: #173e2e;
    border-radius: 20px;
    min-width: 17px;
    height: 17px;
    padding: 3px 5px;
    text-align: center;
    font-size: 9px;
    font-weight: bold;
}

.sidebar-bottom {
    margin-top: auto;
    font-size: 10px;
    line-height: 1.5;
}

.petugas-profile {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 13px;
}

.profile-icon {
    width: 30px;
    height: 30px;
    background: rgba(255,255,255,.13);
    border-radius: 7px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}

.petugas-profile strong {
    font-size: 9px;
}

.petugas-profile small {
    display: block;
    color: #b7d0c3;
    font-size: 9px;
}

.logout-link {
    color: white;
    text-decoration: none;
    font-size: 10px;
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
    padding: 0 25px;
    border-bottom: 1px solid #e8ece6;
}

.breadcrumb {
    font-size: 10px;
    color: #78837c;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 10px;
}

.bell {
    width: 30px;
    height: 30px;
    display: grid;
    place-items: center;
    background: #eef4ed;
    border-radius: 8px;
    color: #174c3a;
    text-decoration: none;
    position: relative;
    font-size: 15px;
}

.bell-count {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #dc5656;
    color: white;
    min-width: 15px;
    height: 15px;
    padding: 2px 4px;
    border-radius: 20px;
    font-size: 8px;
    text-align: center;
}

/* KONTEN */
.content {
    padding: 28px 30px;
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

.description {
    font-size: 12px;
    color: #78837c;
    line-height: 1.7;
    margin-bottom: 24px;
}

/* STATISTIK */
.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
    margin-bottom: 22px;
}

.stat-card {
    background: white;
    border: 1px solid #e7ebe5;
    border-left: 5px solid #8eb66d;
    border-radius: 12px;
    padding: 19px;
    min-height: 120px;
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
    font-size: 12px;
    color: #58665e;
    font-weight: bold;
}

.stat-card h2 {
    font-size: 29px;
    margin-top: 12px;
    color: #174c3a;
}

.stat-card small {
    display: block;
    font-size: 10px;
    color: #929b94;
    margin-top: 5px;
}

/* TABEL */
.table-card {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 13px;
    padding: 20px;
    box-shadow: 0 3px 12px rgba(24,55,40,.035);
    overflow-x: auto;
}

.table-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 17px;
}

.table-heading h3 {
    font-size: 16px;
    color: #263c31;
}

.table-heading span {
    font-size: 10px;
    color: #89938c;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: #eaf3ed;
    color: #52665a;
    font-size: 11px;
    text-align: left;
    padding: 13px 11px;
}

td {
    padding: 14px 11px;
    border-bottom: 1px solid #edf0ed;
    font-size: 11px;
    color: #526159;
    vertical-align: middle;
}

td strong {
    color: #263c31;
    font-size: 11px;
}

.subtext {
    display: block;
    color: #929b94;
    font-size: 10px;
    margin-top: 5px;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: bold;
    white-space: nowrap;
}

.status-ditugaskan {
    background: #fff2d6;
    color: #9a6500;
}

.status-diproses {
    background: #dcecff;
    color: #205a9b;
}

.status-selesai {
    background: #e0f2e7;
    color: #267448;
}

.status-ditolak {
    background: #ffe1e1;
    color: #a33c3c;
}

.btn {
    display: inline-block;
    background: #103d31;
    color: white;
    padding: 9px 12px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 10px;
    font-weight: bold;
    white-space: nowrap;
    transition: .2s;
}

.btn:hover {
    background: #23664e;
}

.btn-selesai {
    background: #e8eee9;
    color: #526159;
}

.btn-selesai:hover {
    background: #dce5de;
}

.empty {
    text-align: center;
    padding: 40px 15px;
    color: #829087;
    font-size: 12px;
}

.footer {
    text-align: center;
    color: #89938c;
    margin: 25px 0 10px;
    font-size: 10px;
}

/* RESPONSIVE */
@media (max-width: 1000px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 700px) {
    .sidebar {
        width: 65px;
        padding: 15px 6px;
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
        padding: 12px 4px;
        position: relative;
    }

    .notification-badge {
        position: absolute;
        top: 1px;
        right: 0;
    }

    .petugas-profile {
        justify-content: center;
    }

    .main {
        margin-left: 65px;
    }

    .topbar {
        padding: 0 12px;
    }

    .content {
        padding: 20px 12px;
    }

    .page-title {
        font-size: 22px;
    }

    .stats {
        gap: 9px;
    }

    .stat-card {
        padding: 13px;
        min-height: 105px;
    }

    .stat-card h2 {
        font-size: 23px;
    }
}
</style>
</head>

<body>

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

        <a href="dashboard.php">
            <span class="menu-icon">▦</span>
            <span class="menu-text">Dashboard</span>
        </a>

        <a href="tugas.php" class="active">
            <span class="menu-icon">▤</span>
            <span class="menu-text">Daftar Penugasan</span>
        </a>

        <a href="perbarui_penanganan.php">
            <span class="menu-icon">▣</span>
            <span class="menu-text">Perbarui Penanganan</span>
        </a>

        <a href="notifikasi.php">
            <span class="menu-icon">♧</span>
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

        <a
            href="../logout.php"
            class="logout-link"
            onclick="return confirm('Apakah Anda yakin ingin keluar?')"
        >
            ⇥ <span class="logout-text">Keluar</span>
        </a>

    </div>

</aside>

<main class="main">

    <header class="topbar">

        <div class="breadcrumb">
            Portal fasilitas / Daftar Penugasan
        </div>

        <div class="topbar-right">
            <strong>Petugas teknis</strong>

            <a href="notifikasi.php" class="bell" title="Ringkasan Pembaruan">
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

        <h1 class="page-title">Daftar Penugasan</h1>

        <p class="description">
            Berikut adalah seluruh laporan fasilitas yang ditugaskan kepada Anda.
        </p>

        <section class="stats">

            <div class="stat-card">
                <span>Total Penugasan</span>
                <h2><?= $totalTugas ?></h2>
                <small>Seluruh tugas yang diberikan</small>
            </div>

            <div class="stat-card">
                <span>Belum Dikerjakan</span>
                <h2><?= $tugasBaru ?></h2>
                <small>Menunggu pengerjaan</small>
            </div>

            <div class="stat-card">
                <span>Sedang Diproses</span>
                <h2><?= $tugasDiproses ?></h2>
                <small>Pengerjaan berlangsung</small>
            </div>

            <div class="stat-card">
                <span>Selesai</span>
                <h2><?= $tugasSelesai ?></h2>
                <small>Perbaikan telah selesai</small>
            </div>

        </section>

        <section class="table-card">

            <div class="table-heading">
                <h3>Daftar Tugas Saya</h3>
                <span><?= $totalTugas ?> penugasan</span>
            </div>

            <?php if ($totalTugas > 0): ?>

                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Informasi Laporan</th>
                            <th>Pelapor</th>
                            <th>Lokasi</th>
                            <th>Tanggal Penugasan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php $no = 1; ?>

                    <?php foreach ($laporan as $item): ?>

                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <strong><?= e($item['judul']) ?></strong>
                                <span class="subtext">
                                    ID Laporan: <?= (int)$item['id_laporan'] ?>
                                </span>
                            </td>

                            <td>
                                <strong><?= e($item['nama_mahasiswa']) ?></strong>
                                <span class="subtext">
                                    <?= e($item['nim']) ?>
                                </span>
                            </td>

                            <td><?= e($item['lokasi']) ?></td>

                            <td>
                                <?= $item['tanggal_penugasan']
                                    ? e(date('d M Y', strtotime($item['tanggal_penugasan'])))
                                    : '-' ?>
                            </td>

                            <td>
                                <?php if ($item['status'] === 'Ditugaskan'): ?>
                                    <span class="status status-ditugaskan">
                                        Ditugaskan
                                    </span>

                                <?php elseif ($item['status'] === 'Diproses'): ?>
                                    <span class="status status-diproses">
                                        Diproses
                                    </span>

                                <?php elseif ($item['status'] === 'Selesai'): ?>
                                    <span class="status status-selesai">
                                        Selesai
                                    </span>

                                <?php elseif ($item['status'] === 'Ditolak'): ?>
                                    <span class="status status-ditolak">
                                        Ditolak
                                    </span>

                                <?php else: ?>
                                    <span class="status">
                                        <?= e($item['status']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if (in_array($item['status'], ['Ditugaskan', 'Diproses'], true)): ?>

                                    <a
                                        class="btn"
                                        href="detail_tugas.php?id=<?= (int)$item['id_laporan'] ?>"
                                    >
                                        Perbarui Penanganan
                                    </a>

                                <?php else: ?>

                                    <a
                                        class="btn btn-selesai"
                                        href="detail_tugas.php?id=<?= (int)$item['id_laporan'] ?>"
                                    >
                                        Lihat Detail
                                    </a>

                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>
                </table>

            <?php else: ?>

                <div class="empty">
                    Belum ada laporan yang ditugaskan kepada Anda.
                </div>

            <?php endif; ?>

        </section>

        <div class="footer">
            Sistem Pengaduan Fasilitas Kampus Tanggap
        </div>

    </section>

</main>

</body>
</html>
```
