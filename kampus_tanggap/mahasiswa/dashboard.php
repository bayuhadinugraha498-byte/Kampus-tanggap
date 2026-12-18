
<?php
session_start();

require_once "../config/database.php";

// Memastikan mahasiswa sudah login
if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'mahasiswa'
) {
    header("Location: ../login.php");
    exit;
}

// Fungsi keamanan output
function e($nilai) {
    return htmlspecialchars(
        (string)($nilai ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Mengambil data mahasiswa
$stmt = $pdo->prepare(
    "SELECT
        mahasiswa.id_mahasiswa,
        mahasiswa.nim,
        mahasiswa.jurusan,
        users.nama
     FROM mahasiswa
     JOIN users
        ON mahasiswa.id_user = users.id_user
     WHERE mahasiswa.id_user = ?"
);

$stmt->execute([$_SESSION['id_user']]);
$mahasiswa = $stmt->fetch(PDO::FETCH_ASSOC);

// Nilai awal statistik
$totalLaporan = 0;
$perluVerifikasi = 0;
$sedangDiproses = 0;
$laporanSelesai = 0;
$laporanTerbaru = [];

// Mengambil statistik jika profil mahasiswa ditemukan
if ($mahasiswa) {

    $idMahasiswa = (int)$mahasiswa['id_mahasiswa'];

    // Total laporan
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM laporan
         WHERE id_mahasiswa = ?"
    );

    $stmt->execute([$idMahasiswa]);
    $totalLaporan = (int)$stmt->fetchColumn();

    // Laporan menunggu verifikasi
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM laporan
         WHERE id_mahasiswa = ?
           AND status = 'Menunggu Verifikasi'"
    );

    $stmt->execute([$idMahasiswa]);
    $perluVerifikasi = (int)$stmt->fetchColumn();

    // Laporan sedang diproses
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM laporan
         WHERE id_mahasiswa = ?
           AND status IN (
                'Terverifikasi',
                'Ditugaskan',
                'Diproses'
           )"
    );

    $stmt->execute([$idMahasiswa]);
    $sedangDiproses = (int)$stmt->fetchColumn();

    // Laporan selesai
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM laporan
         WHERE id_mahasiswa = ?
           AND status = 'Selesai'"
    );

    $stmt->execute([$idMahasiswa]);
    $laporanSelesai = (int)$stmt->fetchColumn();

    // Mengambil tiga laporan terbaru
    $stmt = $pdo->prepare(
        "SELECT
            id_laporan,
            judul,
            lokasi,
            status,
            tanggal
         FROM laporan
         WHERE id_mahasiswa = ?
         ORDER BY tanggal DESC
         LIMIT 3"
    );

    $stmt->execute([$idMahasiswa]);
    $laporanTerbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Format tanggal
function formatTanggal($tanggal) {
    if (empty($tanggal)) {
        return '-';
    }

    return date('d M Y', strtotime($tanggal));
}

// Warna status
function kelasStatus($status) {
    switch ($status) {
        case 'Menunggu Verifikasi':
            return 'status-menunggu';

        case 'Terverifikasi':
            return 'status-verifikasi';

        case 'Ditugaskan':
            return 'status-ditugaskan';

        case 'Diproses':
            return 'status-proses';

        case 'Selesai':
            return 'status-selesai';

        case 'Ditolak':
            return 'status-ditolak';

        default:
            return 'status-default';
    }
}

