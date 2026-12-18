
<?php
session_start();

require_once "../config/database.php";

// Memeriksa login admin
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
    return htmlspecialchars(
        (string)$nilai,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Mengambil nama admin
$stmt = $pdo->prepare(
    "SELECT nama FROM users WHERE id_user = ?"
);
$stmt->execute([$_SESSION['id_user']]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

$namaAdmin = $admin['nama'] ?? 'Administrator';

// Statistik laporan
$totalLaporan = (int)$pdo->query(
    "SELECT COUNT(*) FROM laporan"
)->fetchColumn();

$menunggu = (int)$pdo->query(
    "SELECT COUNT(*) FROM laporan
     WHERE status = 'Menunggu Verifikasi'"
)->fetchColumn();

$terverifikasi = (int)$pdo->query(
    "SELECT COUNT(*) FROM laporan
     WHERE status = 'Terverifikasi'"
)->fetchColumn();

$diproses = (int)$pdo->query(
    "SELECT COUNT(*) FROM laporan
     WHERE status IN ('Ditugaskan', 'Diproses')"
)->fetchColumn();

$selesai = (int)$pdo->query(
    "SELECT COUNT(*) FROM laporan
     WHERE status = 'Selesai'"
)->fetchColumn();

$totalPetugas = (int)$pdo->query(
    "SELECT COUNT(*) FROM petugas_teknis"
)->fetchColumn();

// Mengambil 5 laporan terbaru
$sql = "SELECT
            laporan.id_laporan,
            laporan.judul,
            laporan.lokasi,
            laporan.tanggal,
            laporan.status,
            mahasiswa.nim,
            users.nama
        FROM laporan
        JOIN mahasiswa
            ON laporan.id_mahasiswa = mahasiswa.id_mahasiswa
        JOIN users
            ON mahasiswa.id_user = users.id_user
        ORDER BY laporan.tanggal DESC
        LIMIT 5";

$stmt = $pdo->query($sql);
$laporanTerbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Warna status
function statusClass($status) {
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
            return '';
    }
}

// Link aksi berdasarkan status
function linkAksi($item) {
    $id = (int)$item['id_laporan'];

    if ($item['status'] === 'Menunggu Verifikasi') {
        return '<a href="detail_laporan.php?id=' . $id . '" class="aksi">Periksa →</a>';
    }

    if ($item['status'] === 'Terverifikasi') {
        return '<a href="tugas_laporan.php" class="aksi">Tugaskan →</a>';
    }

    return '<a href="detail_laporan.php?id=' . $id . '" class="aksi">Detail →</a>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Admin - Kampus Tanggap</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f7f2;
    color: #20372f;
}

/* KONTEN UTAMA */
.main {
    margin-left: 170px;
    min-height: 100vh;
    transition: margin-left .2s ease;
}

.topbar {
    height: 55px;
    background: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 28px;
    font-size: 11px;
    border-bottom: 1px solid #e8ece6;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 14px;
    font-size: 10px;
}

.bell {
    width: 30px;
    height: 30px;
    display: grid;
    place-items: center;
    background: #eef4ed;
    border-radius: 7px;
    color: #244b39;
}

.content {
    width: 100%;
    max-width: 1450px;
    padding: 28px;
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
    font-size: 26px;
    margin-bottom: 7px;
    color: #20372f;
}

.subtitle {
    font-size: 12px;
    color: #78837c;
    margin-bottom: 22px;
    line-height: 1.6;
}

/* STATISTIK */
.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 13px;
    margin-bottom: 20px;
}

.stat-card {
    background: white;
    border: 1px solid #e7ebe5;
    border-radius: 12px;
    padding: 18px;
    min-height: 112px;
}

.stat-card span {
    font-size: 11px;
    color: #58665e;
}

.stat-card h2 {
    font-size: 27px;
    margin: 8px 0;
    color: #20372f;
}

.stat-card small {
    font-size: 10px;
    color: #929b94;
}

/* INFORMASI PETUGAS */
.petugas-info {
    background: #e9f2e6;
    border: 1px solid #dce9d8;
    border-radius: 9px;
    padding: 14px 17px;
    margin-bottom: 24px;
    font-size: 12px;
    color: #345b43;
}

.petugas-info strong {
    font-size: 17px;
    margin-right: 5px;
}

/* JUDUL BAGIAN */
.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 13px;
}

.section-heading h2 {
    font-size: 17px;
}

.section-heading a {
    text-decoration: none;
    color: #27644d;
    font-size: 11px;
    font-weight: bold;
}

/* TABEL */
.table-card {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 12px;
    overflow: hidden;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 680px;
}

thead {
    background: #edf3eb;
}

th {
    text-align: left;
    padding: 14px 12px;
    color: #53665a;
    font-size: 10px;
}

td {
    padding: 13px 12px;
    border-top: 1px solid #e9ece8;
    font-size: 11px;
    color: #58645d;
}

td strong {
    color: #263c31;
    display: block;
    margin-bottom: 4px;
}

td small {
    color: #89938c;
    font-size: 9px;
}

.status {
    display: inline-block;
    border-radius: 20px;
    padding: 5px 9px;
    font-size: 9px;
    font-weight: bold;
    white-space: nowrap;
}

.menunggu {
    background: #fff1d2;
    color: #8a5a08;
}

.terverifikasi {
    background: #e2efff;
    color: #285b8c;
}

.ditugaskan {
    background: #eee8ff;
    color: #6545a0;
}

.diproses {
    background: #e0f0fa;
    color: #24618a;
}

.selesai {
    background: #e1f2e7;
    color: #286b49;
}

.ditolak {
    background: #ffe4e4;
    color: #a33333;
}

