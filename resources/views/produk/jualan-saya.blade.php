
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Jualan Saya - FJB Itenas</title>

    <link rel="stylesheet" href="{{ asset('css/jualan-saya.css') }}">
</head>
<body>

    <!-- HEADER -->
    <header class="site-header">
        <div class="site-header-container">

            <!-- LOGO -->
            <a href="{{ route('home') }}" class="site-logo">
                <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB Itenas">
                <span>FJB <strong>Itenas</strong></span>
            </a>

            <!-- NAVIGASI -->
            <nav class="site-navigation">
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('produk.index') }}">Kategori</a>
                <a href="{{ route('produk.index') }}">Produk</a>
                <a href="{{ route('safezone.cod') }}">Safezone COD</a>
                <a href="{{ route('produk.favorit') }}">♡ Barang Tersimpan</a>
            </nav>

            <!-- AKSI PENGGUNA -->
            <div class="site-header-right">

                @guest
                    <a href="{{ route('login') }}" class="login-link">Masuk</a>
                    <a href="{{ route('register') }}" class="register-link">Daftar</a>
                @else
                    <span class="header-user">
                        Halo, {{ Auth::user()->name }}
                    </span>
                @endguest

                <button class="header-sell-button" type="button"
                    onclick="alert('Fitur jual barang akan dihubungkan ke backend.')">
                    Jual Barang
                </button>

            </div>

        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="container">

        <!-- PAGE TITLE -->
        <section class="page-heading">
            <div>
                <h1>Jualan Saya</h1>
                <p>Kelola semua barang yang kamu jual di FJB Itenas.</p>
            </div>

            <!-- TOMBOL AKSI -->
            <div class="page-actions">

                <a href="{{ route('permintaan-cod') }}" class="cod-request-button">
                    📩 Permintaan COD Masuk
                </a>

                <button class="profile-button" type="button"
                    onclick="alert('Profil penjual akan dihubungkan ke backend.')">
                    Lihat profil penjual
                </button>

            </div>
        </section>

        <!-- FILTER STATUS -->
        <section class="filter-section">

            <button class="filter-button active" data-filter="semua">
                Semua
            </button>

            <button class="filter-button" data-filter="menunggu">
                Menunggu Persetujuan
            </button>

            <button class="filter-button" data-filter="tayang">
                Tayang
            </button>

            <button class="filter-button" data-filter="booking">
                Booking COD
            </button>

            <button class="filter-button" data-filter="terjual">
                Terjual
            </button>

            <button class="filter-button" data-filter="ditolak">
                Ditolak
            </button>

        </section>

        <!-- PRODUCT LIST -->
        <section class="product-list" id="productList">

            <!--
                DAFTAR PRODUK AKAN DITAMPILKAN
                SETELAH TERHUBUNG DENGAN DATABASE.
            -->

        </section>

        <!-- EMPTY STATE -->
        <section class="empty-products" id="emptyProducts">

            <div class="empty-icon">📦</div>

            <h3>Belum Ada Barang</h3>

            <p>
                Barang yang kamu unggah akan muncul di halaman ini.
                Mulai jual barangmu di FJB Itenas.
            </p>

            <button class="empty-button" type="button"
                onclick="alert('Fitur upload barang akan dihubungkan ke backend.')">
                + Jual Barang
            </button>

        </section>

    </main>

    <!-- JAVASCRIPT -->
    <script>
        const filterButtons = document.querySelectorAll(".filter-button");
        const emptyProducts = document.getElementById("emptyProducts");

        filterButtons.forEach(button => {
            button.addEventListener("click", function () {

                filterButtons.forEach(item => {
                    item.classList.remove("active");
                });

                this.classList.add("active");

                // Daftar produk belum terhubung ke database.
                // Karena itu, tampilan kosong tetap ditampilkan.
                emptyProducts.style.display = "block";

            });
        });
    </script>

</body>
</html>
