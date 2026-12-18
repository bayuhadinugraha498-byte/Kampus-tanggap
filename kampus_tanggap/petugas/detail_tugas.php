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
     JOIN users ON petugas_teknis.id_user = users.id_user
     WHERE petugas_teknis.id_user = ?"
);
$stmt->execute([$_SESSION['id_user']]);
$petugas = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$petugas) {
    exit("Data petugas tidak ditemukan.");
}

$idPetugas = $petugas['id_petugas'];

// Mengambil ID laporan
$idLaporan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idLaporan || $idLaporan <= 0) {
    header("Location: tugas.php");
    exit;
}

// Mengambil detail laporan yang ditugaskan kepada petugas
$sql = "SELECT
            laporan.*,
            mahasiswa.nim,
            users.nama AS nama_mahasiswa,
            penugasan.catatan_admin,
            penugasan.tanggal_penugasan
        FROM penugasan
        JOIN laporan
            ON penugasan.id_laporan = laporan.id_laporan
        JOIN mahasiswa
            ON laporan.id_mahasiswa = mahasiswa.id_mahasiswa
        JOIN users
            ON mahasiswa.id_user = users.id_user
        WHERE laporan.id_laporan = ?
          AND penugasan.id_petugas = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$idLaporan, $idPetugas]);
$laporan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$laporan) {
    exit("Laporan tidak ditemukan atau bukan tugas Anda.");
}

// Mengambil foto laporan
$stmt = $pdo->prepare(
    "SELECT file_path
     FROM foto_laporan
     WHERE id_laporan = ?"
);
$stmt->execute([$idLaporan]);
$fotos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Menghitung notifikasi belum dibaca
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM notifikasi
     WHERE id_user = ?
       AND status_baca = 'Belum Dibaca'"
);
$stmt->execute([$_SESSION['id_user']]);
$jumlahNotifikasi = (int)$stmt->fetchColumn();

// Membuat token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Informasi status
$status = $laporan['status'];

if ($status === 'Ditugaskan') {
    $judulAksi = 'Mulai Pengerjaan';
} elseif ($status === 'Diproses') {
    $judulAksi = 'Simpan Pembaruan';
} else {
    $judulAksi = '';
}

// Nomor laporan
$nomorLaporan = 'FAS-' . str_pad(
    (string)$laporan['id_laporan'],
    4,
    '0',
    STR_PAD_LEFT
);

// Pesan berhasil
$pesanBerhasil = isset($_GET['pesan'])
    && $_GET['pesan'] === 'berhasil';

// Warna status
$classStatus = 'status-menunggu';

if ($status === 'Ditugaskan') {
    $classStatus = 'status-ditugaskan';
} elseif ($status === 'Diproses') {
    $classStatus = 'status-diproses';
} elseif ($status === 'Selesai') {
    $classStatus = 'status-selesai';
} elseif ($status === 'Ditolak') {
    $classStatus = 'status-ditolak';
} elseif ($status === 'Terverifikasi') {
    $classStatus = 'status-terverifikasi';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Perbarui Penanganan - Kampus Tanggap</title>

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

/* SIDEBAR - SAMA DENGAN DASHBOARD */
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

/* KONTEN DETAIL */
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
    line-height: 1.7;
    margin-bottom: 25px;
}

/* PESAN */
.alert-success {
    background: #e2f3e7;
    color: #246b46;
    border: 1px solid #c9e7d2;
    padding: 13px 16px;
    border-radius: 9px;
    font-size: 12px;
    margin-bottom: 18px;
}

.alert-warning {
    background: #fff4dc;
    color: #8a5a08;
    padding: 13px;
    border-radius: 9px;
    font-size: 12px;
    margin-bottom: 15px;
}

/* GRID DETAIL */
.detail-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.55fr) minmax(280px, .95fr);
    gap: 18px;
    align-items: start;
}

.left-column {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.right-column {
    min-width: 0;
}

/* KARTU */
.card {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 13px;
    padding: 23px;
    box-shadow: 0 3px 12px rgba(24,55,40,.035);
}

.card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 20px;
}

.card-heading h3 {
    font-size: 16px;
    color: #263c31;
}

/* STATUS */
.status {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    white-space: nowrap;
}

.status-diproses {
    background: #e4efff;
    color: #285b8c;
}

.status-ditugaskan {
    background: #eee8ff;
    color: #6545a0;
}

.status-selesai {
    background: #e1f2e7;
    color: #286b49;
}

.status-ditolak {
    background: #ffe4e4;
    color: #a33333;
}

.status-menunggu {
    background: #fff1d2;
    color: #8a5a08;
}

.status-terverifikasi {
    background: #e2efff;
    color: #285b8c;
}

/* INFORMASI LAPORAN */
.info-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    padding-bottom: 17px;
    border-bottom: 1px solid #edf0eb;
    margin-bottom: 17px;
}

.info-item small {
    display: block;
    color: #89938c;
    font-size: 11px;
    margin-bottom: 7px;
}

