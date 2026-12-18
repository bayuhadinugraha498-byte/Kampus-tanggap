
<?php
session_start();

$pesan = '';

if (isset($_GET['error'])) {
    if ($_GET['error'] === 'kosong') {
        $pesan = 'Username dan password wajib diisi.';
    } elseif ($_GET['error'] === 'salah') {
        $pesan = 'Username atau password salah.';
    } elseif ($_GET['error'] === 'role') {
        $pesan = 'Role pengguna tidak valid.';
    }
}

if (isset($_GET['daftar']) && $_GET['daftar'] === 'berhasil') {
    $pesan = 'Pendaftaran berhasil! Silakan masuk menggunakan akun Anda.';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Kampus Tanggap</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f6f7f2;
            color: #17372d;
        }

        .login-page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        /* BAGIAN KIRI */

        .login-left {
            background: #103b30;
            color: white;
            padding: 40px 9%;
            display: flex;
            flex-direction: column;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 55px;
        }

        .brand-icon {
            width: 42px;
            height: 42px;
            background: #d5f28b;
            color: #103b30;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .brand-icon svg {
            width: 25px;
            height: 25px;
        }

        .brand-name h2 {
            font-size: 17px;
        }

        .brand-name p {
            font-size: 9px;
            letter-spacing: 2px;
            color: #c4d7ca;
            margin-top: 3px;
        }

        .intro-label {
            color: #d5f28b;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 14px;
        }

        .login-left h1 {
            font-size: clamp(30px, 3.5vw, 40px);
            line-height: 1.15;
            margin-bottom: 16px;
        }

        .intro-description {
            color: #c4d7ca;
            font-size: 14px;
            line-height: 1.8;
            max-width: 500px;
        }

        .illustration {
            margin-top: 24px;
            width: 100%;
            height: 198px;
            border: 1px solid rgba(196, 231, 196, .2);
            border-radius: 15px;
            background: #17483a;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .illustration svg {
            width: 95%;
            height: 95%;
        }

        .steps {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 22px;
        }

        .step {
            background: rgba(255, 255, 255, .09);
            padding: 11px;
            border-radius: 9px;
        }

        .step span {
            display: block;
            color: #d5f28b;
            font-size: 10px;
            font-weight: bold;
        }

        .step strong {
            font-size: 12px;
        }

        .left-footer {
            margin-top: 22px;
            color: #c4d7ca;
            font-size: 9px;
            letter-spacing: 2px;
        }

        /* BAGIAN KANAN */

        .login-right {
            background: #f6f7f2;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 45px 10%;
        }

        .login-form-area {
            width: 100%;
            max-width: 470px;
        }

        .login-form-area h2 {
            color: #17372d;
            font-size: 36px;
            margin-bottom: 5px;
        }

        .form-description {
            color: #69736c;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 21px;
        }

        .form-group label {
            display: block;
            color: #263c32;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .form-group input {
            width: 100%;
            height: 43px;
            padding: 0 13px;
            background: white;
            border: 1px solid #dce1da;
            border-radius: 9px;
            outline: none;
            font-size: 13px;
        }

        .form-group input:focus {
            border-color: #28644e;
            box-shadow: 0 0 0 3px rgba(40, 100, 78, .1);
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 45px;
        }

        .toggle-password {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #65736b;
            cursor: pointer;
            font-size: 12px;
        }

        .message {
            padding: 11px 13px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 18px;
            background: #dcfce7;
            color: #166534;
        }

        .message.error {
            background: #fee2e2;
            color: #b91c1c;
        }

        .btn-register {
            width: 100%;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #103b30;
            border-radius: 9px;
            background: transparent;
            color: #103b30;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            margin-bottom: 12px;
            transition: .2s;
        }

        .btn-register:hover {
            background: #e8efe9;
            color: #103b30;
        }

        .btn-submit {
            width: 100%;
            height: 43px;
            border: none;
            border-radius: 9px;
            background: #103b30;
            color: white;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-submit:hover {
            background: #195440;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #52645a;
            font-size: 12px;
            text-decoration: none;
        }

        /* RESPONSIVE */

        @media (max-width: 850px) {
            .login-page {
                grid-template-columns: 1fr;
            }

            .login-left {
                padding: 35px 8%;
            }

            .brand {
                margin-bottom: 35px;
            }

            .login-right {
                padding: 55px 8%;
            }
        }

        @media (max-width: 480px) {
            .login-left {
                padding: 28px 22px;
            }

            .login-right {
                padding: 40px 22px;
            }

            .login-form-area h2 {
                font-size: 30px;
            }

            .steps {
                gap: 7px;
            }

            .step {
                padding: 9px;
            }
        }
    </style>
</head>

<body>

<div class="login-page">

    <section class="login-left">

        <div class="brand">
            <div class="brand-icon">
                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9L12 3L21 9H3Z"/>
                    <path d="M5 10V18M9 10V18M15 10V18M19 10V18"/>
                    <path d="M3 20H21M4 18H20"/>
                </svg>
            </div>

            <div class="brand-name">
                <h2>Kampus Tanggap</h2>
                <p>LAYANAN FASILITAS</p>
            </div>
        </div>

        <div class="intro-label">
            PORTAL PENGADUAN FASILITAS
        </div>

        <h1>
            Kampus terawat,<br>
            belajar lebih nyaman.
        </h1>

        <p class="intro-description">
            Laporkan kerusakan fasilitas kampus dan ikuti
            penanganannya, mulai dari laporan masuk hingga
            perbaikan selesai.
        </p>

        <div class="illustration">
            <svg viewBox="0 0 500 210" fill="none"
                 xmlns="http://www.w3.org/2000/svg">

                <path d="M45 120L250 48L455 120L250 190L45 120Z"
                      stroke="#8db99e" stroke-width="1.5"/>

                <path d="M105 119L250 65L395 119L250 172L105 119Z"
                      stroke="#b8e4b5" stroke-width="2"/>

                <path d="M190 80L270 42L350 80L270 119L190 80Z"
                      fill="#174c3b" stroke="#d5f28b" stroke-width="2"/>

                <path d="M190 80V132L270 166V119"
                      fill="#174c3b" stroke="#d5f28b" stroke-width="2"/>

                <path d="M270 119V166L350 132V80"
                      fill="#205642" stroke="#d5f28b" stroke-width="2"/>

                <path d="M200 95L270 125L340 95"
                      stroke="#d5f28b" stroke-width="2"/>

                <path d="M200 109L270 139L340 109"
                      stroke="#d5f28b" stroke-width="2"/>

                <path d="M250 144V160M300 136V160"
                      stroke="#d5f28b" stroke-width="3"/>

                <circle cx="120" cy="58" r="8" stroke="#d5f28b"/>
                <circle cx="420" cy="68" r="8" stroke="#d5f28b"/>
                <circle cx="440" cy="170" r="8" stroke="#d5f28b"/>
            </svg>
        </div>

        <div class="steps">
            <div class="step">
                <span>01</span>
                <strong>Laporkan</strong>
            </div>

            <div class="step">
                <span>02</span>
                <strong>Verifikasi</strong>
            </div>

            <div class="step">
                <span>03</span>
                <strong>Tangani</strong>
            </div>
        </div>

        <div class="left-footer">
            LAYANAN INTERNAL KAMPUS
        </div>

    </section>

    <section class="login-right">

        <div class="login-form-area">

            <h2>Masuk ke portal</h2>

            <p class="form-description">
                Gunakan akun kampus untuk melanjutkan ke
                dasbor sesuai peran Anda.
            </p>

            <?php if ($pesan !== ''): ?>
                <div class="message <?= isset($_GET['error']) ? 'error' : '' ?>">
                    <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form action="proses_login.php" method="POST">

                <div class="form-group">
                    <label for="username">Username Kampus</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Masukkan username kampus"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Kata sandi</label>

                    <div class="password-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan kata sandi"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword()"
                        >
                            Lihat
                        </button>
                    </div>
                </div>

                <a href="register.php" class="btn-register">
                    Daftar Akun
                </a>

                <button type="submit" class="btn-submit">
                    Masuk →
                </button>

            </form>

            <a href="index.php" class="back-link">
                Kembali ke halaman utama
            </a>

        </div>

    </section>

</div>

<script>
function togglePassword() {
    const password = document.getElementById('password');
    const tombol = document.querySelector('.toggle-password');

    if (password.type === 'password') {
        password.type = 'text';
        tombol.textContent = 'Sembunyikan';
    } else {
        password.type = 'password';
        tombol.textContent = 'Lihat';
    }
}
</script>

</body>
</html>


