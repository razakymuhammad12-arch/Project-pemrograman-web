
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - FJB Itenas</title>

    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<div class="login-container">

    <!-- PANEL KIRI -->
    <div class="left-panel">

        <div class="logo-area">
            <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB">
        </div>

        <div class="brand">
            <h3>FJB <span>Itenas</span></h3>
            <small>● Kampus Itenas Bandung</small>
        </div>

        <div class="illustration">
            <div class="building">🏫</div>
            <div class="building">🏢</div>
            <div class="building">📍</div>
        </div>

        <div class="statistics">
            <div>
                <h2>1.800+</h2>
                <p>Civitas Aktif</p>
            </div>
            <div>
                <h2>4 Titik</h2>
                <p>Safe Zone COD</p>
            </div>
            <div>
                <h2>100%</h2>
                <p>Email Terverifikasi</p>
            </div>
        </div>

        <div class="description">
            <div class="orange-line"></div>

            <h1>Fakultas Jual Beli Itenas</h1>

            <p>
                Transaksi aman khusus mahasiswa, dosen,
                dan civitas akademika Itenas dengan
                sistem Trust-Based COD.
            </p>

            <ul>
                <li>Wajib email resmi @mhs.itenas.ac.id atau @itenas.ac.id</li>
                <li>COD di Safe Zone: Komunal Gd. 2, Kantin, Perpustakaan, Plaza Rektorat</li>
                <li>Moderasi iklan admin & Check-in COD real-time</li>
            </ul>

            <small>
                © 2026 FJB Itenas · Jl. PH.H. Mustofa No. 23, Bandung
            </small>
        </div>

    </div>


    <!-- PANEL KANAN -->
    <div class="right-panel">

        <div class="login-card">

            <h3>FJB <span>Itenas</span></h3>

            <h2>Masuk ke Akun Kampus</h2>

            <p class="subtitle">
                Gunakan email resmi Itenas untuk mengakses
                katalog barang dan transaksi COD aman.
            </p>

            <form action="#" method="POST">

                @csrf

                <div class="form-group">
                    <label>Email Itenas</label>

                    <input
                        type="email"
                        name="email"
                        placeholder="nama@mhs.itenas.ac.id"
                        required
                    >
                </div>

                <div class="password-heading">
                    <label>Password</label>
                    <a href="#">Lupa password?</a>
                </div>

                <div class="form-group">
                    <input
                        type="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button type="submit" class="login-button">
                    Masuk
                </button>

            </form>

            <div class="register-link">
                Belum punya akun?
                <a href="{{ url('/register') }}">
                    Daftar dengan Email Itenas
                </a>
            </div>

        </div>

        <div class="access-info">
            ♧ Akses terbatas untuk civitas akademika Institut Teknologi Nasional Bandung
        </div>

    </div>

</div>

</body>
</html>
