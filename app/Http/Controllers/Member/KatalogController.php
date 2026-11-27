<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Pengajuan;
use App\Models\Peminjaman;
use Illuminate\Support\Facades\Auth;

class KatalogController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | KATALOG BUKU
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $buku = Buku::with('kategori')
            ->orderBy('judul', 'asc')
            ->get();

        $kategori = Kategori::orderBy(
            'nama_kategori',
            'asc'
        )->get();

        return view(
            'member.katalog.index',
            compact('buku', 'kategori')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL BUKU
    |--------------------------------------------------------------------------
    */

    public function show(Buku $buku)
    {
        $buku->load('kategori');

        $userId = Auth::id();

        /*
        |--------------------------------------------------------------------------
        | STATUS DEFAULT
        |--------------------------------------------------------------------------
        */

        $statusPeminjaman = 'belum_dipinjam';

        /*
        |--------------------------------------------------------------------------
        | CEK PEMINJAMAN AKTIF
        |--------------------------------------------------------------------------
        | Buku yang dipinjam sekarang disimpan di:
        |
        | peminjaman
        |     -> detail_peminjaman
        |         -> buku
        |
        | Periksa juga jumlah yang sudah dikembalikan
        | agar pengembalian sebagian tetap terhitung.
        */

        $peminjamanAktif = Peminjaman::with([
            'detailPeminjaman.detailPengembalian',
        ])
            ->where('user_id', $userId)
            ->whereIn('status', [
                'dipinjam',
                'terlambat',
            ])
            ->whereHas(
                'detailPeminjaman',
                function ($query) use ($buku) {
                    $query->where(
                        'buku_id',
                        $buku->id
                    );
                }
            )
            ->orderByDesc('tanggal_pinjam')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | HITUNG SISA BUKU YANG MASIH DIPINJAM
        |--------------------------------------------------------------------------
        */

        $jumlahMasihDipinjam = 0;

        $adaPeminjamanTerlambat = false;

        foreach ($peminjamanAktif as $peminjaman) {

            foreach ($peminjaman->detailPeminjaman as $detail) {

                if (
                    (int) $detail->buku_id !==
                    (int) $buku->id
                ) {
                    continue;
                }

                $jumlahDipinjam = (int) $detail->jumlah;

                $jumlahDikembalikan = (int)
                    $detail->detailPengembalian
                        ->sum('jumlah');

                $sisa = max(
                    0,
                    $jumlahDipinjam - $jumlahDikembalikan
                );

                if ($sisa > 0) {

                    $jumlahMasihDipinjam += $sisa;

                    if ($peminjaman->status === 'terlambat') {
                        $adaPeminjamanTerlambat = true;
                    }
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | TENTUKAN STATUS PEMINJAMAN
        |--------------------------------------------------------------------------
        */

        if ($jumlahMasihDipinjam > 0) {

            $statusPeminjaman = $adaPeminjamanTerlambat
                ? 'terlambat'
                : 'dipinjam';

        } else {

            /*
            |--------------------------------------------------------------------------
            | CEK PENGAJUAN AKTIF
            |--------------------------------------------------------------------------
            | Pengajuan yang belum diambil mempunyai
            | status menunggu atau siap.
            |
            | Cek detail_pengajuan sekaligus buku_id lama
            | untuk kompatibilitas data sebelumnya.
            */

            $pengajuanAktif = Pengajuan::where(
                'user_id',
                $userId
            )
                ->whereIn('status', [
                    'menunggu',
                    'siap',
                ])
                ->where(function ($query) use ($buku) {

                    $query->where(
                        'buku_id',
                        $buku->id
                    )
                        ->orWhereHas(
                            'detailPengajuan',
                            function ($detail) use ($buku) {

                                $detail->where(
                                    'buku_id',
                                    $buku->id
                                );
                            }
                        );
                })
                ->orderByDesc('tanggal_pengajuan')
                ->first();

            if ($pengajuanAktif) {

                $statusPeminjaman = $pengajuanAktif->status;

            }
        }

        /*
        |--------------------------------------------------------------------------
        | TAMPILKAN DETAIL BUKU
        |--------------------------------------------------------------------------
        */

        return view(
            'member.katalog.show',
            compact(
                'buku',
                'statusPeminjaman',
                'jumlahMasihDipinjam'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN PENGAJUAN BUKU
    |--------------------------------------------------------------------------
    | Tetap dipertahankan seperti kode sebelumnya.
    */

    public function pengajuan(Buku $buku)
    {
        $buku->load('kategori');

        return view(
            'member.katalog.pengajuan',
            compact('buku')
        );
    }
}
