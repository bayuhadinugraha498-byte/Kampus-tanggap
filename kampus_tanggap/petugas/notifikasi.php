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

// Fungsi keamanan output
function e($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

// Membuat token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Proses menandai notifikasi sudah dibaca
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $idNotifikasi = filter_input(
        INPUT_POST,
        'id_notifikasi',
        FILTER_VALIDATE_INT
    );

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        exit("Permintaan tidak valid. Silakan muat ulang halaman.");
    }

    if ($idNotifikasi) {
        $stmt = $pdo->prepare(
            "UPDATE notifikasi
             SET status_baca = 'Sudah Dibaca'
             WHERE id_notifikasi = ?
               AND id_user = ?"
        );

        $stmt->execute([
            $idNotifikasi,
            $_SESSION['id_user']
        ]);
    }

    header("Location: notifikasi.php");
    exit;
}

// Mengambil data petugas
$stmt = $pdo->prepare(
    "SELECT users.nama, petugas_teknis.spesialisasi
     FROM users
     JOIN petugas_teknis
        ON users.id_user = petugas_teknis.id_user
     WHERE users.id_user = ?"
);

$stmt->execute([$_SESSION['id_user']]);
$petugas = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$petugas) {
    exit("Data petugas teknis tidak ditemukan.");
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

// Mengambil seluruh notifikasi petugas
$stmt = $pdo->prepare(
    "SELECT
        notifikasi.id_notifikasi,
        notifikasi.id_laporan,
        notifikasi.pesan,
        notifikasi.status_baca,
        notifikasi.tanggal_notifikasi,
        laporan.judul,
        laporan.status AS status_laporan,
        laporan.lokasi
     FROM notifikasi
     LEFT JOIN laporan
        ON notifikasi.id_laporan = laporan.id_laporan
     WHERE notifikasi.id_user = ?
     ORDER BY notifikasi.tanggal_notifikasi DESC"
);

$stmt->execute([$_SESSION['id_user']]);
$notifikasi = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Ringkasan Pembaruan - Kampus Tanggap</title>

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
    width: 210px;
    height: 100vh;
    background: #103d31;
    color: white;
    position: fixed;
    top: 0;
    left: 0;
    padding: 20px 16px;
    display: flex;
    flex-direction: column;
    z-index: 100;
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 35px;
}

.brand-icon {
    width: 38px;
    height: 38px;
    background: #d5f58a;
    color: #174c3a;
    border-radius: 9px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    font-size: 19px;
}

.sidebar-brand strong {
    font-size: 14px;
}

.sidebar-brand small {
    display: block;
    font-size: 9px;
    letter-spacing: 1px;
    margin-top: 4px;
}

.sidebar-label {
    font-size: 10px;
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
    gap: 10px;
    min-height: 42px;
    padding: 10px;
    color: #e0eee7;
    text-decoration: none;
    font-size: 12px;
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
    width: 19px;
    min-width: 19px;
    text-align: center;
    font-size: 15px;
}

.notification-badge {
    margin-left: auto;
    background: #d5f58a;
    color: #173e2e;
    border-radius: 20px;
    min-width: 19px;
    height: 19px;
    padding: 3px 5px;
    text-align: center;
    font-size: 9px;
    font-weight: bold;
}

.sidebar-bottom {
    margin-top: auto;
    font-size: 11px;
    line-height: 1.5;
}

.petugas-profile {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 15px;
}

.profile-icon {
    width: 34px;
    height: 34px;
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
    font-size: 9px;
}

.logout-link {
    color: white;
    text-decoration: none;
    font-size: 11px;
}

/* KONTEN UTAMA */
.main {
    margin-left: 210px;
    min-height: 100vh;
}

.topbar {
    height: 59px;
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
    gap: 14px;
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

/* ISI HALAMAN */
.content {
    padding: 30px;
    max-width: 1400px;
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
    line-height: 1.7;
}

/* RINGKASAN JUMLAH */
.summary-card {
    background: white;
    border: 1px solid #e7ebe5;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 3px 12px rgba(24,55,40,.04);
    font-size: 13px;
    color: #52645a;
}

.summary-card strong {
    color: #174c3a;
    font-size: 21px;
    margin-left: 5px;
}

/* KARTU NOTIFIKASI */
.notification-card {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 14px;
    box-shadow: 0 3px 12px rgba(24,55,40,.035);
}

.notification-card.unread {
    border-left: 5px solid #d5b45f;
    background: #fffefa;
}

.notification-card.read {
    border-left: 5px solid #8eb66d;
}

.notification-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    margin-bottom: 9px;
}

.notification-heading h3 {
    font-size: 15px;
    color: #20372f;
}

.status-badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: bold;
    white-space: nowrap;
}

.status-badge.unread {
    background: #fff1c8;
    color: #8a641a;
}

.status-badge.read {
    background: #e4f2e5;
    color: #32734a;
}

