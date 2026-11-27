<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RiwayatPeminjamanController extends Controller
{
    public function index(Request $request)
    {
        $riwayat = Peminjaman::with([
            'user',
            'pengajuan',
            'detailPeminjaman.buku.kategori',
            'pengembalian.detailPengembalian',
        ])
            ->where('user_id', Auth::id())
            ->orderByDesc('tanggal_pinjam')
            ->get();

        return view(
            'member.riwayat.index',
            compact('riwayat')
        );
    }
}
