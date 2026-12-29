<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    // Data gambar dapat diisi, sedangkan produk induk ditentukan melalui relasi.
    protected $fillable = [
        'image_path',
        'is_primary',
        'sort_order',
    ];

    // Menghubungkan gambar dengan produk pemiliknya.
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
