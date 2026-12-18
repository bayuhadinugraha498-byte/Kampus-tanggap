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

// Pencarian dan filter
$cari = trim($_GET['cari'] ?? '');
$filter_status = trim($_GET['status'] ?? '');

// Statistik
$total = (int)$pdo->query(
    "SELECT COUNT(*) FROM laporan"
)->fetchColumn();

$menunggu = (int)$pdo->query(
    "SELECT COUNT(*) FROM laporan WHERE status = 'Menunggu Verifikasi'"
)->fetchColumn();

$terverifikasi = (int)$pdo->query(
    "SELECT COUNT(*) FROM laporan WHERE status = 'Terverifikasi'"
)->fetchColumn();

$selesai = (int)$pdo->query(
    "SELECT COUNT(*) FROM laporan WHERE status = 'Selesai'"
)->fetchColumn();

// Query laporan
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
        WHERE 1=1";

$params = [];

if ($cari !== '') {
    $sql .= " AND (
        laporan.judul LIKE ?
        OR laporan.lokasi LIKE ?
        OR users.nama LIKE ?
        OR mahasiswa.nim LIKE ?
    )";

    $keyword = "%{$cari}%";

    $params = [
        $keyword,
        $keyword,
        $keyword,
        $keyword
    ];
}

$status_valid = [
    'Menunggu Verifikasi',
    'Terverifikasi',
    'Ditugaskan',
    'Diproses',
    'Selesai',
    'Ditolak'
];

if (in_array($filter_status, $status_valid, true)) {
    $sql .= " AND laporan.status = ?";
    $params[] = $filter_status;
}

$sql .= " ORDER BY laporan.tanggal DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$laporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

// Tombol aksi
function tombolAksi($item) {
    $id = (int)$item['id_laporan'];

    if ($item['status'] === 'Menunggu Verifikasi') {
        return '<a class="aksi" href="detail_laporan.php?id='.$id.'">Periksa →</a>';
    }

    if ($item['status'] === 'Terverifikasi') {
        return '<a class="aksi" href="tugas_laporan.php">Tugaskan →</a>';
    }

    return '<a class="aksi" href="detail_laporan.php?id='.$id.'">Detail →</a>';
}

// Halaman aktif
$halamanAktif = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Laporan Masuk - Kampus Tanggap</title>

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

/* SIDEBAR */
.sidebar {
    width: 170px;
    height: 100vh;
    background: #103d31;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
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

.menu-icon {
    width: 17px;
    min-width: 17px;
    text-align: center;
    font-size: 14px;
}

.sidebar-menu a:hover {
    background: rgba(255,255,255,.12);
}

.sidebar-menu a.active {
    background: #d5f58a;
    color: #173e2e;
    font-weight: bold;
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

/* KONTEN */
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
    margin-bottom: 16px;
}

/* TOMBOL REKAPITULASI */
.rekap-button {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 15px;
    margin-bottom: 18px;
    background: #103d31;
    color: white;
    border-radius: 7px;
    text-decoration: none;
    font-size: 11px;
    font-weight: bold;
    transition: .2s;
}

.rekap-button:hover {
    background: #245849;
    color: white;
}

/* STATISTIK */
.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 9px;
    margin-bottom: 16px;
}

.stat-card {
    background: white;
    border: 1px solid #e7ebe5;
    border-radius: 12px;
    padding: 14px;
    min-height: 76px;
}

.stat-card span {
    font-size: 10px;
    color: #58665e;
}

.stat-card h2 {
    font-size: 24px;
    margin: 5px 0;
}

.stat-card small {
    font-size: 9px;
    color: #929b94;
}

/* PENCARIAN */
.toolbar {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 14px;
}

.search-form {
    display: flex;
    gap: 7px;
    flex: 1;
}

.search-form input {
    width: 230px;
    max-width: 100%;
    padding: 10px;
    border: 1px solid #e0e6df;
    border-radius: 7px;
    background: white;
    outline: none;
    font-size: 10px;
}

.search-form button {
    padding: 9px 14px;
    border: none;
    border-radius: 7px;
    background: #164334;
    color: white;
    cursor: pointer;
    font-size: 10px;
}

.filter select {
    padding: 10px;
    border: 1px solid #e0e6df;
    border-radius: 7px;
    background: white;
    font-size: 10px;
    color: #31473c;
}

