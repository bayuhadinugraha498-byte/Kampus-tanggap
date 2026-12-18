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

// Membuat token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Mengambil data petugas
$stmt = $pdo->prepare(
    "SELECT id_petugas
     FROM petugas_teknis
     WHERE id_user = ?"
);
$stmt->execute([$_SESSION['id_user']]);
$petugas = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$petugas) {
    exit("Data petugas teknis tidak ditemukan.");
}

$idPetugas = (int)$petugas['id_petugas'];

// Mengambil ID laporan dari URL
$idLaporan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Jika menu dibuka tanpa ID, pilih tugas aktif terbaru
if (!$idLaporan) {
    $stmt = $pdo->prepare(
        "SELECT l.id_laporan
         FROM penugasan p
         JOIN laporan l ON p.id_laporan = l.id_laporan
         WHERE p.id_petugas = ?
           AND l.status IN ('Ditugaskan', 'Diproses')
         ORDER BY p.tanggal_penugasan DESC
         LIMIT 1"
    );
    $stmt->execute([$idPetugas]);
    $idLaporan = $stmt->fetchColumn();
}

// Mengambil detail laporan yang ditugaskan kepada petugas
$laporan = null;

if ($idLaporan) {
    $stmt = $pdo->prepare(
        "SELECT
            l.id_laporan,
            l.judul,
            l.deskripsi,
            l.lokasi,
            l.tanggal,
            l.status,
            m.nim,
            u.nama AS nama_mahasiswa,
            p.tanggal_penugasan,
            p.catatan_admin
         FROM penugasan p
         JOIN laporan l
            ON p.id_laporan = l.id_laporan
         JOIN mahasiswa m
            ON l.id_mahasiswa = m.id_mahasiswa
         JOIN users u
            ON m.id_user = u.id_user
         WHERE p.id_petugas = ?
           AND l.id_laporan = ?
         LIMIT 1"
    );

    $stmt->execute([$idPetugas, $idLaporan]);
    $laporan = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Mengambil foto laporan
$fotos = [];

if ($laporan) {
    $stmt = $pdo->prepare(
        "SELECT file_path
         FROM foto_laporan
         WHERE id_laporan = ?"
    );
    $stmt->execute([$idLaporan]);
    $fotos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Mengambil jumlah notifikasi belum dibaca
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM notifikasi
     WHERE id_user = ?
       AND status_baca = 'Belum Dibaca'"
);
$stmt->execute([$_SESSION['id_user']]);
$jumlahNotifikasi = (int)$stmt->fetchColumn();

$pesanBerhasil = isset($_GET['pesan']) &&
    $_GET['pesan'] === 'berhasil';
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
    z-index: 10;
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
}

.sidebar-brand strong {
    font-size: 11px;
}

.sidebar-brand small {
    display: block;
    font-size: 8px;
    margin-top: 4px;
}

.sidebar-label {
    font-size: 9px;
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
    padding: 10px 8px;
    min-height: 37px;
    color: #e0eee7;
    text-decoration: none;
    font-size: 10px;
    border-radius: 7px;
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
    text-align: center;
    flex-shrink: 0;
}

.notification-badge {
    margin-left: auto;
    background: #d5f58a;
    color: #173e2e;
    border-radius: 20px;
    padding: 3px 5px;
    font-size: 9px;
}

.sidebar-bottom {
    margin-top: auto;
    font-size: 10px;
}

.logout-link {
    color: white;
    text-decoration: none;
}

.main {
    margin-left: 170px;
    min-height: 100vh;
}

.topbar {
    height: 51px;
    background: white;
    border-bottom: 1px solid #e8ece6;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 25px;
}

.breadcrumb {
    font-size: 10px;
    color: #78837c;
}

.bell {
    position: relative;
    text-decoration: none;
    color: #174c3a;
    background: #eef4ed;
    border-radius: 8px;
    padding: 8px 10px;
}

.bell-count {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #dc5656;
    color: white;
    border-radius: 20px;
    padding: 2px 5px;
    font-size: 8px;
}

.content {
    max-width: 1400px;
    margin: auto;
    padding: 30px;
}

