<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tambah Produk - FJB Itenas</title>

    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
    <link rel="stylesheet" href="{{ asset('css/product-create.css') }}">
</head>
<body>
    <header class="home-header">
        <div class="header-container">
            <a href="{{ route('home') }}" class="home-logo">
                <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB Itenas">
                <span>FJB <b>Itenas</b></span>
            </a>

            <nav class="home-nav">
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('safezone.cod') }}">Safezone COD</a>
            </nav>

            <div class="header-user">
                <span class="user-name">Halo, {{ Auth::user()->name }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="logout-button">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="main-container create-product-main">
        <a class="create-product-back" href="{{ route('home') }}">&larr; Kembali ke Beranda</a>

        <section class="create-product-card">
            <div class="create-product-heading">
                <h1>Tambah Produk</h1>
                <p>Lengkapi informasi barang. Produk baru akan dikirim untuk moderasi.</p>
            </div>

            <div id="formStatus" class="create-product-status" role="alert" aria-live="polite" hidden></div>

            <form
                id="createProductForm"
                action="{{ route('produk.store') }}"
                method="POST"
                data-redirect-url="{{ route('home', ['produk' => 'dibuat']) }}">
                @csrf

                <div class="create-product-field">
                    <label for="category_id">Kategori</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <small class="field-error" data-error-for="category_id"></small>
                    @if ($categories->isEmpty())
                        <small class="create-product-help">Belum ada kategori aktif. Produk belum dapat dikirim.</small>
                    @endif
                </div>

                <div class="create-product-field">
                    <label for="name">Nama produk</label>
                    <input id="name" name="name" type="text" maxlength="150" required>
                    <small class="field-error" data-error-for="name"></small>
                </div>

                <div class="create-product-field">
                    <label for="description">Deskripsi</label>
                    <textarea id="description" name="description" rows="6" maxlength="16000" required></textarea>
                    <small class="field-error" data-error-for="description"></small>
                </div>

                <div class="create-product-row">
                    <div class="create-product-field">
                        <label for="price">Harga (Rp)</label>
                        <input id="price" name="price" type="number" min="0.01" max="9999999999.99" step="0.01" required>
                        <small class="field-error" data-error-for="price"></small>
                    </div>

                    <div class="create-product-field">
                        <label for="condition">Kondisi</label>
                        <select id="condition" name="condition" required>
                            <option value="">Pilih kondisi</option>
                            <option value="baru">Baru</option>
                            <option value="bekas_seperti_baru">Bekas seperti baru</option>
                            <option value="bekas_baik">Bekas baik</option>
                            <option value="bekas_cukup">Bekas cukup</option>
                        </select>
                        <small class="field-error" data-error-for="condition"></small>
                    </div>
                </div>

                <div class="create-product-actions">
                    <a class="create-product-cancel" href="{{ route('home') }}">Batal</a>
                    <button id="submitProductButton" class="sell-button" type="submit" @disabled($categories->isEmpty())>
                        Kirim untuk Moderasi
                    </button>
                </div>
            </form>
        </section>
    </main>

    <script src="{{ asset('js/product-create.js') }}"></script>
</body>
</html>
