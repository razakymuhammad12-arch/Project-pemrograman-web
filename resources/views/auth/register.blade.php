
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - FJB Itenas</title>
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>

<div class="register-page">

    <!-- PANEL KIRI -->
    <div class="register-left">

        <div class="register-logo">
            <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB">
        </div>

        <div class="register-brand">
            <h3>FJB <span>Itenas</span></h3>
            <small>● Kampus Itenas Bandung</small>
        </div>

        <!-- Ilustrasi Kampus -->
        <div class="register-illustration">
            <div class="building-small">▦</div>
            <div class="building-main">
                <div class="building-roof"></div>
                <div class="building-windows">▦ ▦<br>▦ ▦</div>
                <div class="building-door"></div>
            </div>
            <div class="building-medium">▤<br>▤</div>
            <div class="building-small">▦</div>
        </div>

        <!-- Statistik -->
        <div class="register-statistics">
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

        <div class="register-description">
            <div class="orange-line"></div>

            <h1>Fakultas Jual Beli Itenas</h1>

            <p>
                Transaksi aman khusus mahasiswa, dosen, dan
                civitas akademika Itenas dengan sistem
                Trust-Based COD.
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
    <div class="register-right">

        <div class="register-card">

            <h3>FJB <span>Itenas</span></h3>

            <h2>Daftar Akun FJB Itenas</h2>

            <p class="register-subtitle">
                Lengkapi identitas kampus untuk mulai transaksi COD terpercaya.
            </p>

            <form action="#" method="POST">
                @csrf

                <!-- Nama -->
                <div class="register-form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" placeholder="Contoh: Farrell Razaky">
                </div>

                <!-- Peran -->
                <div class="register-form-group">
                    <label>Peran Kampus</label>

                    <div class="role-options">
                        <label>
                            <input type="radio" name="role" value="mahasiswa" checked>
                            <span>Mahasiswa</span>
                        </label>

                        <label>
                            <input type="radio" name="role" value="dosen">
                            <span>Dosen</span>
                        </label>

                        <label>
                            <input type="radio" name="role" value="staf">
                            <span>Staf Kampus</span>
                        </label>
                    </div>
                </div>

                <!-- Email -->
                <div class="register-form-group">
                    <label>Email Resmi Itenas</label>
                    <input type="email" placeholder="nama@mhs.itenas.ac.id">

                    <small class="email-info">
                        ⓘ Wajib menggunakan domain @mhs.itenas.ac.id atau @itenas.ac.id
                    </small>
                </div>

                <!-- Password -->
                <div class="register-password-row">

                    <div class="register-form-group">
                        <label>Password</label>
                        <input type="password" placeholder="Min. 8 karakter">
                    </div>

                    <div class="register-form-group">
                        <label>Konfirmasi Password</label>
                        <input type="password" placeholder="Ulangi password">
                    </div>

                </div>

                <button type="submit" class="register-button">
                    Daftar & Kirim Verifikasi
                </button>

            </form>

            <p class="register-login">
                Sudah punya akun kampus?
                <a href="{{ url('/login') }}">Masuk di sini</a>
            </p>

        </div>

    </div>

</div>

</body>
</html>
