<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    // Kolom yang boleh diisi melalui proses mass assignment.
    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
    ];

    // Satu kategori dapat digunakan oleh banyak produk.
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    // Memastikan status kategori dibaca sebagai true atau false.
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
