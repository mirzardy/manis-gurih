<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pesanan extends Model
{
    public const MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    public const MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    public const DIPROSES = 'diproses';
    public const SIAP_DIAMBIL = 'siap_diambil';
    public const SELESAI = 'selesai';
    public const DIBATALKAN = 'dibatalkan';
    public const KEDALUWARSA = 'kedaluwarsa';

    public const SEMUA_STATUS = [
        self::MENUNGGU_PEMBAYARAN, self::MENUNGGU_VERIFIKASI, self::DIPROSES,
        self::SIAP_DIAMBIL, self::SELESAI, self::DIBATALKAN, self::KEDALUWARSA,
    ];

    protected $table = 'pesanan';
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'total' => 'float',
            'tanggal_ambil' => 'date',
            'batas_bayar' => 'datetime',
            'dibuat_oleh_admin' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodePo::class, 'periode_po_id');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'pesanan_id');
    }

    public function transaksi(): HasOne
    {
        return $this->hasOne(Transaksi::class, 'pesanan_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'pesanan_id');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'pesanan_id');
    }

    public function labelStatus(): string
    {
        return str_replace('_', ' ', $this->status);
    }
}
