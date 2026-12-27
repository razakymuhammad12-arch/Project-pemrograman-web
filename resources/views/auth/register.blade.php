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
            <small>Kampus Itenas Bandung</small>
        </div>

        <!-- Ilustrasi Kampus -->
        <div class="register-illustration">
            <div class="building-small">◧</div>

            <div class="building-main">
                <div class="building-roof"></div>
                <div class="building-windows">
                    ◧ ◧<br>
                    ◧ ◧
                </div>
                <div class="building-door"></div>
            </div>

            <div class="building-medium">
                ◤<br>
                ◤
            </div>

            <div class="building-small">◧</div>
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
                &copy; 2026 FJB Itenas · Jl. PH.H. Mustofa No. 23, Bandung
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

            <!-- FORM REGISTER -->
            <form action="{{ url('/register') }}" method="POST">
                @csrf

                <!-- Nama Lengkap -->
                <div class="register-form-group">
                    <label for="name">Nama Lengkap</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Contoh: Farrell Razaky"
                        value="{{ old('name') }}"
                        required
                    >

                    @error('name')
                        <small class="error-message">{{ $message }}</small>
                    @enderror
                </div>

                <!-- Peran Kampus -->
                <div class="register-form-group">
                    <label>Peran Kampus</label>

                    <div class="role-options">

                        <label>
                            <input
                                type="radio"
                                name="user_type"
                                value="mahasiswa"
                                {{ old('user_type', 'mahasiswa') === 'mahasiswa' ? 'checked' : '' }}
                                required
                            >
                            <span>Mahasiswa</span>
                        </label>

                        <label>
                            <input
                                type="radio"
                                name="user_type"
                                value="dosen"
                                {{ old('user_type') === 'dosen' ? 'checked' : '' }}
                            >
                            <span>Dosen</span>
                        </label>

                        <label>
                            <input
                                type="radio"
                                name="user_type"
                                value="staf_akademik"
                                {{ old('user_type') === 'staf_akademik' ? 'checked' : '' }}
                            >
                            <span>Staf Akademik</span>
                        </label>

                        <label>
                            <input
                                type="radio"
                                name="user_type"
                                value="staf_non_akademik"
                                {{ old('user_type') === 'staf_non_akademik' ? 'checked' : '' }}
                            >
                            <span>Staf Non-Akademik</span>
                        </label>

                        <label>
                            <input
                                type="radio"
                                name="user_type"
                                value="lainnya"
                                {{ old('user_type') === 'lainnya' ? 'checked' : '' }}
                            >
                            <span>Lainnya</span>
                        </label>

                    </div>

                    @error('user_type')
                        <small class="error-message">{{ $message }}</small>
                    @enderror
                </div>

                <!-- Email -->
                <div class="register-form-group">
                    <label for="email">Email Resmi Itenas</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="nama@mhs.itenas.ac.id"
                        value="{{ old('email') }}"
                        required
                    >

                    <small class="email-info">
                        Gunakan email resmi Itenas untuk pendaftaran akun.
                    </small>

                    @error('email')
                        <small class="error-message">{{ $message }}</small>
                    @enderror
                </div>

                <!-- Password -->
                <div class="register-password-row">

                    <div class="register-form-group">
                        <label for="password">Password</label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Min. 8 karakter"
                            required
                        >

                        @error('password')
                            <small class="error-message">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="register-form-group">
                        <label for="password_confirmation">Konfirmasi Password</label>

                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            placeholder="Ulangi password"
                            required
                        >
                    </div>

                </div>

                <!-- Tombol Daftar -->
                <button type="submit" class="register-button">
                    Daftar & Kirim Verifikasi
                </button>

            </form>

            <!-- Link Login -->
            <p class="register-login">
                Sudah punya akun kampus?
                <a href="{{ url('/login') }}">Masuk di sini</a>
            </p>

        </div>

    </div>

</div>

</body>
</html>
