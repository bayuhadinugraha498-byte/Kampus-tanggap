```php
<?php
session_start();

require_once "../config/database.php";

// ==========================================
// 1. MEMASTIKAN ADMIN SUDAH LOGIN
// ==========================================
if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// ==========================================
// 2. MEMASTIKAN REQUEST MENGGUNAKAN POST
// ==========================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: tugas_laporan.php");
    exit;
}

// ==========================================
// 3. MEMERIKSA TOKEN CSRF
// ==========================================
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    exit("Permintaan tidak valid. Silakan kembali dan coba lagi.");
}

// ==========================================
// 4. MENGAMBIL DATA FORMULIR
// ==========================================
$idLaporan = filter_input(
    INPUT_POST,
    'id_laporan',
    FILTER_VALIDATE_INT
);

$idPetugas = filter_input(
    INPUT_POST,
    'id_petugas',
    FILTER_VALIDATE_INT
);

$catatan = $_POST['catatan_admin'] ?? '';

if (
    !$idLaporan ||
    !$idPetugas ||
    !is_string($catatan)
) {
    exit("Data laporan atau petugas tidak valid.");
}

$catatan = trim($catatan);

if (mb_strlen($catatan, 'UTF-8') > 1000) {
    exit("Catatan admin maksimal 1000 karakter.");
}

try {

    // ==========================================
    // 5. MEMULAI TRANSAKSI
    // ==========================================
    $pdo->beginTransaction();

    // ==========================================
    // 6. MEMERIKSA LAPORAN
    // ==========================================
    $stmt = $pdo->prepare(
        "SELECT
            id_laporan,
            id_mahasiswa,
            status
         FROM laporan
         WHERE id_laporan = ?
         FOR UPDATE"
    );

    $stmt->execute([$idLaporan]);

    $laporan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$laporan) {
        throw new Exception("Laporan tidak ditemukan.");
    }

    if ($laporan['status'] !== 'Terverifikasi') {
        throw new Exception(
            "Laporan tidak tersedia untuk penugasan."
        );
    }

    // ==========================================
    // 7. MEMERIKSA PETUGAS TEKNIS
    // ==========================================
    $stmt = $pdo->prepare(
        "SELECT
            pt.id_petugas,
            pt.id_user,
            u.nama
         FROM petugas_teknis pt
         INNER JOIN users u
            ON pt.id_user = u.id_user
         WHERE pt.id_petugas = ?
           AND u.role = 'petugas_teknis'"
    );

    $stmt->execute([$idPetugas]);

    $petugas = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$petugas) {
        throw new Exception(
            "Petugas teknis tidak ditemukan."
        );
    }

    // ==========================================
    // 8. MENGAMBIL DATA ADMIN
    // ==========================================
    $stmt = $pdo->prepare(
        "SELECT id_admin
         FROM admin
         WHERE id_user = ?"
    );

    $stmt->execute([$_SESSION['id_user']]);

    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        throw new Exception(
            "Data admin tidak ditemukan."
        );
    }

    // ==========================================
    // 9. MENYIMPAN DATA PENUGASAN
    // ==========================================
    $stmt = $pdo->prepare(
        "INSERT INTO penugasan
         (
            id_laporan,
            id_petugas,
            catatan_admin
         )
         VALUES (?, ?, ?)"
    );

    $stmt->execute([
        $idLaporan,
        $idPetugas,
        $catatan !== '' ? $catatan : null
    ]);

    // ==========================================
    // 10. MEMPERBARUI STATUS LAPORAN
    // ==========================================
    $stmt = $pdo->prepare(
        "UPDATE laporan
         SET status = 'Ditugaskan',
             id_admin = ?
         WHERE id_laporan = ?"
    );

    $stmt->execute([
        $admin['id_admin'],
        $idLaporan
    ]);

    // ==========================================
    // 11. MENYIMPAN RIWAYAT STATUS
    // ==========================================
    $keterangan = "Laporan ditugaskan kepada petugas teknis bernama "
        . $petugas['nama'] . ".";

    if ($catatan !== '') {
        $keterangan .= " Catatan admin: " . $catatan;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO riwayat_status
         (
            id_laporan,
            status_sebelumnya,
            status_baru,
            keterangan
         )
         VALUES (?, ?, ?, ?)"
    );

    $stmt->execute([
        $idLaporan,
        'Terverifikasi',
        'Ditugaskan',
        $keterangan
    ]);

    // ==========================================
    // 12. MENGAMBIL AKUN MAHASISWA
    // ==========================================
    $stmt = $pdo->prepare(
        "SELECT id_user
         FROM mahasiswa
         WHERE id_mahasiswa = ?"
    );

    $stmt->execute([
        $laporan['id_mahasiswa']
    ]);

    $mahasiswa = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$mahasiswa) {
        throw new Exception(
            "Data mahasiswa tidak ditemukan."
        );
    }

    // ==========================================
    // 13. MENGIRIM NOTIFIKASI MAHASISWA
    // ==========================================
    $stmtNotifikasi = $pdo->prepare(
        "INSERT INTO notifikasi
         (
            id_user,
            id_laporan,
            pesan
         )
         VALUES (?, ?, ?)"
    );

    $stmtNotifikasi->execute([
        $mahasiswa['id_user'],
        $idLaporan,
        'Laporan Anda telah diverifikasi dan ditugaskan kepada petugas teknis.'
    ]);

    // ==========================================
    // 14. MENGIRIM NOTIFIKASI PETUGAS
    // ==========================================
    $stmtNotifikasi->execute([
        $petugas['id_user'],
        $idLaporan,
        'Anda mendapatkan tugas baru untuk menangani laporan fasilitas.'
    ]);

    // ==========================================
    // 15. MENYELESAIKAN TRANSAKSI
    // ==========================================
    $pdo->commit();

    // Membuat token CSRF baru
    $_SESSION['csrf_token'] = bin2hex(
        random_bytes(32)
    );

    // Kembali ke halaman penugasan
    header(
        "Location: tugas_laporan.php?pesan=berhasil"
    );
    exit;

} catch (Throwable $e) {

    // Membatalkan transaksi jika terjadi kesalahan
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Mencatat kesalahan ke log PHP
    error_log(
        "Kesalahan penugasan: " . $e->getMessage()
    );

    exit(
        "Penugasan gagal diproses. "
        . "Silakan periksa data dan coba kembali."
    );
}
