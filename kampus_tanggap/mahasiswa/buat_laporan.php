```php
<?php
session_start();

require_once "../config/database.php";

// Periksa login
if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

// Pastikan hanya mahasiswa
if (
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'mahasiswa'
) {
    exit("Akses ditolak.");
}

// Nama mahasiswa
$nama = $_SESSION['nama'] ?? 'Mahasiswa';

// Hitung notifikasi belum dibaca
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM notifikasi
     WHERE id_user = ?
     AND status_baca = 'Belum Dibaca'"
);
$stmt->execute([$_SESSION['id_user']]);
$jumlah_notifikasi = (int) $stmt->fetchColumn();

// Keamanan output
function e($nilai) {
    return htmlspecialchars(
        (string) $nilai,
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

    <title>Buat Laporan - Kampus Tanggap</title>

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

        /* KONTEN UTAMA */
        .main {
            margin-left: 170px;
            min-height: 100vh;
        }

        /* HEADER */
        .topbar {
            height: 57px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            border-bottom: 1px solid #edf0e9;
        }

        .breadcrumb {
            font-size: 11px;
            color: #66716a;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .role-name {
            font-size: 10px;
            font-weight: 700;
        }

        .notification {
            position: relative;
            width: 31px;
            height: 31px;
            background: #edf3eb;
            border-radius: 8px;
            display: flex;
            justify-content: center;
            align-items: center;
            text-decoration: none;
            color: #254c3c;
        }

        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc5555;
            color: white;
            font-size: 8px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ISI HALAMAN */
        .content {
            padding: 27px 30px;
            max-width: 1500px;
            margin: auto;
        }

        .page-heading {
            margin-bottom: 16px;
        }

        .page-label {
            font-size: 9px;
            color: #47725a;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin-bottom: 5px;
        }

        .page-heading h1 {
            font-size: 25px;
            color: #203b31;
            margin-bottom: 5px;
        }

        .page-heading p {
            color: #78847b;
            font-size: 11px;
        }

        /* LAYOUT FORM DAN PETUNJUK */
        .form-layout {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(200px, .9fr);
            gap: 15px;
            align-items: start;
        }

        .form-card,
        .guide-card {
            background: white;
            border: 1px solid #e6eae3;
            border-radius: 12px;
            padding: 16px;
        }

        .card-title {
            font-size: 13px;
            font-weight: 700;
            color: #263d32;
            margin-bottom: 14px;
        }

        /* FORM */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 11px;
        }

        .form-group label {
            display: block;
            font-size: 10px;
            font-weight: 700;
            color: #263d32;
            margin-bottom: 6px;
        }

        .form-group input[type="text"],
        .form-group textarea {
            width: 100%;
            padding: 10px 11px;
            border: 1px solid #dce3dc;
            border-radius: 7px;
            outline: none;
            font-size: 10px;
            color: #263d32;
            background: white;
            transition: .2s;
        }

        .form-group input[type="text"] {
            height: 36px;
        }

        .form-group textarea {
            height: 59px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #477d60;
            box-shadow: 0 0 0 2px rgba(71,125,96,.10);
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #9aa49c;
        }

        /* UPLOAD FOTO */
        .upload-box {
            border: 1px dashed #bdcfc1;
            border-radius: 8px;
            padding: 12px;
            background: #f8faf6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .upload-info {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .upload-icon {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: #e8f1e8;
            color: #37674c;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 15px;
        }

        .upload-text strong {
            display: block;
            font-size: 10px;
            color: #263d32;
            margin-bottom: 3px;
        }

        .upload-text small {
            display: block;
            font-size: 9px;
            color: #849087;
        }

        .file-input {
            display: none;
        }

        .btn-pilih {
            border: 1px solid #e0e6df;
            background: white;
            color: #314d3c;
            border-radius: 7px;
            padding: 8px 12px;
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn-pilih:hover {
            background: #eef4e9;
        }

        .file-list {
            margin-top: 7px;
            font-size: 9px;
            color: #52715b;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        /* TOMBOL FORM */
        .form-actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 9px;
            border-top: 1px solid #edf0eb;
            padding-top: 10px;
            margin-top: 9px;
        }

        .btn-batal {
            display: inline-block;
            text-decoration: none;
            padding: 8px 13px;
            border: 1px solid #dfe5de;
            background: white;
            color: #45594b;
            border-radius: 7px;
            font-size: 10px;
            font-weight: 600;
        }

        .btn-batal:hover {
            background: #f5f7f2;
        }

        .btn-kirim {
            border: none;
            padding: 9px 14px;
            background: #123b30;
            color: white;
            border-radius: 7px;
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-kirim:hover {
            background: #205744;
        }

        /* PANEL PETUNJUK */
        .guide-card {
            padding: 16px;
        }

        .guide-title {
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .guide-item {
            display: flex;
            gap: 9px;
            margin-bottom: 12px;
        }

        .guide-number {
            width: 19px;
            height: 19px;
            background: #e8f1e8;
            color: #41694e;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 9px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .guide-text strong {
            display: block;
            font-size: 10px;
            color: #34483b;
            margin-bottom: 3px;
        }

        .guide-text p {
            font-size: 9px;
            color: #849087;
            line-height: 1.5;
        }

        /* RESPONSIVE */
        @media (max-width: 750px) {
            .form-layout {
                grid-template-columns: 1fr;
            }

            .guide-card {
                order: 2;
            }
        }

        @media (max-width: 600px) {
            .main {
                margin-left: 65px;
            }

            .topbar {
                padding: 0 12px;
            }

            .content {
                padding: 16px 12px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .page-heading h1 {
                font-size: 21px;
            }

            .upload-box {
                align-items: flex-start;
                flex-direction: column;
            }

            .btn-pilih {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<?php
// Memanggil sidebar mahasiswa bersama
require_once "sidebar.php";
?>

<!-- KONTEN UTAMA -->
<main class="main">

    <!-- HEADER -->
    <header class="topbar">

        <div class="breadcrumb">
            Portal fasilitas &nbsp; / &nbsp; Buat laporan
        </div>

        <div class="topbar-right">

            <span class="role-name">Mahasiswa</span>

            <a href="notifikasi.php"
               class="notification"
               title="Notifikasi">

                ♧

                <?php if ($jumlah_notifikasi > 0): ?>
                    <span class="notification-count">
                        <?= $jumlah_notifikasi > 9 ? '9+' : $jumlah_notifikasi ?>
                    </span>
                <?php endif; ?>

            </a>

        </div>

    </header>

    <!-- ISI HALAMAN -->
    <section class="content">

        <div class="page-heading">

            <div class="page-label">
                MAHASISWA &nbsp;/&nbsp; LAPORAN BARU
            </div>

            <h1>Buat laporan kerusakan</h1>

            <p>
                Isi informasi kerusakan dan lampirkan foto agar admin
                dapat memverifikasi laporan.
            </p>

        </div>

        <div class="form-layout">

            <!-- FORM LAPORAN -->
            <div class="form-card">

                <h3 class="card-title">
                    Informasi kerusakan
                </h3>

                <form
                    action="proses_laporan.php"
                    method="POST"
                    enctype="multipart/form-data"
                >

                    <div class="form-row">

                        <div class="form-group">

                            <label for="judul">
                                Judul laporan *
                            </label>

                            <input
                                type="text"
                                id="judul"
                                name="judul"
                                placeholder="Contoh: Proyektor tidak menyala"
                                maxlength="150"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label for="lokasi">
                                Lokasi *
                            </label>

                            <input
                                type="text"
                                id="lokasi"
                                name="lokasi"
                                placeholder="Contoh: Gedung B, Ruang B-204"
                                maxlength="200"
                                required
                            >

                        </div>

                    </div>

                    <div class="form-group">

                        <label for="deskripsi">
                            Deskripsi kerusakan *
                        </label>

                        <textarea
                            id="deskripsi"
                            name="deskripsi"
                            placeholder="Ceritakan apa yang rusak, kapan ditemukan, dan dampaknya."
                            required
                        ></textarea>

                    </div>

                    <div class="form-group">

                        <label for="foto">
                            Foto kerusakan *
                        </label>

                        <div class="upload-box">

                            <div class="upload-info">

                                <div class="upload-icon">
                                    ⇧
                                </div>

                                <div class="upload-text">

                                    <strong>
                                        Pilih atau seret foto ke sini
                                    </strong>

                                    <small>
                                        Unggah maksimal 5 foto yang menunjukkan kerusakan.
                                    </small>

                                </div>

                            </div>

                            <label for="foto" class="btn-pilih">
                                Pilih foto
                            </label>

                            <input
                                type="file"
                                id="foto"
                                name="foto[]"
                                class="file-input"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                                required
                            >

                        </div>

                        <div id="file-list" class="file-list">
                            Belum ada foto yang dipilih.
                        </div>

                    </div>

                    <div class="form-actions">

                        <a href="dashboard.php" class="btn-batal">
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="btn-kirim"
                        >
                            Kirim laporan →
                        </button>

                    </div>

                </form>

            </div>

            <!-- PANEL PETUNJUK -->
            <aside class="guide-card">

                <h3 class="guide-title">
                    Sebelum mengirim
                </h3>

                <div class="guide-item">

                    <div class="guide-number">
                        01
                    </div>

                    <div class="guide-text">

                        <strong>
                            Tulis lokasi spesifik
                        </strong>

                        <p>
                            Sertakan gedung, lantai, dan nomor ruang.
                        </p>

                    </div>

                </div>

                <div class="guide-item">

                    <div class="guide-number">
                        02
                    </div>

                    <div class="guide-text">

                        <strong>
                            Ambil foto yang jelas
                        </strong>

                        <p>
                            Pastikan bagian yang rusak terlihat.
                        </p>

                    </div>

                </div>

                <div class="guide-item">

                    <div class="guide-number">
                        03
                    </div>

                    <div class="guide-text">

                        <strong>
                            Pantau status
                        </strong>

                        <p>
                            Laporan baru berstatus Menunggu Verifikasi.
                        </p>

                    </div>

                </div>

            </aside>

        </div>

    </section>

</main>

<!-- MENAMPILKAN NAMA FOTO YANG DIPILIH -->
<script>
const inputFoto = document.getElementById('foto');
const daftarFoto = document.getElementById('file-list');

inputFoto.addEventListener('change', function () {

    const files = this.files;

    if (files.length === 0) {
        daftarFoto.textContent = 'Belum ada foto yang dipilih.';
        return;
    }

    if (files.length > 5) {
        alert('Maksimal hanya boleh mengunggah 5 foto.');
        this.value = '';
        daftarFoto.textContent = 'Belum ada foto yang dipilih.';
        return;
    }

    let daftar = '';

    for (let i = 0; i < files.length; i++) {
        daftar += (i + 1) + '. ' + files[i].name;

        if (i < files.length - 1) {
            daftar += '<br>';
        }
    }

    daftarFoto.innerHTML = daftar;
});
</script>

</body>
</html>
```

