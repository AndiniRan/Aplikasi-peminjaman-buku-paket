<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotifikasiPenerima extends Model
{
    use HasFactory;

    protected $table = 'notifikasi_penerima';

    protected $primaryKey = 'notifikasi_penerima_id';

    protected $fillable = [
        'notifikasi_id',
        'user_id',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function notifikasi()
    {
        return $this->belongsTo(
            Notifikasi::class,
            'notifikasi_id',
            'notifikasi_id'
        );
    }

    public function user()
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'id'
        );
    }
}
