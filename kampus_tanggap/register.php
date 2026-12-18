
<?php
session_start();

$pesan = '';

if (isset($_GET['error'])) {
    $errors = [
        'kosong' => 'Semua kolom wajib diisi.',
        'panjang' => 'Nama, NIM, atau email terlalu panjang.',
        'email' => 'Format email tidak valid.',
        'password' => 'Password minimal 8 karakter.',
        'konfirmasi' => 'Konfirmasi password tidak cocok.',
        'email_terdaftar' => 'Email sudah digunakan. Silakan gunakan email lain.',
        'nim_terdaftar' => 'NIM sudah terdaftar.',
        'gagal' => 'Pendaftaran gagal. Silakan coba kembali.'
    ];

    $pesan = $errors[$_GET['error']] ?? 'Terjadi kesalahan.';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Kampus Tanggap</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        html, body {
            width: 100%;
            height: 100%;
            margin: 0;
        }

        body {
            min-height: 100vh;
            background: #f5f6f1;
            color: #193b31;
        }

        .wrapper {
            width: 100%;
            min-height: 100vh;
            height: 100vh;
            display: grid;
            grid-template-columns: 44% 56%;
            background: #f7f8f3;
            overflow: hidden;
        }

        /* PANEL KIRI */

        .left-panel {
            background: #123b30;
            color: #ffffff;
            padding: 6vh 5.5%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            position: absolute;
            top: 6%;
            left: 5.5%;
        }

        .logo-icon {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            background: #d7f18d;
            color: #174334;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 21px;
        }

        .logo-text h3 {
            font-size: 15px;
            font-weight: 700;
        }

        .logo-text small {
            font-size: 8px;
            letter-spacing: 2px;
            color: #c4d5c9;
        }

        .left-content {
            width: 100%;
            max-width: 650px;
            margin: 35px auto 0;
        }

        .eyebrow {
            color: #d7ef91;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-bottom: 15px;
        }

        .left-panel h1 {
            font-size: clamp(30px, 3vw, 48px);
            line-height: 1.15;
            margin-bottom: 17px;
            letter-spacing: -1px;
        }

        .description {
            color: #c3d2cb;
            font-size: 14px;
            line-height: 1.7;
            max-width: 500px;
        }

        /* ILUSTRASI */

        .illustration {
            width: 100%;
            height: clamp(190px, 29vh, 300px);
            margin: 25px 0 20px;
            border: 1px solid rgba(191, 230, 199, 0.15);
            border-radius: 14px;

            background:
                linear-gradient(rgba(170, 220, 190, .07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(170, 220, 190, .07) 1px, transparent 1px),
                #174638;

            background-size: 28px 28px;

            display: flex;
            justify-content: center;
            align-items: center;
        }

        .illustration svg {
            width: 95%;
            height: 95%;
        }

        /* TAHAPAN */

        .steps {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .step {
            background: rgba(190, 225, 196, 0.10);
            padding: 14px 12px;
            border-radius: 8px;
        }

        .step small {
            display: block;
            color: #d7ef91;
            font-size: 10px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .step strong {
            font-size: 12px;
        }

        .footer-left {
            position: absolute;
            bottom: 5%;
            left: 5.5%;
            color: #b8cfc2;
            font-size: 10px;
            letter-spacing: 2px;
        }

        /* PANEL KANAN */

        .right-panel {
            width: 100%;
            padding: 5vh 12%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            overflow-y: auto;
        }

        .right-panel h2 {
            font-size: clamp(28px, 2.5vw, 40px);
            color: #193b31;
            margin-bottom: 5px;
            letter-spacing: -1px;
        }

        .subtitle {
            color: #7c827d;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .form-title {
            font-size: 19px;
            margin-bottom: 5px;
            color: #203a31;
        }

        .form-description {
            color: #858b85;
            font-size: 12px;
            margin-bottom: 22px;
        }

        .form-group {
            margin-bottom: 17px;
        }

        .form-group label {
            display: block;
            color: #253b32;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 7px;
        }

        .form-group input {
            width: 100%;
            height: 48px;
            border: 1px solid #e1e5df;
            border-radius: 9px;
            padding: 0 15px;
            outline: none;
            background: #ffffff;
            color: #263d32;
            font-size: 13px;
            transition: .2s;
        }

        .form-group input:focus {
            border-color: #245c48;
            box-shadow: 0 0 0 3px rgba(36, 92, 72, 0.08);
        }

        .password-wrap {
            position: relative;
        }

        .password-wrap input {
            padding-right: 48px;
        }

        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #718078;
            cursor: pointer;
            font-size: 19px;
        }

        /* PESAN ERROR */

        .alert {
            background: #fde8e7;
            border: 1px solid #f4c4c1;
            color: #a52b25;
            border-radius: 7px;
            padding: 12px 14px;
            font-size: 13px;
            margin-bottom: 17px;
        }

        /* TOMBOL */

        .btn-submit {
            width: 100%;
            height: 49px;
            border: none;
            border-radius: 9px;
            background: #123b30;
            color: white;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 3px;
            transition: .2s;
        }

        .btn-submit:hover {
            background: #205744;
        }

        .login-link {
            text-align: center;
            margin-top: 13px;
            font-size: 12px;
            color: #777f78;
        }

        .login-link a {
            color: #174b38;
            font-weight: 700;
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        /* RESPONSIVE */

        @media (max-width: 900px) {
            .wrapper {
                grid-template-columns: 42% 58%;
            }

            .left-panel {
                padding: 5vh 7%;
            }

            .right-panel {
                padding: 5vh 8%;
            }

            .left-panel h1 {
                font-size: 30px;
            }

            .description {
                font-size: 12px;
            }
        }

        @media (max-width: 650px) {
            html, body {
                height: auto;
            }

            .wrapper {
                height: auto;
                min-height: 100vh;
                grid-template-columns: 1fr;
                overflow: visible;
            }

            .left-panel {
                min-height: 500px;
                padding: 110px 25px 65px;
            }

            .logo {
                top: 30px;
                left: 25px;
            }

            .left-content {
                margin-top: 0;
            }

            .left-panel h1 {
                font-size: 30px;
            }

            .illustration {
                height: 200px;
            }

            .footer-left {
                bottom: 25px;
                left: 25px;
            }

            .right-panel {
                padding: 45px 25px;
                overflow: visible;
            }
        }
    </style>
</head>

<body>

<div class="wrapper">

    <!-- PANEL KIRI -->
    <section class="left-panel">

        <div class="logo">
            <div class="logo-icon">⌂</div>

            <div class="logo-text">
                <h3>Kampus Tanggap</h3>
                <small>LAYANAN FASILITAS</small>
            </div>
        </div>

        <div class="left-content">

            <div class="eyebrow">
                PORTAL PENGADUAN FASILITAS
            </div>

            <h1>
                Kampus terawat,<br>
                belajar lebih nyaman.
            </h1>

            <p class="description">
                Laporkan kerusakan fasilitas kampus dan ikuti penanganannya,
                mulai dari laporan masuk hingga perbaikan selesai.
            </p>

            <div class="illustration">

                <svg viewBox="0 0 500 270"
                     xmlns="http://www.w3.org/2000/svg">

                    <g stroke="#8cbda0" stroke-width="1"
                       opacity=".35" fill="none">
                        <path d="M25 45 L110 45 L145 75"/>
                        <path d="M375 55 L450 55 L420 95"/>
                        <path d="M390 205 L455 205 L430 180"/>
                    </g>

                    <g stroke="#c5e59a" stroke-width="2"
                       stroke-linejoin="round">

                        <path d="M75 155 L250 65 L425 155 L250 225 Z"
                              fill="#345c49"/>

                        <path d="M75 155 L75 177 L250 247 L250 225 Z"
                              fill="#244a3c"/>

                        <path d="M425 155 L425 177 L250 247 L250 225 Z"
                              fill="#1e4939"/>

                        <path d="M165 105 L250 60 L335 105 L250 150 Z"
                              fill="#52775a"/>

                        <path d="M165 105 L165 160 L250 195 L250 150 Z"
                              fill="#294f3e"/>

                        <path d="M335 105 L335 160 L250 195 L250 150 Z"
                              fill="#41694e"/>

                        <path d="M165 125 L250 160 L335 125"
                              fill="none"/>

                        <path d="M165 145 L250 180 L335 145"
                              fill="none"/>

                        <path d="M230 165 L250 173 L250 211 L230 203 Z"
                              fill="#0d2e25"/>

                        <path d="M265 166 L282 159 L282 194 L265 202 Z"
                              fill="#0d2e25"/>
                    </g>

                    <g fill="#d7ef91"
                       stroke="#b9dc91" stroke-width="2">
                        <circle cx="90" cy="80" r="7"/>
                        <circle cx="410" cy="90" r="7"/>
                        <circle cx="440" cy="210" r="7"/>
                    </g>

                    <g fill="#ffffff">
                        <circle cx="90" cy="80" r="2"/>
                        <circle cx="410" cy="90" r="2"/>
                        <circle cx="440" cy="210" r="2"/>
                    </g>

                </svg>

            </div>

            <div class="steps">

                <div class="step">
                    <small>01</small>
                    <strong>Laporkan</strong>
                </div>

                <div class="step">
                    <small>02</small>
                    <strong>Verifikasi</strong>
                </div>

                <div class="step">
                    <small>03</small>
                    <strong>Tangani</strong>
                </div>

            </div>

        </div>

        <div class="footer-left">
            LAYANAN INTERNAL KAMPUS
        </div>

    </section>


    <!-- PANEL KANAN -->
    <section class="right-panel">

        <h2>Masuk ke portal</h2>

        <p class="subtitle">
            Gunakan akun kampus untuk melanjutkan ke dasbor sesuai peran Anda.
        </p>

        <h3 class="form-title">
            Formulir Pendaftaran
        </h3>

        <p class="form-description">
            Buat akun baru untuk mengakses layanan pengaduan fasilitas
        </p>

        <?php if ($pesan !== ''): ?>
            <div class="alert">
                <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form action="proses_register.php" method="POST">

            <div class="form-group">
                <label for="nama">Nama Lengkap</label>

                <input
                    type="text"
                    id="nama"
                    name="nama"
                    placeholder="Masukkan nama lengkap"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-group">
                <label for="nim">NIM/NIP</label>

                <input
                    type="text"
                    id="nim"
                    name="nim"
                    placeholder="Masukkan NIM/NIP"
                    maxlength="20"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email Kampus</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="nama@mh.s.unesa.ac.id"
                    maxlength="150"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <div class="password-wrap">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        minlength="8"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword('password', this)"
                    >◎</button>

                </div>
            </div>

            <div class="form-group">
                <label for="konfirmasi_password">Kata sandi</label>

                <div class="password-wrap">

                    <input
                        type="password"
                        id="konfirmasi_password"
                        name="konfirmasi_password"
                        placeholder="Ulangi Password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword('konfirmasi_password', this)"
                    >◎</button>

                </div>
            </div>

            <button type="submit" class="btn-submit">
                Daftar Sekarang &nbsp; →
            </button>

        </form>

        <div class="login-link">
            Sudah punya akun?
            <a href="login.php">Masuk Sini</a>
        </div>

    </section>

</div>

<script>
function togglePassword(id, button) {

    const input = document.getElementById(id);

    if (input.type === 'password') {
        input.type = 'text';
        button.textContent = '◉';
    } else {
        input.type = 'password';
        button.textContent = '◎';
    }

}
</script>

</body>
</html>


