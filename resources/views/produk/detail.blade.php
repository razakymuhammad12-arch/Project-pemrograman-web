<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Produk - FJB Itenas</title>

    <link rel="stylesheet" href="{{ asset('css/detail.css') }}">
</head>
<body>

    <!-- HEADER -->
    <header class="detail-header">
        <div class="header-container">

            <a href="{{ url('/home') }}" class="logo">
                <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB Itenas">
                <span>FJB <b>Itenas</b></span>
            </a>

            <a href="{{ url('/home') }}" class="back-home">
                Kembali ke Beranda
            </a>

        </div>
    </header>


    <!-- KONTEN DETAIL PRODUK -->
    <main class="detail-container">

        <div class="breadcrumb">
            <a href="{{ url('/home') }}">Beranda</a>
            <span>/</span>
            <span>Detail Produk</span>
        </div>


        <section class="detail-layout">

            <!-- FOTO PRODUK -->
            <div class="product-gallery">

                <div class="main-image" id="mainImage">
                    <!-- Foto produk dari backend -->
                </div>

                <div class="thumbnail-list">
                    <!-- Thumbnail foto produk dari backend -->
                </div>

            </div>


            <!-- INFORMASI PRODUK -->
            <div class="product-information">

                <div class="product-status">
                    Status Produk
                </div>

                <h1 class="product-name">
                    Nama Produk
                </h1>

                <h2 class="product-price">
                    Harga Produk
                </h2>


                <!-- DESKRIPSI -->
                <div class="product-description">

                    <h3>Deskripsi Produk</h3>

                    <p>
                        Informasi deskripsi produk akan ditampilkan di sini.
                    </p>

                </div>


                <!-- SPESIFIKASI -->
                <div class="product-specification">

                    <h3>Spesifikasi Produk</h3>

                    <div class="specification-list">
                        <!-- Spesifikasi produk dari backend -->
                    </div>

                </div>


                <!-- INFORMASI PENJUAL -->
                <div class="seller-information">

                    <h3>Informasi Penjual</h3>

                    <div class="seller-profile">

                        <div class="seller-photo"></div>

                        <div class="seller-detail">
                            <strong>Nama Penjual</strong>
                            <p>Informasi akun penjual</p>
                        </div>

                    </div>

                </div>


                <!-- TOMBOL AKSI -->
                <div class="product-actions">

    <button type="button"
        class="whatsapp-button"
        onclick="openWhatsappModal()">
        Kirim pesan ke WhatsApp
    </button>

    <button type="button"
        class="cod-button"
        onclick="openCodModal()">
        Ajukan transaksi COD
    </button>

</div>

            </div>

        </section>

    </main>


    <!-- MODAL COD -->
    <div class="modal-overlay" id="codModal">

        <div class="modal-content">

            <button class="close-modal"
                type="button"
                onclick="closeCodModal()">
                &times;
            </button>

            <h2>Ajukan Pertemuan COD</h2>

            <p class="modal-description">
                Lengkapi informasi pertemuan dengan penjual.
            </p>

            <form id="codForm">

                <label for="safeZone">Pilih Safe Zone</label>

                <select id="safeZone" required>
                    <option value="">Pilih lokasi pertemuan</option>
                </select>


                <label for="meetingDate">Tanggal Pertemuan</label>

                <input type="date" id="meetingDate" required>


                <label for="meetingTime">Waktu Pertemuan</label>

                <input type="time" id="meetingTime" required>


                <label for="meetingNote">Catatan untuk Penjual</label>

                <textarea
                    id="meetingNote"
                    placeholder="Tulis catatan untuk penjual..."
                    rows="4"></textarea>


                <button type="submit" class="submit-cod">
                    Kirim Pengajuan COD
                </button>

            </form>

        </div>

    </div>


    <!-- MODAL WHATSAPP -->
    <div class="modal-overlay" id="whatsappModal">

        <div class="modal-content">

            <button class="close-modal"
                type="button"
                onclick="closeWhatsappModal()">
                &times;
            </button>

            <h2>Kirim Pesan WhatsApp</h2>

            <p class="modal-description">
                Berikut pratinjau pesan yang akan disiapkan.
            </p>

            <div class="message-preview" id="messagePreview">
                <!-- Pesan otomatis dari data produk akan ditampilkan di sini -->
            </div>


            <button type="button"
                class="submit-whatsapp"
                onclick="copyWhatsappMessage()">

                Salin & Siapkan Pesan

            </button>

        </div>

    </div>


    <!-- JAVASCRIPT -->
    <script src="{{ asset('js/detail.js') }}"></script>

</body>
</html>