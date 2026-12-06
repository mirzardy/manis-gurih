<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodePo extends Model
{
    protected $table = 'periode_po';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal_buka' => 'date', 'tanggal_tutup' => 'date'];
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'periode_po_id');
    }

    /**
     * Kuota yang dibutuhkan sebuah pesanan: tiap pesanan minimal 1, dan tiap
     * config('toko.kue_per_kuota') kue pre-order dihitung 1 (1-10 kue = 1, 11-20 = 2, ...).
     */
    public static function kuotaUntuk(int $jumlahKuePo): int
    {
        if ($jumlahKuePo <= 0) {
            return 0;
        }

        return (int) ceil($jumlahKuePo / max(1, (int) config('toko.kue_per_kuota')));
    }

    /** Total kuota yang sudah dipakai (pesanan batal/kedaluwarsa tidak dihitung). */
    public function terpakai(): int
    {
        return (int) $this->pesanan()
            ->whereNotIn('status', [Pesanan::DIBATALKAN, Pesanan::KEDALUWARSA])
            ->sum('kuota_terpakai');
    }

    public function sisaKuota(): int
    {
        return max(0, $this->kuota - $this->terpakai());
    }

    public function terbuka(): bool
    {
        return $this->status === 'buka'
            && now()->between(
                $this->tanggal_buka->copy()->startOfDay(),
                $this->tanggal_tutup->copy()->endOfDay()
            );
    }
}
