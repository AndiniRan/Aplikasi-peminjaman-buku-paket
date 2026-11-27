<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Statistik peminjaman
        $peminjamanAktif = DB::table('peminjaman')
            ->where('user_id', $user->id)
            ->where('status', 'dipinjam')
            ->get();

        $bukuDipinjam = $peminjamanAktif->count();

        $jatuhTempoTerdekat = $peminjamanAktif
            ->whereNotNull('tanggal_jatuh_tempo')
            ->sortBy('tanggal_jatuh_tempo')
            ->first();

        $totalRiwayat = DB::table('peminjaman')
            ->where('user_id', $user->id)
            ->count();

        // Filter notifikasi
        $filterNotifikasi = [
            'search' => trim((string) $request->query('search', '')),
            'kategori' => (string) $request->query('kategori', ''),
            'status' => (string) $request->query('status', ''),
            'tanggal_awal' => (string) $request->query('tanggal_awal', ''),
            'tanggal_akhir' => (string) $request->query('tanggal_akhir', ''),
        ];

        $kategoriValid = [
            '',
            'pengumuman',
            'informasi',
            'pengingat',
            'peringatan',
        ];

        if (!in_array(
            $filterNotifikasi['kategori'],
            $kategoriValid,
            true
        )) {
            $filterNotifikasi['kategori'] = '';
        }

        if (!in_array(
            $filterNotifikasi['status'],
            ['', 'belum', 'dibaca'],
            true
        )) {
            $filterNotifikasi['status'] = '';
        }

        foreach (['tanggal_awal', 'tanggal_akhir'] as $field) {
            $value = $filterNotifikasi[$field];

            if ($value !== '' && !$this->tanggalValid($value)) {
                $filterNotifikasi[$field] = '';
            }
        }

        // Show Entries
        $showEntries = (int) $request->query('entries', 5);

        if (!in_array($showEntries, [5, 10, 25, 50], true)) {
            $showEntries = 5;
        }

        // Notifikasi member
        $query = DB::table('notifikasi_penerima as np')
            ->join(
                'notifikasi as n',
                'np.notifikasi_id',
                '=',
                'n.notifikasi_id'
            )
            ->where('np.user_id', $user->id)
            ->select(
                'np.notifikasi_penerima_id',
                'np.notifikasi_id',
                'np.read_at',
                'n.judul',
                'n.pesan',
                'n.kategori',
                'n.sumber',
                'n.created_at'
            );

        // Pencarian
        if ($filterNotifikasi['search'] !== '') {
            $keyword = $filterNotifikasi['search'];

            $query->where(function ($q) use ($keyword) {
                $q->where(
                    'n.judul',
                    'like',
                    '%' . $keyword . '%'
                )->orWhere(
                    'n.pesan',
                    'like',
                    '%' . $keyword . '%'
                );
            });
        }

        // Kategori
        if ($filterNotifikasi['kategori'] !== '') {
            $query->where(
                'n.kategori',
                $filterNotifikasi['kategori']
            );
        }

        // Status baca
        if ($filterNotifikasi['status'] === 'belum') {
            $query->whereNull('np.read_at');
        } elseif ($filterNotifikasi['status'] === 'dibaca') {
            $query->whereNotNull('np.read_at');
        }

        // Rentang tanggal
        if ($filterNotifikasi['tanggal_awal'] !== '') {
            $query->whereDate(
                'n.created_at',
                '>=',
                $filterNotifikasi['tanggal_awal']
            );
        }

        if ($filterNotifikasi['tanggal_akhir'] !== '') {
            $query->whereDate(
                'n.created_at',
                '<=',
                $filterNotifikasi['tanggal_akhir']
            );
        }

        // Pagination
        $notifikasi = $query
            ->orderByDesc('n.created_at')
            ->orderByDesc('np.notifikasi_penerima_id')
            ->paginate(
                $showEntries,
                ['*'],
                'notif_page'
            )
            ->withQueryString();

        // Jumlah notifikasi
        $jumlahBelumDibaca = DB::table('notifikasi_penerima')
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        $totalNotifikasi = DB::table('notifikasi_penerima')
            ->where('user_id', $user->id)
            ->count();

        return view('member.dashboard', compact(
            'user',
            'bukuDipinjam',
            'jatuhTempoTerdekat',
            'totalRiwayat',
            'notifikasi',
            'jumlahBelumDibaca',
            'totalNotifikasi',
            'filterNotifikasi',
            'showEntries'
        ));
    }

    private function tanggalValid(string $value): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }

        [$year, $month, $day] = array_map(
            'intval',
            explode('-', $value)
        );

        return checkdate($month, $day, $year);
    }
}