.notification-message {
    font-size: 13px;
    color: #56645b;
    line-height: 1.7;
    margin-bottom: 12px;
}

.notification-date {
    color: #8a948d;
    font-size: 11px;
    margin-bottom: 14px;
}

.notification-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 9px;
}

.btn {
    display: inline-block;
    border: none;
    border-radius: 7px;
    padding: 10px 13px;
    font-size: 11px;
    font-weight: bold;
    text-decoration: none;
    cursor: pointer;
    font-family: Arial, sans-serif;
}

.btn-primary {
    background: #103d31;
    color: white;
}

.btn-primary:hover {
    background: #195641;
}

.btn-light {
    background: #eef4ed;
    color: #315a40;
}

.btn-light:hover {
    background: #e0eadc;
}

.btn-read {
    background: #e5f2e5;
    color: #32734a;
}

.empty-state {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 12px;
    padding: 45px 20px;
    text-align: center;
    color: #78837c;
}

.empty-state strong {
    display: block;
    color: #315a40;
    font-size: 15px;
    margin-bottom: 8px;
}

.empty-state p {
    font-size: 12px;
    line-height: 1.6;
}

.footer {
    text-align: center;
    color: #89938c;
    margin: 30px 0 15px;
    font-size: 11px;
}

/* RESPONSIVE */
@media (max-width: 700px) {
    .sidebar {
        width: 70px;
        padding: 15px 7px;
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

    .notification-badge {
        position: absolute;
        top: 2px;
        right: 1px;
    }

    .sidebar-menu a {
        position: relative;
    }

    .petugas-profile {
        justify-content: center;
    }

    .main {
        margin-left: 70px;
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

    .notification-heading {
        flex-direction: column;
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
            <span class="menu-icon">▤</span>
            <span class="menu-text">Daftar Penugasan</span>
        </a>

        <a href="perbarui_penanganan.php">
            <span class="menu-icon">▣</span>
            <span class="menu-text">Perbarui Penanganan</span>
        </a>

        <a href="notifikasi.php" class="active">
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
            Portal fasilitas &nbsp; / &nbsp; Ringkasan Pembaruan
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
            KAMPUS TANGGAP / PETUGAS TEKNIS
        </div>

        <h1 class="page-title">
            Ringkasan Pembaruan
        </h1>

        <p class="subtitle">
            Lihat informasi penugasan dan perkembangan penanganan laporan fasilitas.
        </p>

        <!-- JUMLAH NOTIFIKASI -->
        <div class="summary-card">
            Notifikasi belum dibaca:
            <strong><?= $jumlahNotifikasi ?></strong>
        </div>

        <!-- DAFTAR NOTIFIKASI -->
        <?php if (count($notifikasi) > 0): ?>

            <?php foreach ($notifikasi as $item): ?>

                <div class="notification-card
                    <?= $item['status_baca'] === 'Belum Dibaca' ? 'unread' : 'read' ?>">

                    <div class="notification-heading">

                        <h3>
                            <?= e($item['judul'] ?: 'Pembaruan Penugasan') ?>
                        </h3>

                        <span class="status-badge
                            <?= $item['status_baca'] === 'Belum Dibaca' ? 'unread' : 'read' ?>">
                            <?= e($item['status_baca']) ?>
                        </span>

                    </div>

                    <p class="notification-message">
                        <?= nl2br(e($item['pesan'])) ?>
                    </p>

                    <div class="notification-date">
                        <?= e(date(
                            'd M Y, H:i',
                            strtotime($item['tanggal_notifikasi'])
                        )) ?>
                    </div>

                    <div class="notification-actions">

                        <?php if (!empty($item['id_laporan'])): ?>

                            <a
                                href="detail_tugas.php?id=<?= (int)$item['id_laporan'] ?>"
                                class="btn btn-primary">
                                Lihat Detail Tugas
                            </a>

                        <?php endif; ?>

                        <?php if ($item['status_baca'] === 'Belum Dibaca'): ?>

                            <form method="POST" action="notifikasi.php">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e($_SESSION['csrf_token']) ?>">

                                <input
                                    type="hidden"
                                    name="id_notifikasi"
                                    value="<?= (int)$item['id_notifikasi'] ?>">

                                <button type="submit" class="btn btn-light">
                                    Tandai Sudah Dibaca
                                </button>

                            </form>

                        <?php else: ?>

                            <span class="btn btn-read">
                                ✓ Sudah Dibaca
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty-state">
                <strong>Belum Ada Pembaruan</strong>
                <p>
                    Notifikasi penugasan dan perkembangan laporan
                    akan ditampilkan di halaman ini.
                </p>
            </div>

        <?php endif; ?>

        <div class="footer">
            Sistem Pengaduan Fasilitas Kampus Tanggap
        </div>

    </section>

</main>

</body>
</html>
```

