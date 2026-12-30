
<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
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

// Homepage setelah login
Route::get('/home', function () {
    return view('home');
})->name('home');

// Preview halaman detail produk
Route::get('/detail-produk', function () {
    return view('produk.detail');
})->name('produk.detail.preview');

// Logout
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
