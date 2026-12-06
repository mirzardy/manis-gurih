<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Produk extends Model
{
    use SoftDeletes;

    protected $table = 'produk';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['harga' => 'float', 'aktif' => 'boolean'];
    }

    public function isReady(): bool
    {
        return $this->jenis_penjualan === 'ready';
    }

    public function gambarUrl(): ?string
    {
        return $this->gambar ? asset('storage/' . $this->gambar) : null;
    }
}
