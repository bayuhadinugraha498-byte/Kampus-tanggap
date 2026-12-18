
<?php
session_start();

require_once "../config/database.php";

// Memastikan admin sudah login
if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// Membuat token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Mengambil laporan yang sudah terverifikasi
$sql = "SELECT
            laporan.id_laporan,
            laporan.judul,
            laporan.deskripsi,
            laporan.lokasi,
            laporan.tanggal,
            mahasiswa.nim,
            users.nama AS nama_mahasiswa
        FROM laporan
        JOIN mahasiswa
            ON laporan.id_mahasiswa = mahasiswa.id_mahasiswa
        JOIN users
            ON mahasiswa.id_user = users.id_user
        WHERE laporan.status = 'Terverifikasi'
        ORDER BY laporan.tanggal DESC";

$stmt = $pdo->query($sql);
$laporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil daftar petugas teknis
$sqlPetugas = "SELECT
                    petugas_teknis.id_petugas,
                    users.nama,
                    petugas_teknis.spesialisasi
                FROM petugas_teknis
                JOIN users
                    ON petugas_teknis.id_user = users.id_user
                ORDER BY users.nama ASC";

$stmtPetugas = $pdo->query($sqlPetugas);
$petugas = $stmtPetugas->fetchAll(PDO::FETCH_ASSOC);

