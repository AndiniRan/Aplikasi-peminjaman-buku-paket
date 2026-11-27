<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'kelas',
        'nis',
        'email',
        'password',
        'role',
        'status',
        'foto',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function pengajuan()
    {
        return $this->hasMany(
            Pengajuan::class,
            'user_id',
            'id'
        );
    }

    public function peminjaman()
    {
        return $this->hasMany(
            Peminjaman::class,
            'user_id',
            'id'
        );
    }

    // Notifikasi yang dibuat oleh Admin
    public function notifikasiDikirim()
    {
        return $this->hasMany(
            Notifikasi::class,
            'pengirim_id',
            'id'
        );
    }

    // Daftar status penerimaan notifikasi
    public function notifikasiPenerima()
    {
        return $this->hasMany(
            NotifikasiPenerima::class,
            'user_id',
            'id'
        );
    }

    // Semua notifikasi yang diterima
    public function notifikasi()
    {
        return $this->belongsToMany(
            Notifikasi::class,
            'notifikasi_penerima',
            'user_id',
            'notifikasi_id',
            'id',
            'notifikasi_id'
        )->withPivot([
            'notifikasi_penerima_id',
            'read_at',
        ])->withTimestamps();
    }
}