$namaMahasiswa = $mahasiswa['nama'] ?? $_SESSION['nama'] ?? 'Mahasiswa';
$nim = $mahasiswa['nim'] ?? '-';
$jurusan = $mahasiswa['jurusan'] ?? '-';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard Mahasiswa - Kampus Tanggap</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f5f7f3;
            color: #183d32;
            font-family: Arial, sans-serif;
        }

        .student-content {
            margin-left: 270px;
            min-height: 100vh;
        }

        /* Header */
        .top-header {
            height: 80px;
            padding: 0 35px;
            background: #ffffff;
            border-bottom: 1px solid #e7ece7;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .breadcrumb {
            color: #64756e;
            font-size: 14px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .notification-header {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: #eff5ef;
            color: #174536;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 20px;
        }

        /* Konten utama */
        .dashboard-container {
            padding: 35px;
        }

        /* Hero */
        .welcome-box {
            background: #103f32;
            color: white;
            border-radius: 18px;
            padding: 35px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            margin-bottom: 20px;
        }

        .welcome-label {
            color: #d9f99d;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 15px;
        }

        .welcome-box h1 {
            margin: 0 0 12px;
            font-size: 36px;
        }

        .welcome-box p {
            color: #d5e4dc;
            font-size: 15px;
            line-height: 1.6;
            margin: 0 0 15px;
        }

        .student-info {
            font-size: 13px;
            color: #d5e4dc;
        }

        .btn-create {
            display: inline-block;
            padding: 16px 22px;
            background: #d9f99d;
            color: #103f32;
            text-decoration: none;
            border-radius: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .btn-create:hover {
            background: #c8ed80;
        }

        /* Statistik */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: #ffffff;
            border: 1px solid #e4eae4;
            border-radius: 15px;
            padding: 22px;
        }

        .stat-title {
            color: #78857e;
            font-size: 14px;
        }

        .stat-number {
            color: #174536;
            font-size: 36px;
            font-weight: bold;
            margin: 15px 0;
        }

        .stat-description {
            color: #929b95;
            font-size: 12px;
        }

        /* Laporan terbaru */
        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .section-heading h2 {
            font-size: 21px;
            margin: 0;
        }

        .section-heading a {
            color: #174536;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
        }

        .table-wrapper {
            background: white;
            border: 1px solid #e4eae4;
            border-radius: 15px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        thead {
            background: #eaf0e8;
        }

        th {
            text-align: left;
            padding: 18px;
            font-size: 12px;
            color: #53675c;
        }

        td {
            padding: 20px 18px;
            border-top: 1px solid #edf0ed;
            font-size: 13px;
            color: #52635a;
        }

        .report-title {
            color: #183d32;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 7px;
        }

        .report-id {
            color: #929b95;
            font-size: 12px;
        }

        .status {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            white-space: nowrap;
        }

        .status-menunggu {
            background: #fff2d6;
            color: #956515;
        }

        .status-verifikasi,
        .status-ditugaskan {
            background: #e0efff;
            color: #2563a6;
        }

        .status-proses {
            background: #e4f0e9;
            color: #26704e;
        }

        .status-selesai {
            background: #dcfce7;
            color: #15803d;
        }

        .status-ditolak {
            background: #fee2e2;
            color: #b42323;
        }

        .status-default {
            background: #e5e7eb;
            color: #475569;
        }

        .detail-link {
            color: #174536;
            font-weight: bold;
            text-decoration: none;
        }

        .empty-data {
            text-align: center;
            padding: 35px;
            color: #7b8981;
            background: white;
        }

        .profile-warning {
            background: #fff4d6;
            color: #8a6416;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        /* Responsif */
        @media (max-width: 1100px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 700px) {
            .student-content {
                margin-left: 220px;
            }

            .dashboard-container {
                padding: 20px;
            }

            .welcome-box {
                flex-direction: column;
                align-items: flex-start;
            }

            .welcome-box h1 {
                font-size: 27px;
            }

            .top-header {
                padding: 0 20px;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<?php include "sidebar.php"; ?>

<div class="student-content">

    <!-- Header -->
    <header class="top-header">

        <div class="breadcrumb">
            Portal fasilitas &nbsp; / &nbsp; Dashboard
        </div>

        <div class="header-right">
            <span>Mahasiswa</span>

            <a href="notifikasi.php"
               class="notification-header"
               title="Notifikasi">
                ♧
            </a>
        </div>

    </header>

    <main class="dashboard-container">

        <?php if (!$mahasiswa): ?>

            <div class="profile-warning">
                Data profil mahasiswa belum ditemukan.
                Silakan hubungi administrator.
            </div>

        <?php endif; ?>

        <!-- Sambutan -->
        <section class="welcome-box">

            <div>

                <div class="welcome-label">
                    PORTAL MAHASISWA &nbsp; / &nbsp; FASILITAS KAMPUS
                </div>

                <h1>Dashboard Mahasiswa</h1>

                <p>
                    Selamat datang, <?= e($namaMahasiswa) ?>.
                    Pantau laporan fasilitas kampus Anda di sini.
                </p>

                <div class="student-info">
                    NIM: <?= e($nim) ?>
                    &nbsp; | &nbsp;
                    Jurusan: <?= e($jurusan) ?>
                </div>

            </div>

            <a href="buat_laporan.php" class="btn-create">
                + Buat laporan
            </a>

        </section>

        <!-- Statistik -->
        <section class="stats-grid">

            <div class="stat-card">

                <div class="stat-title">
                    Total laporan
                </div>

                <div class="stat-number">
                    <?= $totalLaporan ?>
                </div>

                <div class="stat-description">
                    Semua laporan Anda
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-title">
                    Perlu verifikasi
                </div>

                <div class="stat-number">
                    <?= $perluVerifikasi ?>
                </div>

                <div class="stat-description">
                    Menunggu pemeriksaan admin
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-title">
                    Sedang diproses
                </div>

                <div class="stat-number">
                    <?= $sedangDiproses ?>
                </div>

                <div class="stat-description">
                    Ditangani petugas teknis
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-title">
                    Laporan selesai
                </div>

                <div class="stat-number">
                    <?= $laporanSelesai ?>
                </div>

                <div class="stat-description">
                    Perbaikan sudah tuntas
                </div>

            </div>

        </section>

        <!-- Laporan terbaru -->
        <section class="latest-section">

            <div class="section-heading">

                <h2>Laporan terbaru</h2>

                <a href="riwayat_laporan.php">
                    Lihat semua →
                </a>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Laporan</th>
                            <th>Lokasi</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (!empty($laporanTerbaru)): ?>

                        <?php foreach ($laporanTerbaru as $item): ?>

                            <tr>

                                <td>
                                    <div class="report-title">
                                        <?= e($item['judul']) ?>
                                    </div>

                                    <div class="report-id">
                                        FAS-<?= str_pad(
                                            (int)$item['id_laporan'],
                                            4,
                                            '0',
                                            STR_PAD_LEFT
                                        ) ?>
                                    </div>
                                </td>

                                <td>
                                    <?= e($item['lokasi']) ?>
                                </td>

                                <td>
                                    <span class="status <?= kelasStatus($item['status']) ?>">
                                        <?= e($item['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e(formatTanggal($item['tanggal'])) ?>
                                </td>

                                <td>
                                    <a
                                        href="detail_laporan.php?id=<?= (int)$item['id_laporan'] ?>"
                                        class="detail-link"
                                    >
                                        Detail →
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty-data">
                                Anda belum memiliki laporan.
                                <br><br>

                                <a href="buat_laporan.php"
                                   class="detail-link">
                                    Buat laporan sekarang →
                                </a>
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>



