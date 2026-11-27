<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengembalian extends Model
{
    use HasFactory;

    protected $table = 'pengembalian';

    protected $primaryKey = 'pengembalian_id';

    protected $fillable = [
        'peminjaman_id',
        'tanggal_pengembalian',
    ];

    protected $casts = [
        'tanggal_pengembalian' => 'datetime',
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

    // Satu pengembalian memiliki banyak detail buku
    public function detailPengembalian()
    {
        return $this->hasMany(
            DetailPengembalian::class,
            'pengembalian_id',
            'pengembalian_id'
        );
    }
}