.info-item strong {
    display: block;
    font-size: 12px;
    color: #263c31;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.description-label {
    font-size: 11px;
    color: #89938c;
    margin-bottom: 8px;
}

.description-text {
    font-size: 12px;
    color: #536158;
    line-height: 1.8;
    overflow-wrap: anywhere;
}

/* FOTO */
.foto-container {
    margin-top: 18px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.foto-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    background: #f6f8f5;
    border: 1px solid #e9eee7;
    border-radius: 9px;
    padding: 12px;
}

.foto-left {
    display: flex;
    align-items: center;
    gap: 11px;
    min-width: 0;
}

.foto-icon {
    width: 35px;
    height: 35px;
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 7px;
    display: grid;
    place-items: center;
    color: #47765f;
    flex-shrink: 0;
}

.foto-name {
    min-width: 0;
}

.foto-name strong {
    display: block;
    font-size: 11px;
    color: #35483c;
    overflow-wrap: anywhere;
}

.foto-name small {
    display: block;
    font-size: 10px;
    color: #89938c;
    margin-top: 4px;
}

.foto-link {
    font-size: 11px;
    color: #27644d;
    text-decoration: none;
    white-space: nowrap;
}

.foto-link:hover {
    text-decoration: underline;
}

.no-foto {
    background: #f6f8f5;
    border-radius: 9px;
    padding: 15px;
    color: #89938c;
    font-size: 11px;
}

