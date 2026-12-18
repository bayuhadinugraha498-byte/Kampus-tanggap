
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

// Membuat token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Mengambil nama mahasiswa
$stmt = $pdo->prepare(
    "SELECT nama FROM users WHERE id_user = ?"
);
$stmt->execute([$_SESSION['id_user']]);
$namaMahasiswa = $stmt->fetchColumn() ?: 'Mahasiswa';

// Mengambil notifikasi
$stmt = $pdo->prepare(
    "SELECT
        notifikasi.id_notifikasi,
        notifikasi.id_laporan,
        notifikasi.pesan,
        notifikasi.status_baca,
        notifikasi.tanggal_notifikasi,
        laporan.judul
     FROM notifikasi
     LEFT JOIN laporan
        ON notifikasi.id_laporan = laporan.id_laporan
     WHERE notifikasi.id_user = ?
     ORDER BY notifikasi.tanggal_notifikasi DESC"
);

$stmt->execute([$_SESSION['id_user']]);
$notifikasi = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Menghitung notifikasi belum dibaca
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM notifikasi
     WHERE id_user = ?
     AND status_baca = 'Belum Dibaca'"
);

$stmt->execute([$_SESSION['id_user']]);
$totalBelumDibaca = (int)$stmt->fetchColumn();

$totalNotifikasi = count($notifikasi);
$totalSudahDibaca = $totalNotifikasi - $totalBelumDibaca;
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Notifikasi Mahasiswa - Kampus Tanggap</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f7f2;
    color: #183d32;
}

/* AREA UTAMA */

.main {
    margin-left: 170px;
    min-height: 100vh;
}

/* HEADER */

.topbar {
    height: 65px;
    background: white;
    border-bottom: 1px solid #e8ede7;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 28px;
}

.breadcrumb {
    color: #718078;
    font-size: 12px;
}

.breadcrumb span {
    margin: 0 8px;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 14px;
}

.topbar-right strong {
    font-size: 12px;
}

.bell {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: #eff4ed;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #183d32;
    text-decoration: none;
    font-size: 15px;
    position: relative;
}

.bell-count {
    position: absolute;
    top: -5px;
    right: -5px;
    width: 16px;
    height: 16px;
    background: #dc5555;
    color: white;
    border-radius: 50%;
    font-size: 9px;
    display: flex;
    justify-content: center;
    align-items: center;
}

/* KONTEN */

.content {
    padding: 28px;
    max-width: 1400px;
    margin: auto;
}

.page-heading {
    margin-bottom: 22px;
}

.page-heading .eyebrow {
    color: #467b61;
    font-size: 9px;
    letter-spacing: 1.5px;
    font-weight: bold;
    margin-bottom: 9px;
}

.page-heading h1 {
    font-size: 25px;
    color: #173e32;
    margin-bottom: 8px;
}

.page-heading p {
    color: #75827a;
    font-size: 12px;
    line-height: 1.7;
}

/* RINGKASAN */

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 13px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border: 1px solid #e6ebe4;
    border-radius: 11px;
    padding: 17px;
}

.stat-card span {
    display: block;
    font-size: 11px;
    color: #7c8780;
    margin-bottom: 10px;
}

.stat-card strong {
    display: block;
    font-size: 25px;
    color: #183f33;
}

/* DAFTAR NOTIFIKASI */

.section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
}

.section-heading h2 {
    font-size: 17px;
    color: #183f33;
}

.total-badge {
    background: #e8f1e7;
    color: #356c51;
    border-radius: 20px;
    padding: 6px 10px;
    font-size: 10px;
    font-weight: bold;
}

/* KARTU NOTIFIKASI */

.notification {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 10px;
    padding: 16px;
    margin-bottom: 11px;
    display: flex;
    gap: 12px;
    align-items: flex-start;
    box-shadow: 0 3px 10px rgba(20,50,35,.025);
}

.notification.unread {
    border-left: 4px solid #d7a53a;
    background: #fffefa;
}

.notification.read {
    border-left: 4px solid #cbd8cf;
}

.notification-icon {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: #edf4eb;
    color: #356c51;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 15px;
    flex-shrink: 0;
}

.notification.unread .notification-icon {
    background: #fff2d2;
    color: #a77817;
}

.notification-content {
    flex: 1;
    min-width: 0;
}

.notification-header {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    align-items: flex-start;
    margin-bottom: 8px;
}

.notification-header h3 {
    color: #183f33;
    font-size: 13px;
    margin-bottom: 5px;
}

.notification-header small {
    font-size: 10px;
    color: #87948b;
}

.status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 9px;
    font-weight: bold;
    white-space: nowrap;
}

.status.unread {
    background: #fff1cc;
    color: #956b17;
}

.status.read {
    background: #eaf1ec;
    color: #49705a;
}

.message {
    color: #65736a;
    font-size: 11px;
    line-height: 1.8;
    margin-bottom: 11px;
}

.notification-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.date {
    color: #89968d;
    font-size: 10px;
}

.button {
    border: none;
    background: #174c3c;
    color: white;
    padding: 8px 11px;
    border-radius: 7px;
    font-size: 10px;
    font-weight: bold;
    cursor: pointer;
}

.button:hover {
    background: #23664e;
}

.read-label {
    color: #45815c;
    font-size: 10px;
    font-weight: bold;
}

/* KOSONG */

.empty {
    background: white;
    border: 1px solid #e5eae3;
    border-radius: 11px;
    padding: 45px 20px;
    text-align: center;
}

