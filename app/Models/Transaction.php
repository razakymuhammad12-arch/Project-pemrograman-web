<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    // Isi awal transaksi; identitas pihak dan perubahan status dikelola lewat alur backend.
    protected $fillable = [
        'product_id',
        'campus_location_id',
        'scheduled_at',
    ];

    // Mengambil produk yang menjadi objek transaksi.
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // Mengambil akun pembeli yang tercatat pada transaksi.
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    // Mengambil akun penjual yang tercatat pada transaksi.
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    // Mengambil lokasi kampus yang dipilih untuk pertemuan.
    public function campusLocation(): BelongsTo
    {
        return $this->belongsTo(CampusLocation::class, 'campus_location_id');
    }

    // Mengambil akun yang membatalkan transaksi, jika ada.
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    // Mengubah nilai harga dan waktu agar dapat digunakan sebagai tipe yang sesuai.
    protected function casts(): array
    {
        return [
            'agreed_price' => 'decimal:2',
            'scheduled_at' => 'datetime',
            'expires_at' => 'datetime',
            'buyer_checked_in_at' => 'datetime',
            'seller_checked_in_at' => 'datetime',
            'buyer_checked_out_at' => 'datetime',
            'seller_checked_out_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
