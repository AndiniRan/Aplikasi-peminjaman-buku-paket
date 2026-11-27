<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailPeminjaman extends Model
{
    use HasFactory;

    protected $table = 'detail_peminjaman';

    protected $primaryKey = 'detail_peminjaman_id';

    protected $fillable = [
        'peminjaman_id',
        'buku_id',
        'jumlah',
    ];

    protected $casts = [
        'jumlah' => 'integer',
    ];

    // Relasi ke peminjaman utama
    public function peminjaman()
    {
        return $this->belongsTo(
            Peminjaman::class,
            'peminjaman_id',
            'peminjaman_id'
        );
    }

    // Relasi ke buku
    public function buku()
    {
        return $this->belongsTo(
            Buku::class,
            'buku_id',
            'id'
        );
    }

    // Relasi ke detail pengembalian
    // Satu detail buku bisa dikembalikan bertahap
    public function detailPengembalian()
    {
        return $this->hasMany(
            DetailPengembalian::class,
            'detail_peminjaman_id',
            'detail_peminjaman_id'
        );
    }
}