// Fungsi keamanan output
function e($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tugaskan Laporan - Kampus Tanggap</title>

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

        /* =========================
           SIDEBAR ADMIN
        ========================= */

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 190px;
            height: 100vh;
            padding: 18px 19px;
            background: #103f32;
            color: white;
            display: flex;
            flex-direction: column;
            z-index: 9999;
            box-sizing: border-box;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 27px;
        }

        .brand-icon {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            background: #d9f99d;
            color: #103f32;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .sidebar-brand strong {
            display: block;
            font-size: 12px;
        }

        .sidebar-brand small {
            display: block;
            margin-top: 4px;
            font-size: 7px;
            letter-spacing: 1.2px;
            color: #c5d8ce;
        }

        .sidebar-label {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1.3px;
            color: #c5d8ce;
            margin-bottom: 12px;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 40px;
            padding: 0 10px;
            border-radius: 7px;
            color: #e5eee9;
            text-decoration: none;
            font-size: 11px;
            transition: .2s;
        }

        .sidebar-menu a:hover {
            background: #245849;
        }

        .sidebar-menu a.active {
            background: #d9f99d;
            color: #103f32;
            font-weight: 700;
        }

        .sidebar-menu a span {
            width: 14px;
            text-align: center;
            font-size: 14px;
            flex-shrink: 0;
        }

        .sidebar-bottom {
            margin-top: auto;
        }

        .admin-info {
            padding: 12px 8px;
            margin-bottom: 7px;
            border-radius: 8px;
            background: #245849;
        }

        .admin-info strong {
            display: block;
            font-size: 10px;
        }

        .admin-info small {
            display: block;
            margin-top: 4px;
            font-size: 9px;
            color: #c5d8ce;
        }

        .logout-link {
            display: block;
            padding: 9px 8px;
            color: #e5eee9;
            text-decoration: none;
            font-size: 11px;
        }

        .logout-link:hover {
            color: #d9f99d;
        }

        /* =========================
           KONTEN UTAMA
        ========================= */

        .main {
            margin-left: 190px;
            min-height: 100vh;
        }

        /* HEADER */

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

        /* =========================
           JUDUL HALAMAN
        ========================= */

        .content {
            max-width: 1450px;
            margin: auto;
            padding: 27px 30px;
        }

        .page-heading {
            margin-bottom: 20px;
        }

        .page-label {
            color: #47725a;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin-bottom: 7px;
        }

        .page-heading h1 {
            font-size: 25px;
            margin-bottom: 5px;
            color: #203b31;
        }

        .page-heading p {
            font-size: 12px;
            color: #78847b;
        }

        /* PESAN BERHASIL */

        .alert {
            background: #e8f5eb;
            color: #286442;
            border: 1px solid #cce8d3;
            padding: 12px 15px;
            border-radius: 9px;
            margin-bottom: 18px;
            font-size: 12px;
        }

        /* =========================
           GRID PENUGASAN
        ========================= */

        .assignment-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.7fr) minmax(270px, .9fr);
            gap: 18px;
            align-items: start;
            margin-bottom: 18px;
        }

        /* CARD */

        .card {
            background: white;
            border: 1px solid #e6eae3;
            border-radius: 12px;
            padding: 19px;
            box-shadow: 0 2px 8px rgba(30, 60, 40, .025);
            min-width: 0;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding-bottom: 13px;
            border-bottom: 1px solid #e8ece5;
            margin-bottom: 15px;
        }

        .card-header h3 {
            font-size: 15px;
            color: #263d32;
        }

        .status {
            background: #e6f1fc;
            color: #28618d;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        /* INFORMASI LAPORAN */

        .report-title {
            font-size: 16px;
            color: #263d32;
            margin-bottom: 5px;
        }

        .report-code {
            font-size: 10px;
            color: #849087;
            margin-bottom: 16px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 16px;
        }

        .info-item small {
            display: block;
            color: #849087;
            font-size: 10px;
            margin-bottom: 5px;
        }

        .info-item strong {
            font-size: 11px;
            color: #34483b;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .description {
            margin-bottom: 16px;
        }

        .description small {
            display: block;
            color: #849087;
            font-size: 10px;
            margin-bottom: 5px;
        }

        .description p {
            font-size: 11px;
            color: #45584b;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        /* FOTO LAPORAN */

        .photo-placeholder {
            margin-top: 9px;
            padding: 11px;
            border: 1px solid #e6eae3;
            border-radius: 8px;
            background: #f6f8f4;
            font-size: 10px;
            color: #47725a;
        }

        .photo-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: center;
        }

        .photo-link {
            color: #47725a;
            text-decoration: none;
            font-weight: bold;
            white-space: nowrap;
        }

        .photo-link:hover {
            text-decoration: underline;
        }

        /* =========================
           FORM PENUGASAN
        ========================= */

        .form-card h3 {
            font-size: 15px;
            margin-bottom: 18px;
            color: #263d32;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 8px;
            color: #34483b;
        }

        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #dce4dc;
            border-radius: 8px;
            background: white;
            font-size: 11px;
            color: #34483b;
            outline: none;
        }

        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #477c61;
            box-shadow: 0 0 0 3px rgba(71, 124, 97, .10);
        }

        .form-group textarea {
            min-height: 110px;
            resize: vertical;
            line-height: 1.6;
        }

        .helper {
            color: #849087;
            font-size: 10px;
            line-height: 1.5;
            margin-top: 8px;
        }

        .submit-button {
            width: 100%;
            border: none;
            border-radius: 8px;
            padding: 12px;
            background: #103f32;
            color: white;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .submit-button:hover {
            background: #245849;
        }

        /* TIDAK ADA LAPORAN */

        .empty {
            background: white;
            border: 1px solid #e6eae3;
            border-radius: 12px;
            padding: 45px 20px;
            text-align: center;
            color: #78847b;
        }

        .empty-icon {
            font-size: 30px;
            margin-bottom: 12px;
            color: #47725a;
        }

        .empty strong {
            font-size: 13px;
        }

        .empty p {
            font-size: 11px;
            margin-top: 8px;
        }

        /* RESPONSIVE */

        @media (max-width: 1000px) {
            .assignment-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {
            .content {
                padding: 18px 14px;
            }

            .topbar {
                padding: 0 14px;
            }

            .info-grid {
                grid-template-columns: 1fr 1fr;
            }

            .page-heading h1 {
                font-size: 21px;
            }

            .sidebar {
                width: 170px;
                padding: 15px 10px;
            }

            .main {
                margin-left: 170px;
            }
        }
    </style>
</head>

<body>

<?php require_once "sidebar.php"; ?>

<main class="main">

    <!-- HEADER -->
    <header class="topbar">

        <div class="breadcrumb">
            Portal fasilitas &nbsp; / &nbsp;
            Laporan masuk &nbsp; / &nbsp;
            Penugasan
        </div>

        <div class="topbar-right">
            <span>Admin fasilitas</span>

            <a href="notifikasi.php"
               class="notification"
               title="Notifikasi">
                ♧
            </a>
        </div>

    </header>

    <!-- KONTEN -->
    <section class="content">

        <div class="page-heading">

            <div class="page-label">
                ADMIN FASILITAS &nbsp;/&nbsp; PENUGASAN LAPORAN
            </div>

            <h1>Tugaskan Laporan</h1>

            <p>
                Pilih petugas teknis untuk menangani laporan fasilitas
                yang telah terverifikasi.
            </p>

        </div>

        <?php if (isset($_GET['pesan']) && $_GET['pesan'] === 'berhasil'): ?>

            <div class="alert">
                Penugasan petugas berhasil disimpan.
            </div>

        <?php endif; ?>

        <?php if (empty($laporan)): ?>

            <div class="empty">
                <div class="empty-icon">✓</div>

                <strong>
                    Tidak ada laporan yang menunggu penugasan.
                </strong>

                <p>
                    Laporan yang sudah diverifikasi akan muncul di halaman ini.
                </p>
            </div>

        <?php else: ?>

            <?php foreach ($laporan as $item): ?>

                <?php
                // Mengambil foto laporan
                $stmtFoto = $pdo->prepare("
                    SELECT file_path
                    FROM foto_laporan
                    WHERE id_laporan = ?
                ");

                $stmtFoto->execute([$item['id_laporan']]);
                $fotoLaporan = $stmtFoto->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <div class="assignment-grid">

                    <!-- INFORMASI LAPORAN -->
                    <div class="card">

                        <div class="card-header">

                            <h3>Informasi laporan</h3>

                            <span class="status">
                                ● Terverifikasi
                            </span>

                        </div>

                        <h2 class="report-title">
                            <?= e($item['judul']) ?>
                        </h2>

                        <div class="report-code">
                            FAS-<?= str_pad(
                                (string)$item['id_laporan'],
                                4,
                                '0',
                                STR_PAD_LEFT
                            ) ?>
                        </div>

                        <div class="info-grid">

                            <div class="info-item">
                                <small>Lokasi</small>
                                <strong>
                                    <?= e($item['lokasi']) ?>
                                </strong>
                            </div>

                            <div class="info-item">
                                <small>Tanggal laporan</small>
                                <strong>
                                    <?= e(date(
                                        'd M Y · H.i',
                                        strtotime($item['tanggal'])
                                    )) ?>
                                </strong>
                            </div>

                            <div class="info-item">
                                <small>Pelapor</small>
                                <strong>
                                    <?= e($item['nama_mahasiswa']) ?>
                                </strong>
                            </div>

                        </div>

                        <div class="info-grid">

                            <div class="info-item">
                                <small>NIM</small>
                                <strong>
                                    <?= e($item['nim']) ?>
                                </strong>
                            </div>

                        </div>

                        <div class="description">

                            <small>Deskripsi kerusakan</small>

                            <p>
                                <?= nl2br(e($item['deskripsi'])) ?>
                            </p>

                        </div>

                        <?php if (!empty($fotoLaporan)): ?>

                            <?php foreach ($fotoLaporan as $index => $foto): ?>

                                <?php
                                $namaFile = basename($foto['file_path']);
                                $urlFoto = "../uploads/laporan/" .
                                    rawurlencode($namaFile);
                                ?>

                                <div class="photo-placeholder">

                                    <div class="photo-row">

                                        <span>
                                            ▧ &nbsp; <?= e($namaFile) ?>

                                            <br>

                                            <small style="color:#849087">
                                                Foto kerusakan · Lampiran
                                                <?= $index + 1 ?>
                                            </small>
                                        </span>

                                        <a
                                            href="<?= e($urlFoto) ?>"
                                            target="_blank"
                                            rel="noopener"
                                            class="photo-link"
                                        >
                                            Lihat foto ↗
                                        </a>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                    <!-- FORM PENGATURAN PENUGASAN -->
                    <div class="card form-card">

                        <h3>Pengaturan penugasan</h3>

                        <form action="proses_penugasan.php" method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e($_SESSION['csrf_token']) ?>"
                            >

                            <input
                                type="hidden"
                                name="id_laporan"
                                value="<?= (int)$item['id_laporan'] ?>"
                            >

                            <div class="form-group">

                                <label>Petugas teknis *</label>

                                <select name="id_petugas" required>

                                    <option value="">
                                        -- Pilih Petugas --
                                    </option>

                                    <?php foreach ($petugas as $p): ?>

                                        <option value="<?= (int)$p['id_petugas'] ?>">
                                            <?= e($p['nama']) ?>
                                            - <?= e($p['spesialisasi']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="form-group">

                                <label>Catatan admin</label>

                                <textarea
                                    name="catatan_admin"
                                    placeholder="Masukkan instruksi atau catatan untuk petugas teknis..."
                                ></textarea>

                                <p class="helper">
                                    Catatan ini akan menjadi informasi bagi
                                    petugas saat menangani laporan.
                                </p>

                            </div>

                            <button type="submit" class="submit-button">
                                Simpan Penugasan &nbsp; →
                            </button>

                        </form>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

</body>
</html>





