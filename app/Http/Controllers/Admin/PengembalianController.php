<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Services\NotifikasiMemberService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengembalianController extends Controller
{
    // Menampilkan form tambah pengembalian
    public function create()
    {
        $transaksiAktif = Peminjaman::with([
            'user',
            'detailPeminjaman.buku.kategori',
            'detailPeminjaman.detailPengembalian',
        ])
            ->whereIn('status', [
                'dipinjam',
                'terlambat',
            ])
            ->orderBy('tanggal_jatuh_tempo')
            ->get()
            ->filter(function ($peminjaman) {
                // Hanya tampilkan peminjaman
                // yang masih memiliki sisa buku.
                foreach ($peminjaman->detailPeminjaman as $detail) {
                    $sudahKembali = $detail
                        ->detailPengembalian
                        ->sum('jumlah');

                    if (
                        (int) $detail->jumlah >
                        (int) $sudahKembali
                    ) {
                        return true;
                    }
                }

                return false;
            })
            ->values();

        return view(
            'admin.transaksi.pengembalian.create',
            compact('transaksiAktif')
        );
    }

    // Menyimpan pengembalian buku
    public function store(Request $request)
    {
        $request->validate([
            'peminjaman_id' => [
                'nullable',
                'integer',
                'exists:peminjaman,peminjaman_id',
                'required_without:transaksi_id',
            ],
            'transaksi_id' => [
                'nullable',
                'integer',
                'exists:peminjaman,peminjaman_id',
                'required_without:peminjaman_id',
            ],
            'tanggal_kembali' => [
                'required',
                'date',
            ],
            'jumlah' => [
                'nullable',
                'array',
            ],
            'jumlah.*' => [
                'nullable',
                'integer',
                'min:0',
            ],
        ]);

        // Mendukung parameter form lama sementara.
        // Nantinya View menggunakan peminjaman_id.
        $peminjamanId = $request->input(
            'peminjaman_id',
            $request->input('transaksi_id')
        );

        try {
            DB::transaction(function () use (
                $request,
                $peminjamanId
            ) {
                // Kunci peminjaman agar tidak
                // diproses bersamaan dua kali.
                $peminjaman = Peminjaman::where(
                    'peminjaman_id',
                    $peminjamanId
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($peminjaman->status === 'dikembalikan') {
                    throw new Exception(
                        'Seluruh buku dalam peminjaman ini sudah dikembalikan.'
                    );
                }

                if (!in_array(
                    $peminjaman->status,
                    ['dipinjam', 'terlambat'],
                    true
                )) {
                    throw new Exception(
                        'Peminjaman ini tidak dapat diproses.'
                    );
                }

                $tanggalKembali = Carbon::parse(
                    $request->tanggal_kembali
                )->startOfDay();

                $tanggalPinjam = $peminjaman
                    ->tanggal_pinjam
                    ->copy()
                    ->startOfDay();

                $tanggalJatuhTempo = $peminjaman
                    ->tanggal_jatuh_tempo
                    ->copy()
                    ->startOfDay();

                if ($tanggalKembali->lt($tanggalPinjam)) {
                    throw new Exception(
                        'Tanggal kembali tidak boleh sebelum tanggal pinjam.'
                    );
                }

                if ($tanggalKembali->gt(now()->startOfDay())) {
                    throw new Exception(
                        'Tanggal kembali tidak boleh melebihi hari ini.'
                    );
                }

                // Ambil seluruh detail buku yang dipinjam.
                $detailPeminjaman = $peminjaman
                    ->detailPeminjaman()
                    ->orderBy('detail_peminjaman_id')
                    ->get();

                if ($detailPeminjaman->isEmpty()) {
                    throw new Exception(
                        'Detail peminjaman tidak ditemukan.'
                    );
                }

                // Ambil jumlah yang sudah dikembalikan
                // sebelumnya untuk setiap detail buku.
                $sudahDikembalikan = DB::table(
                    'detail_pengembalian'
                )
                    ->whereIn(
                        'detail_peminjaman_id',
                        $detailPeminjaman
                            ->pluck('detail_peminjaman_id')
                            ->all()
                    )
                    ->select(
                        'detail_peminjaman_id'
                    )
                    ->selectRaw(
                        'SUM(jumlah) AS total_kembali'
                    )
                    ->groupBy('detail_peminjaman_id')
                    ->pluck(
                        'total_kembali',
                        'detail_peminjaman_id'
                    );

                // Input jumlah[detail_peminjaman_id].
                $jumlahInput = $request->input('jumlah', []);

                // Jika jumlah tidak dikirim, sistem
                // mengembalikan semua sisa buku.
                $kembalikanSemua = !$request->has('jumlah');

                $daftarPengembalian = [];
                $jumlahSisaSetelah = 0;

                $detailIdValid = $detailPeminjaman
                    ->pluck('detail_peminjaman_id')
                    ->map(fn ($id) => (string) $id)
                    ->all();

                // Tolak input detail yang bukan
                // bagian dari peminjaman ini.
                if (!$kembalikanSemua) {
                    foreach (array_keys($jumlahInput) as $id) {
                        if (!in_array(
                            (string) $id,
                            $detailIdValid,
                            true
                        )) {
                            throw new Exception(
                                'Terdapat detail buku yang tidak sesuai dengan peminjaman.'
                            );
                        }
                    }
                }

                foreach ($detailPeminjaman as $detail) {
                    $detailId = $detail->detail_peminjaman_id;

                    $jumlahPinjam = (int) $detail->jumlah;

                    $jumlahSudahKembali = (int) (
                        $sudahDikembalikan[$detailId] ?? 0
                    );

                    $sisa = $jumlahPinjam -
                        $jumlahSudahKembali;

                    if ($sisa < 0) {
                        throw new Exception(
                            'Jumlah pengembalian sebelumnya melebihi jumlah peminjaman.'
                        );
                    }

                    if ($kembalikanSemua) {
                        $jumlahKembali = $sisa;
                    } else {
                        $jumlahKembali = (int) (
                            $jumlahInput[$detailId] ?? 0
                        );
                    }

                    if ($jumlahKembali < 0) {
                        throw new Exception(
                            'Jumlah pengembalian tidak valid.'
                        );
                    }

                    if ($jumlahKembali > $sisa) {
                        throw new Exception(
                            'Jumlah buku yang dikembalikan melebihi sisa peminjaman.'
                        );
                    }

                    if ($jumlahKembali > 0) {
                        $daftarPengembalian[] = [
                            'detail_peminjaman_id' => $detailId,
                            'buku_id' => $detail->buku_id,
                            'jumlah' => $jumlahKembali,
                        ];
                    }

                    $jumlahSisaSetelah +=
                        $sisa - $jumlahKembali;
                }

                if (empty($daftarPengembalian)) {
                    throw new Exception(
                        'Pilih minimal satu buku untuk dikembalikan.'
                    );
                }

                // Kunci data buku yang stoknya
                // akan dikembalikan.
                $bukuTerkunci = Buku::whereIn(
                    'id',
                    array_column(
                        $daftarPengembalian,
                        'buku_id'
                    )
                )
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                // Periksa seluruh stok sebelum
                // melakukan perubahan apa pun.
                foreach ($daftarPengembalian as $item) {
                    $buku = $bukuTerkunci->get(
                        $item['buku_id']
                    );

                    if (!$buku) {
                        throw new Exception(
                            'Buku tidak ditemukan.'
                        );
                    }

                    if (
                        $buku->stok_tersedia +
                        $item['jumlah'] >
                        $buku->total_stok
                    ) {
                        throw new Exception(
                            'Pengembalian stok melebihi total stok buku: ' .
                            $buku->judul
                        );
                    }
                }

                // Membuat data pengembalian utama.
                $pengembalian = Pengembalian::create([
                    'peminjaman_id' =>
                        $peminjaman->peminjaman_id,
                    'tanggal_pengembalian' =>
                        $tanggalKembali,
                ]);

                // Mencatat detail dan menambah stok
                // sesuai buku yang benar-benar kembali.
                foreach ($daftarPengembalian as $item) {
                    $pengembalian
                        ->detailPengembalian()
                        ->create([
                            'detail_peminjaman_id' =>
                                $item['detail_peminjaman_id'],
                            'jumlah' => $item['jumlah'],
                        ]);

                    $bukuTerkunci
                        ->get($item['buku_id'])
                        ->increment(
                            'stok_tersedia',
                            $item['jumlah']
                        );
                }

                // Jika seluruh buku sudah kembali,
                // peminjaman selesai.
                if ($jumlahSisaSetelah === 0) {
                    $statusBaru = 'dikembalikan';
                } else {
                    // Jika masih ada buku dan telah
                    // lewat jatuh tempo, status terlambat.
                    $statusBaru = now()->startOfDay()
                        ->gt($tanggalJatuhTempo)
                            ? 'terlambat'
                            : 'dipinjam';
                }

                $peminjaman->update([
                    'status' => $statusBaru,
                ]);

                /*
                |--------------------------------------------------------------------------
                | NOTIFIKASI OTOMATIS MEMBER
                |--------------------------------------------------------------------------
                |
                | Dibuat setelah pengembalian berhasil dicatat
                | dan stok serta status peminjaman diperbarui.
                |
                | Karena masih di dalam DB::transaction,
                | jika terjadi kegagalan, seluruh proses
                | termasuk notifikasi akan dibatalkan.
                |
                */

                $judulBukuDikembalikan = [];

                foreach ($daftarPengembalian as $item) {
                    $buku = $bukuTerkunci->get(
                        $item['buku_id']
                    );

                    $judulBuku = $buku->judul;

                    if ((int) $item['jumlah'] > 1) {
                        $judulBuku .= ' (' .
                            $item['jumlah'] .
                            ' eksemplar)';
                    }

                    $judulBukuDikembalikan[] = $judulBuku;
                }

                $daftarJudul = implode(
                    ', ',
                    $judulBukuDikembalikan
                );

                $tanggalKembaliFormat = $tanggalKembali
                    ->copy()
                    ->locale('id')
                    ->translatedFormat('d F Y');

                if ($statusBaru === 'dikembalikan') {
                    /*
                    |----------------------------------------------------------
                    | SELURUH BUKU SELESAI DIKEMBALIKAN
                    |----------------------------------------------------------
                    */

                    $judulNotifikasi =
                        'Buku Berhasil Dikembalikan';

                    $pesanNotifikasi =
                        'Pengembalian buku kamu telah dikonfirmasi ' .
                        'oleh admin perpustakaan.' .
                        "\n\n" .
                        'Buku yang dikembalikan: ' .
                        $daftarJudul .
                        "\n\n" .
                        'Tanggal pengembalian: ' .
                        $tanggalKembaliFormat .
                        '.' .
                        "\n\n" .
                        'Seluruh buku pada transaksi peminjaman ini ' .
                        'sudah dikembalikan. ' .
                        'Status peminjaman sekarang adalah Dikembalikan.' .
                        "\n\n" .
                        'Terima kasih sudah mengembalikan buku ' .
                        'ke perpustakaan.';

                    $kategoriNotifikasi = 'informasi';
                } else {
                    /*
                    |----------------------------------------------------------
                    | PENGEMBALIAN SEBAGIAN
                    |----------------------------------------------------------
                    */

                    $judulNotifikasi =
                        'Pengembalian Sebagian Berhasil';

                    $pesanNotifikasi =
                        'Pengembalian sebagian buku kamu telah ' .
                        'dikonfirmasi oleh admin perpustakaan.' .
                        "\n\n" .
                        'Buku yang dikembalikan: ' .
                        $daftarJudul .
                        "\n\n" .
                        'Tanggal pengembalian: ' .
                        $tanggalKembaliFormat .
                        '.' .
                        "\n\n" .
                        'Masih terdapat ' .
                        $jumlahSisaSetelah .
                        ' eksemplar buku yang belum dikembalikan.' .
                        "\n\n" .
                        'Silakan periksa menu Riwayat Peminjaman ' .
                        'dan kembalikan sisa buku sesuai ketentuan.';

                    $kategoriNotifikasi = 'pengingat';
                }

                NotifikasiMemberService::kirim(
                    (int) $peminjaman->user_id,
                    $judulNotifikasi,
                    $pesanNotifikasi,
                    $kategoriNotifikasi
                );

            }, 3);

            return redirect()
                ->route('admin.transaksi.peminjaman.index')
                ->with(
                    'success',
                    'Pengembalian buku berhasil diproses.'
                );

        } catch (ValidationException $e) {
            throw $e;

        } catch (Exception $e) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }
}
