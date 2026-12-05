<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';

    protected $fillable = [
        'barang_id', 'user_id', 'tipe', 'jumlah',
        'stok_sesudah', 'tanggal', 'urutan', 'catatan',
    ];

    protected $appends = ['kode_mutasi'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'stok_sesudah' => 'integer',
            'urutan' => 'integer',
            'tanggal' => 'date:Y-m-d',
        ];
    }

    public function getKodeMutasiAttribute(): string
    {
        $awalan = $this->tipe === 'masuk' ? 'IN' : 'OUT';

        return $awalan . '-' . $this->tanggal->format('Ymd') . '-' . str_pad($this->urutan, 3, '0', STR_PAD_LEFT);
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}