.aksi {
    color: #27644d;
    font-weight: bold;
    text-decoration: none;
    white-space: nowrap;
}

.aksi:hover {
    text-decoration: underline;
}

.empty {
    padding: 30px;
    text-align: center;
    color: #87928a;
    font-size: 12px;
}

/* MENU CEPAT */
.quick-menu {
    margin-top: 24px;
}

.quick-menu h2 {
    font-size: 17px;
    margin-bottom: 13px;
}

.quick-links {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.quick-links a {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 10px;
    padding: 17px;
    text-decoration: none;
    color: #244b39;
    font-size: 12px;
    font-weight: bold;
    transition: .2s;
}

.quick-links a:hover {
    background: #eaf3e7;
    transform: translateY(-2px);
}

.quick-links small {
    display: block;
    margin-top: 7px;
    font-weight: normal;
    color: #89938c;
    font-size: 10px;
    line-height: 1.5;
}

/* RESPONSIVE */
@media (max-width: 1000px) {
    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .quick-links {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .main {
        margin-left: 62px;
    }

    .content {
        padding: 18px 13px;
    }

    .topbar {
        padding: 0 13px;
    }

    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }

    .stat-card {
        padding: 12px;
        min-height: 100px;
    }

    .stat-card h2 {
        font-size: 23px;
    }

    .quick-links {
        grid-template-columns: 1fr;
    }

    .page-title {
        font-size: 22px;
    }
}
</style>
</head>

<body>

<?php require_once "sidebar.php"; ?>

<main class="main">

    <header class="topbar">
        <div>Portal fasilitas &nbsp; / &nbsp; Dashboard</div>

        <div class="topbar-right">
            <strong>Admin fasilitas</strong>
            <span class="bell">♧</span>
        </div>
    </header>

    <section class="content">

        <div class="eyebrow">
            ADMIN FASILITAS &nbsp; / &nbsp; RINGKASAN
        </div>

        <h1 class="page-title">Dashboard Admin</h1>

        <p class="subtitle">
            Selamat datang, <?= e($namaAdmin) ?>.
            Pantau laporan dan aktivitas fasilitas kampus di sini.
        </p>

        <!-- STATISTIK -->
        <div class="stats">

            <div class="stat-card">
                <span>Total laporan</span>
                <h2><?= $totalLaporan ?></h2>
                <small>Seluruh laporan mahasiswa</small>
            </div>

            <div class="stat-card">
                <span>Menunggu verifikasi</span>
                <h2><?= $menunggu ?></h2>
                <small>Butuh keputusan admin</small>
            </div>

            <div class="stat-card">
                <span>Terverifikasi</span>
                <h2><?= $terverifikasi ?></h2>
                <small>Siap ditugaskan</small>
            </div>

            <div class="stat-card">
                <span>Sedang diproses</span>
                <h2><?= $diproses ?></h2>
                <small>Ditangani petugas teknis</small>
            </div>

            <div class="stat-card">
                <span>Laporan selesai</span>
                <h2><?= $selesai ?></h2>
                <small>Perbaikan sudah rampung</small>
            </div>

            <div class="stat-card">
                <span>Total petugas teknis</span>
                <h2><?= $totalPetugas ?></h2>
                <small>Petugas terdaftar</small>
            </div>

        </div>

        <!-- INFORMASI PETUGAS -->
        <div class="petugas-info">
            <strong><?= $totalPetugas ?></strong>
            Petugas teknis terdaftar dalam sistem Kampus Tanggap.
        </div>

        <!-- LAPORAN TERBARU -->
        <div class="section-heading">
            <h2>Laporan terbaru</h2>
            <a href="laporan.php">Lihat semua laporan →</a>
        </div>

        <div class="table-card">
            <div class="table-wrapper">

                <table>
                    <thead>
                        <tr>
                            <th>Laporan</th>
                            <th>Pelapor</th>
                            <th>Lokasi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($laporanTerbaru) > 0): ?>

                        <?php foreach ($laporanTerbaru as $item): ?>
                            <tr>
                                <td>
                                    <strong><?= e($item['judul']) ?></strong>
                                    <small>
                                        FAS-<?= str_pad(
                                            (string)$item['id_laporan'],
                                            4,
                                            '0',
                                            STR_PAD_LEFT
                                        ) ?>
                                    </small>
                                </td>

                                <td>
                                    <strong><?= e($item['nama']) ?></strong>
                                    <small><?= e($item['nim']) ?></small>
                                </td>

                                <td><?= e($item['lokasi']) ?></td>

                                <td>
                                    <span class="status <?= e(statusClass($item['status'])) ?>">
                                        <?= e($item['status']) ?>
                                    </span>
                                </td>

                                <td><?= linkAksi($item) ?></td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada laporan dari mahasiswa.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>
        </div>

        <!-- MENU CEPAT -->
        <div class="quick-menu">

            <h2>Menu pengelolaan</h2>

            <div class="quick-links">

                <a href="laporan.php">
                    ☷ &nbsp; Laporan masuk
                    <small>Periksa dan kelola laporan mahasiswa</small>
                </a>

                <a href="petugas.php">
                    ♙ &nbsp; Kelola petugas teknis
                    <small>Lihat daftar petugas teknis</small>
                </a>

                <a href="tugas_laporan.php">
                    ☷ &nbsp; Penugasan petugas
                    <small>Atur penanganan laporan terverifikasi</small>
                </a>

                <a href="rekapitulasi.php">
                    ▥ &nbsp; Rekapitulasi laporan
                    <small>Lihat ringkasan laporan berdasarkan periode dan status</small>
                </a>

            </div>

        </div>

    </section>

</main>

</body>
</html>


