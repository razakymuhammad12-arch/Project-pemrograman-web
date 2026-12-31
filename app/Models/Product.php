<?php

namespace App\Models;

use App\Services\ProductImageProcessor;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    // Menandai produk terhapus tanpa membuang datanya secara permanen.
    use SoftDeletes;

    private array $imagePathsForForceDelete = [];

    protected static function booted(): void
    {
        static::forceDeleting(function (Product $product): void {
            $product->imagePathsForForceDelete = $product->images()->pluck('image_path')->all();
        });

        static::forceDeleted(function (Product $product): void {
            $paths = $product->imagePathsForForceDelete;
            $productId = $product->id;

            DB::afterCommit(function () use ($paths, $productId): void {
                app(ProductImageProcessor::class)->deleteAfterProductForceDelete($paths, $productId);
            });
        });
    }

    // Hanya data produk yang boleh diisi langsung; pemilik dan status ditetapkan lewat alur backend
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'condition',
    ];

    // Menghubungkan produk dengan akun pemiliknya.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Menyediakan kategori yang dipakai untuk mengelompokkan produk.
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Mengambil akun Admin yang mencatat keputusan moderasi produk.
    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    // Mengambil seluruh gambar yang terdaftar untuk produk ini.
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    // Mengambil riwayat transaksi yang melibatkan produk ini.
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    // Menjaga harga dan waktu moderasi tetap terbaca dengan tipe yang sesuai.
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'moderated_at' => 'datetime',
        ];
    }
}
