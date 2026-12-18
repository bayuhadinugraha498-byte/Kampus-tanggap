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

// Mengambil ID laporan
$idLaporan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idLaporan || $idLaporan <= 0) {
    header("Location: tugas.php");
    exit;
}

// Mengambil data petugas
$stmt = $pdo->prepare(
    "SELECT id_petugas, id_user
     FROM petugas_teknis
     WHERE id_user = ?"
);
$stmt->execute([$_SESSION['id_user']]);
$petugas = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$petugas) {
    exit("Data petugas tidak ditemukan.");
}

// Memastikan laporan merupakan tugas petugas
$stmt = $pdo->prepare(
    "SELECT
        laporan.id_laporan,
        laporan.judul,
        laporan.lokasi,
        laporan.status,
        penugasan.id_petugas
     FROM penugasan
     JOIN laporan
        ON penugasan.id_laporan = laporan.id_laporan
     WHERE laporan.id_laporan = ?
       AND penugasan.id_petugas = ?"
);

$stmt->execute([
    $idLaporan,
    $petugas['id_petugas']
]);

$laporan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$laporan) {
    exit("Laporan tidak ditemukan atau bukan tugas Anda.");
}

// Mengambil riwayat pembaruan terbaru
$stmt = $pdo->prepare(
    "SELECT
        status_sebelumnya,
        status_baru,
        keterangan,
        tanggal_perubahan
     FROM riwayat_status
     WHERE id_laporan = ?
     ORDER BY id_riwayat DESC
     LIMIT 1"
);

$stmt->execute([$idLaporan]);
$riwayat = $stmt->fetch(PDO::FETCH_ASSOC);

// Memastikan riwayat terakhir sesuai status laporan
if (!$riwayat || $riwayat['status_baru'] !== $laporan['status']) {
    exit("Data riwayat pembaruan tidak ditemukan.");
}

// Mengambil nama petugas
$stmt = $pdo->prepare(
    "SELECT nama
     FROM users
     WHERE id_user = ?"
);
$stmt->execute([$_SESSION['id_user']]);
$namaPetugas = $stmt->fetchColumn() ?: 'Petugas Teknis';

// Mengambil catatan perbaikan dari riwayat
$keterangan = $riwayat['keterangan'] ?? '';
$catatanPerbaikan = '-';

$penandaCatatan = "Catatan perbaikan: ";

if (strpos($keterangan, $penandaCatatan) !== false) {
    $bagianCatatan = explode($penandaCatatan, $keterangan, 2);
    $catatanPerbaikan = trim($bagianCatatan[1]);

    if ($catatanPerbaikan === '') {
        $catatanPerbaikan = '-';
    }
}

// Nomor laporan
$nomorLaporan = 'FAS-' . str_pad(
    (string)$laporan['id_laporan'],
    4,
    '0',
    STR_PAD_LEFT
);

// Menentukan warna status
$classStatus = 'status-diproses';

if ($laporan['status'] === 'Selesai') {
    $classStatus = 'status-selesai';
} elseif ($laporan['status'] === 'Ditugaskan') {
    $classStatus = 'status-ditugaskan';
}

// Tanggal pembaruan
$tanggalPembaruan = '-';

if (!empty($riwayat['tanggal_perubahan'])) {
    $tanggalPembaruan = date(
        'd M Y · H.i',
        strtotime($riwayat['tanggal_perubahan'])
    );
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pembaruan Tersimpan - Kampus Tanggap</title>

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

/* KONTEN */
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
}

/* ISI */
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

.subtitle {
    font-size: 13px;
    color: #78837c;
    margin-bottom: 24px;
}

/* PESAN BERHASIL */
.success-alert {
    display: flex;
    align-items: center;
    gap: 13px;
    background: #eaf3e5;
    border: 1px solid #dcebd5;
    border-radius: 10px;
    padding: 16px;
    margin-bottom: 20px;
}

.success-icon {
    width: 38px;
    height: 38px;
    background: white;
    border-radius: 9px;
    display: grid;
    place-items: center;
    color: #347453;
    font-size: 20px;
    flex-shrink: 0;
}

.success-alert strong {
    display: block;
    font-size: 13px;
    color: #294a38;
    margin-bottom: 4px;
}

.success-alert small {
    font-size: 11px;
    color: #718075;
}

/* KARTU RINGKASAN */
.summary-card {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 13px;
    padding: 22px;
    box-shadow: 0 3px 12px rgba(24,55,40,.035);
}

.summary-heading {
    padding-bottom: 17px;
    border-bottom: 1px solid #e7ebe5;
    margin-bottom: 18px;
}

.summary-heading h3 {
    font-size: 17px;
    color: #263c31;
    margin-bottom: 6px;
}

.summary-heading p {
    font-size: 12px;
    color: #78837c;
}

/* DETAIL */
.summary-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
    margin-bottom: 18px;
}

.summary-item small {
    display: block;
    color: #78837c;
    font-size: 11px;
    margin-bottom: 8px;
}

