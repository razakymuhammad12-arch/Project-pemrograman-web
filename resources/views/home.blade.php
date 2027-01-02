
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FJB Itenas - Marketplace</title>

    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
</head>
<body>

    <!-- HEADER -->
    <header class="home-header">
        <div class="header-container">

            <!-- LOGO -->
            <a href="{{ url('/home') }}" class="home-logo">
                <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB Itenas">
                <span>FJB <b>Itenas</b></span>
            </a>

            <!-- NAVBAR -->
            <nav class="home-nav">

                <a href="{{ url('/home') }}">Beranda</a>

                <a href="#kategori">Kategori</a>

                <a href="#produk">Produk</a>

                <a href="{{ route('safezone.cod') }}">
                    Safezone COD
                </a>

                <a href="{{ route('produk.favorit') }}">
                    ♡ Barang Tersimpan
                </a>

                @auth
                    <a href="{{ route('produk.jualan-saya') }}">
                        Jualan Saya
                    </a>

                    <a href="{{ route('permintaan-cod') }}">
                        Permintaan COD
                    </a>

                    <a href="{{ route('transaksi.cod.history.page') }}">
                        Riwayat Transaksi
                    </a>
                @endauth

            </nav>

            <!-- USER -->
            <div class="header-user">

                @auth

                    <span class="user-name">
                        Halo, {{ Auth::user()->name }}
                    </span>

                    <a href="{{ route('produk.create') }}" class="sell-button">
                        Jual Barang
                    </a>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf

                        <button type="submit" class="logout-button">
                            Keluar
                        </button>
                    </form>

                @else

                    <a href="{{ route('login') }}" class="login-button">
                        Masuk
                    </a>

                    <a href="{{ route('register') }}" class="register-button">
                        Daftar
                    </a>

                    <a href="{{ route('login') }}" class="sell-button">
                        Jual Barang
                    </a>

                @endauth

            </div>

        </div>
    </header>


    <!-- MAIN CONTENT -->
    <main class="main-container">

        @if (request()->query('produk') === 'dibuat')
            <div class="product-created-banner" role="status">
                Produk berhasil dikirim dan menunggu moderasi.
            </div>
        @endif


        <!-- SEARCH -->
        <section class="search-section">

            <h1>Temukan Barang yang Kamu Butuhkan</h1>

            <p>
                Marketplace jual beli untuk keluarga besar Itenas.
            </p>

            <div class="search-box">

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Cari produk yang kamu inginkan..."
                >

                <button type="button">
                    Cari
                </button>

            </div>

        </section>


        <!-- KATEGORI -->
        <section class="category-section" id="kategori">

            <h2>Kategori</h2>

            <div class="category-list">

                <a href="#produk">Semua</a>
                <a href="#produk">Elektronik</a>
                <a href="#produk">Fesyen</a>
                <a href="#produk">Buku</a>
                <a href="#produk">Aksesoris</a>
                <a href="#produk">Lainnya</a>

            </div>

        </section>


        <!-- KATALOG PRODUK -->
        <section class="product-section" id="produk">

            <div class="section-heading">

                <div>
                    <h2>Produk Terbaru</h2>

                    <p>
                        Temukan berbagai produk dari keluarga besar Itenas.
                    </p>
                </div>

            </div>

            <!-- DATA PRODUK DARI API -->
            <div class="product-grid" id="productGrid">

                <!-- Produk ditampilkan melalui JavaScript -->

            </div>

        </section>

    </main>


    <!-- FOOTER -->
    <footer class="home-footer">

        <p>
            &copy; 2026 FJB Itenas.
            Marketplace Keluarga Besar Itenas.
        </p>

    </footer>


    <!-- JAVASCRIPT HOMEPAGE -->
    <script src="{{ asset('js/home.js') }}"></script>

</body>
</html>
