
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun - FJB Itenas</title>

    <link rel="stylesheet" href="{{ asset('css/pengaturan.css') }}">
</head>
<body>

<header class="header">
    <div class="header-container">
        <a href="{{ route('home') }}" class="brand">
            <img src="{{ asset('images/Group 7.png') }}" alt="FJB Itenas">
            <span>FJB Itenas</span>
        </a>

        <nav>
            <a href="{{ route('home') }}">Katalog</a>
            <a href="#">Jualan Saya</a>
            <a href="#">Transaksi COD</a>
            <a href="#">Pesan</a>
        </nav>

        <a href="{{ route('akun.pengaturan') }}" class="avatar">
            {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
        </a>
    </div>
</header>

<main class="container">

    <div class="page-heading">
        <h1>Pengaturan Akun</h1>
        <p>Kelola informasi profil dan keamanan akun kamu.</p>
    </div>

    <!-- PROFIL -->
    <section class="setting-card">
        <h2>Informasi Profil</h2>
        <p class="description">Perbarui informasi akun kamu.</p>

        <div class="photo-section">
            <div class="photo-preview" id="photoPreview">
                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
            </div>

            <div>
                <label for="photo">Foto Profil</label>
                <input type="file" id="photo" accept="image/png,image/jpeg,image/webp">
                <small>Format PNG, JPG, atau WebP. Maksimal 2 MB.</small>
            </div>
        </div>

        <form id="profileForm">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" value="{{ Auth::user()->name }}">
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" value="{{ Auth::user()->email }}" readonly>
            </div>

            <div class="form-group">
                <label>Nomor WhatsApp</label>
                <input type="text" placeholder="Masukkan nomor WhatsApp">
            </div>

            <div class="form-group">
                <label>NRP</label>
                <input type="text" placeholder="Masukkan NRP" readonly>
                <small>NRP tidak dapat diubah.</small>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Program Studi</label>
                    <select>
                        <option value="">Pilih Program Studi</option>
                        <option>Informatika</option>
                        <option>Sistem Informasi</option>
                        <option>Teknik Elektro</option>
                        <option>Teknik Sipil</option>
                        <option>Arsitektur</option>
                        <option>Desain Komunikasi Visual</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Angkatan</label>
                    <select>
                        <option value="">Pilih Angkatan</option>
                        <option>2021</option>
                        <option>2022</option>
                        <option>2023</option>
                        <option>2024</option>
                        <option>2025</option>
                        <option>2026</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="primary-button">Simpan Perubahan</button>
            <p id="profileStatus" class="status"></p>
        </form>
    </section>

    <!-- PASSWORD -->
    <section class="setting-card">
        <h2>Keamanan Akun</h2>
        <p class="description">Pengaturan kata sandi akun kamu.</p>

        <form id="passwordForm">
            <div class="form-group">
                <label>Password Saat Ini</label>
                <input type="password" placeholder="Masukkan password saat ini">
            </div>

            <div class="form-group">
                <label>Password Baru</label>
                <input type="password" placeholder="Minimal 8 karakter">
            </div>

            <div class="form-group">
                <label>Konfirmasi Password Baru</label>
                <input type="password" placeholder="Ulangi password baru">
            </div>

            <button type="submit" class="primary-button">Perbarui Password</button>
            <p id="passwordStatus" class="status"></p>
        </form>
    </section>

    <a href="{{ route('home') }}" class="back-link">← Kembali ke Beranda</a>

</main>

<script src="{{ asset('js/pengaturan.js') }}"></script>
</body>
</html>
