<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    use HasFactory;

    protected $table = 'notifikasi';

    protected $primaryKey = 'notifikasi_id';

    protected $fillable = [
        'judul',
        'pesan',
        'kategori',
        'sumber',
        'pengirim_id',
        'target_penerima',
    ];

    public const KATEGORI = [
        'pengumuman',
        'informasi',
        'pengingat',
        'peringatan',
    ];

    public function pengirim()
    {
        return $this->belongsTo(
            User::class,
            'pengirim_id',
            'id'
        );
    }

    public function penerima()
    {
        return $this->hasMany(
            NotifikasiPenerima::class,
            'notifikasi_id',
            'notifikasi_id'
        );
    }

    public function members()
    {
        return $this->belongsToMany(
            User::class,
            'notifikasi_penerima',
            'notifikasi_id',
            'user_id',
            'notifikasi_id',
            'id'
        )->withPivot([
            'notifikasi_penerima_id',
            'read_at',
        ])->withTimestamps();
    }
}
