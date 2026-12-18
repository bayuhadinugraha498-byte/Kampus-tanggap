
<?php
session_start();

require_once "../config/database.php";

// Periksa login
if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

// Pastikan hanya mahasiswa yang bisa mengirim laporan
if (
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'mahasiswa'
) {
    exit("Akses ditolak.");
}

// Pastikan data dikirim melalui POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: buat_laporan.php");
    exit;
}

// Ambil data formulir
$judul = trim($_POST['judul'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$lokasi = trim($_POST['lokasi'] ?? '');

// Validasi input
if ($judul === '' || $deskripsi === '' || $lokasi === '') {
    exit("Semua kolom wajib diisi.");
}

// Ambil ID mahasiswa
$stmt = $pdo->prepare(
    "SELECT id_mahasiswa
     FROM mahasiswa
     WHERE id_user = ?"
);

$stmt->execute([$_SESSION['id_user']]);
$mahasiswa = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$mahasiswa) {
    exit("Data mahasiswa tidak ditemukan.");
}

$id_mahasiswa = $mahasiswa['id_mahasiswa'];

// Periksa foto
if (
    !isset($_FILES['foto']) ||
    empty($_FILES['foto']['name'][0])
) {
    exit("Foto bukti wajib diunggah.");
}

$foto = $_FILES['foto'];
$jumlahFoto = count($foto['name']);

if ($jumlahFoto > 5) {
    exit("Maksimal 5 foto.");
}

$folderUpload = "../uploads/laporan/";

if (!is_dir($folderUpload)) {
    exit("Folder penyimpanan foto tidak ditemukan.");
}

$ekstensiDiizinkan = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

$fileFoto = [];

$finfo = new finfo(FILEINFO_MIME_TYPE);

for ($i = 0; $i < $jumlahFoto; $i++) {

    if ($foto['error'][$i] !== UPLOAD_ERR_OK) {
        exit("Terjadi kesalahan saat mengunggah foto.");
    }

    if ($foto['size'][$i] > 2 * 1024 * 1024) {
        exit("Ukuran setiap foto maksimal 2 MB.");
    }

    $mime = $finfo->file($foto['tmp_name'][$i]);

    if (!isset($ekstensiDiizinkan[$mime])) {
        exit("Format foto harus JPG, PNG, atau WEBP.");
    }

    $namaFile = bin2hex(random_bytes(16))
        . "." . $ekstensiDiizinkan[$mime];

    $fileFoto[] = [
        'tmp' => $foto['tmp_name'][$i],
        'nama' => $namaFile
    ];
}

$fotoTersimpan = [];

try {

    // Simpan laporan, riwayat status, dan foto
    // dalam satu transaksi database
    $pdo->beginTransaction();

    // 1. Simpan laporan baru
    $stmt = $pdo->prepare(
        "INSERT INTO laporan
        (id_mahasiswa, judul, deskripsi, lokasi)
        VALUES (?, ?, ?, ?)"
    );

    $stmt->execute([
        $id_mahasiswa,
        $judul,
        $deskripsi,
        $lokasi
    ]);

    $id_laporan = $pdo->lastInsertId();

    // 2. Simpan riwayat status awal
    $stmtRiwayat = $pdo->prepare(
        "INSERT INTO riwayat_status
        (id_laporan, status_sebelumnya, status_baru, keterangan)
        VALUES (?, NULL, ?, ?)"
    );

    $stmtRiwayat->execute([
        $id_laporan,
        'Menunggu Verifikasi',
        'Laporan berhasil dikirim oleh mahasiswa.'
    ]);

    // 3. Simpan foto laporan
    $stmtFoto = $pdo->prepare(
        "INSERT INTO foto_laporan
        (id_laporan, file_path)
        VALUES (?, ?)"
    );

    foreach ($fileFoto as $file) {

        $tujuan = $folderUpload . $file['nama'];

        if (!move_uploaded_file($file['tmp'], $tujuan)) {
            throw new Exception("Gagal menyimpan foto.");
        }

        $fotoTersimpan[] = $tujuan;

        $stmtFoto->execute([
            $id_laporan,
            "uploads/laporan/" . $file['nama']
        ]);
    }

    // 4. Simpan semua perubahan
    $pdo->commit();

    header("Location: dashboard.php?pesan=berhasil");
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Hapus foto yang sudah sempat dipindahkan
    foreach ($fotoTersimpan as $path) {
        if (file_exists($path)) {
            unlink($path);
        }
    }

    error_log($e->getMessage());

    exit(
        "Pengaduan gagal disimpan. "
        . "Silakan periksa konfigurasi dan coba lagi."
    );
}

