
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Detail Produk - FJB Itenas</title>

    <link rel="stylesheet" href="{{ asset('css/detail.css') }}">
</head>
<body>

    <!-- HEADER -->
    <header class="detail-header">
        <div class="header-container">

            <a href="{{ route('home') }}" class="logo">
                <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB Itenas">
                <span>FJB <b>Itenas</b></span>
            </a>

            <a href="{{ route('home') }}" class="back-home">
                Kembali ke Beranda
            </a>

        </div>
    </header>


    <!-- KONTEN DETAIL PRODUK -->
    <main class="detail-container">

        <div class="breadcrumb">
            <a href="{{ route('home') }}">Beranda</a>
            <span>/</span>
            <span>Detail Produk</span>
        </div>

        <section class="detail-layout">

            <!-- FOTO PRODUK -->
            <div class="product-gallery">

                <div class="main-image" id="mainImage">
                    <span>Memuat foto produk...</span>
                </div>

                <div class="thumbnail-list" id="thumbnailList">
                    <!-- Thumbnail produk dari API -->
                </div>

            </div>


            <!-- INFORMASI PRODUK -->
            <div class="product-information">

                <div class="product-status" id="productStatus">
                    Memuat status produk...
                </div>

                <h1 class="product-name" id="productName">
                    Memuat nama produk...
                </h1>

                <h2 class="product-price" id="productPrice">
                    Memuat harga produk...
                </h2>


                <!-- TOMBOL FAVORIT -->
                <button
                    type="button"
                    class="favorite-button"
                    id="favoriteButton"
                    data-product-id="{{ request('id', 'preview-product') }}">

                    <span id="favoriteIcon">♡</span>

                    <span id="favoriteText">
                        Simpan ke Favorit
                    </span>

                </button>


                <!-- DESKRIPSI -->
                <div class="product-description">

                    <h3>Deskripsi Produk</h3>

                    <p id="productDescription">
                        Memuat deskripsi produk...
                    </p>

                </div>


                <!-- SPESIFIKASI -->
                <div class="product-specification">

                    <h3>Spesifikasi Produk</h3>

                    <div class="specification-list" id="specificationList">
                        <!-- Spesifikasi produk dari API -->
                    </div>

                </div>


                <!-- PENJUAL -->
                <div class="seller-information">

                    <h3>Informasi Penjual</h3>

                    <div class="seller-profile">

                        <div class="seller-photo" id="sellerPhoto">
                            <!-- Foto profil penjual -->
                        </div>

                        <div class="seller-detail">

                            <strong id="sellerName">
                                Informasi penjual belum tersedia
                            </strong>

                            <p id="sellerDescription">
                                Data penjual akan ditampilkan di sini.
                            </p>

                        </div>

                    </div>

                </div>


                <!-- TOMBOL AKSI -->
                <div class="product-actions">

                    <button
                        type="button"
                        class="whatsapp-button"
                        onclick="openWhatsappModal()">

                        Kirim Pesan ke WhatsApp

                    </button>


                    <button
                        type="button"
                        class="cod-button"
                        onclick="openCodModal()">

                        Ajukan Transaksi COD

                    </button>


                    <a
                        href="{{ route('safezone.cod') }}"
                        class="safezone-button">

                        Lihat Denah Safe Zone COD

                    </a>

                </div>

            </div>

        </section>

    </main>


    <!-- MODAL PENGAJUAN COD -->
    <div class="modal-overlay" id="codModal">

        <div class="modal-content">

            <button
                class="close-modal"
                type="button"
                onclick="closeCodModal()">

                &times;

            </button>


            <h2>Ajukan Pertemuan COD</h2>

            <p class="modal-description">
                Lengkapi informasi pertemuan dengan penjual.
            </p>


            <form
                id="codForm"
                data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">

                <!-- SAFE ZONE -->
                <label for="safeZone">
                    Pilih Safe Zone
                </label>

                <select id="safeZone" required>

                    <option value="">
                        Memuat lokasi Safe Zone...
                    </option>

                </select>


                <!-- TANGGAL -->
                <label for="meetingDate">
                    Tanggal Pertemuan
                </label>

                <input
                    type="date"
                    id="meetingDate"
                    required>


                <!-- WAKTU -->
                <label for="meetingTime">
                    Waktu Pertemuan
                </label>

                <input
                    type="time"
                    id="meetingTime"
                    required>


                <!-- TOMBOL KIRIM -->
                <button
                    type="submit"
                    class="submit-cod">

                    Kirim Pengajuan COD

                </button>

            </form>

        </div>

    </div>


    <!-- MODAL WHATSAPP -->
    <div class="modal-overlay" id="whatsappModal">

        <div class="modal-content">

            <button
                class="close-modal"
                type="button"
                onclick="closeWhatsappModal()">

                &times;

            </button>


            <h2>Kirim Pesan WhatsApp</h2>

            <p class="modal-description">
                Berikut pratinjau pesan yang akan disiapkan.
            </p>


            <div class="message-preview" id="messagePreview">

                Pesan produk akan ditampilkan di sini.

            </div>


            <button
                type="button"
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
