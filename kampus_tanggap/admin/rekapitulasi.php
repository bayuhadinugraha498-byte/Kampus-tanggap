```php
<?php
session_start();

require_once "../config/database.php";

// Pemeriksaan login admin
if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// Fungsi keamanan output
function eRekap($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Filter periode
$periode = $_GET['periode'] ?? date('Y-m');

if (!preg_match('/^\d{4}-\d{2}$/', $periode)) {
    $periode = date('Y-m');
}

// Filter status
$statusFilter = $_GET['status'] ?? 'Semua status';

$daftarStatus = [
    'Menunggu Verifikasi',
    'Terverifikasi',
    'Ditugaskan',
    'Diproses',
    'Selesai',
    'Ditolak'
];

if (
    $statusFilter !== 'Semua status' &&
    !in_array($statusFilter, $daftarStatus, true)
) {
    $statusFilter = 'Semua status';
}

$tanggalMulai = $periode . '-01';
$tanggalSelesai = date(
    'Y-m-d',
    strtotime($tanggalMulai . ' +1 month')
);

// Statistik berdasarkan periode
$sqlStatistik = "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
        SUM(
            CASE
                WHEN status IN ('Ditugaskan', 'Diproses')
                THEN 1 ELSE 0
            END
        ) AS penanganan
    FROM laporan
    WHERE tanggal >= ?
      AND tanggal < ?
";

$stmt = $pdo->prepare($sqlStatistik);
$stmt->execute([$tanggalMulai, $tanggalSelesai]);
$statistik = $stmt->fetch(PDO::FETCH_ASSOC);

$total = (int)($statistik['total'] ?? 0);
$selesai = (int)($statistik['selesai'] ?? 0);
$penanganan = (int)($statistik['penanganan'] ?? 0);

$persentaseSelesai = $total > 0
    ? round(($selesai / $total) * 100)
    : 0;

// Distribusi seluruh status
$sqlDistribusi = "
    SELECT status, COUNT(*) AS jumlah
    FROM laporan
    WHERE tanggal >= ?
      AND tanggal < ?
    GROUP BY status
";

$stmt = $pdo->prepare($sqlDistribusi);
$stmt->execute([$tanggalMulai, $tanggalSelesai]);

$hasilDistribusi = $stmt->fetchAll(PDO::FETCH_ASSOC);

$distribusi = [];

foreach ($daftarStatus as $status) {
    $distribusi[$status] = 0;
}

foreach ($hasilDistribusi as $item) {
    $distribusi[$item['status']] = (int)$item['jumlah'];
}

// Data tabel laporan
$sqlLaporan = "
    SELECT
        laporan.id_laporan,
        laporan.judul,
        laporan.lokasi,
        laporan.tanggal,
        laporan.status,
        users.nama AS nama_mahasiswa
    FROM laporan
    JOIN mahasiswa
        ON laporan.id_mahasiswa = mahasiswa.id_mahasiswa
    JOIN users
        ON mahasiswa.id_user = users.id_user
    WHERE laporan.tanggal >= ?
      AND laporan.tanggal < ?
";

$params = [$tanggalMulai, $tanggalSelesai];

if ($statusFilter !== 'Semua status') {
    $sqlLaporan .= " AND laporan.status = ?";
    $params[] = $statusFilter;
}

$sqlLaporan .= " ORDER BY laporan.tanggal DESC";

$stmt = $pdo->prepare($sqlLaporan);
$stmt->execute($params);
$laporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Warna status
function warnaStatusRekap($status) {
    $warna = [
        'Menunggu Verifikasi' => 'waiting',
        'Terverifikasi' => 'verified',
        'Ditugaskan' => 'assigned',
        'Diproses' => 'processing',
        'Selesai' => 'finished',
        'Ditolak' => 'rejected'
    ];

    return $warna[$status] ?? '';
}

// Nama periode
$namaPeriode = date(
    'd-m-Y',
    strtotime($tanggalMulai)
) . ' sampai ' . date(
    'd-m-Y',
    strtotime($tanggalSelesai . ' -1 day')
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Rekapitulasi Laporan - Kampus Tanggap</title>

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
}

.main {
    margin-left: 190px;
    min-height: 100vh;
}

.topbar {
    height: 58px;
    background: white;
    border-bottom: 1px solid #e8ece5;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 28px;
}

.breadcrumb {
    font-size: 11px;
    color: #78847b;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 15px;
    font-size: 10px;
    font-weight: 700;
}

.notification {
    width: 32px;
    height: 32px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 8px;
    background: #edf3eb;
    color: #214b3b;
    text-decoration: none;
}

.content {
    max-width: 1450px;
    margin: auto;
    padding: 27px 30px;
}

.page-label {
    color: #47725a;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 1.5px;
    margin-bottom: 7px;
}

.page-heading {
    margin-bottom: 20px;
}

.page-heading h1 {
    font-size: 25px;
    margin-bottom: 5px;
}

.page-heading p {
    font-size: 12px;
    color: #78847b;
}

/* FILTER */

.filter-card {
    background: white;
    padding: 14px;
    border: 1px solid #e6eae3;
    border-radius: 12px;
    margin-bottom: 18px;
}

.filter-form {
    display: grid;
    grid-template-columns: 1fr 1fr auto auto;
    gap: 10px;
    align-items: end;
}

.form-group label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 6px;
}

.form-group input,
.form-group select {
    width: 100%;
    height: 38px;
    padding: 0 10px;
    border: 1px solid #dce4dc;
    border-radius: 7px;
    background: white;
    color: #34483b;
    font-size: 11px;
}

.btn {
    height: 38px;
    padding: 0 15px;
    border: none;
    border-radius: 7px;
    background: #103f32;
    color: white;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.btn:hover {
    background: #245849;
}

.btn-light {
    background: white;
    color: #214b3b;
    border: 1px solid #dce4dc;
}

/* STATISTIK */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 18px;
}

.stat-card {
    background: white;
    border: 1px solid #e6eae3;
    border-radius: 12px;
    padding: 15px;
}

.stat-card small {
    color: #78847b;
    font-size: 10px;
}

.stat-card h2 {
    color: #203b31;
    font-size: 26px;
    margin: 3px 0;
}

.stat-card p {
    color: #849087;
    font-size: 10px;
}

/* DISTRIBUSI */

.report-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    align-items: start;
    margin-bottom: 18px;
}

.panel {
    background: white;
    border: 1px solid #e6eae3;
    border-radius: 12px;
    overflow: hidden;
}

.panel-heading {
    padding: 13px 15px;
    border-bottom: 1px solid #e8ece5;
}

.panel-heading h3 {
    font-size: 14px;
}

.panel-heading p {
    color: #849087;
    font-size: 10px;
    margin-top: 3px;
}

.distribution {
    padding: 12px 15px;
}

.bar-row {
    display: grid;
    grid-template-columns: 105px 1fr 20px;
    gap: 8px;
    align-items: center;
    margin: 13px 0;
    font-size: 10px;
}

.bar-track {
    height: 5px;
    background: #f0f2ed;
    border-radius: 10px;
    overflow: hidden;
}

.bar-fill {
    height: 100%;
    border-radius: 10px;
}

.bar-waiting { background: #c39b45; }
.bar-verified { background: #719fc2; }
.bar-assigned { background: #9a86bb; }
.bar-processing { background: #628ba7; }
.bar-finished { background: #398166; }
.bar-rejected { background: #bd7777; }

/* TABEL */

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 11px;
}

thead {
    background: #eaf2e9;
}

th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #e8ece5;
}

th {
    color: #53685b;
    font-size: 10px;
}

td {
    color: #45584b;
}

tbody tr:hover {
    background: #f8faf6;
}

.status {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 20px;
    font-size: 9px;
    font-weight: 700;
    white-space: nowrap;
}

.waiting {
    background: #fff2d5;
    color: #986d1e;
}

.verified {
    background: #e6f0fc;
    color: #356b9c;
}

.assigned {
    background: #eee9fa;
    color: #66518d;
}

.processing {
    background: #e3f1fb;
    color: #316b92;
}

.finished {
    background: #e3f3e9;
    color: #347456;
}

.rejected {
    background: #fae8e8;
    color: #a64f4f;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #849087;
}

.table-wrapper {
    overflow-x: auto;
}

/* RESPONSIVE */

@media (max-width: 1000px) {
    .report-grid {
        grid-template-columns: 1fr;
    }

    .filter-form {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 700px) {
    .main {
        margin-left: 170px;
    }

    .content {
        padding: 18px 12px;
    }

    .topbar {
        padding: 0 12px;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .filter-form {
        grid-template-columns: 1fr;
    }

    .page-heading h1 {
        font-size: 21px;
    }
}

@media print {
    .admin-sidebar,
    .topbar,
    .filter-card,
    .no-print {
        display: none !important;
    }

    .main {
        margin-left: 0;
    }

    body {
        background: white;
    }

    .content {
        padding: 10px;
    }
}
</style>
</head>

<body>

<?php require_once "sidebar.php"; ?>

<main class="main">

    <header class="topbar">
        <div class="breadcrumb">
            Portal fasilitas &nbsp; / &nbsp; Rekapitulasi
        </div>

        <div class="topbar-right">
            <span>Admin fasilitas</span>
            <a href="notifikasi.php" class="notification">♧</a>
        </div>
    </header>

    <section class="content">

        <div class="page-heading">
            <div class="page-label">
                ADMIN FASILITAS &nbsp;/&nbsp; REKAPITULASI
            </div>

            <h1>Rekapitulasi laporan</h1>

            <p>
                Tinjau hasil penanganan berdasarkan periode dan status.
            </p>
        </div>

        <!-- FILTER -->
        <div class="filter-card">
            <form method="GET" class="filter-form">

                <div class="form-group">
                    <label>Periode</label>
                    <input
                        type="month"
                        name="periode"
                        value="<?= eRekap($periode) ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="Semua status">
                            Semua status
                        </option>

                        <?php foreach ($daftarStatus as $status): ?>
                            <option
                                value="<?= eRekap($status) ?>"
                                <?= $statusFilter === $status ? 'selected' : '' ?>
                            >
                                <?= eRekap($status) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn">
                    Terapkan filter
                </button>

                <button
                    type="button"
                    class="btn btn-light no-print"
                    onclick="window.print()"
                >
                    Cetak / ekspor
                </button>

            </form>
        </div>

        <!-- STATISTIK -->
        <div class="stats-grid">

            <div class="stat-card">
                <small>Total laporan</small>
                <h2><?= $total ?></h2>
                <p><?= eRekap($namaPeriode) ?></p>
            </div>

            <div class="stat-card">
                <small>Selesai</small>
                <h2><?= $selesai ?></h2>
                <p><?= $persentaseSelesai ?>% dari total laporan</p>
            </div>

            <div class="stat-card">
                <small>Dalam penanganan</small>
                <h2><?= $penanganan ?></h2>
                <p>
                    <?= $distribusi['Ditugaskan'] ?> ditugaskan ·
                    <?= $distribusi['Diproses'] ?> diproses
                </p>
            </div>

        </div>

        <!-- DISTRIBUSI STATUS -->
        <div class="report-grid">

            <div class="panel">

                <div class="panel-heading">
                    <h3>Distribusi status</h3>
                    <p>Jumlah laporan per tahap</p>
                </div>

                <div class="distribution">

                    <?php
                    $warnaBar = [
                        'Menunggu Verifikasi' => 'bar-waiting',
                        'Terverifikasi' => 'bar-verified',
                        'Ditugaskan' => 'bar-assigned',
                        'Diproses' => 'bar-processing',
                        'Selesai' => 'bar-finished',
                        'Ditolak' => 'bar-rejected'
                    ];
                    ?>

                    <?php foreach ($daftarStatus as $status): ?>

                        <?php
                        $jumlah = $distribusi[$status];
                        $persenBar = $total > 0
                            ? ($jumlah / $total) * 100
                            : 0;
                        ?>

                        <div class="bar-row">

                            <span><?= eRekap($status) ?></span>

                            <div class="bar-track">
                                <div
                                    class="bar-fill <?= $warnaBar[$status] ?>"
                                    style="width: <?= $persenBar ?>%"
                                ></div>
                            </div>

                            <strong><?= $jumlah ?></strong>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

            <!-- TABEL DISTRIBUSI -->
            <div class="panel">

                <div class="panel-heading">
                    <h3>Ringkasan status</h3>
                    <p>Jumlah dan persentase laporan</p>
                </div>

                <div class="table-wrapper">

                    <table>
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Jumlah</th>
                                <th>Porsi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($daftarStatus as $status): ?>

                                <?php
                                $jumlah = $distribusi[$status];

                                $persen = $total > 0
                                    ? round(($jumlah / $total) * 100, 1)
                                    : 0;
                                ?>

                                <tr>
                                    <td>
                                        <span class="status <?= warnaStatusRekap($status) ?>">
                                            <?= eRekap($status) ?>
                                        </span>
                                    </td>

                                    <td><?= $jumlah ?></td>

                                    <td><?= number_format($persen, 1, ',', '.') ?>%</td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>
                    </table>

                </div>

            </div>

        </div>

        <!-- TABEL LAPORAN -->
        <div class="panel">

            <div class="panel-heading">
                <h3>Daftar laporan</h3>
                <p>Rincian laporan sesuai filter yang dipilih</p>
            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Judul laporan</th>
                            <th>Pelapor</th>
                            <th>Lokasi</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($laporan)): ?>

                            <tr>
                                <td colspan="7" class="empty">
                                    Tidak ada laporan pada periode ini.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($laporan as $index => $item): ?>

                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        FAS-<?= str_pad(
                                            (string)$item['id_laporan'],
                                            4,
                                            '0',
                                            STR_PAD_LEFT
                                        ) ?>
                                    </td>

                                    <td><?= eRekap($item['judul']) ?></td>

                                    <td><?= eRekap($item['nama_mahasiswa']) ?></td>

                                    <td><?= eRekap($item['lokasi']) ?></td>

                                    <td>
                                        <?= eRekap(date(
                                            'd-m-Y',
                                            strtotime($item['tanggal'])
                                        )) ?>
                                    </td>

                                    <td>
                                        <span class="status <?= warnaStatusRekap($item['status']) ?>">
                                            <?= eRekap($item['status']) ?>
                                        </span>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </section>

</main>

</body>
</html>
