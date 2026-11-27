<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanController extends Controller
{
    // Menampilkan daftar peminjaman
    public function index(Request $request)
    {
        $query = Peminjaman::with([
            'user',
            'pengajuan',
            'detailPeminjaman.buku.kategori',
            'pengembalian.detailPengembalian',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('tanggal_awal')) {
            $query->whereDate('tanggal_pinjam', '>=', $request->tanggal_awal);
        }

        if ($request->filled('tanggal_akhir')) {
            $query->whereDate('tanggal_pinjam', '<=', $request->tanggal_akhir);
        }

        $peminjaman = $query->orderByDesc('tanggal_pinjam')->get();

        return view('admin.transaksi.peminjaman.index', compact('peminjaman'));
    }

    // Menampilkan form tambah peminjaman manual
    public function create()
    {
        $member = User::whereIn('role', ['guru', 'siswa'])
            ->where('status', 'aktif')
            ->orderBy('name')
            ->get();

        $buku = Buku::with('kategori')
            ->where('stok_tersedia', '>', 0)
            ->orderBy('judul')
            ->get();

        return view('admin.transaksi.peminjaman.create', compact('member', 'buku'));
    }

    // Menyimpan peminjaman manual
    public function store(Request $request)
    {
        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'tanggal_pinjam' => ['required', 'date'],
        ]);

        // Mengambil daftar buku dari form
        $daftarBuku = $this->ambilDaftarBuku($request);

        try {
            DB::transaction(function () use ($request, $daftarBuku) {
                // Kunci data Member
                $member = User::where('id', $request->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!in_array($member->role, ['guru', 'siswa']) || $member->status !== 'aktif') {
                    throw new Exception('Member tidak aktif atau tidak dapat melakukan peminjaman.');
                }

                // Kunci semua buku sesuai urutan ID
                $bukuTerkunci = Buku::whereIn('id', array_keys($daftarBuku))
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                // Periksa ketersediaan stok
                foreach ($daftarBuku as $bukuId => $jumlah) {
                    $item = $bukuTerkunci->get($bukuId);

                    if (!$item) {
                        throw new Exception('Data buku tidak ditemukan.');
                    }

                    if ($item->stok_tersedia < $jumlah) {
                        throw new Exception('Stok buku "' . $item->judul . '" tidak mencukupi.');
                    }
                }

                // Tanggal peminjaman manual
                $tanggalPinjam = Carbon::parse($request->tanggal_pinjam)->startOfDay();
                $jatuhTempo = $tanggalPinjam->copy()->addDays(7);

                // Buat satu data peminjaman
                $peminjaman = Peminjaman::create([
                    'user_id' => $member->id,
                    'pengajuan_id' => null,
                    'tanggal_pinjam' => $tanggalPinjam,
                    'tanggal_jatuh_tempo' => $jatuhTempo,
                    'status' => $jatuhTempo->lt(now()) ? 'terlambat' : 'dipinjam',
                ]);

                // Buat detail setiap buku
                foreach ($daftarBuku as $bukuId => $jumlah) {
                    $peminjaman->detailPeminjaman()->create([
                        'buku_id' => $bukuId,
                        'jumlah' => $jumlah,
                    ]);

                    // Peminjaman manual mengurangi stok
                    $bukuTerkunci->get($bukuId)->decrement('stok_tersedia', $jumlah);
                }
            }, 3);

            return redirect()
                ->route('admin.transaksi.peminjaman.index')
                ->with('success', 'Peminjaman berhasil ditambahkan.');

        } catch (Exception $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    // Mengubah input form menjadi daftar buku dan jumlah
    private function ambilDaftarBuku(Request $request): array
    {
        $request->validate([
            'buku_ids' => ['required', 'array', 'min:1'],
            'buku_ids.*' => ['required', 'integer', 'distinct', 'exists:buku,id'],
            'jumlah' => ['required', 'array'],
        ]);

        $daftarBuku = [];

        foreach ($request->input('buku_ids', []) as $id) {
            $id = (int) $id;
            $jumlah = $request->input('jumlah.' . $id);

            if (filter_var($jumlah, FILTER_VALIDATE_INT) === false || (int) $jumlah < 1) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah setiap buku harus berupa bilangan bulat minimal 1.',
                ]);
            }

            $daftarBuku[$id] = (int) $jumlah;
        }

        return $daftarBuku;
    }
}