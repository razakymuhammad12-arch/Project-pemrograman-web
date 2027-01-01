<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Barang Tersimpan - FJB Itenas</title>

    <link rel="stylesheet" href="{{ asset('css/favorit.css') }}">
</head>
<body>

    <!-- HEADER -->
    <header class="favorite-header">
        <div class="header-container">

            <a href="{{ route('home') }}" class="logo">
                <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB Itenas">
                <span>FJB <b>Itenas</b></span>
            </a>

            <nav class="header-menu">
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('produk.detail.preview') }}">Produk</a>
                <a href="{{ route('produk.favorit') }}" class="active">Barang Tersimpan</a>
            </nav>

            <a href="{{ route('home') }}" class="back-home">
                Kembali
            </a>

        </div>
    </header>


    <!-- KONTEN BARANG TERSIMPAN -->
    <main class="favorite-container">

        <div class="favorite-heading">
            <div>
                <p class="page-label">KOLEKSI SAYA</p>
                <h1>Barang Tersimpan</h1>
                <p class="page-description">
                    Produk yang kamu simpan agar mudah ditemukan kembali.
                </p>
            </div>

            <div class="favorite-count">
                <span id="favoriteCount">0</span>
                <small>Produk tersimpan</small>
            </div>
        </div>


        <!-- DAFTAR PRODUK -->
        <section class="favorite-section">

            <div class="section-heading">
                <h2>Daftar Favorit</h2>
                <span id="favoriteTotal">0 barang</span>
            </div>

            <div class="favorite-grid" id="favoriteList">
                <!-- Produk favorit ditampilkan melalui JavaScript -->
            </div>

            <!-- TAMPILAN KOSONG -->
            <div class="empty-favorite" id="emptyFavorite">

                <div class="empty-icon">♡</div>

                <h2>Belum Ada Barang Tersimpan</h2>

                <p>
                    Kamu belum menyimpan produk apa pun.
                    Cari produk menarik dan simpan ke daftar favoritmu.
                </p>

                <a href="{{ route('home') }}" class="browse-button">
                    Jelajahi Produk
                </a>

            </div>

        </section>

    </main>


    <!-- JAVASCRIPT -->
    <script src="{{ asset('js/favorit.js') }}"></script>

</body>
</html>