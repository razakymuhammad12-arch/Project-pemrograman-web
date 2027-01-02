
<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Admin\ProductModerationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransactionHistoryController;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// LOGIN, REGISTER, DAN VERIFIKASI
Route::middleware('guest')->group(function () {

    Route::get('/login', function () {
        return view('auth.login');
    })->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/register', function () {
        return view('auth.register');
    })->name('register');

    Route::post('/register', [RegisteredUserController::class, 'store']);

    Route::get('/verify', function () {
        return view('auth.verify');
    })->name('verify.preview');
});

// LUPA PASSWORD
Route::get('/lupa-password', function () {
    return view('auth.forgot-password');
})->name('forgot-password.preview');

// HOMEPAGE
Route::get('/home', function () {
    return view('home');
})->name('home');

// PENGATURAN AKUN
Route::get('/pengaturan-akun', function () {
    return view('akun.pengaturan');
})->middleware('auth')->name('akun.pengaturan');

// DETAIL PRODUK PREVIEW
Route::get('/detail-produk', function () {
    return view('produk.detail');
})->name('produk.detail.preview');

// BARANG TERSIMPAN
Route::get('/barang-tersimpan', function () {
    return view('produk.favorit');
})->name('produk.favorit');

// SAFEZONE COD
Route::get('/safezone-cod', function () {
    return view('produk.safezone-cod');
})->name('safezone.cod');

Route::get('/safe-zones', [TransactionController::class, 'locations'])
    ->name('safezones.index');

// FORM TAMBAH PRODUK
Route::get('/produk/create', function () {
    return view('produk.create', [
        'categories' => Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']),
    ]);
})->middleware('auth')->name('produk.create');

// PROFIL PENJUAL
Route::get('/profil-penjual/{user}', function (User $user) {

    abort_unless($user->is_active, 404);

    $products = $user->products()
        ->with('images')
        ->where('moderation_status', 'approved')
        ->where('availability_status', 'available')
        ->latest()
        ->get();

    $totalTransactions = $user->soldTransactions()
        ->where('status', 'completed')
        ->whereNotNull('completed_at')
        ->count();

    return view('produk.profil-penjual', compact(
        'user',
        'products',
        'totalTransactions'
    ));

})->name('produk.profil-penjual');

// KATALOG DAN DETAIL PRODUK API
Route::get('/produk', [ProductController::class, 'index'])
    ->name('produk.index');

Route::get('/produk/{product}', [ProductController::class, 'show'])
    ->name('produk.show');

Route::get('/produk/{product}/images/{image}/content', [ProductImageController::class, 'content'])
    ->whereNumber('image')
    ->name('produk.images.content');

// ROUTE YANG MEMERLUKAN LOGIN
Route::middleware('auth')->group(function () {

    // RIWAYAT TRANSAKSI COD
    Route::get('/transaksi-cod/riwayat', [TransactionHistoryController::class, 'index'])
        ->name('transaksi.cod.history.index');

    Route::get('/transaksi-cod/riwayat/{transaction}', [TransactionHistoryController::class, 'show'])
        ->whereNumber('transaction')
        ->name('transaksi.cod.history.show');

    // ADMIN
    Route::prefix('admin')->middleware('role:admin')->name('admin.')->group(function () {

        Route::patch('/produk/{product}/approve', [ProductModerationController::class, 'approve'])
            ->whereNumber('product')
            ->name('produk.moderasi.approve');

        Route::patch('/produk/{product}/reject', [ProductModerationController::class, 'reject'])
            ->whereNumber('product')
            ->name('produk.moderasi.reject');

        Route::get('/transaksi-cod/riwayat', [TransactionHistoryController::class, 'adminIndex'])
            ->name('transaksi.cod.history.index');

        Route::get('/transaksi-cod/riwayat/{transaction}', [TransactionHistoryController::class, 'adminShow'])
            ->whereNumber('transaction')
            ->name('transaksi.cod.history.show');
    });

    // TRANSAKSI COD
    Route::post('/transaksi-cod', [TransactionController::class, 'store'])
        ->name('transaksi.cod.store');

    Route::post('/transaksi-cod/{transaction}/accept', [TransactionController::class, 'accept'])
        ->name('transaksi.cod.accept');

    Route::post('/transaksi-cod/{transaction}/reject', [TransactionController::class, 'reject'])
        ->name('transaksi.cod.reject');

    Route::post('/transaksi-cod/{transaction}/cancel', [TransactionController::class, 'cancel'])
        ->name('transaksi.cod.cancel');

    Route::post('/transaksi-cod/{transaction}/check-in', [TransactionController::class, 'checkIn'])
        ->name('transaksi.cod.check-in');

    Route::post('/transaksi-cod/{transaction}/check-out', [TransactionController::class, 'checkOut'])
        ->name('transaksi.cod.check-out');

    // HALAMAN JUALAN SAYA
    Route::get('/jualan-saya', function () {
        return view('produk.jualan-saya');
    })->name('produk.jualan-saya');

    // HALAMAN PERMINTAAN COD MASUK
    Route::get('/permintaan-cod', function () {
        return view('produk.permintaan-cod');
    })->name('permintaan-cod');

    // HALAMAN RIWAYAT TRANSAKSI COD
    Route::get('/riwayat-transaksi', function () {
        return view('produk.riwayat-transaksi');
    })->name('transaksi.cod.history.page');

    // TAMBAH PRODUK
    Route::post('/produk', [ProductController::class, 'store'])
        ->name('produk.store');

    // EDIT PRODUK
    Route::put('/produk/{product}', [ProductController::class, 'update'])
        ->name('produk.update');

    Route::patch('/produk/{product}', [ProductController::class, 'update'])
        ->name('produk.update.patch');

    // HAPUS PRODUK
    Route::delete('/produk/{product}', [ProductController::class, 'destroy'])
        ->name('produk.destroy');

    // FOTO PRODUK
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

// LOGOUT
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
