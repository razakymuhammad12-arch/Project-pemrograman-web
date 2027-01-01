<p align="center">
  <img src="public/images/logo-fjb-itenas.png" alt="Logo Fakultas Jual Beli Itenas" width="180">
</p>

<h1 align="center">Fakultas Jual Beli Itenas (FJB Itenas)</h1>

<p align="center">
  Platform Marketplace Internal Civitas Akademika Institut Teknologi Nasional Bandung (Itenas)
</p>

---

**Fakultas Jual Beli Itenas (FJB Itenas)** adalah aplikasi marketplace berbasis web yang dirancang khusus untuk lingkungan civitas akademika **Institut Teknologi Nasional Bandung (Itenas)** (Mahasiswa, Dosen, dan Staf Kampus). Platform ini memfasilitasi transaksi jual beli barang antar-anggota kampus secara terverifikasi dan aman melalui mekanisme pertemuan langsung (*Cash On Delivery* / COD) di zona aman kampus.

Proyek ini dikembangkan sebagai Tugas Besar (Tubes) mata kuliah **Pemrograman Web**, yang dimulai pengerjaannya sejak **16 Desember 2026**.

---

## Kontributor Proyek

| Nama Lengkap | NIM | Role | Akun GitHub | Fokus Kontribusi |
| :--- | :--- | :--- | :--- | :--- |
| **Farell Muhammad Rasaki** | `15-2025-003` | Product Manager & UI/UX Designer | [@razakymuhammad12-arch](https://github.com/razakymuhammad12-arch) | Perumusan konsep produk, alur bisnis COD, hak akses role, penyusunan *design system*, serta perancangan antarmuka autentikasi dan halaman utama di Figma. |
| **M. Rasyad Iqrar Aulya** | `15-2025-022` | Frontend Developer & UI/UX Designer | [@rasyadaulya3](https://github.com/rasyadaulya3) | Penyusunan *design system* dan wireframe/mockup Figma bersama PM, serta implementasi (*slicing*) seluruh antarmuka web (Login, Register, Verifikasi Email, Lupa Password, Homepage Katalog, Detail Produk, Safe Zone COD, dan Pengaturan Akun). |
| **Ferdian Rayhan** | `15-2025-021` | Backend Developer | [@MaazyStar](https://github.com/MaazyStar) | Inisialisasi arsitektur Laravel, pengembangan controller inti dan autentikasi, *role authorization middleware*, relasi Eloquent model (`User`, `Category`), serta operasi CRUD produk, profil, dan konfirmasi transaksi COD. |
| **Muhammad Raysa Setiawan** | `15-2025-076` | Database Backend Developer | [@MRaysa23](https://github.com/MRaysa23) | Perancangan skema database MySQL, pembuatan Laravel *migrations* dan *seeders* data awal, serta optimasi penamaan indeks pada tabel produk. |

---

## Spesifikasi Fitur & Modul Aplikasi

### 1. Autentikasi & Manajemen Akun Pengguna
- **Registrasi, Login & Verifikasi Email Kampus:** Sistem autentikasi terintegrasi (`01_Login`, `02_Register`, `03_Verifikasi_Email`) untuk memvalidasi identitas pengguna civitas akademika Itenas.
- **Pemulihan Kata Sandi (Lupa Password):** Halaman dan alur pemulihan akun bagi pengguna yang lupa kata sandi.
- **Pengaturan Akun & Profil Pengguna:** Halaman pengaturan akun yang terproteksi autentikasi (wajib login) serta pengelolaan profil pengguna dan profil penjual (`Profil_Penjual`) dengan dukungan penuh operasi CRUD.

### 2. Katalog Produk & Manajemen Barang
- **Beranda Katalog & Filter Kategori:** Tampilan halaman utama (`04_Homepage_Katalog`) serta halaman kategori spesifik seperti elektronik (`04b_Homepage_Elektronik`) untuk memudahkan pencarian barang.
- **Halaman Detail Produk:** Menampilkan informasi lengkap barang, status ketersediaan, profil penjual, serta tombol aksi untuk berinteraksi dengan penjual (`Detail_Barang`).
- **CRUD Data Produk:** Pengelolaan data barang (*Create, Read, Update, Delete*) yang terhubung langsung dengan relasi pengguna (`User`) dan kategori (`Category`).

### 3. Safe Zone COD & Konfirmasi Transaksi
- **Peta & Daftar Safe Zone COD Kampus:** Halaman khusus (`Safe_Zone_COD`) yang menyediakan pilihan titik temu transaksi COD yang aman di area kampus Itenas.
- **Pengajuan Pertemuan & Konfirmasi Transaksi:** Alur pengajuan jadwal COD (`AjukanPertemuan`) dari halaman detail barang serta pencatatan konfirmasi transaksi (*transaksi confirm*) pada sisi backend.

### 4. Komunikasi Pembeli & Penjual
- **Antarmuka Pesan Langsung:** Fitur kirim pesan (`KirimPesan` dan antarmuka `Chat_Dummy`) agar calon pembeli dan penjual dapat berkoordinasi sebelum melakukan pertemuan COD.

### 5. Otorisasi & Keamanan Akses
- **Role Authorization Middleware:** Pembatasan akses rute dan fitur berdasarkan peran pengguna sehingga halaman privat dan operasi pengelolaan data hanya dapat dijalankan oleh pengguna yang berwenang.

---

## Arsitektur Teknis & Desain

- **Arsitektur Fullstack Laravel:** Menggunakan framework Laravel sebagai basis terpadu untuk pengelolaan routing, tampilan Blade/Frontend, controller, Eloquent ORM, middleware otorisasi, serta migrasi database dalam satu repository.
- **Struktur Database MySQL:** Dikelola melalui Laravel *migrations* dan *seeders* dengan relasi antar-entitas utama (`users`, `categories`, `products`, dan transaksi COD) serta pengaturan indeks tabel produk untuk menjaga performa kueri katalog.
- **Design System UI/UX (`DS/FJB_Itenas_Components`):** Dirancang di Figma menggunakan identitas warna oranye khas Itenas yang dipadukan dengan netral arang gelap, skala tipografi baku (`Heading 1` 28/36, `Heading 2` 20/28, `Body` 14/22, `Caption` 12/18, `Button` 14/20), serta komponen UI terstandar (tombol, input form, badge status, navbar, dan kartu produk).

---

## Tautan Referensi

- **Repository GitHub:** [github.com/razakymuhammad12-arch/Project-pemrograman-web](https://github.com/razakymuhammad12-arch/Project-pemrograman-web)
- **Desain UI/UX Figma:** [Figma — Fakultas Jual Beli Itenas](https://www.figma.com/design/eedgv8JM48h37niFktKdYp/Untitled)

---

## Cara Menjalankan Proyek Secara Lokal

1. **Clone repository**
   ```bash
   git clone [https://github.com/razakymuhammad12-arch/Project-pemrograman-web.git](https://github.com/razakymuhammad12-arch/Project-pemrograman-web.git)
   cd Project-pemrograman-web
   ```

2. **Install dependensi backend dan frontend**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Buka file `.env` dan sesuaikan konfigurasi koneksi MySQL (`DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`).

4. **Jalankan migrasi dan seeder database**
   ```bash
   php artisan migrate --seed
   ```

5. **Build aset frontend dan jalankan server lokal**
   ```bash
   npm run build
   php artisan serve
   ```
   Akses aplikasi melalui browser pada alamat `http://127.0.0.1:8000`.