/* TABEL */
.table-card {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 12px;
    overflow: hidden;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

thead {
    background: #edf3eb;
}

th {
    text-align: left;
    padding: 12px 11px;
    color: #53665a;
    font-size: 9px;
}

td {
    padding: 11px;
    border-top: 1px solid #e9ece8;
    font-size: 10px;
    color: #58645d;
}

td strong {
    color: #263c31;
    display: block;
    margin-bottom: 4px;
    font-size: 10px;
}

td small {
    color: #89938c;
    font-size: 9px;
}

.status {
    display: inline-block;
    border-radius: 20px;
    padding: 5px 8px;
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

.footer-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 14px;
    color: #818b83;
    font-size: 10px;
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

    .stats {
        grid-template-columns: repeat(2, 1fr);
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
        font-size: 15px;
        padding: 12px 4px;
    }

    .main {
        margin-left: 65px;
    }

    .stats {
        grid-template-columns: 1fr 1fr;
    }

    .toolbar {
        flex-direction: column;
    }

    .filter select {
        width: 100%;
    }

    .topbar {
        padding: 0 12px;
    }

    .content {
        padding: 16px;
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

        <a href="laporan.php"
           class="<?= !isset($_GET['status']) ? 'active' : '' ?>">
            <span class="menu-icon">☷</span>
            <span class="menu-text">Laporan Masuk</span>
        </a>

        <a href="laporan.php?status=Menunggu%20Verifikasi"
           class="<?= $filter_status === 'Menunggu Verifikasi' ? 'active' : '' ?>">
            <span class="menu-icon">☷</span>
            <span class="menu-text">Verifikasi Laporan</span>
        </a>

        <a href="laporan.php?status=Ditolak"
           class="<?= $filter_status === 'Ditolak' ? 'active' : '' ?>">
            <span class="menu-icon">☷</span>
            <span class="menu-text">Tolak Laporan</span>
        </a>

        <a href="tugas_laporan.php">
            <span class="menu-icon">☷</span>
            <span class="menu-text">Tugaskan Laporan</span>
        </a>

        <a href="petugas.php">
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
        <div>Portal fasilitas &nbsp; / &nbsp; Laporan masuk</div>

        <div class="topbar-right">
            <strong>Admin fasilitas</strong>
            <span class="bell">♧</span>
        </div>
    </header>

    <section class="content">

        <div class="eyebrow">
            ADMIN FASILITAS &nbsp; / &nbsp; ANTREAN
        </div>

        <h1 class="page-title">Laporan masuk</h1>

        <p class="subtitle">
            Periksa laporan baru, verifikasi bukti kerusakan, dan atur penanganannya.
        </p>

        <a href="rekapitulasi.php" class="rekap-button">
            ▤ &nbsp; Lihat Rekapitulasi
        </a>

        <!-- STATISTIK -->
        <div class="stats">

            <div class="stat-card">
                <span>Total laporan</span>
                <h2><?= $total ?></h2>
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
                <span>Selesai</span>
                <h2><?= $selesai ?></h2>
                <small>Perbaikan rampung</small>
            </div>

        </div>

        <!-- PENCARIAN DAN FILTER -->
        <div class="toolbar">

            <form method="GET" class="search-form">

                <input
                    type="text"
                    name="cari"
                    placeholder="Cari judul, pelapor, atau NIM"
                    value="<?= e($cari) ?>"
                >

                <?php if ($filter_status !== ''): ?>
                    <input type="hidden"
                           name="status"
                           value="<?= e($filter_status) ?>">
                <?php endif; ?>

                <button type="submit">Cari</button>

            </form>

            <form method="GET" class="filter">

                <?php if ($cari !== ''): ?>
                    <input type="hidden"
                           name="cari"
                           value="<?= e($cari) ?>">
                <?php endif; ?>

                <select name="status" onchange="this.form.submit()">
                    <option value="">Semua status</option>

                    <?php foreach ($status_valid as $status): ?>
                        <option
                            value="<?= e($status) ?>"
                            <?= $filter_status === $status ? 'selected' : '' ?>
                        >
                            <?= e($status) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

            </form>

        </div>

        <!-- TABEL LAPORAN -->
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

                    <?php if (count($laporan) > 0): ?>

                        <?php foreach ($laporan as $item): ?>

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

                                <td>
                                    <?= tombolAksi($item) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                Tidak ada laporan yang sesuai.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <div class="footer-info">
            <span>Menampilkan <?= count($laporan) ?> laporan</span>

            <a href="dashboard.php" class="aksi">
                Kembali ke Dashboard →
            </a>
        </div>

    </section>

</main>

</body>
</html>

