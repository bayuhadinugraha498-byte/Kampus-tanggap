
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

// Ambil ID laporan
$id_laporan = (int)($_GET['id'] ?? 0);

if ($id_laporan <= 0) {
    exit("ID laporan tidak valid.");
}

// Ambil detail laporan
$stmt = $pdo->prepare(
    "SELECT
        laporan.*,
        mahasiswa.nim,
        users.nama
     FROM laporan
     JOIN mahasiswa
        ON laporan.id_mahasiswa = mahasiswa.id_mahasiswa
     JOIN users
        ON mahasiswa.id_user = users.id_user
     WHERE laporan.id_laporan = ?"
);

$stmt->execute([$id_laporan]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    exit("Laporan tidak ditemukan.");
}

// Ambil foto laporan
$stmtFoto = $pdo->prepare(
    "SELECT file_path
     FROM foto_laporan
     WHERE id_laporan = ?"
);

$stmtFoto->execute([$id_laporan]);
$fotos = $stmtFoto->fetchAll(PDO::FETCH_ASSOC);

// Buat token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fungsi keamanan output
function e($nilai) {
    return htmlspecialchars(
        (string)$nilai,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Format tanggal
$tanggal = date(
    'd M Y - H.i',
    strtotime($item['tanggal'])
);

// Status laporan
$status = $item['status'];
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
}

body {
    font-family: Arial, sans-serif;
    background: #f7f8f4;
    color: #20372f;
}

/* SIDEBAR */
.sidebar {
    width: 190px;
    height: 100vh;
    background: #103d31;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    padding: 17px 19px;
    display: flex;
    flex-direction: column;
    z-index: 100;
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 27px;
}

.brand-icon {
    width: 31px;
    height: 31px;
    border-radius: 9px;
    background: #d5f58a;
    color: #174c3a;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
}

.sidebar-brand strong {
    font-size: 12px;
}

.sidebar-brand small {
    display: block;
    font-size: 7px;
    letter-spacing: 1px;
    margin-top: 4px;
}

.sidebar-label {
    font-size: 9px;
    letter-spacing: 1.2px;
    color: #b7d0c3;
    margin-bottom: 12px;
}

.sidebar-menu a {
    display: flex;
    align-items: center;
    min-height: 36px;
    padding: 9px;
    color: #e0eee7;
    text-decoration: none;
    font-size: 11px;
    border-radius: 8px;
    margin-bottom: 5px;
}

.menu-icon {
    display: inline-flex;
    width: 17px;
    justify-content: center;
    align-items: center;
    font-size: 15px;
    margin-right: 7px;
}

.sidebar-menu a:hover {
    background: rgba(255,255,255,.10);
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

.admin-info {
    display: flex;
    align-items: center;
    gap: 9px;
}

.admin-avatar {
    width: 28px;
    height: 28px;
    border-radius: 7px;
    background: #245a47;
    display: flex;
    align-items: center;
    justify-content: center;
}

.admin-info small {
    display: block;
    color: #b7d0c3;
}

.logout-link {
    display: block;
    margin-top: 16px;
    color: white;
    text-decoration: none;
    font-size: 11px;
}

/* KONTEN */
.main {
    margin-left: 190px;
    min-height: 100vh;
}

.topbar {
    height: 55px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 30px;
    background: white;
    border-bottom: 1px solid #f0f1ef;
    font-size: 10px;
}

.breadcrumb {
    color: #58645d;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 15px;
    font-weight: bold;
}

.bell {
    width: 29px;
    height: 29px;
    background: #f0f5ef;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
}

.content {
    padding: 29px 30px;
    max-width: 1200px;
}

.eyebrow {
    color: #527c65;
    font-size: 9px;
    letter-spacing: 1.3px;
    font-weight: bold;
    margin-bottom: 7px;
}

.page-title {
    font-size: 27px;
    color: #183c2e;
    margin-bottom: 7px;
}

.subtitle {
    color: #78837c;
    font-size: 12px;
    margin-bottom: 19px;
}

/* KARTU */
.detail-grid {
    display: grid;
    grid-template-columns: 1.55fr 1fr;
    gap: 16px;
    align-items: start;
}

.card {
    background: white;
    border: 1px solid #e5e9e5;
    border-radius: 13px;
    padding: 18px;
    box-shadow: 0 2px 8px rgba(0,0,0,.025);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding-bottom: 13px;
    border-bottom: 1px solid #e7ebe6;
    margin-bottom: 14px;
}

.card-header h2 {
    font-size: 14px;
    color: #263b31;
}

.status {
    font-size: 9px;
    padding: 6px 9px;
    border-radius: 20px;
    background: #fff2d5;
    color: #8a5a08;
    white-space: nowrap;
}

.status.selesai {
    background: #e1f2e7;
    color: #286b49;
}

.status.ditolak {
    background: #ffe4e4;
    color: #a33333;
}

/* INFORMASI LAPORAN */
.informasi-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 15px;
}

.info-label {
    color: #78837c;
    font-size: 9px;
    margin-bottom: 5px;
}

.info-value {
    font-size: 11px;
    font-weight: bold;
    color: #263b31;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.deskripsi {
    margin-top: 10px;
}

.deskripsi p {
    color: #45534a;
    font-size: 11px;
    line-height: 1.7;
    margin-top: 6px;
}

/* FOTO */
.foto-container {
    margin-top: 15px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.foto-item {
    background: #f5f8f3;
    border: 1px solid #e1e8df;
    border-radius: 8px;
    padding: 9px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.foto-kiri {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.foto-icon {
    width: 29px;
    height: 29px;
    background: white;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.foto-nama {
    font-size: 10px;
    font-weight: bold;
    overflow-wrap: anywhere;
}

.foto-keterangan {
    font-size: 9px;
    color: #89938c;
    margin-top: 4px;
}

.foto-item a {
    color: #27644d;
    font-size: 9px;
    font-weight: bold;
    text-decoration: none;
    white-space: nowrap;
}

/* HASIL PEMERIKSAAN */
.pilihan {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 13px;
}

.pilihan input {
    display: none;
}

.pilihan label {
    border: 1px solid #e2e8e2;
    border-radius: 9px;
    padding: 12px;
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    transition: .2s;
}

.pilihan label:hover {
    border-color: #7fae91;
}

.radio-custom {
    width: 12px;
    height: 12px;
    border: 2px solid #668d79;
    border-radius: 50%;
    flex-shrink: 0;
}

.pilihan input:checked + label {
    background: #edf5ed;
    border-color: #9abda3;
}

.pilihan input:checked + label .radio-custom {
    background: #286b49;
    border: 3px solid #d7e9db;
    box-shadow: 0 0 0 1px #286b49;
}

.pilihan strong {
    display: block;
    font-size: 11px;
    color: #31463a;
    margin-bottom: 3px;
}

.pilihan small {
    display: block;
    font-size: 9px;
    color: #78837c;
}

/* ALASAN PENOLAKAN */
.alasan {
    display: none;
    margin-bottom: 13px;
}

.alasan.tampil {
    display: block;
}

.alasan label {
    font-size: 10px;
    font-weight: bold;
    display: block;
    margin-bottom: 7px;
}

.alasan textarea {
    width: 100%;
    min-height: 85px;
    resize: vertical;
    border: 1px solid #dce4dc;
    border-radius: 8px;
    padding: 10px;
    font-family: Arial, sans-serif;
    font-size: 10px;
    outline: none;
}

.alasan textarea:focus {
    border-color: #6b9c7d;
}

/* INFORMASI PEMBERITAHUAN */
.info-pemberitahuan {
    background: #eff5ef;
    padding: 12px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
}

.info-pemberitahuan .info-icon {
    width: 24px;
    height: 24px;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #286b49;
}

.info-pemberitahuan strong {
    font-size: 10px;
    display: block;
    margin-bottom: 3px;
}

.info-pemberitahuan small {
    color: #78837c;
    font-size: 9px;
}

/* TOMBOL */
.btn-verifikasi {
    width: 100%;
    background: #123e30;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 12px;
    font-size: 10px;
    font-weight: bold;
    cursor: pointer;
}

.btn-verifikasi:hover {
    background: #1d5942;
}

.btn-verifikasi.tolak {
    background: #a83232;
}

.btn-verifikasi.tolak:hover {
    background: #842626;
}

.btn-kembali {
    display: inline-block;
    margin-top: 16px;
    color: #286b49;
    font-size: 10px;
    text-decoration: none;
}

.sudah-diproses {
    padding: 12px;
    background: #f1f5f1;
    border-radius: 8px;
    color: #52665a;
    font-size: 10px;
    line-height: 1.6;
}

/* RESPONSIVE */
@media(max-width: 850px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 600px) {
    .sidebar {
        width: 65px;
        padding: 12px 7px;
    }

    .sidebar-brand {
        justify-content: center;
    }

    .sidebar-brand > div:last-child,
    .sidebar-label,
    .menu-text,
    .admin-info > div,
    .logout-link {
        display: none;
    }

    .sidebar-menu a {
        justify-content: center;
        padding: 11px 4px;
    }

    .menu-icon {
        margin: 0;
    }

    .main {
        margin-left: 65px;
    }

    .content {
        padding: 20px 14px;
    }

    .topbar {
        padding: 0 14px;
    }

    .informasi-grid {
        grid-template-columns: 1fr 1fr;
    }

    .page-title {
        font-size: 22px;
    }
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">

    <div class="sidebar-brand">
        <div class="brand-icon">🏛</div>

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

        <a href="laporan.php">
            <span class="menu-icon">☷</span>
            <span class="menu-text">Laporan Masuk</span>
        </a>

        <a href="laporan.php?status=Menunggu%20Verifikasi"
           class="menu-verifikasi active">
            <span class="menu-icon">☷</span>
            <span class="menu-text">Verifikasi Laporan</span>
        </a>

        <a href="laporan.php?status=Ditolak"
           class="menu-tolak">
            <span class="menu-icon">☷</span>
            <span class="menu-text">Tolak Laporan</span>
        </a>

        <a href="tugas_laporan.php">
            <span class="menu-icon">☷</span>
            <span class="menu-text">Tugaskan Laporan</span>
        </a>

        <a href="petugas.php">
            <span class="menu-icon">♙</span>
            <span class="menu-text">Kelola Petugas</span>
        </a>

    </nav>

    <div class="sidebar-bottom">

        <div class="admin-info">
            <div class="admin-avatar">♙</div>

            <div>
                <strong><?= e($_SESSION['nama'] ?? 'Administrator') ?></strong>
                <small>Admin fasilitas</small>
            </div>
        </div>

        <a href="../logout.php"
           class="logout-link"
           onclick="return confirm('Yakin ingin keluar?')">
            ⇥ &nbsp; Keluar
        </a>

    </div>

</aside>

<!-- KONTEN UTAMA -->
<main class="main">

    <header class="topbar">

        <div class="breadcrumb">
            Portal fasilitas &nbsp; / &nbsp;
            Laporan masuk &nbsp; / &nbsp;
            <span id="breadcrumbHalaman">Verifikasi</span>
        </div>

        <div class="topbar-right">
            <span>Admin fasilitas</span>
            <span class="bell">♧</span>
        </div>

    </header>

    <section class="content">

        <div class="eyebrow">
            ADMIN FASILITAS &nbsp; / &nbsp;
            FAS-<?= str_pad((string)$item['id_laporan'], 4, '0', STR_PAD_LEFT) ?>
        </div>

        <h1 class="page-title" id="judulHalaman">
            Verifikasi Laporan
        </h1>

        <p class="subtitle" id="deskripsiHalaman">
            Cocokkan foto, lokasi, dan deskripsi sebelum menetapkan hasil verifikasi.
        </p>

        <div class="detail-grid">

            <!-- INFORMASI LAPORAN -->
            <div class="card">

                <div class="card-header">

                    <h2>Informasi laporan</h2>

                    <span class="status
                        <?= $status === 'Selesai' ? 'selesai' : '' ?>
                        <?= $status === 'Ditolak' ? 'ditolak' : '' ?>">
                        ● &nbsp; <?= e($status) ?>
                    </span>

                </div>

                <div class="informasi-grid">

                    <div>
                        <div class="info-label">Lokasi</div>
                        <div class="info-value">
                            <?= e($item['lokasi']) ?>
                        </div>
                    </div>

                    <div>
                        <div class="info-label">Tanggal laporan</div>
                        <div class="info-value">
                            <?= e($tanggal) ?>
                        </div>
                    </div>

                    <div>
                        <div class="info-label">Pelapor</div>
                        <div class="info-value">
                            <?= e($item['nama']) ?>
                        </div>
                    </div>

                </div>

                <div class="deskripsi">

                    <div class="info-label">
                        Deskripsi kerusakan
                    </div>

                    <p>
                        <?= nl2br(e($item['deskripsi'])) ?>
                    </p>

                </div>

                <div class="foto-container">

                    <?php if (count($fotos) > 0): ?>

                        <?php foreach ($fotos as $index => $foto): ?>

                            <div class="foto-item">

                                <div class="foto-kiri">

                                    <div class="foto-icon">▧</div>

                                    <div>
                                        <div class="foto-nama">
                                            <?= e(basename($foto['file_path'])) ?>
                                        </div>

                                        <div class="foto-keterangan">
                                            Foto kerusakan · Lampiran <?= $index + 1 ?>
                                        </div>
                                    </div>

                                </div>

                                <a href="../<?= e($foto['file_path']) ?>"
                                   target="_blank">
                                    Lihat foto ↗
                                </a>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="foto-item">
                            <div class="foto-kiri">
                                <div class="foto-icon">▧</div>

                                <div>
                                    <div class="foto-nama">
                                        Belum ada foto
                                    </div>

                                    <div class="foto-keterangan">
                                        Tidak ada lampiran foto laporan.
                                    </div>
                                </div>
                            </div>
                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <!-- HASIL PEMERIKSAAN -->
            <div class="card">

                <div class="card-header">
                    <h2>Hasil pemeriksaan</h2>
                </div>

                <?php if ($status === 'Menunggu Verifikasi'): ?>

                    <form action="proses_verifikasi.php"
                          method="POST"
                          id="formVerifikasi">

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

                        <div class="pilihan">

                            <div>
                                <input
                                    type="radio"
                                    name="aksi"
                                    id="valid"
                                    value="verifikasi"
                                    checked
                                >

                                <label for="valid">

                                    <span class="radio-custom"></span>

                                    <span>
                                        <strong>Valid</strong>
                                        <small>
                                            Keterangan dan foto kerusakan sesuai.
                                        </small>
                                    </span>

                                </label>
                            </div>

                            <div>
                                <input
                                    type="radio"
                                    name="aksi"
                                    id="tidakValid"
                                    value="tolak"
                                >

                                <label for="tidakValid">

                                    <span class="radio-custom"></span>

                                    <span>
                                        <strong>Tidak valid</strong>
                                        <small>
                                            Laporan ditolak dengan alasan.
                                        </small>
                                    </span>

                                </label>
                            </div>

                        </div>

                        <div class="alasan" id="bagianAlasan">

                            <label for="alasan_penolakan">
                                Alasan penolakan *
                            </label>

                            <textarea
                                name="alasan_penolakan"
                                id="alasan_penolakan"
                                placeholder="Contoh: Foto belum memperlihatkan bagian yang rusak."
                            ></textarea>

                            <small style="display:block; margin-top:8px; color:#78837c; font-size:9px;">
                                Alasan akan dikirim kepada mahasiswa.
                            </small>

                        </div>

                        <div class="info-pemberitahuan">

                            <div class="info-icon">ⓘ</div>

                            <div>
                                <strong>Pelapor akan diberi tahu</strong>
                                <small>
                                    Hasil verifikasi muncul di riwayat laporan.
                                </small>
                            </div>

                        </div>

                        <button type="submit"
                                class="btn-verifikasi"
                                id="tombolKirim">
                            Verifikasi laporan →
                        </button>

                    </form>

                <?php else: ?>

                    <div class="sudah-diproses">

                        Laporan ini sudah diproses dengan status
                        <strong><?= e($status) ?></strong>.

                        <?php if (!empty($item['alasan_penolakan'])): ?>

                            <br><br>

                            <strong>Alasan penolakan:</strong>

                            <br>

                            <?= nl2br(e($item['alasan_penolakan'])) ?>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </div>

        </div>

        <a href="laporan.php" class="btn-kembali">
            ← Kembali ke daftar laporan
        </a>

    </section>

</main>

<script>
const radioValid = document.getElementById('valid');
const radioTidakValid = document.getElementById('tidakValid');

const bagianAlasan = document.getElementById('bagianAlasan');
const textareaAlasan = document.getElementById('alasan_penolakan');
const tombolKirim = document.getElementById('tombolKirim');

const judulHalaman = document.getElementById('judulHalaman');
const deskripsiHalaman = document.getElementById('deskripsiHalaman');
const breadcrumbHalaman = document.getElementById('breadcrumbHalaman');

const menuVerifikasi = document.querySelector('.menu-verifikasi');
const menuTolak = document.querySelector('.menu-tolak');

function perbaruiPilihan() {

    if (!radioValid || !radioTidakValid) {
        return;
    }

    if (radioTidakValid.checked) {

        // Mode penolakan
        bagianAlasan.classList.add('tampil');
        textareaAlasan.required = true;

        judulHalaman.textContent = 'Tolak Laporan';

        deskripsiHalaman.textContent =
            'Sampaikan alasan yang jelas agar mahasiswa dapat memahami hasil pemeriksaan.';

        breadcrumbHalaman.textContent = 'Penolakan';

        tombolKirim.textContent = 'Tolak laporan →';
        tombolKirim.classList.add('tolak');

        menuVerifikasi.classList.remove('active');
        menuTolak.classList.add('active');

    } else {

        // Mode verifikasi
        bagianAlasan.classList.remove('tampil');
        textareaAlasan.required = false;

        judulHalaman.textContent = 'Verifikasi Laporan';

        deskripsiHalaman.textContent =
            'Cocokkan foto, lokasi, dan deskripsi sebelum menetapkan hasil verifikasi.';

        breadcrumbHalaman.textContent = 'Verifikasi';

        tombolKirim.textContent = 'Verifikasi laporan →';
        tombolKirim.classList.remove('tolak');

        menuTolak.classList.remove('active');
        menuVerifikasi.classList.add('active');
    }
}

if (radioValid && radioTidakValid) {

    radioValid.addEventListener('change', perbaruiPilihan);

    radioTidakValid.addEventListener('change', perbaruiPilihan);

    perbaruiPilihan();
}

// Konfirmasi sebelum mengirim
document.getElementById('formVerifikasi')?.addEventListener('submit', function(event) {

    if (radioTidakValid.checked) {

        if (!textareaAlasan.value.trim()) {
            event.preventDefault();

            alert('Alasan penolakan wajib diisi.');

            textareaAlasan.focus();

            return;
        }

        if (!confirm('Yakin ingin menolak laporan ini?')) {
            event.preventDefault();
        }

    } else if (radioValid.checked) {

        if (!confirm('Yakin ingin memverifikasi laporan ini?')) {
            event.preventDefault();
        }

    }

});
</script>

</body>
</html>



