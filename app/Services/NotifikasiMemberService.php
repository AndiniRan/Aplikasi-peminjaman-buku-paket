<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class NotifikasiMemberService
{
    public static function kirim(
        int $userId,
        string $judul,
        string $pesan,
        string $kategori = 'informasi'
    ): int {
        $kategoriValid = [
            'pengumuman',
            'informasi',
            'pengingat',
            'peringatan',
        ];

        if (!in_array($kategori, $kategoriValid, true)) {
            $kategori = 'informasi';
        }

        $sekarang = now();

        $notifikasiId = DB::table('notifikasi')
            ->insertGetId([
                'judul' => $judul,
                'pesan' => $pesan,
                'kategori' => $kategori,
                'sumber' => 'sistem',
                'pengirim_id' => null,
                'target_penerima' => 'tertentu',
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ], 'notifikasi_id');

        DB::table('notifikasi_penerima')
            ->insert([
                'notifikasi_id' => $notifikasiId,
                'user_id' => $userId,
                'read_at' => null,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);

        return $notifikasiId;
    }
}