.empty-icon {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    background: #edf4eb;
    color: #356c51;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 22px;
    margin: 0 auto 15px;
}

.empty h3 {
    font-size: 15px;
    color: #183f33;
    margin-bottom: 8px;
}

.empty p {
    color: #839087;
    font-size: 11px;
    line-height: 1.7;
}

/* ALERT */

.alert {
    padding: 12px 15px;
    border-radius: 8px;
    background: #e7f5e8;
    color: #27653c;
    font-size: 11px;
    margin-bottom: 18px;
}

/* FOOTER */

.footer {
    padding: 20px 0;
    text-align: center;
    color: #95a197;
    font-size: 10px;
}

/* RESPONSIVE */

@media(max-width: 700px) {
    .main {
        margin-left: 150px;
    }

    .topbar {
        padding: 0 13px;
    }

    .content {
        padding: 18px 13px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .page-heading h1 {
        font-size: 21px;
    }

    .notification {
        padding: 12px;
    }

    .notification-header {
        flex-direction: column;
    }
}
</style>
</head>

<body>

<?php
// Memanggil sidebar yang sama dengan halaman mahasiswa lainnya
require_once "sidebar.php";
?>

<div class="main">

    <header class="topbar">

        <div class="breadcrumb">
            Portal fasilitas
            <span>/</span>
            Notifikasi
        </div>

        <div class="topbar-right">
            <strong>Mahasiswa</strong>

            <a href="notifikasi.php" class="bell" title="Notifikasi">
                ♧

                <?php if ($totalBelumDibaca > 0): ?>
                    <span class="bell-count">
                        <?= $totalBelumDibaca > 9 ? '9+' : $totalBelumDibaca ?>
                    </span>
                <?php endif; ?>

            </a>
        </div>

    </header>

    <main class="content">

        <section class="page-heading">

            <div class="eyebrow">
                PORTAL MAHASISWA / LAYANAN FASILITAS
            </div>

            <h1>Notifikasi Mahasiswa</h1>

            <p>
                Pantau informasi terbaru dan perkembangan laporan fasilitas kampus Anda.
            </p>

        </section>

        <?php if (isset($_GET['pesan']) && $_GET['pesan'] === 'dibaca'): ?>

            <div class="alert">
                ✓ Notifikasi berhasil ditandai sudah dibaca.
            </div>

        <?php endif; ?>

        <section class="stats">

            <div class="stat-card">
                <span>Total notifikasi</span>
                <strong><?= $totalNotifikasi ?></strong>
            </div>

            <div class="stat-card">
                <span>Belum dibaca</span>
                <strong><?= $totalBelumDibaca ?></strong>
            </div>

            <div class="stat-card">
                <span>Sudah dibaca</span>
                <strong><?= $totalSudahDibaca ?></strong>
            </div>

        </section>

        <section>

            <div class="section-heading">
                <h2>Daftar Notifikasi</h2>

                <span class="total-badge">
                    <?= $totalNotifikasi ?> Notifikasi
                </span>
            </div>

            <?php if (empty($notifikasi)): ?>

                <div class="empty">

                    <div class="empty-icon">♧</div>

                    <h3>Belum Ada Notifikasi</h3>

                    <p>
                        Anda belum menerima pemberitahuan apa pun.
                        <br>
                        Pemberitahuan akan muncul ketika laporan Anda mengalami perubahan.
                    </p>

                </div>

            <?php else: ?>

                <?php foreach ($notifikasi as $item): ?>

                    <?php
                    $belumDibaca =
                        $item['status_baca'] === 'Belum Dibaca';

                    $kelas = $belumDibaca ? 'unread' : 'read';

                    $tanggal = date(
                        'd M Y - H.i',
                        strtotime($item['tanggal_notifikasi'])
                    );
                    ?>

                    <article class="notification <?= $kelas ?>">

                        <div class="notification-icon">
                            <?= $belumDibaca ? '●' : '✓' ?>
                        </div>

                        <div class="notification-content">

                            <div class="notification-header">

                                <div>
                                    <h3>
                                        <?= e($item['judul'] ?? 'Pemberitahuan Kampus Tanggap') ?>
                                    </h3>

                                    <small>
                                        <?php if (!empty($item['id_laporan'])): ?>
                                            Laporan #<?= (int)$item['id_laporan'] ?>
                                        <?php else: ?>
                                            Informasi sistem
                                        <?php endif; ?>
                                    </small>
                                </div>

                                <span class="status <?= $kelas ?>">
                                    <?= e($item['status_baca']) ?>
                                </span>

                            </div>

                            <div class="message">
                                <?= nl2br(e($item['pesan'])) ?>
                            </div>

                            <div class="notification-footer">

                                <span class="date">
                                    ◷ &nbsp; <?= e($tanggal) ?>
                                </span>

                                <?php if ($belumDibaca): ?>

                                    <form
                                        action="proses_notifikasi.php"
                                        method="POST"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id_notifikasi"
                                            value="<?= (int)$item['id_notifikasi'] ?>"
                                        >

                                        <button type="submit" class="button">
                                            ✓ &nbsp; Tandai Sudah Dibaca
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="read-label">
                                        ✓ Sudah dibaca
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

        <footer class="footer">
            © <?= date('Y') ?> Kampus Tanggap - Layanan Fasilitas Kampus
        </footer>

    </main>

</div>

</body>
</html>