.eyebrow {
    color: #527c65;
    font-size: 10px;
    font-weight: bold;
    letter-spacing: 1.5px;
    margin-bottom: 10px;
}

.page-title {
    font-size: 30px;
    margin-bottom: 8px;
}

.description {
    color: #78837c;
    font-size: 13px;
    margin-bottom: 25px;
}

.success {
    background: #e0f2e7;
    color: #267448;
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 12px;
}

.layout {
    display: grid;
    grid-template-columns: minmax(0, 1.7fr) minmax(300px, .9fr);
    gap: 22px;
    align-items: start;
}

.left-column {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.card {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 14px;
    padding: 25px;
    box-shadow: 0 3px 12px rgba(24,55,40,.035);
}

.card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 20px;
}

.card-heading h2 {
    font-size: 19px;
}

.status-badge {
    display: inline-block;
    border-radius: 20px;
    padding: 7px 12px;
    font-size: 11px;
    font-weight: bold;
    background: #eee5ff;
    color: #6848a5;
}

.status-badge.diproses {
    background: #dcecff;
    color: #205a9b;
}

.information {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    border-bottom: 1px solid #edf0ed;
    padding-bottom: 20px;
    margin-bottom: 20px;
}

.info-label {
    display: block;
    color: #89938c;
    font-size: 12px;
    margin-bottom: 7px;
}

.info-value {
    font-size: 13px;
    font-weight: bold;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.section-label {
    color: #89938c;
    font-size: 12px;
    margin-bottom: 9px;
}

.description-text {
    font-size: 13px;
    line-height: 1.7;
    white-space: pre-line;
    overflow-wrap: anywhere;
}

.photo-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 20px;
}

