
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Transaksi COD - FJB Itenas</title>

    <link rel="stylesheet" href="{{ asset('css/riwayat-transaksi.css') }}">
</head>
<body>

    <!-- HEADER -->
    <header class="header">
        <div class="header-container">

            <a href="{{ route('home') }}" class="logo">
                <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB Itenas">
                <span>FJB <strong>Itenas</strong></span>
            </a>

            <nav class="navigation">
                <a href="{{ route('home') }}">Katalog</a>
                <a href="{{ route('produk.jualan-saya') }}">Jualan Saya</a>
                <a href="{{ route('transaksi.cod.history.page') }}" class="active">Transaksi COD</a>
                <a href="{{ route('safezone.cod') }}">Safe Zone COD</a>
                <a href="#">Pesan</a>
            </nav>

            <div class="user-profile">
                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
            </div>

        </div>
    </header>


    <!-- KONTEN UTAMA -->
    <main class="container">

        <section class="page-heading">

            <div>
                <h1>Transaksi COD</h1>
                <p>
                    Lakukan Check-in saat tiba di Safe Zone dan
                    Check-out bersama setelah barang diperiksa.
                </p>
            </div>

            <a href="{{ route('safezone.cod') }}" class="safezone-button">
                Buka denah Safe Zone
            </a>

        </section>


        <!-- FILTER TRANSAKSI -->
        <section class="transaction-filter">

            <button class="filter-button active" data-filter="all">
                Semua
            </button>

            <button class="filter-button" data-filter="pending">
                Menunggu Konfirmasi
            </button>

            <button class="filter-button" data-filter="active">
                Aktif (COD)
            </button>

            <button class="filter-button" data-filter="completed">
                Selesai
            </button>

            <button class="filter-button" data-filter="cancelled">
                Dibatalkan
            </button>

        </section>


        <!-- DAFTAR TRANSAKSI -->
        <section class="transaction-list" id="transactionList">

            <!-- Data transaksi akan dimuat melalui JavaScript -->

        </section>


        <!-- JIKA BELUM ADA TRANSAKSI -->
        <section class="empty-transaction" id="emptyTransaction">

            <div class="empty-icon">📦</div>

            <h3>Belum Ada Transaksi COD</h3>

            <p>
                Riwayat transaksi COD kamu akan ditampilkan di sini.
            </p>

        </section>

    </main>


    <!-- MODAL PEMBATALAN -->
    <div class="modal-overlay" id="cancelModal">

        <div class="modal-content">

            <h2>Batalkan Transaksi COD</h2>

            <p>
                Silakan isi alasan pembatalan transaksi.
            </p>

            <form id="cancelForm">

                <label for="cancellationReason">
                    Alasan Pembatalan
                </label>

                <textarea
                    id="cancellationReason"
                    name="cancellation_reason"
                    placeholder="Tuliskan alasan pembatalan transaksi..."
                    required
                    maxlength="16000"
                ></textarea>

                <div class="modal-actions">

                    <button type="button" id="closeCancelModal">
                        Kembali
                    </button>

                    <button type="submit" class="confirm-cancel">
                        Konfirmasi Pembatalan
                    </button>

                </div>

            </form>

        </div>

    </div>


    <!-- JAVASCRIPT -->
    <script src="{{ asset('js/riwayat-transaksi.js') }}"></script>

</body>
</html>
