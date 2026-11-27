<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailPengembalian extends Model
{
    use HasFactory;

    protected $table = 'detail_pengembalian';

    protected $primaryKey = 'detail_pengembalian_id';

    protected $fillable = [
        'pengembalian_id',
        'detail_peminjaman_id',
        'jumlah',
    ];

    protected $casts = [
        'jumlah' => 'integer',
    ];

    // Relasi ke data pengembalian utama
    public function pengembalian()
    {
        return $this->belongsTo(
            Pengembalian::class,
            'pengembalian_id',
            'pengembalian_id'
        );
    }

    // Mengetahui detail buku asal peminjaman
    public function detailPeminjaman()
    {
        return $this->belongsTo(
            DetailPeminjaman::class,
            'detail_peminjaman_id',
            'detail_peminjaman_id'
        );
    }
}
