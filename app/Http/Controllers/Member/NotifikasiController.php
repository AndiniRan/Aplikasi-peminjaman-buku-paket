<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotifikasiController extends Controller
{
    private function notifikasiMember()
    {
        return DB::table('notifikasi_penerima as np')
            ->join(
                'notifikasi as n',
                'np.notifikasi_id',
                '=',
                'n.notifikasi_id'
            )
            ->where('np.user_id', auth()->id())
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
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN NOTIFIKASI LAMA
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $filter = $request->query('filter', 'semua');

        if (!in_array($filter, ['semua', 'belum', 'dibaca'], true)) {
            $filter = 'semua';
        }

        $query = $this->notifikasiMember();

        if ($filter === 'belum') {
            $query->whereNull('np.read_at');
        }

        if ($filter === 'dibaca') {
            $query->whereNotNull('np.read_at');
        }

        $notifikasi = $query
            ->orderByDesc('n.created_at')
            ->orderByDesc('np.notifikasi_penerima_id')
            ->paginate(10)
            ->withQueryString();

        $jumlahBelumDibaca = DB::table('notifikasi_penerima')
            ->where('user_id', auth()->id())
            ->whereNull('read_at')
            ->count();

        return view('member.notifikasi.index', compact(
            'notifikasi',
            'jumlahBelumDibaca',
            'filter'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL NOTIFIKASI
    |--------------------------------------------------------------------------
    */

    public function show(Request $request, $id)
    {
        $notifikasi = $this->notifikasiMember()
            ->where('np.notifikasi_id', $id)
            ->first();

        abort_unless($notifikasi, 404);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'notifikasi_id' => $notifikasi->notifikasi_id,
                    'judul' => $notifikasi->judul,
                    'pesan' => $notifikasi->pesan,
                    'kategori' => $notifikasi->kategori,
                    'sumber' => $notifikasi->sumber,
                    'read_at' => $notifikasi->read_at,
                    'tanggal' => \Carbon\Carbon::parse(
                        $notifikasi->created_at
                    )->locale('id')->translatedFormat('d F Y, H:i'),
                ],
            ]);
        }

        return view(
            'member.notifikasi.show',
            compact('notifikasi')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TANDAI SATU NOTIFIKASI SUDAH DIBACA
    |--------------------------------------------------------------------------
    */

    public function baca(Request $request, $id)
    {
        $penerima = $this->notifikasiMember()
            ->where('np.notifikasi_id', $id)
            ->first();

        abort_unless($penerima, 404);

        DB::table('notifikasi_penerima')
            ->where(
                'notifikasi_penerima_id',
                $penerima->notifikasi_penerima_id
            )
            ->where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        if ($request->expectsJson()) {
            $jumlahBelumDibaca = DB::table('notifikasi_penerima')
                ->where('user_id', auth()->id())
                ->whereNull('read_at')
                ->count();

            return response()->json([
                'success' => true,
                'message' => 'Notifikasi berhasil dibaca.',
                'jumlah_belum_dibaca' => $jumlahBelumDibaca,
            ]);
        }

        return redirect()->route(
            'member.notifikasi.show',
            $id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TANDAI SEMUA SUDAH DIBACA
    |--------------------------------------------------------------------------
    */

    public function bacaSemua(Request $request)
    {
        DB::table('notifikasi_penerima')
            ->where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Semua notifikasi berhasil dibaca.',
                'jumlah_belum_dibaca' => 0,
            ]);
        }

        return redirect()
            ->route('member.notifikasi.index')
            ->with(
                'success',
                'Semua notifikasi berhasil ditandai sudah dibaca.'
            );
    }
}
