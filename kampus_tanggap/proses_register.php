
<?php
session_start();

require_once "config/database.php";

// Pastikan hanya menerima data dari formulir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.php");
    exit;
}

// Ambil data formulir
$nama = trim($_POST['nama'] ?? '');
$nim = trim($_POST['nim'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

// Validasi kolom wajib
if (
    $nama === '' ||
    $nim === '' ||
    $email === '' ||
    $password === '' ||
    $konfirmasi_password === ''
) {
    header("Location: register.php?error=kosong");
    exit;
}

// Validasi panjang data
if (
    strlen($nama) > 100 ||
    strlen($nim) > 20 ||
    strlen($email) > 150
) {
    header("Location: register.php?error=panjang");
    exit;
}

// Validasi email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: register.php?error=email");
    exit;
}

// Validasi password
if (strlen($password) < 8) {
    header("Location: register.php?error=password");
    exit;
}

// Konfirmasi password
if ($password !== $konfirmasi_password) {
    header("Location: register.php?error=konfirmasi");
    exit;
}

try {
    // Periksa apakah email sudah digunakan
    $cekEmail = $pdo->prepare(
        "SELECT id_user FROM users WHERE email = ?"
    );
    $cekEmail->execute([$email]);

    if ($cekEmail->fetch()) {
        header("Location: register.php?error=email_terdaftar");
        exit;
    }

    // Periksa apakah NIM sudah digunakan
    $cekNim = $pdo->prepare(
        "SELECT id_mahasiswa FROM mahasiswa WHERE nim = ?"
    );
    $cekNim->execute([$nim]);

    if ($cekNim->fetch()) {
        header("Location: register.php?error=nim_terdaftar");
        exit;
    }

    // Mulai transaksi
    $pdo->beginTransaction();

    // Enkripsi password
    $passwordHash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Simpan akun pengguna
    $stmtUser = $pdo->prepare(
        "INSERT INTO users (username, email, password, nama, role)
         VALUES (NULL, ?, ?, ?, 'mahasiswa')"
    );

    $stmtUser->execute([
        $email,
        $passwordHash,
        $nama
    ]);

    // Ambil ID pengguna yang baru dibuat
    $idUser = $pdo->lastInsertId();

    // Simpan data mahasiswa
    // Jurusan akan dilengkapi setelah pendaftaran
    $stmtMahasiswa = $pdo->prepare(
        "INSERT INTO mahasiswa (id_user, nim, jurusan)
         VALUES (?, ?, NULL)"
    );

    $stmtMahasiswa->execute([
        $idUser,
        $nim
    ]);

    // Simpan seluruh perubahan
    $pdo->commit();

    header("Location: login.php?daftar=berhasil");
    exit;

} catch (PDOException $e) {

    // Batalkan transaksi jika masih aktif
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Catat error untuk pemeriksaan
    error_log($e->getMessage());

    header("Location: register.php?error=gagal");
    exit;
}