.summary-item strong {
    display: block;
    color: #30463a;
    font-size: 13px;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.status-diproses {
    background: #e4efff;
    color: #285b8c;
}

.status-selesai {
    background: #e1f2e7;
    color: #286b49;
}

.status-ditugaskan {
    background: #eee8ff;
    color: #6545a0;
}

/* CATATAN */
.note-section {
    margin-top: 5px;
}

.note-section strong {
    display: block;
    font-size: 12px;
    color: #30463a;
    margin-bottom: 9px;
}

.note-box {
    width: 100%;
    min-height: 44px;
    background: #f5f7f2;
    border: 1px solid #e1e7df;
    border-radius: 8px;
    padding: 12px;
    color: #536158;
    font-size: 12px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

/* TOMBOL */
.action-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 20px;
}

.button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 17px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 12px;
    font-weight: bold;
    transition: .2s;
}

.button-primary {
    background: #103d31;
    color: white;
}

.button-primary:hover {
    background: #245849;
}

.button-secondary {
    background: white;
    color: #30463a;
    border: 1px solid #dfe6dc;
}

.button-secondary:hover {
    background: #f0f5ed;
}

/* RESPONSIVE */
@media (max-width: 850px) {
    .sidebar {
        width: 210px;
    }

    .main {
        margin-left: 210px;
    }

    .content {
        padding: 22px 18px;
    }
}

@media (max-width: 600px) {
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
    .petugas-profile > div:last-child,
    .logout-text {
        display: none;
    }

    .sidebar-menu a {
        justify-content: center;
        padding: 12px 4px;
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

    .breadcrumb {
        font-size: 10px;
    }

    .topbar-right {
        font-size: 10px;
    }

    .content {
        padding: 18px 12px;
    }

    .page-title {
        font-size: 22px;
    }

    .summary-card {
        padding: 15px;
    }

    .summary-grid {
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }

    .action-buttons {
        flex-direction: column;
    }

    .button {
        width: 100%;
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

        <a href="dashboard.php">
            <span class="menu-icon">▦</span>
            <span class="menu-text">Dashboard</span>
        </a>

        <a href="tugas.php">
            <span class="menu-icon">▦</span>
            <span class="menu-text">Daftar Penugasan</span>
        </a>

        <a href="perbarui_penanganan.php">
            <span class="menu-icon">▣</span>
            <span class="menu-text">Perbarui Penanganan</span>
        </a>

        <a href="notifikasi.php" class="active">
            <span class="menu-icon">▤</span>
            <span class="menu-text">Ringkasan Pembaruan</span>
        </a>

    </nav>

    <div class="sidebar-bottom">

        <div class="petugas-profile">
            <div class="profile-icon">♙</div>

            <div>
                <strong><?= e($namaPetugas) ?></strong>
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
            Portal fasilitas &nbsp; / &nbsp;
            Daftar penugasan &nbsp; / &nbsp;
            Konfirmasi
        </div>

        <div class="topbar-right">
            <strong>Petugas teknis</strong>

            <a href="notifikasi.php" class="bell" title="Notifikasi">
                ♧
            </a>
        </div>

    </header>

    <section class="content">

        <div class="eyebrow">
            PETUGAS TEKNIS &nbsp; / &nbsp; <?= e($nomorLaporan) ?>
        </div>

        <h1 class="page-title">
            Pembaruan Tersimpan
        </h1>

        <p class="subtitle">
            Status dan catatan penanganan untuk <?= e($nomorLaporan) ?> sudah disimpan.
        </p>

        <!-- PESAN BERHASIL -->
        <div class="success-alert">

            <div class="success-icon">✓</div>

            <div>
                <strong>Pembaruan berhasil disimpan</strong>
                <small>Mahasiswa akan menerima notifikasi pembaruan.</small>
            </div>

        </div>

        <!-- RINGKASAN PEMBARUAN -->
        <div class="summary-card">

            <div class="summary-heading">
                <h3>Ringkasan Pembaruan</h3>

                <p>
                    <?= e($nomorLaporan) ?>
                    ·
                    <?= e($laporan['judul']) ?>
                </p>
            </div>

            <div class="summary-grid">

                <div class="summary-item">
                    <small>Status penanganan</small>

                    <span class="status <?= e($classStatus) ?>">
                        ● <?= e($laporan['status']) ?>
                    </span>
                </div>

                <div class="summary-item">
                    <small>Lokasi</small>

                    <strong><?= e($laporan['lokasi']) ?></strong>
                </div>

                <div class="summary-item">
                    <small>Tanggal pembaruan</small>

                    <strong><?= e($tanggalPembaruan) ?></strong>
                </div>

                <div class="summary-item">
                    <small>Petugas teknis</small>

                    <strong><?= e($namaPetugas) ?></strong>
                </div>

            </div>

            <div class="note-section">

                <strong>Catatan perbaikan</strong>

                <div class="note-box">
                    <?= nl2br(e($catatanPerbaikan)) ?>
                </div>

            </div>

        </div>

        <!-- TOMBOL -->
        <div class="action-buttons">

            <a href="tugas.php" class="button button-primary">
                ← Kembali ke Daftar Penugasan
            </a>

            <a
                href="detail_tugas.php?id=<?= (int)$laporan['id_laporan'] ?>"
                class="button button-secondary"
            >
                Lihat Detail Tugas
            </a>

        </div>

    </section>

</main>

</body>
</html>
```
