```php
<?php
session_start();

require_once "../config/database.php";

// Periksa login
if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

// Pastikan hanya mahasiswa
if (
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'mahasiswa'
) {
    exit("Akses ditolak.");
}

// Ambil data mahasiswa
$stmt = $pdo->prepare(
    "SELECT id_mahasiswa, nim, jurusan
     FROM mahasiswa
     WHERE id_user = ?"
);
$stmt->execute([$_SESSION['id_user']]);
$mahasiswa = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$mahasiswa) {
    exit("Data mahasiswa tidak ditemukan.");
}

// Ambil nama mahasiswa
$stmt = $pdo->prepare(
    "SELECT nama FROM users WHERE id_user = ?"
);
$stmt->execute([$_SESSION['id_user']]);
$nama = $stmt->fetchColumn();

// Ambil riwayat laporan
$stmt = $pdo->prepare(
    "SELECT id_laporan, judul, lokasi, tanggal, status
     FROM laporan
     WHERE id_mahasiswa = ?
     ORDER BY tanggal DESC"
);
$stmt->execute([$mahasiswa['id_mahasiswa']]);
$laporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung jumlah laporan
$total_laporan = count($laporan);

// Hitung notifikasi belum dibaca
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM notifikasi
     WHERE id_user = ?
     AND status_baca = 'Belum Dibaca'"
);
$stmt->execute([$_SESSION['id_user']]);
$jumlah_notifikasi = (int) $stmt->fetchColumn();

// Keamanan output
function e($nilai) {
    return htmlspecialchars(
        (string) $nilai,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Kelas warna status
function kelasStatus($status) {
    switch ($status) {
        case 'Menunggu Verifikasi':
            return 'menunggu';

        case 'Terverifikasi':
            return 'terverifikasi';

        case 'Ditugaskan':
            return 'ditugaskan';

        case 'Diproses':
            return 'diproses';

        case 'Selesai':
            return 'selesai';

        case 'Ditolak':
            return 'ditolak';

        default:
            return 'menunggu';
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan Saya - Kampus Tanggap</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            background: #f5f7f1;
            color: #203b31;
            min-height: 100vh;
        }

        /* KONTEN UTAMA */
        .main {
            margin-left: 170px;
            min-height: 100vh;
        }

        /* HEADER */
        .topbar {
            height: 57px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            border-bottom: 1px solid #edf0e9;
        }

        .breadcrumb {
            font-size: 11px;
            color: #66716a;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .role-name {
            font-size: 10px;
            font-weight: 700;
        }

        .notification {
            position: relative;
            width: 31px;
            height: 31px;
            background: #edf3eb;
            border-radius: 8px;
            display: flex;
            justify-content: center;
            align-items: center;
            text-decoration: none;
            color: #254c3c;
        }

        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc5555;
            color: white;
            font-size: 8px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ISI HALAMAN */
        .content {
            padding: 27px 30px;
            max-width: 1500px;
            margin: auto;
        }

        /* BANNER */
        .hero {
            background: #123b30;
            color: white;
            border-radius: 13px;
            padding: 22px 20px;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .hero-label {
            font-size: 9px;
            color: #d7f18d;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin-bottom: 6px;
        }

        .hero h1 {
            font-size: 27px;
            margin-bottom: 5px;
        }

        .hero p {
            font-size: 11px;
            color: #d1dfd6;
            line-height: 1.6;
        }

        .btn-buat {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #d7f18d;
            color: #173b2f;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }

        .btn-buat:hover {
            background: #c5e875;
        }

        /* INFORMASI LAPORAN */
        .info-card {
            background: white;
            border: 1px solid #e6eae3;
            border-radius: 11px;
            padding: 15px;
            margin-bottom: 15px;
        }

        .info-card p {
            font-size: 11px;
            color: #58645c;
        }

        .info-card h2 {
            font-size: 25px;
            color: #193b31;
            margin-top: 7px;
        }

        /* JUDUL TABEL */
        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 22px 0 12px;
        }

        .section-heading h3 {
            font-size: 15px;
            color: #203b31;
        }

        .section-heading span {
            font-size: 10px;
            color: #87918a;
        }

        /* TABEL */
        .table-container {
            background: white;
            border: 1px solid #e5eae2;
            border-radius: 12px;
            overflow: hidden;
        }

        .table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        .tabel-laporan {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        .tabel-laporan thead {
            background: #eaf1e8;
        }

        .tabel-laporan th {
            padding: 13px 12px;
            text-align: left;
            color: #52645a;
            font-size: 10px;
            font-weight: 700;
        }

        .tabel-laporan td {
            padding: 14px 12px;
            border-top: 1px solid #edf0eb;
            font-size: 10px;
            color: #69736c;
        }

        .tabel-laporan tbody tr:hover {
            background: #fafcf8;
        }

        .laporan-title {
            display: block;
            color: #263d32;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        /* STATUS */
        .status {
            display: inline-block;
            padding: 5px 8px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status::before {
            content: "";
            display: inline-block;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            margin-right: 5px;
            background: currentColor;
            vertical-align: middle;
        }

        .menunggu {
            background: #fff3d5;
            color: #95630b;
        }

        .terverifikasi,
        .ditugaskan {
            background: #e8f0ff;
            color: #3265a3;
        }

        .diproses {
            background: #e5f2ff;
            color: #28649a;
        }

        .selesai {
            background: #e5f3e9;
            color: #39734d;
        }

        .ditolak {
            background: #fde9e8;
            color: #a43c38;
        }

        /* TOMBOL DETAIL */
        .btn-detail {
            color: #32644e;
            font-weight: 700;
            text-decoration: none;
            font-size: 10px;
            white-space: nowrap;
        }

        .btn-detail:hover {
            color: #173b2f;
            text-decoration: underline;
        }

        /* KOSONG */
        .empty {
            padding: 40px 15px;
            text-align: center;
            color: #87918a;
            font-size: 11px;
        }

        .empty-icon {
            font-size: 32px;
            margin-bottom: 10px;
        }

        /* RESPONSIVE */
        @media (max-width: 900px) {
            .content {
                padding: 20px;
            }
        }

        @media (max-width: 600px) {
            .main {
                margin-left: 65px;
            }

            .topbar {
                padding: 0 14px;
            }

            .content {
                padding: 15px;
            }

            .hero {
                align-items: flex-start;
                flex-direction: column;
            }

            .hero h1 {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<?php
// Memanggil sidebar mahasiswa bersama
require_once "sidebar.php";
?>

<main class="main">

    <!-- HEADER -->
    <header class="topbar">

        <div class="breadcrumb">
            Portal fasilitas &nbsp; / &nbsp; Laporan saya
        </div>

        <div class="topbar-right">

            <span class="role-name">Mahasiswa</span>

            <a href="notifikasi.php"
               class="notification"
               title="Notifikasi">

                ♧

                <?php if ($jumlah_notifikasi > 0): ?>
                    <span class="notification-count">
                        <?= $jumlah_notifikasi > 9 ? '9+' : $jumlah_notifikasi ?>
                    </span>
                <?php endif; ?>

            </a>

        </div>

    </header>

    <!-- ISI HALAMAN -->
    <section class="content">

        <!-- BANNER -->
        <div class="hero">

            <div>
                <div class="hero-label">
                    PORTAL MAHASISWA &nbsp;/&nbsp; FASILITAS KAMPUS
                </div>

                <h1>Laporan saya</h1>

                <p>
                    Buat laporan kerusakan fasilitas dan pantau
                    perkembangannya di sini.
                </p>
            </div>

            <a href="buat_laporan.php" class="btn-buat">
                ＋ Buat laporan
            </a>

        </div>

        <!-- TOTAL LAPORAN -->
        <div class="info-card">

            <p>Total laporan Anda</p>

            <h2><?= $total_laporan ?></h2>

        </div>

        <!-- DAFTAR LAPORAN -->
        <div class="section-heading">

            <h3>Daftar laporan</h3>

            <span>
                Menampilkan <?= $total_laporan ?> laporan
            </span>

        </div>

        <div class="table-container">

            <?php if (count($laporan) > 0): ?>

                <div class="table-scroll">

                    <table class="tabel-laporan">

                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Laporan</th>
                                <th>Lokasi</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($laporan as $i => $item): ?>

                                <tr>

                                    <td>
                                        <?= $i + 1 ?>
                                    </td>

                                    <td>
                                        <span class="laporan-title">
                                            <?= e($item['judul']) ?>
                                        </span>

                                        <span style="font-size:9px;color:#87918a;">
                                            FAS-<?= str_pad(
                                                (string) $item['id_laporan'],
                                                4,
                                                '0',
                                                STR_PAD_LEFT
                                            ) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= e($item['lokasi']) ?>
                                    </td>

                                    <td>
                                        <?= e(date(
                                            'd M Y',
                                            strtotime($item['tanggal'])
                                        )) ?>
                                    </td>

                                    <td>
                                        <span class="status <?= e(kelasStatus($item['status'])) ?>">
                                            <?= e($item['status']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a
                                            href="detail_laporan.php?id=<?= (int) $item['id_laporan'] ?>"
                                            class="btn-detail"
                                        >
                                            Detail →
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty">

                    <div class="empty-icon">▤</div>

                    <strong>Belum ada laporan</strong>

                    <p style="margin-top:8px;">
                        Anda belum mengirim laporan fasilitas kampus.
                    </p>

                    <br>

                    <a href="buat_laporan.php" class="btn-buat">
                        ＋ Buat laporan pertama
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </section>

</main>

</body>
</html>
```
