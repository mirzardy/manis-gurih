<?php

namespace App\Models;

use App\Support\Wa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['dikirim_pada' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    /** Tautan wa.me yang sudah berisi teks pesan; null jika nomor tidak ada. */
    public function waLink(): ?string
    {
        return $this->no_tujuan ? Wa::link($this->no_tujuan, $this->pesan) : null;
    }
}
