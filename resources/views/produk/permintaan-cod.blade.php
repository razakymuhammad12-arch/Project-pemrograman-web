<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Permintaan COD - FJB Itenas</title>

    <link rel="stylesheet" href="{{ asset('css/permintaan-cod.css') }}">
</head>
<body>

    <!-- HEADER -->
    <header class="site-header">
        <div class="site-header-container">

            <a href="{{ route('home') }}" class="site-logo">
                <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB Itenas">
                <span>FJB <strong>Itenas</strong></span>
            </a>

            <nav class="site-navigation">
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('produk.jualan-saya') }}">Jualan Saya</a>
                <a href="{{ route('safezone.cod') }}">Safezone COD</a>
                <a href="{{ route('produk.favorit') }}">♡ Barang Tersimpan</a>
            </nav>

            <div class="site-header-right">
                <span class="header-user">
                    Halo, {{ Auth::user()->name }}
                </span>
            </div>

        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="container">

        <section class="page-heading">
            <div>
                <h1>Permintaan COD Masuk</h1>
                <p>
                    Kelola permintaan pertemuan COD dari calon pembeli.
                </p>
            </div>
        </section>

        <!-- DAFTAR PERMINTAAN COD -->
        <section class="request-list" id="requestList">

            <!-- Data permintaan COD akan ditampilkan melalui JavaScript -->

        </section>

        <!-- EMPTY STATE -->
        <section class="empty-request" id="emptyRequest">
            <div class="empty-icon">📦</div>

            <h3>Belum Ada Permintaan COD</h3>

            <p>
                Permintaan COD dari pembeli akan muncul di halaman ini.
            </p>
        </section>

    </main>

    <script src="{{ asset('js/permintaan-cod.js') }}"></script>

</body>
</html>