<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Safe Zone COD - FJB Itenas</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/safezone-cod.css') }}">
</head>
<body>

    <!-- HEADER -->
    <header class="navbar">
        <div class="container navbar-inner">

            <div class="navbar-left">
                <a href="{{ route('home') }}" class="brand">
                    <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB Itenas">
                    <span>FJB <b>Itenas</b></span>
                </a>

                <div class="search-bar">
                    <span>⌕</span>
                    <input type="search" placeholder="Cari barang di sekitar Itenas...">
                </div>
            </div>

            <div class="navbar-right">
                <nav class="nav-links">
                    <a href="{{ route('home') }}" class="nav-link">Katalog</a>
                    <a href="{{ route('safezone.cod') }}" class="nav-link active">Safe Zone COD</a>
                    <a href="{{ route('login') }}" class="nav-link">Pesan</a>
                </nav>

                <a href="{{ route('login') }}" class="sell-button">
                    + Jual Barang
                </a>

                @auth
                    <span class="avatar">
                        {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                    </span>
                @else
                    <a href="{{ route('login') }}" class="avatar">FR</a>
                @endauth
            </div>

        </div>
    </header>

    <!-- TIPS KEAMANAN -->
    <div class="safety-banner">
        <div class="container safety-banner-inner">
            <span>🛡</span>
            <span>
                <strong>Tips Transaksi Aman:</strong>
                Selalu lakukan COD di titik resmi kampus saat jam ramai
                dan periksa barang sebelum membayar.
            </span>
        </div>
    </div>

    <!-- KONTEN UTAMA -->
    <main class="container page-main">

        <div class="page-header">
            <div>
                <h1>Safe Zone COD Kampus Itenas</h1>

                <p>
                    Pilih salah satu dari lima titik temu resmi yang ramai
                    dan mudah dikenali di lingkungan Institut Teknologi Nasional Bandung.
                </p>
            </div>

            <span class="zone-count-pill">
                5 titik resmi aktif
            </span>
        </div>

        <div class="safezone-grid">

            <!-- DENAH KAMPUS -->
            <section class="map-card">

                <div class="map-frame">

                    <img
                        class="map-frame-img"
                        id="campusMap"
                        src="{{ asset('images/denah-itenas.webp') }}"
                        alt="Denah Kampus Itenas"
                    >

                    <button class="map-pin map-pin-1" type="button" data-zone="1" aria-pressed="true">1</button>
                    <button class="map-pin map-pin-2" type="button" data-zone="2" aria-pressed="false">2</button>
                    <button class="map-pin map-pin-3" type="button" data-zone="3" aria-pressed="false">3</button>
                    <button class="map-pin map-pin-4" type="button" data-zone="4" aria-pressed="false">4</button>
                    <button class="map-pin map-pin-5" type="button" data-zone="5" aria-pressed="false">5</button>

                </div>

                <div class="map-caption">
                    <span>
                        <strong>Aktif:</strong>
                        <span id="active-pin-label">1. 24. Cafetaria</span>
                    </span>

                    <span>
                        Klik nomor titik pada denah untuk melihat detail lokasi.
                        Sumber: map.itenas.ac.id
                    </span>
                </div>

            </section>

            <!-- DAFTAR SAFEZONE -->
            <aside class="zone-panel">

                <ul class="zone-list">

                    <!-- LOKASI 1 -->
                    <li>
                        <button class="zone-card" type="button" data-zone="1" aria-pressed="true">
                            <span class="zone-number">1</span>

                            <span class="zone-body">
                                <span class="zone-heading">
                                    <strong>24. Cafetaria</strong>
                                    <span class="zone-tag">Paling ramai</span>
                                </span>

                                <span class="zone-description">
                                    Area makan di tengah kampus dekat Toko ATK
                                    dan Fotocopy. Nyaman untuk mengecek barang
                                    elektronik, buku, atau pakaian di meja yang luas.
                                </span>

                                <span class="zone-meta">
                                    <span>
                                        <small>Jam ramai</small>
                                        <strong>08.00 sampai 16.30 WIB</strong>
                                    </span>

                                    <span>
                                        <small>Patokan temu</small>
                                        <strong>Meja tengah dekat fotokopi</strong>
                                    </span>
                                </span>
                            </span>
                        </button>
                    </li>

                    <!-- LOKASI 2 -->
                    <li>
                        <button class="zone-card" type="button" data-zone="2" aria-pressed="false">
                            <span class="zone-number">2</span>

                            <span class="zone-body">
                                <span class="zone-heading">
                                    <strong>23. Masjid Itenas</strong>
                                    <span class="zone-tag">Tenang & tertib</span>
                                </span>

                                <span class="zone-description">
                                    Berada di sisi selatan bersebelahan dengan
                                    Koperasi dan Gedung Serba Guna. Cocok untuk
                                    serah terima singkat sebelum atau sesudah kuliah.
                                </span>

                                <span class="zone-meta">
                                    <span>
                                        <small>Jam ramai</small>
                                        <strong>09.00 sampai 18.00 WIB</strong>
                                    </span>

                                    <span>
                                        <small>Patokan temu</small>
                                        <strong>Selasar luar arah Koperasi</strong>
                                    </span>
                                </span>
                            </span>
                        </button>
                    </li>

                    <!-- LOKASI 3 -->
                    <li>
                        <button class="zone-card" type="button" data-zone="3" aria-pressed="false">
                            <span class="zone-number">3</span>

                            <span class="zone-body">
                                <span class="zone-heading">
                                    <strong>22. Student Center</strong>
                                    <span class="zone-tag">Area UKM</span>
                                </span>

                                <span class="zone-description">
                                    Pusat kegiatan mahasiswa yang terhubung
                                    dengan Kantin SC dan gedung desain.
                                    Strategis untuk transaksi antar mahasiswa.
                                </span>

                                <span class="zone-meta">
                                    <span>
                                        <small>Jam ramai</small>
                                        <strong>09.00 sampai 17.30 WIB</strong>
                                    </span>

                                    <span>
                                        <small>Patokan temu</small>
                                        <strong>Teras SC dekat Kantin SC</strong>
                                    </span>
                                </span>
                            </span>
                        </button>
                    </li>

                    <!-- LOKASI 4 -->
                    <li>
                        <button class="zone-card" type="button" data-zone="4" aria-pressed="false">
                            <span class="zone-number">4</span>

                            <span class="zone-body">
                                <span class="zone-heading">
                                    <strong>Lap. Basket & Futsal (sekitar Tribun)</strong>
                                    <span class="zone-tag">Area terbuka</span>
                                </span>

                                <span class="zone-description">
                                    Ruang terbuka di bagian utara dekat jalur
                                    masuk motor dan Pos Satpam. Praktis untuk
                                    COD barang berukuran besar.
                                </span>

                                <span class="zone-meta">
                                    <span>
                                        <small>Jam ramai</small>
                                        <strong>10.00 sampai 17.00 WIB</strong>
                                    </span>

                                    <span>
                                        <small>Patokan temu</small>
                                        <strong>Bangku tribun sisi lapangan</strong>
                                    </span>
                                </span>
                            </span>
                        </button>
                    </li>

                    <!-- LOKASI 5 -->
                    <li>
                        <button class="zone-card" type="button" data-zone="5" aria-pressed="false">
                            <span class="zone-number">5</span>

                            <span class="zone-body">
                                <span class="zone-heading">
                                    <strong>9. UPT Perpustakaan dan Ruang Kuliah Umum</strong>
                                    <span class="zone-tag">Teduh & fokus</span>
                                </span>

                                <span class="zone-description">
                                    Terletak tepat di samping Areal Gazebo
                                    dan jalur ruang kuliah umum. Ideal untuk
                                    mengecek buku modul, kalkulator, dan laptop.
                                </span>

                                <span class="zone-meta">
                                    <span>
                                        <small>Jam ramai</small>
                                        <strong>08.30 sampai 16.00 WIB</strong>
                                    </span>

                                    <span>
                                        <small>Patokan temu</small>
                                        <strong>Areal Gazebo sisi barat gedung 9</strong>
                                    </span>
                                </span>
                            </span>
                        </button>
                    </li>

                </ul>

                <!-- ATURAN COD -->
                <section class="rules-card">

                    <h2>Aturan singkat COD aman</h2>

                    <ol>
                        <li>
                            Datang sesuai jam ramai kampus dan hindari titik
                            sepi setelah matahari terbenam.
                        </li>

                        <li>
                            Periksa kondisi fisik, fungsi, serta kelengkapan
                            barang sebelum melakukan pembayaran.
                        </li>

                        <li>
                            Jangan transfer uang di muka sebelum barang
                            diterima langsung di lokasi.
                        </li>
                    </ol>

                </section>

                <!-- TOMBOL KEMBALI KE DETAIL PRODUK -->
                <a href="{{ route('produk.detail.preview') }}" class="back-detail-button">
                    ← Kembali ke Detail Produk
                </a>

            </aside>

        </div>

    </main>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container footer-inner">

            <strong>FJB Itenas</strong>

            <span>
                Forum Jual Beli Kampus Institut Teknologi Nasional Bandung
            </span>

            <span>© 2026 FJB Itenas</span>

        </div>
    </footer>

    <script src="{{ asset('js/safezone-cod.js') }}"></script>

</body>
</html>