/* INFORMASI PENUGASAN */
.assignment-card {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.assignment-item small {
    display: block;
    font-size: 11px;
    color: #89938c;
    margin-bottom: 7px;
}

.assignment-item strong {
    display: block;
    font-size: 12px;
    color: #35483c;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

/* STATUS PENANGANAN */
.status-card {
    margin-bottom: 15px;
}

.status-options {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 18px;
}

.status-option {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    border: 1px solid #e2e8e1;
    border-radius: 9px;
    padding: 13px;
    cursor: pointer;
    transition: .2s;
}

.status-option.selected {
    background: #edf5ef;
    border-color: #b7d2c0;
}

.status-option input {
    margin-top: 3px;
    accent-color: #246b50;
}

.status-option strong {
    display: block;
    font-size: 12px;
    color: #30463a;
    margin-bottom: 5px;
}

.status-option small {
    display: block;
    font-size: 10px;
    color: #78837c;
    line-height: 1.5;
}

.field-label {
    display: block;
    font-size: 11px;
    color: #405348;
    margin-bottom: 8px;
}

.note-input {
    width: 100%;
    min-height: 100px;
    resize: vertical;
    padding: 12px;
    border: 1px solid #e1e7df;
    border-radius: 8px;
    outline: none;
    font-family: Arial, sans-serif;
    font-size: 11px;
    line-height: 1.6;
    color: #35483c;
    background: white;
}

.note-input:focus {
    border-color: #719c81;
}

.note-input::placeholder {
    color: #a2aaa3;
}

.note-help {
    font-size: 10px;
    color: #89938c;
    margin-top: 7px;
    line-height: 1.5;
}

/* TOMBOL */
.submit-button {
    width: 100%;
    padding: 13px;
    margin-top: 15px;
    border: none;
    border-radius: 8px;
    background: #103d31;
    color: white;
    font-size: 12px;
    font-weight: bold;
    cursor: pointer;
    transition: .2s;
}

.submit-button:hover {
    background: #245849;
}

.back-link {
    display: inline-block;
    margin-top: 17px;
    color: #47765f;
    text-decoration: none;
    font-size: 12px;
}

.back-link:hover {
    text-decoration: underline;
}

.completed-box {
    background: #e5f3e8;
    border: 1px solid #cce5d2;
    border-radius: 9px;
    padding: 16px;
    color: #286b49;
    font-size: 12px;
    line-height: 1.8;
}

/* RESPONSIVE */
@media (max-width: 1000px) {
    .detail-grid {
        grid-template-columns: 1fr;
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

    .info-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .assignment-card {
        grid-template-columns: 1fr;
    }

    .card {
        padding: 16px;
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

        <a href="perbarui_penanganan.php" class="active">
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
            Portal fasilitas &nbsp; / &nbsp;
            Perbarui Penanganan &nbsp; / &nbsp;
            Detail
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
            KAMPUS TANGGAP / PETUGAS TEKNIS / <?= e($nomorLaporan) ?>
        </div>

        <h1 class="page-title">
            Perbarui Penanganan
        </h1>

        <p class="subtitle">
            Periksa detail tugas dan simpan perkembangan terbaru untuk mahasiswa.
        </p>

        <?php if ($pesanBerhasil): ?>
            <div class="alert-success">
                Pembaruan status berhasil disimpan dan notifikasi telah dikirim.
            </div>
        <?php endif; ?>

        <div class="detail-grid">

            <!-- KOLOM KIRI -->
            <div class="left-column">

                <!-- INFORMASI LAPORAN -->
                <div class="card">

                    <div class="card-heading">
                        <h3>Informasi Laporan</h3>

                        <span class="status <?= e($classStatus) ?>">
                            ● <?= e($status) ?>
                        </span>
                    </div>

                    <div class="info-grid">

                        <div class="info-item">
                            <small>Lokasi</small>
                            <strong><?= e($laporan['lokasi']) ?></strong>
                        </div>

                        <div class="info-item">
                            <small>Tanggal laporan</small>
                            <strong>
                                <?= e(date('d M Y · H.i', strtotime($laporan['tanggal']))) ?>
                            </strong>
                        </div>

                        <div class="info-item">
                            <small>Pelapor</small>
                            <strong><?= e($laporan['nama_mahasiswa']) ?></strong>
                        </div>

                    </div>

                    <div class="description-label">
                        Deskripsi kerusakan
                    </div>

                    <div class="description-text">
                        <?= nl2br(e($laporan['deskripsi'])) ?>
                    </div>

                    <!-- FOTO LAPORAN -->
                    <div class="foto-container">

                        <?php if (empty($fotos)): ?>

                            <div class="no-foto">
                                Mahasiswa tidak mengunggah foto laporan.
                            </div>

                        <?php else: ?>

                            <?php foreach ($fotos as $foto): ?>

                                <?php
                                $namaFile = basename($foto['file_path']);
                                $urlFoto = "../uploads/laporan/" . rawurlencode($namaFile);
                                ?>

                                <div class="foto-item">

                                    <div class="foto-left">
                                        <div class="foto-icon">▧</div>

                                        <div class="foto-name">
                                            <strong><?= e($namaFile) ?></strong>
                                            <small>Foto kerusakan · Lampiran</small>
                                        </div>
                                    </div>

                                    <a href="<?= e($urlFoto) ?>"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="foto-link">
                                        Lihat foto ↗
                                    </a>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                </div>

                <!-- INFORMASI PENUGASAN -->
                <div class="card assignment-card">

                    <div class="assignment-item">
                        <small>Catatan admin</small>
                        <strong>
                            <?= e($laporan['catatan_admin'] ?? '-') ?>
                        </strong>
                    </div>

                    <div class="assignment-item">
                        <small>Ditugaskan pada</small>
                        <strong>
                            <?= e(date(
                                'd M Y · H.i',
                                strtotime($laporan['tanggal_penugasan'])
                            )) ?>
                        </strong>
                    </div>

                </div>

            </div>

            <!-- KOLOM KANAN -->
            <div class="right-column">

                <div class="card status-card">

                    <div class="card-heading">
                        <h3>Status Penanganan</h3>
                    </div>

                    <?php if ($status === 'Ditugaskan' || $status === 'Diproses'): ?>

                        <form action="proses_status.php" method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e($_SESSION['csrf_token']) ?>"
                            >

                            <input
                                type="hidden"
                                name="id_laporan"
                                value="<?= (int)$laporan['id_laporan'] ?>"
                            >

                            <div class="status-options">

                                <?php if ($status === 'Ditugaskan'): ?>

                                    <label class="status-option selected">

                                        <input
                                            type="radio"
                                            name="status"
                                            value="Diproses"
                                            checked
                                        >

                                        <span>
                                            <strong>Diproses</strong>
                                            <small>
                                                Pemeriksaan atau perbaikan sedang berjalan.
                                            </small>
                                        </span>

                                    </label>

                                <?php elseif ($status === 'Diproses'): ?>

                                    <label class="status-option selected">

                                        <input
                                            type="radio"
                                            name="status"
                                            value="Selesai"
                                            checked
                                        >

                                        <span>
                                            <strong>Selesai</strong>
                                            <small>
                                                Fasilitas sudah bisa digunakan kembali.
                                            </small>
                                        </span>

                                    </label>

                                <?php endif; ?>

                            </div>

                            <label class="field-label" for="keterangan">
                                Catatan perbaikan (opsional)
                            </label>

                            <textarea
                                class="note-input"
                                id="keterangan"
                                name="keterangan"
                                maxlength="1000"
                                placeholder="Tuliskan perkembangan atau hasil perbaikan..."
                            ></textarea>

                            <p class="note-help">
                                Mahasiswa akan menerima notifikasi pembaruan status.
                            </p>

                            <button type="submit" class="submit-button">
                                <?= e($judulAksi) ?> →
                            </button>

                        </form>

                    <?php elseif ($status === 'Selesai'): ?>

                        <div class="completed-box">
                            <strong>✓ Penanganan selesai</strong>
                            <br>
                            Laporan ini sudah ditandai selesai. Tidak ada pembaruan status lagi yang diperlukan.
                        </div>

                    <?php else: ?>

                        <div class="alert-warning">
                            Status laporan saat ini adalah <?= e($status) ?>.
                            Perubahan status belum dapat dilakukan.
                        </div>

                    <?php endif; ?>

                    <a href="tugas.php" class="back-link">
                        ← Kembali ke Daftar Penugasan
                    </a>

                </div>

            </div>

        </div>

    </section>

</main>

</body>
</html>
```
