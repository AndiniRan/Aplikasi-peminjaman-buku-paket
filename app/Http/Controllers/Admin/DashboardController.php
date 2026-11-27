<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $totalBuku = DB::table('buku')->count();

        $totalMember = User::whereIn(
            'role',
            ['guru', 'siswa']
        )->count();

        /* Hitung sisa pinjaman setiap detail buku.
         * Jumlah dipinjam dikurangi semua jumlah
         * yang sudah dikembalikan. */
        $detailAktif = $this->queryDetailPinjamanAktif()
            ->get();

        $bukuDipinjam = (int) $detailAktif->sum(
            'sisa_pinjam'
        );

        $bukuTerlambat = (int) $detailAktif
            ->filter(function ($item) {
                return $item->tanggal_jatuh_tempo
                    && \Carbon\Carbon::parse(
                        $item->tanggal_jatuh_tempo
                    )->startOfDay()->lt(today());
            })
            ->sum('sisa_pinjam');

        $kategoriList = DB::table('kategori')
            ->orderBy('nama_kategori')
            ->get();

        return view('admin.dashboard', compact(
            'totalBuku',
            'totalMember',
            'bukuDipinjam',
            'bukuTerlambat',
            'kategoriList'
        ));
    }

    private function queryDetailPinjamanAktif()
    {
        /* Subquery menghitung total pengembalian
         * untuk masing-masing detail peminjaman. */
        $totalKembali = DB::table('detail_pengembalian')
            ->select(
                'detail_peminjaman_id',
                DB::raw('SUM(jumlah) as jumlah_kembali')
            )
            ->groupBy('detail_peminjaman_id');

        return DB::table('detail_peminjaman as dp')
            ->join(
                'peminjaman as p',
                'p.peminjaman_id',
                '=',
                'dp.peminjaman_id'
            )
            ->leftJoinSub(
                $totalKembali,
                'dk',
                function ($join) {
                    $join->on(
                        'dk.detail_peminjaman_id',
                        '=',
                        'dp.detail_peminjaman_id'
                    );
                }
            )
            ->select(
                'dp.detail_peminjaman_id',
                'p.tanggal_jatuh_tempo',
                DB::raw(
                    'GREATEST(
                        0,
                        dp.jumlah - COALESCE(dk.jumlah_kembali, 0)
                    ) as sisa_pinjam'
                )
            )
            ->whereRaw(
                'dp.jumlah > COALESCE(dk.jumlah_kembali, 0)'
            );
    }

    public function statistik(Request $request)
    {
        $validated = $request->validate([
            'periode' => 'nullable|in:hari,bulan,tahun',
            'kategori' => 'nullable|integer',
        ]);

        $periode = $validated['periode'] ?? 'bulan';
        $kategoriId = $validated['kategori'] ?? null;

        $query = DB::table('detail_peminjaman as dp')
            ->join(
                'peminjaman as p',
                'p.peminjaman_id',
                '=',
                'dp.peminjaman_id'
            )
            ->join(
                'buku as b',
                'b.id',
                '=',
                'dp.buku_id'
            );

        if ($kategoriId !== null && $kategoriId !== '') {
            $query->where(
                'b.kategori_id',
                $kategoriId
            );
        }

        if ($periode === 'hari') {
            $query->whereDate(
                'p.tanggal_pinjam',
                today()
            );
        } elseif ($periode === 'tahun') {
            $query->whereYear(
                'p.tanggal_pinjam',
                now()->year
            );
        } else {
            $query
                ->whereYear(
                    'p.tanggal_pinjam',
                    now()->year
                )
                ->whereMonth(
                    'p.tanggal_pinjam',
                    now()->month
                );
        }

        $data = $query
            ->select(
                'b.id',
                'b.judul',
                DB::raw('SUM(dp.jumlah) as total')
            )
            ->groupBy('b.id', 'b.judul')
            ->orderBy('b.judul')
            ->get();

        return response()->json([
            'labels' => $data->pluck('judul'),
            'values' => $data->pluck('total')
                ->map(fn ($total) => (int) $total),
            'total' => (int) $data->sum('total'),
        ]);
    }
}
