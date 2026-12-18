
<?php
session_start();

require_once "config/database.php";

// Pastikan data dikirim menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

// Ambil input pengguna
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validasi input
if ($username === '' || $password === '') {
    header("Location: login.php?error=kosong");
    exit;
}

// Cari akun berdasarkan username
$stmt = $pdo->prepare(
    "SELECT * FROM users WHERE username = ?"
);

$stmt->execute([$username]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Periksa akun dan password
if (!$user || !password_verify($password, $user['password'])) {
    header("Location: login.php?error=salah");
    exit;
}

// Regenerasi session
session_regenerate_id(true);

// Simpan identitas pengguna
$_SESSION['id_user'] = $user['id_user'];
$_SESSION['username'] = $user['username'];
$_SESSION['nama'] = $user['nama'];
$_SESSION['role'] = $user['role'];

// Arahkan sesuai role
if ($user['role'] === 'admin') {

    header("Location: admin/dashboard.php");

} elseif ($user['role'] === 'mahasiswa') {

    header("Location: mahasiswa/dashboard.php");

} elseif ($user['role'] === 'petugas_teknis') {

    header("Location: petugas/dashboard.php");

} else {

    session_unset();
    session_destroy();

    header("Location: login.php?error=role");
}

exit;
