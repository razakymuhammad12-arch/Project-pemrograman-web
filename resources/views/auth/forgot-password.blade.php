
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - FJB Itenas</title>

    <link rel="stylesheet" href="{{ asset('css/forgot-password.css') }}">
</head>
<body>

<div class="centered-auth">

    <!-- HEADER -->
    <header class="navbar">
        <div class="container navbar__inner">

            <a class="brand" href="{{ route('home') }}">
                <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB Itenas">
                <span class="brand__text">FJB <span>Itenas</span></span>
            </a>

            <a class="btn btn--secondary btn--compact"
               href="{{ route('login') }}">
                Kembali ke login
            </a>

        </div>
    </header>

    <!-- FORM LUPA PASSWORD -->
    <main class="centered-auth__main">

        <section class="reset-card" id="step-request">

            <h1 class="reset-card__title">Lupa password</h1>

            <p class="reset-card__sub">
                Masukkan email resmi Itenas Anda untuk menerima
                tautan pengaturan ulang kata sandi.
            </p>

            <form id="request-form">

                <div class="field">
                    <label for="reset-email">Email resmi Itenas</label>

                    <input
                        id="reset-email"
                        type="email"
                        placeholder="nama@mhs.itenas.ac.id"
                        required
                    >
                </div>

                <button class="btn btn--primary btn--cod" type="submit">
                    Kirim tautan reset
                </button>

                <p class="modal__status" id="request-status"></p>

            </form>

        </section>

        <!-- FORM PASSWORD BARU -->
        <section class="reset-card" id="step-reset" hidden>

            <h1 class="reset-card__title">Buat password baru</h1>

            <p class="reset-card__sub" id="reset-email-label">
                Masukkan password baru Anda.
            </p>

            <form id="reset-form">

                <div class="field">
                    <label for="new-pw">Password baru</label>

                    <input
                        id="new-pw"
                        type="password"
                        placeholder="Minimal 8 karakter"
                        required
                    >
                </div>

                <div class="field">
                    <label for="new-pw-confirm">
                        Konfirmasi password baru
                    </label>

                    <input
                        id="new-pw-confirm"
                        type="password"
                        placeholder="Ulangi password baru"
                        required
                    >
                </div>

                <button class="btn btn--primary btn--cod" type="submit">
                    Simpan password baru
                </button>

                <p class="modal__status" id="reset-status"></p>

            </form>

        </section>

    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container footer__inner">

            <span class="ws-row__meta">
                © 2026 FJB Itenas, Institut Teknologi Nasional Bandung
            </span>

            <a class="text-link-btn" href="{{ route('home') }}">
                Kembali ke katalog
            </a>

        </div>
    </footer>

</div>

<script>
    document.getElementById("request-form").addEventListener("submit", function(e) {
        e.preventDefault();

        const email = document.getElementById("reset-email").value.trim().toLowerCase();
        const status = document.getElementById("request-status");

        if (!email.endsWith("@mhs.itenas.ac.id") &&
            !email.endsWith("@itenas.ac.id")) {

            status.textContent = "Gunakan email resmi Itenas.";
            return;
        }

        document.getElementById("step-request").hidden = true;
        document.getElementById("step-reset").hidden = false;

        document.getElementById("reset-email-label").textContent =
            "Pratinjau reset untuk " + email +
            ". Proses belum terhubung ke email atau backend.";
    });

    document.getElementById("reset-form").addEventListener("submit", function(e) {
        e.preventDefault();

        const password = document.getElementById("new-pw").value;
        const confirmPassword = document.getElementById("new-pw-confirm").value;
        const status = document.getElementById("reset-status");

        if (password.length < 8) {
            status.textContent = "Password minimal 8 karakter.";
            return;
        }

        if (password !== confirmPassword) {
            status.textContent = "Konfirmasi password tidak cocok.";
            return;
        }

        status.textContent =
            "Simulasi berhasil. Password belum diubah di database.";
    });
</script>

</body>
</html>