.photo-item {
    background: #f5f8f4;
    border: 1px solid #e5ebe4;
    border-radius: 10px;
    padding: 13px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.photo-name {
    font-size: 12px;
    font-weight: bold;
    overflow-wrap: anywhere;
}

.photo-link {
    color: #23664e;
    text-decoration: none;
    font-size: 12px;
    white-space: nowrap;
}

.admin-note {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.admin-note strong {
    display: block;
    font-size: 13px;
    margin-top: 8px;
    overflow-wrap: anywhere;
}

.status-card h2 {
    font-size: 19px;
    margin-bottom: 18px;
}

.current-status {
    background: #edf5ef;
    border: 1px solid #bfd4c5;
    border-radius: 10px;
    padding: 14px;
    margin-bottom: 18px;
}

.current-status strong {
    font-size: 13px;
}

.current-status p {
    color: #78837c;
    font-size: 11px;
    margin-top: 5px;
}

.form-label {
    display: block;
    font-size: 12px;
    font-weight: bold;
    margin-bottom: 10px;
}

.status-option {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    border: 1px solid #e2e7e1;
    border-radius: 10px;
    padding: 13px;
    margin-bottom: 10px;
    cursor: pointer;
}

.status-option:has(input:checked) {
    background: #edf5ef;
    border-color: #a9c8b4;
}

.status-option input {
    margin-top: 3px;
    accent-color: #23664e;
}

.status-option strong {
    display: block;
    font-size: 13px;
}

.status-option small {
    display: block;
    color: #78837c;
    font-size: 11px;
    margin-top: 4px;
    line-height: 1.5;
}

textarea {
    width: 100%;
    min-height: 120px;
    resize: vertical;
    padding: 13px;
    border: 1px solid #dce3dc;
    border-radius: 9px;
    font-family: Arial, sans-serif;
    font-size: 13px;
    margin-top: 8px;
    margin-bottom: 12px;
}

textarea:focus {
    outline: none;
    border-color: #5c9878;
}

.helper {
    color: #89938c;
    font-size: 11px;
    line-height: 1.6;
    margin-bottom: 17px;
}

.submit-btn {
    display: block;
    width: 100%;
    border: none;
    border-radius: 9px;
    padding: 14px;
    background: #103d31;
    color: white;
    font-size: 13px;
    font-weight: bold;
    cursor: pointer;
}

.submit-btn:hover {
    background: #23664e;
}

.back-link {
    display: inline-block;
    margin-top: 18px;
    color: #527c65;
    text-decoration: none;
    font-size: 12px;
}

.empty-card {
    background: white;
    padding: 35px;
    border-radius: 12px;
    text-align: center;
    color: #78837c;
    line-height: 1.8;
}

@media (max-width: 950px) {
    .layout {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 700px) {
    .sidebar {
        width: 65px;
        padding: 15px 6px;
    }

    .sidebar-brand > div:last-child,
    .sidebar-label,
    .sidebar-menu .menu-text,
    .sidebar-bottom .logout-text {
        display: none;
    }

    .sidebar-brand {
        justify-content: center;
    }

    .sidebar-menu a {
        justify-content: center;
        padding: 12px 4px;
    }

    .main {
        margin-left: 65px;
    }

    .content {
        padding: 20px 12px;
    }

    .information {
        grid-template-columns: 1fr;
        gap: 13px;
    }

    .admin-note {
        grid-template-columns: 1fr;
    }

    .card {
        padding: 17px;
    }

    .page-title {
        font-size: 24px;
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

        <a href="tugas.php">
            <span class="menu-icon">▤</span>
            <span class="menu-text">Daftar Penugasan</span>
        </a>

        <a href="perbarui_penanganan.php" class="active">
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
            Kampus Tanggap / Petugas Teknis / Perbarui Penanganan
        </div>

        <a href="notifikasi.php" class="bell" title="Notifikasi">
            ♧
            <?php if ($jumlahNotifikasi > 0): ?>
                <span class="bell-count">
                    <?= $jumlahNotifikasi > 99 ? '99+' : $jumlahNotifikasi ?>
                </span>
            <?php endif; ?>
        </a>
    </header>

    <section class="content">

        <div class="eyebrow">
            KAMPUS TANGGAP / PETUGAS TEKNIS
            <?php if ($laporan): ?>
                / LAPORAN #<?= (int)$laporan['id_laporan'] ?>
            <?php endif; ?>
        </div>

        <h1 class="page-title">Perbarui Penanganan</h1>

        <p class="description">
            Periksa detail tugas dan simpan perkembangan terbaru untuk mahasiswa.
        </p>

        <?php if ($pesanBerhasil): ?>
            <div class="success">
                Pembaruan penanganan berhasil disimpan.
            </div>
        <?php endif; ?>

        <?php if (!$laporan): ?>

            <div class="empty-card">
                <strong>Tidak ada tugas yang perlu diperbarui.</strong>
                <p>Silakan periksa kembali daftar penugasan Anda.</p>
                <a href="tugas.php" class="back-link">
                    ← Kembali ke Daftar Penugasan
                </a>
            </div>

        <?php elseif (!in_array($laporan['status'], ['Ditugaskan', 'Diproses'], true)): ?>

            <div class="empty-card">
                <strong>Laporan ini tidak membutuhkan pembaruan lagi.</strong>
                <p>Status laporan saat ini: <?= e($laporan['status']) ?></p>
                <a href="tugas.php" class="back-link">
                    ← Kembali ke Daftar Penugasan
                </a>
            </div>

        <?php else: ?>

            <div class="layout">

                <div class="left-column">

                    <section class="card">

                        <div class="card-heading">
                            <h2>Informasi Laporan</h2>

                            <span class="status-badge <?= $laporan['status'] === 'Diproses' ? 'diproses' : '' ?>">
                                ● <?= e($laporan['status']) ?>
                            </span>
                        </div>

                        <div class="information">

                            <div>
                                <span class="info-label">Lokasi</span>
                                <div class="info-value">
                                    <?= e($laporan['lokasi']) ?>
                                </div>
                            </div>

                            <div>
                                <span class="info-label">Tanggal laporan</span>
                                <div class="info-value">
                                    <?= e(date('d M Y · H.i', strtotime($laporan['tanggal']))) ?>
                                </div>
                            </div>

                            <div>
                                <span class="info-label">Pelapor</span>
                                <div class="info-value">
                                    <?= e($laporan['nama_mahasiswa']) ?>
                                </div>
                            </div>

                        </div>

                        <div>
                            <div class="section-label">Deskripsi kerusakan</div>
                            <div class="description-text">
                                <?= e($laporan['deskripsi']) ?>
                            </div>
                        </div>

                        <?php if (count($fotos) > 0): ?>
                            <div class="photo-list">

                                <?php foreach ($fotos as $foto): ?>
                                    <?php
                                    $pathFoto = trim($foto['file_path']);
                                    $namaFoto = basename($pathFoto);

                                    // Mendukung path yang disimpan sebagai uploads/laporan/...
                                    if (strpos($pathFoto, 'uploads/') === 0) {
                                        $urlFoto = '../' . $pathFoto;
                                    } else {
                                        $urlFoto = '../uploads/laporan/' . $namaFoto;
                                    }
                                    ?>

                                    <div class="photo-item">
                                        <div>
                                            <div class="photo-name">
                                                <?= e($namaFoto) ?>
                                            </div>
                                            <span class="info-label">
                                                Foto kerusakan · Lampiran
                                            </span>
                                        </div>

                                        <a
                                            class="photo-link"
                                            href="<?= e($urlFoto) ?>"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            Lihat foto ↗
                                        </a>
                                    </div>
                                <?php endforeach; ?>

                            </div>
                        <?php endif; ?>

                    </section>

                    <section class="card admin-note">

                        <div>
                            <span class="info-label">Catatan admin</span>
                            <strong>
                                <?= $laporan['catatan_admin'] !== null &&
                                    $laporan['catatan_admin'] !== ''
                                    ? e($laporan['catatan_admin'])
                                    : 'Tidak ada catatan admin' ?>
                            </strong>
                        </div>

                        <div>
                            <span class="info-label">Ditugaskan pada</span>
                            <strong>
                                <?= e(date('d M Y · H.i', strtotime($laporan['tanggal_penugasan']))) ?>
                            </strong>
                        </div>

                    </section>

                </div>

                <section class="card status-card">

                    <h2>Status Penanganan</h2>

                    <div class="current-status">
                        <strong>● Status saat ini: <?= e($laporan['status']) ?></strong>
                        <p>
                            <?php if ($laporan['status'] === 'Ditugaskan'): ?>
                                Tugas telah diberikan dan menunggu pengerjaan.
                            <?php else: ?>
                                Pemeriksaan atau perbaikan sedang berjalan.
                            <?php endif; ?>
                        </p>
                    </div>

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

                        <label class="form-label">
                            Pembaruan status berikutnya
                        </label>

                        <?php if ($laporan['status'] === 'Ditugaskan'): ?>

                            <label class="status-option">
                                <input
                                    type="radio"
                                    name="status"
                                    value="Diproses"
                                    checked
                                    required
                                >
                                <span>
                                    <strong>Diproses</strong>
                                    <small>
                                        Pemeriksaan atau perbaikan mulai dikerjakan.
                                    </small>
                                </span>
                            </label>

                        <?php elseif ($laporan['status'] === 'Diproses'): ?>

                            <label class="status-option">
                                <input
                                    type="radio"
                                    name="status"
                                    value="Selesai"
                                    checked
                                    required
                                >
                                <span>
                                    <strong>Selesai</strong>
                                    <small>
                                        Fasilitas sudah diperbaiki dan dapat digunakan kembali.
                                    </small>
                                </span>
                            </label>

                        <?php endif; ?>

                        <label class="form-label" for="keterangan">
                            Catatan perbaikan (opsional)
                        </label>

                        <textarea
                            id="keterangan"
                            name="keterangan"
                            maxlength="1000"
                            placeholder="Tuliskan perkembangan atau hasil perbaikan..."
                        ></textarea>

                        <p class="helper">
                            Mahasiswa akan menerima notifikasi pembaruan status.
                        </p>

                        <button type="submit" class="submit-btn">
                            Simpan Pembaruan →
                        </button>

                    </form>

                    <a href="tugas.php" class="back-link">
                        ← Kembali ke Daftar Penugasan
                    </a>

                </section>

            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
```