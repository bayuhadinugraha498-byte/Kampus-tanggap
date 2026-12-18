<?php
session_start();
// Jika pengguna sudah login,
// arahkan ke dashboard sesuai role.
if (isset($_SESSION['id_user'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
        exit;
    } elseif ($_SESSION['role'] === 'mahasiswa') {
        header("Location: mahasiswa/dashboard.php");
        exit;
    } elseif ($_SESSION['role'] === 'petugas_teknis') {
        header("Location: petugas/dashboard.php");
        exit;
    }
}

// Jika belum login, tampilkan halaman awal.
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Kampus Tanggap</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="navbar">
        <h2>Kampus Tanggap</h2>
    </div>

    <section class="hero">
        <h1>Sistem Kampus Tanggap</h1>

        <p>
            Sistem Pengaduan dan Penanganan Kerusakan
            Fasilitas Kampus. Laporkan kerusakan fasilitas
            dengan mudah dan pantau proses penanganannya.
        </p>

        <a href="login.php" class="btn">
            Masuk ke Sistem
        </a>
    </section>

    <footer class="footer">
        <p>&copy; 2026 Sistem Kampus Tanggap</p>
    </footer>

</body>
</html>

