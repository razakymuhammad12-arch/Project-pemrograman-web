
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profil Penjual - FJB Itenas</title>

    <link rel="stylesheet" href="{{ asset('css/profil-penjual.css') }}">
</head>
<body>

    <!-- HEADER -->
    <header class="header">
        <div class="header-container">
            <a href="{{ route('home') }}" class="logo">
                <img src="{{ asset('images/Group 7.png') }}" alt="Logo FJB Itenas">
                <span>FJB Itenas</span>
            </a>

            <a href="{{ route('home') }}" class="back-button">
                Kembali ke Beranda
            </a>
        </div>
    </header>

    <main class="container">

        <!-- JUDUL -->
        <div class="page-title">
            <h1>Profil Penjual</h1>
            <p>Informasi akun dan produk yang dijual.</p>
        </div>

        <!-- PROFIL PENJUAL -->
        <section class="profile-card">

            <div class="profile-photo">
                @if ($user->avatar)
                    <img src="{{ asset('storage/' . $user->avatar) }}" alt="Foto {{ $user->name }}">
                @else
                    <span>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                @endif
            </div>

            <div class="profile-info">
                <h2>{{ $user->name }}</h2>

                <p class="user-type">
                    @switch($user->user_type)
                        @case('mahasiswa')
                            Mahasiswa
                            @break

                        @case('dosen')
                            Dosen
                            @break

                        @case('staf_akademik')
                            Staf Akademik
                            @break

                        @case('staf_non_akademik')
                            Staf Non-Akademik
                            @break

                        @default
                            Pengguna Itenas
                    @endswitch
                </p>

                @if ($user->email_verified_at)
                    <span class="verified">✓ Email Itenas Terverifikasi</span>
                @else
                    <span class="not-verified">Email Belum Terverifikasi</span>
                @endif
            </div>

        </section>

        <!-- STATISTIK PENJUAL -->
        <section class="statistics">

            <div class="stat-card">
                <h3>{{ $totalTransactions }}</h3>
                <p>Transaksi COD Berhasil</p>
            </div>

            <div class="stat-card">
                <h3>{{ $products->count() }}</h3>
                <p>Produk Aktif</p>
            </div>

        </section>

        <!-- DAFTAR PRODUK -->
        <section class="products-section">

            <div class="section-heading">
                <h2>Produk yang Dijual</h2>
                <p>Daftar produk aktif milik penjual ini.</p>
            </div>

            @if ($products->count() > 0)

                <div class="product-grid">

                    @foreach ($products as $product)

                        <div class="product-card">

                            <div class="product-image">
                                @php
                                    $image = $product->images->first();
                                @endphp

                                @if ($image)
                                    <img
                                        src="{{ route('produk.images.content', [
                                            'product' => $product->id,
                                            'image' => $image->id
                                        ]) }}"
                                        alt="{{ $product->name }}"
                                    >
                                @else
                                    <div class="no-image">
                                        Tidak ada foto
                                    </div>
                                @endif
                            </div>

                            <div class="product-info">
                                <h3>{{ $product->name }}</h3>

                                <p class="price">
                                    Rp {{ number_format($product->price, 0, ',', '.') }}
                                </p>

                                <p class="condition">
                                    Kondisi: {{ ucfirst($product->condition) }}
                                </p>
                            </div>

                        </div>

                    @endforeach

                </div>

            @else

                <div class="empty-products">
                    <p>Penjual ini belum memiliki produk aktif.</p>
                </div>

            @endif

        </section>

    </main>

</body>
</html>
