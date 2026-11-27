<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KeranjangPengajuanController extends Controller
{
    private const SESSION_KEY = 'member_keranjang_pengajuan';

    private const MAX_JUDUL = 50;

    private function sessionKey(): string
    {
        return self::SESSION_KEY . '_' . Auth::id();
    }

    private function keranjang(Request $request): array
    {
        $data = $request->session()->get(
            $this->sessionKey(),
            []
        );

        return is_array($data) ? $data : [];
    }

    private function simpan(
        Request $request,
        array $data
    ): void {
        $request->session()->put(
            $this->sessionKey(),
            $data
        );
    }

    private function response(
        Request $request,
        string $message,
        array $data = []
    ) {
        if ($request->expectsJson()) {
            return response()->json(
                array_merge([
                    'success' => true,
                    'message' => $message,
                ], $data)
            );
        }

        return redirect()
            ->route('member.keranjangPengajuan.index')
            ->with('success', $message);
    }

    public function index(Request $request)
    {
        $keranjang = $this->keranjang($request);

        $buku = Buku::with('kategori')
            ->whereIn('id', array_keys($keranjang))
            ->get()
            ->keyBy('id');

        $items = collect();

        foreach ($keranjang as $id => $jumlah) {
            $item = $buku->get((int) $id);

            if (!$item) {
                continue;
            }

            $items->push([
                'id' => (int) $item->id,
                'judul' => $item->judul,
                'penerbit' => $item->penerbit ?? '-',
                'kategori' =>
                    $item->kategori?->nama_kategori ?? '-',
                'sampul' => $item->sampul
                    ? asset('storage/' . $item->sampul)
                    : null,
                'jumlah' => max(1, (int) $jumlah),
                'stok' => max(
                    0,
                    (int) $item->stok_tersedia
                ),
            ]);
        }

        // Buang ID buku yang sudah tidak ada.
        $validIds = $items
            ->pluck('id')
            ->mapWithKeys(
                fn ($id) => [
                    $id => (int) $keranjang[$id]
                ]
            )
            ->all();

        if (count($validIds) !== count($keranjang)) {
            $this->simpan($request, $validIds);
        }

        $totalJudul = $items->count();
        $totalBuku = $items->sum('jumlah');

        return view(
            'member.keranjangPengajuan.index',
            compact(
                'items',
                'totalJudul',
                'totalBuku'
            )
        );
    }

    public function tambah(Request $request)
    {
        $data = $request->validate([
            'buku_id' => [
                'required',
                'integer',
                'exists:buku,id',
            ],
            'jumlah' => [
                'nullable',
                'integer',
                'min:1',
                'max:1000',
            ],
        ]);

        $buku = Buku::findOrFail($data['buku_id']);

        $id = (int) $buku->id;
        $jumlah = (int) ($data['jumlah'] ?? 1);
        $stok = (int) $buku->stok_tersedia;

        if ($stok < 1) {
            return back()->with(
                'error',
                'Stok buku tidak tersedia.'
            );
        }

        $keranjang = $this->keranjang($request);

        if (
            !isset($keranjang[$id]) &&
            count($keranjang) >= self::MAX_JUDUL
        ) {
            return back()->with(
                'error',
                'Keranjang maksimal berisi 50 judul buku.'
            );
        }

        $jumlahBaru =
            (int) ($keranjang[$id] ?? 0) + $jumlah;

        if ($jumlahBaru > $stok) {
            return back()->with(
                'error',
                'Jumlah buku melebihi stok tersedia.'
            );
        }

        $keranjang[$id] = $jumlahBaru;

        $this->simpan($request, $keranjang);

        return $this->response(
            $request,
            'Buku berhasil ditambahkan ke keranjang.',
            [
                'jumlah' => $jumlahBaru,
                'total_judul' => count($keranjang),
            ]
        );
    }

    public function ubah(
        Request $request,
        int $bukuId
    ) {
        $data = $request->validate([
            'jumlah' => [
                'required',
                'integer',
                'min:1',
                'max:1000',
            ],
        ]);

        $keranjang = $this->keranjang($request);

        if (!array_key_exists($bukuId, $keranjang)) {
            return $this->gagal(
                $request,
                'Buku tidak ada di keranjang.',
                404
            );
        }

        $buku = Buku::findOrFail($bukuId);
        $jumlah = (int) $data['jumlah'];

        if ($jumlah > (int) $buku->stok_tersedia) {
            return $this->gagal(
                $request,
                'Jumlah buku melebihi stok tersedia.',
                422
            );
        }

        $keranjang[$bukuId] = $jumlah;

        $this->simpan($request, $keranjang);

        return $this->response(
            $request,
            'Jumlah buku berhasil diperbarui.',
            [
                'jumlah' => $jumlah,
                'total_buku' => array_sum($keranjang),
            ]
        );
    }

    public function hapus(
        Request $request,
        int $bukuId
    ) {
        $keranjang = $this->keranjang($request);

        unset($keranjang[$bukuId]);

        $this->simpan($request, $keranjang);

        return $this->response(
            $request,
            'Buku berhasil dihapus dari keranjang.',
            [
                'total_judul' => count($keranjang),
                'total_buku' => array_sum($keranjang),
            ]
        );
    }

    public function kosongkan(Request $request)
    {
        $request->session()->forget(
            $this->sessionKey()
        );

        return $this->response(
            $request,
            'Keranjang berhasil dikosongkan.',
            [
                'total_judul' => 0,
                'total_buku' => 0,
            ]
        );
    }

    private function gagal(
        Request $request,
        string $message,
        int $status
    ) {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], $status);
        }

        return back()->with('error', $message);
    }
}
