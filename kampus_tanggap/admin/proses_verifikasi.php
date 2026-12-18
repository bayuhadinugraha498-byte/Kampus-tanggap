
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

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: laporan.php");
    exit;
}

// Periksa token CSRF
if (
    !isset($_SESSION['csrf_token'], $_POST['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    exit("Permintaan tidak valid. Silakan kembali dan coba lagi.");
}

// Ambil data formulir
$id_laporan = filter_input(
    INPUT_POST,
    'id_laporan',
    FILTER_VALIDATE_INT
);

$aksi = $_POST['aksi'] ?? '';
$alasan = trim($_POST['alasan_penolakan'] ?? '');

if (!$id_laporan || $id_laporan <= 0) {
    exit("ID laporan tidak valid.");
}

if (!in_array($aksi, ['verifikasi', 'tolak'], true)) {
    exit("Aksi tidak valid.");
}

if ($aksi === 'tolak' && $alasan === '') {
    exit("Alasan penolakan wajib diisi.");
}

try {

    $pdo->beginTransaction();

    // Ambil laporan dan kunci selama proses
    $stmt = $pdo->prepare(
        "SELECT status
         FROM laporan
         WHERE id_laporan = ?
         FOR UPDATE"
    );

    $stmt->execute([$id_laporan]);
    $laporan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$laporan) {
        throw new Exception("Laporan tidak ditemukan.");
    }

    if ($laporan['status'] !== 'Menunggu Verifikasi') {
        throw new Exception("Laporan sudah pernah diproses.");
    }

    // Ambil ID admin
    $stmt = $pdo->prepare(
        "SELECT id_admin
         FROM admin
         WHERE id_user = ?"
    );

    $stmt->execute([$_SESSION['id_user']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        throw new Exception("Data admin tidak ditemukan.");
    }

    $statusLama = $laporan['status'];

    // Tentukan status dan keterangan
    if ($aksi === 'verifikasi') {

        $statusBaru = 'Terverifikasi';

        $keterangan = 'Laporan telah diverifikasi oleh admin dan menunggu penugasan kepada petugas teknis.';

        $pesan = 'Pengaduan kamu telah diverifikasi oleh admin.';

        $alasanSimpan = null;

    } else {

        $statusBaru = 'Ditolak';

        $keterangan = 'Laporan ditolak oleh admin. Alasan: ' . $alasan;

        $pesan = 'Pengaduan kamu ditolak. Alasan: ' . $alasan;

        $alasanSimpan = $alasan;
    }

    // Perbarui laporan
    $stmt = $pdo->prepare(
        "UPDATE laporan
         SET status = ?,
             id_admin = ?,
             alasan_penolakan = ?
         WHERE id_laporan = ?"
    );

    $stmt->execute([
        $statusBaru,
        $admin['id_admin'],
        $alasanSimpan,
        $id_laporan
    ]);

    // Simpan riwayat perubahan status
    $stmt = $pdo->prepare(
        "INSERT INTO riwayat_status
         (id_laporan, status_sebelumnya, status_baru, keterangan)
         VALUES (?, ?, ?, ?)"
    );

    $stmt->execute([
        $id_laporan,
        $statusLama,
        $statusBaru,
        $keterangan
    ]);

    // Ambil pemilik laporan
    $stmt = $pdo->prepare(
        "SELECT mahasiswa.id_user
         FROM laporan
         JOIN mahasiswa
         ON laporan.id_mahasiswa = mahasiswa.id_mahasiswa
         WHERE laporan.id_laporan = ?"
    );

    $stmt->execute([$id_laporan]);
    $pemilik = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pemilik) {
        throw new Exception("Pemilik laporan tidak ditemukan.");
    }

    // Buat notifikasi mahasiswa
    $stmt = $pdo->prepare(
        "INSERT INTO notifikasi
         (id_user, id_laporan, pesan)
         VALUES (?, ?, ?)"
    );

    $stmt->execute([
        $pemilik['id_user'],
        $id_laporan,
        $pesan
    ]);

    // Simpan transaksi
    $pdo->commit();

    // Buat token CSRF baru
    unset($_SESSION['csrf_token']);

    header("Location: detail_laporan.php?id=" . $id_laporan);
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    exit("Proses laporan gagal. Silakan periksa data dan coba lagi.");
}


