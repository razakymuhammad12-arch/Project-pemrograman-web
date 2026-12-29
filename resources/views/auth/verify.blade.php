<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email - FJB Itenas</title>

    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="verify-body">

    <!-- Header -->
    <header class="verify-header">

        <div class="verify-brand">
            <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB Itenas">
            <span>FJB <b>Itenas</b></span>
        </div>

        <a href="{{ url('/register') }}" class="back-register">
            ← Kembali ke Daftar
        </a>

    </header>

    <!-- Konten Verifikasi -->
    <main class="verify-main">

        <div class="verify-card">

            <div class="verify-icon">
                ✉
            </div>

            <h1>Verifikasi Email Itenas</h1>

            <p class="verify-description">
                Kami telah mengirimkan 6 digit kode verifikasi ke
            </p>

            <p class="verify-email">
                farrell@mhs.itenas.ac.id
            </p>

            <!-- Input OTP -->
            <div class="otp-inputs">
                <input type="text" maxlength="1" inputmode="numeric">
                <input type="text" maxlength="1" inputmode="numeric">
                <input type="text" maxlength="1" inputmode="numeric">
                <input type="text" maxlength="1" inputmode="numeric">
                <input type="text" maxlength="1" inputmode="numeric">
                <input type="text" maxlength="1" inputmode="numeric">
            </div>

            <p class="otp-hint">
                Masukkan 6 digit angka yang tertera di kotak masuk email Anda.
            </p>

            <button type="button" class="verify-button">
                Verifikasi Akun
            </button>

            <p class="resend-code">
                ◷ Kirim ulang kode dalam <b>00:45</b>
            </p>

            <div class="verify-divider"></div>

            <p class="change-email">
                Salah memasukkan alamat email?
                <a href="{{ url('/register') }}">Ganti Email</a>
            </p>

        </div>

        <p class="verify-help">
            ⓘ Tidak menemukan email? Periksa folder Spam atau Promosi di akun Itenas Anda.
        </p>

    </main>

    <!-- Footer -->
    <footer class="verify-footer">
        © 2026 FJB Itenas · Institut Teknologi Nasional Bandung
    </footer>

</body>
</html>
