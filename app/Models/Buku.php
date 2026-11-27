<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Buku extends Model
{
    protected $table = 'buku';

    protected $fillable = [
        'kategori_id',
        'judul',
        'penerbit',
        'pengarang',
        'tahun_terbit',
        'total_stok',
        'stok_tersedia',
        'sampul',
    ];

    // Relasi ke kategori buku
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(
            Kategori::class,
            'kategori_id',
            'id'
        );
    }

    // Relasi pengajuan lama tetap dipertahankan
    public function pengajuan()
    {
        return $this->hasMany(
            Pengajuan::class,
            'buku_id',
            'id'
        );
    }

    // Relasi ke detail pengajuan multi-buku
    public function detailPengajuan()
    {
        return $this->hasMany(
            DetailPengajuan::class,
            'buku_id',
            'id'
        );
    }

    // Relasi ke daftar buku dalam peminjaman
    public function detailPeminjaman()
    {
        return $this->hasMany(
            DetailPeminjaman::class,
            'buku_id',
            'id'
        );
    }
}
