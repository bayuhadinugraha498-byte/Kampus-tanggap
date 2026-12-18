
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

// Keamanan output
function e($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

// Mengambil ID laporan
$idLaporan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idLaporan) {
    exit("ID laporan tidak valid.");
}

// Mengambil laporan milik mahasiswa yang login
$stmt = $pdo->prepare(
    "SELECT
        laporan.id_laporan,
        laporan.judul,
        laporan.deskripsi,
        laporan.lokasi,
        laporan.tanggal,
        laporan.status,
        laporan.alasan_penolakan
     FROM laporan
     JOIN mahasiswa
        ON laporan.id_mahasiswa = mahasiswa.id_mahasiswa
     WHERE laporan.id_laporan = ?
       AND mahasiswa.id_user = ?"
);

$stmt->execute([$idLaporan, $_SESSION['id_user']]);
$laporan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$laporan) {
    exit("Laporan tidak ditemukan atau Anda tidak memiliki akses.");
}

// Mengambil foto laporan
$stmt = $pdo->prepare(
    "SELECT file_path
     FROM foto_laporan
     WHERE id_laporan = ?"
);
$stmt->execute([$idLaporan]);
$fotos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil riwayat status
$stmt = $pdo->prepare(
    "SELECT
        status_sebelumnya,
        status_baru,
        keterangan,
        tanggal_perubahan
     FROM riwayat_status
     WHERE id_laporan = ?
     ORDER BY tanggal_perubahan DESC, id_riwayat DESC"
);
$stmt->execute([$idLaporan]);
$riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil catatan penugasan
$stmt = $pdo->prepare(
    "SELECT
        penugasan.catatan_admin,
        users.nama AS nama_petugas
     FROM penugasan
     JOIN petugas_teknis
        ON penugasan.id_petugas = petugas_teknis.id_petugas
     JOIN users
        ON petugas_teknis.id_user = users.id_user
     WHERE penugasan.id_laporan = ?
     ORDER BY penugasan.tanggal_penugasan DESC
     LIMIT 1"
);
$stmt->execute([$idLaporan]);
$penugasan = $stmt->fetch(PDO::FETCH_ASSOC);

// Menghitung notifikasi belum dibaca
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM notifikasi
     WHERE id_user = ?
       AND status_baca = 'Belum Dibaca'"
);
$stmt->execute([$_SESSION['id_user']]);
$jumlahNotifikasi = (int)$stmt->fetchColumn();

