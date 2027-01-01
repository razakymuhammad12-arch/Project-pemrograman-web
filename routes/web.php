
<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductImageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    // Halaman Login
    Route::get('/login', function () {
        return view('auth.login');
    })->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    // Halaman Register
    Route::get('/register', function () {
        return view('auth.register');
    })->name('register');

    Route::post('/register', [RegisteredUserController::class, 'store']);

    // Halaman Verifikasi Email
    Route::get('/verify', function () {
        return view('auth.verify');
    })->name('verify.preview');
});

// Halaman Lupa Password
Route::get('/lupa-password', function () {
    return view('auth.forgot-password');
})->name('forgot-password.preview');

// Homepage
Route::get('/home', function () {
    return view('home');
})->name('home');

// Halaman Pengaturan Akun
Route::get('/pengaturan-akun', function () {
    return view('akun.pengaturan');
})->middleware('auth')->name('akun.pengaturan');

// Halaman Detail Produk
Route::get('/detail-produk', function () {
    return view('produk.detail');
})->name('produk.detail.preview');

// Halaman Barang Tersimpan
Route::get('/barang-tersimpan', function () {
    return view('produk.favorit');
})->name('produk.favorit');

// Halaman Safezone COD
Route::get('/safezone-cod', function () {
    return view('produk.safezone-cod');
})->name('safezone.cod');

// Katalog dan detail produk dapat dilihat tanpa login.
Route::get('/produk', [ProductController::class, 'index'])->name('produk.index');
Route::get('/produk/{product}', [ProductController::class, 'show'])->name('produk.show');
Route::get('/produk/{product}/images/{image}/content', [ProductImageController::class, 'content'])
    ->whereNumber('image')
    ->name('produk.images.content');

// Perubahan produk hanya dapat dilakukan oleh pengguna yang sudah login.
Route::middleware('auth')->group(function () {
    Route::post('/produk', [ProductController::class, 'store'])->name('produk.store');
    Route::put('/produk/{product}', [ProductController::class, 'update'])->name('produk.update');
    Route::patch('/produk/{product}', [ProductController::class, 'update'])->name('produk.update.patch');
    Route::delete('/produk/{product}', [ProductController::class, 'destroy'])->name('produk.destroy');

    Route::post('/produk/{product}/images', [ProductImageController::class, 'store'])
        ->name('produk.images.store');
    Route::put('/produk/{product}/images/{image}', [ProductImageController::class, 'replace'])
        ->whereNumber('image')
        ->name('produk.images.replace');
    Route::patch('/produk/{product}/images/{image}/primary', [ProductImageController::class, 'setPrimary'])
        ->whereNumber('image')
        ->name('produk.images.primary');
    Route::delete('/produk/{product}/images/{image}', [ProductImageController::class, 'destroy'])
        ->whereNumber('image')
        ->name('produk.images.destroy');
});

// Logout
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
