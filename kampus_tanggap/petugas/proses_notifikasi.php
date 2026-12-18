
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

// Memastikan request menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: notifikasi.php");
    exit;
}

// Memeriksa token CSRF
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    exit("Permintaan tidak valid. Silakan kembali dan coba lagi.");
}

// Mengambil ID notifikasi
$idNotifikasi = filter_input(
    INPUT_POST,
    'id_notifikasi',
    FILTER_VALIDATE_INT
);

if (!$idNotifikasi) {
    exit("ID notifikasi tidak valid.");
}

try {
    // Memperbarui notifikasi milik petugas yang sedang login saja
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

    header("Location: notifikasi.php?pesan=dibaca");
    exit;

} catch (PDOException $e) {

    error_log("Kesalahan notifikasi petugas: " . $e->getMessage());

    exit("Notifikasi gagal diperbarui. Silakan coba kembali.");
}
