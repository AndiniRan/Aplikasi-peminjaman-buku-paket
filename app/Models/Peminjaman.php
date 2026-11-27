<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Peminjaman extends Model
{
    use HasFactory;

    protected $table = 'peminjaman';

    protected $primaryKey = 'peminjaman_id';

    protected $fillable = [
        'user_id',
        'pengajuan_id',
        'tanggal_pinjam',
        'tanggal_jatuh_tempo',
        'status',
    ];

    protected $casts = [
        'tanggal_pinjam' => 'datetime',
        'tanggal_jatuh_tempo' => 'datetime',
    ];

    // Relasi ke Member (Guru atau Siswa)
    public function user()
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'id'
        );
    }

    // Relasi ke pengajuan Member
    // Boleh NULL untuk peminjaman manual Admin
    public function pengajuan()
    {
        return $this->belongsTo(
            Pengajuan::class,
            'pengajuan_id',
            'pengajuan_id'
        );
    }

    // Satu peminjaman memiliki banyak detail buku
    public function detailPeminjaman()
    {
        return $this->hasMany(
            DetailPeminjaman::class,
            'peminjaman_id',
            'peminjaman_id'
        );
    }

    // Satu peminjaman bisa memiliki
    // beberapa proses pengembalian
    public function pengembalian()
    {
        return $this->hasMany(
            Pengembalian::class,
            'peminjaman_id',
            'peminjaman_id'
        );
    }
}