// Warna status
function warnaStatus($status) {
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

// Format tanggal
function formatTanggal($tanggal) {
    if (!$tanggal) {
        return '-';
    }

    return date('d M Y · H.i', strtotime($tanggal));
}

$nama = $_SESSION['nama'] ?? 'Mahasiswa';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan - Kampus Tanggap</title>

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
            padding: 0 26px;
            border-bottom: 1px solid #edf0e9;
        }

        .breadcrumb {
            font-size: 10px;
            color: #66716a;
        }

        .breadcrumb a {
            color: inherit;
            text-decoration: none;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .role-name {
            font-size: 9px;
            font-weight: 700;
        }

        .notification {
            width: 32px;
            height: 32px;
            background: #edf3eb;
            border-radius: 8px;
            display: flex;
            justify-content: center;
            align-items: center;
            text-decoration: none;
            color: #254c3c;
            position: relative;
        }

        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            min-width: 15px;
            height: 15px;
            padding: 0 4px;
            background: #d94b43;
            color: white;
            border-radius: 20px;
            font-size: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ISI HALAMAN */
        .content {
            padding: 25px 26px;
            max-width: 1450px;
            margin: auto;
        }

        .page-heading {
            margin-bottom: 17px;
        }

        .page-label {
            font-size: 8px;
            color: #47725a;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin-bottom: 5px;
        }

        .page-heading h1 {
            font-size: 24px;
            color: #203b31;
            margin-bottom: 4px;
        }

        .page-heading p {
            color: #78847b;
            font-size: 11px;
        }

        /* GRID DETAIL */
        .detail-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.8fr) minmax(210px, .9fr);
            gap: 15px;
            align-items: start;
        }

        .left-column {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .card,
        .repair-card {
            background: white;
            border: 1px solid #e6eae3;
            border-radius: 11px;
            padding: 15px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding-bottom: 11px;
            border-bottom: 1px solid #e6eae3;
            margin-bottom: 11px;
        }

        .card-title {
            font-size: 13px;
            font-weight: 700;
            color: #263d32;
        }

        /* STATUS */
        .status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status::before {
            content: "";
            display: inline-block;
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: currentColor;
            margin-right: 5px;
            vertical-align: middle;
        }

        .menunggu {
            background: #fff2d8;
            color: #986512;
        }

        .terverifikasi {
            background: #e3f0fb;
            color: #28618d;
        }

        .ditugaskan {
            background: #eee8fb;
            color: #6950a0;
        }

        .diproses {
            background: #e2f0fb;
            color: #28618d;
        }

        .selesai {
            background: #e3f2e8;
            color: #34714c;
        }

        .ditolak {
            background: #fde8e7;
            color: #a83b36;
        }

        /* INFORMASI LAPORAN */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 12px;
            margin-bottom: 13px;
        }

        .info-item small,
        .description small {
            display: block;
            font-size: 9px;
            color: #849087;
            margin-bottom: 3px;
        }

        .info-item strong {
            display: block;
            font-size: 10px;
            color: #34483b;
            line-height: 1.5;
        }

        .description {
            margin-bottom: 12px;
        }

        .description p {
            font-size: 10px;
            color: #45584b;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        /* FOTO */
        .photo-list {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .photo-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: #f6f8f4;
            border: 1px solid #e8eee6;
            border-radius: 8px;
            padding: 8px 10px;
        }

        .photo-left {
            display: flex;
            align-items: center;
            gap: 9px;
            min-width: 0;
        }

        .photo-icon {
            width: 28px;
            height: 28px;
            background: white;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #47725a;
            flex-shrink: 0;
        }

        .photo-name {
            min-width: 0;
        }

        .photo-name strong {
            display: block;
            font-size: 9px;
            color: #34483b;
            overflow-wrap: anywhere;
        }

        .photo-name small {
            display: block;
            font-size: 8px;
            color: #849087;
            margin-top: 3px;
        }

        .photo-link {
            color: #47725a;
            text-decoration: none;
            font-size: 9px;
            font-weight: 700;
            white-space: nowrap;
        }

        .photo-link:hover {
            text-decoration: underline;
        }

        .empty {
            padding: 12px;
            border-radius: 7px;
            background: #f6f8f4;
            color: #849087;
            font-size: 10px;
        }

        /* CATATAN PERBAIKAN */
        .repair-card h3 {
            font-size: 13px;
            margin-bottom: 6px;
        }

        .repair-meta {
            font-size: 9px;
            color: #47725a;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .repair-card p {
            font-size: 10px;
            color: #66716a;
            line-height: 1.6;
        }

        /* RIWAYAT STATUS */
        .history-card .card-title {
            margin-bottom: 12px;
        }

        .history-item {
            padding: 0 0 12px;
            margin-bottom: 12px;
            border-bottom: 1px solid #e6eae3;
        }

        .history-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .history-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 7px;
            margin-bottom: 8px;
        }

        .history-date {
            font-size: 8px;
            color: #78847b;
            white-space: nowrap;
        }

        .history-item p {
            font-size: 9px;
            color: #78847b;
            line-height: 1.5;
        }

        /* ALASAN PENOLAKAN */
        .rejection {
            margin-top: 12px;
            padding: 10px;
            background: #fff3f1;
            border: 1px solid #f4d8d4;
            border-radius: 8px;
        }

        .rejection strong {
            display: block;
            font-size: 10px;
            color: #a83b36;
            margin-bottom: 5px;
        }

        .rejection p {
            font-size: 10px;
            line-height: 1.5;
            color: #85433f;
        }

        /* RESPONSIVE */
        @media (max-width: 800px) {
            .detail-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .main {
                margin-left: 65px;
            }

            .topbar {
                padding: 0 12px;
            }

            .content {
                padding: 16px 12px;
            }

            .info-grid {
                grid-template-columns: 1fr 1fr;
            }

            .page-heading h1 {
                font-size: 20px;
            }

            .photo-item {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<?php
// Menggunakan sidebar bersama seperti halaman mahasiswa lainnya
require_once "sidebar.php";
?>

<main class="main">

    <header class="topbar">

        <div class="breadcrumb">
            Portal fasilitas &nbsp; / &nbsp;
            <a href="riwayat_laporan.php">Laporan saya</a>
            &nbsp; / &nbsp; Detail laporan
        </div>

        <div class="topbar-right">
            <span class="role-name">Mahasiswa</span>

            <a href="notifikasi.php"
               class="notification"
               title="Notifikasi">
                ♧

                <?php if ($jumlahNotifikasi > 0): ?>
                    <span class="notification-count">
                        <?= $jumlahNotifikasi > 99 ? '99+' : $jumlahNotifikasi ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>

    </header>

    <section class="content">

        <div class="page-heading">
            <div class="page-label">
                MAHASISWA &nbsp;/&nbsp; DETAIL LAPORAN
            </div>

            <h1><?= e($laporan['judul']) ?></h1>

            <p>
                <?= e($laporan['lokasi']) ?>
                &nbsp;/&nbsp;
                Laporan FAS-<?= str_pad((string)$laporan['id_laporan'], 4, '0', STR_PAD_LEFT) ?>
            </p>
        </div>

        <div class="detail-layout">

            <div class="left-column">

                <!-- INFORMASI LAPORAN -->
                <div class="card">

                    <div class="card-header">
                        <h3 class="card-title">Informasi laporan</h3>

                        <span class="status <?= warnaStatus($laporan['status']) ?>">
                            <?= e($laporan['status']) ?>
                        </span>
                    </div>

                    <div class="info-grid">

                        <div class="info-item">
                            <small>Lokasi</small>
                            <strong><?= e($laporan['lokasi']) ?></strong>
                        </div>

                        <div class="info-item">
                            <small>Tanggal laporan</small>
                            <strong><?= e(formatTanggal($laporan['tanggal'])) ?></strong>
                        </div>

                        <div class="info-item">
                            <small>Pelapor</small>
                            <strong><?= e($nama) ?></strong>
                        </div>

                    </div>

                    <div class="description">
                        <small>Deskripsi kerusakan</small>
                        <p><?= nl2br(e($laporan['deskripsi'])) ?></p>
                    </div>

                    <?php if (
                        $laporan['status'] === 'Ditolak' &&
                        !empty($laporan['alasan_penolakan'])
                    ): ?>
                        <div class="rejection">
                            <strong>Alasan penolakan</strong>
                            <p><?= nl2br(e($laporan['alasan_penolakan'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <!-- FOTO LAPORAN -->
                    <?php if (!empty($fotos)): ?>

                        <div class="photo-list">

                            <?php foreach ($fotos as $index => $foto): ?>

                                <?php
                                $namaFile = basename($foto['file_path']);
                                $urlFoto = "../uploads/laporan/" . rawurlencode($namaFile);
                                ?>

                                <div class="photo-item">

                                    <div class="photo-left">
                                        <div class="photo-icon">▧</div>

                                        <div class="photo-name">
                                            <strong><?= e($namaFile) ?></strong>
                                            <small>
                                                Foto kerusakan · Lampiran <?= $index + 1 ?>
                                            </small>
                                        </div>
                                    </div>

                                    <a
                                        href="<?= e($urlFoto) ?>"
                                        target="_blank"
                                        class="photo-link"
                                        rel="noopener"
                                    >
                                        Lihat foto ↗
                                    </a>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="empty">
                            Tidak ada foto pada laporan ini.
                        </div>

                    <?php endif; ?>

                </div>

                <!-- CATATAN PERBAIKAN -->
                <div class="repair-card">

                    <h3>Catatan perbaikan</h3>

                    <?php if ($penugasan && !empty($penugasan['catatan_admin'])): ?>

                        <div class="repair-meta">
                            <?= e($penugasan['nama_petugas']) ?>
                            ·
                            <?= e(formatTanggal($laporan['tanggal'])) ?>
                        </div>

                        <p><?= nl2br(e($penugasan['catatan_admin'])) ?></p>

                    <?php elseif ($penugasan): ?>

                        <div class="repair-meta">
                            <?= e($penugasan['nama_petugas']) ?>
                        </div>

                        <p>
                            Laporan telah ditugaskan kepada petugas teknis.
                            Catatan perbaikan belum tersedia.
                        </p>

                    <?php else: ?>

                        <p>
                            Belum ada catatan perbaikan dari petugas teknis.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

            <!-- RIWAYAT STATUS -->
            <aside class="card history-card">

                <h3 class="card-title">Riwayat status</h3>

                <?php if (empty($riwayat)): ?>

                    <div class="empty">
                        Belum ada riwayat perubahan status.
                    </div>

                <?php else: ?>

                    <?php foreach ($riwayat as $item): ?>

                        <div class="history-item">

                            <div class="history-top">

                                <span class="status <?= warnaStatus($item['status_baru']) ?>">
                                    <?= e($item['status_baru']) ?>
                                </span>

                                <span class="history-date">
                                    <?= e(formatTanggal($item['tanggal_perubahan'])) ?>
                                </span>

                            </div>

                            <p>
                                <?php if (!empty($item['keterangan'])): ?>
                                    <?= nl2br(e($item['keterangan'])) ?>
                                <?php else: ?>
                                    Status laporan diperbarui.
                                <?php endif; ?>
                            </p>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </aside>

        </div>

    </section>

</main>

</body>
</html>

