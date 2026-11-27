<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Pengajuan;
use App\Models\Peminjaman;
use App\Services\NotifikasiMemberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;

class PengajuanController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR PENGAJUAN
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $query = Pengajuan::with([
            'user',
            'buku.kategori',
            'detailPengajuan.buku.kategori',
        ]);

        if ($request->filled('status')) {
            $query->where(
                'status',
                $request->status
            );
        }

        if ($request->filled('tanggal_awal')) {
            $query->whereDate(
                'tanggal_pengajuan',
                '>=',
                $request->tanggal_awal
            );
        }

        if ($request->filled('tanggal_akhir')) {
            $query->whereDate(
                'tanggal_pengajuan',
                '<=',
                $request->tanggal_akhir
            );
        }

        $pengajuan = $query
            ->orderByDesc('tanggal_pengajuan')
            ->get();

        $statusFilter = $request->status;

        return view(
            'admin.pengajuan.index',
            compact(
                'pengajuan',
                'statusFilter'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | KEMBALIKAN STOK
    |--------------------------------------------------------------------------
    |
    | Digunakan saat pengajuan ditolak atau
    | batas waktu pengambilan telah berakhir.
    |
    */

    private function kembalikanStok(Pengajuan $pengajuan)
    {
        $detail = $pengajuan->detailPengajuan()
            ->orderBy('buku_id')
            ->get();

        if ($detail->isEmpty()) {
            throw new Exception(
                'Detail pengajuan tidak ditemukan.'
            );
        }

        $bukuTerkunci = Buku::whereIn(
            'id',
            $detail->pluck('buku_id')->all()
        )
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        // Validasi semuanya sebelum stok dikembalikan.
        foreach ($detail as $item) {
            $buku = $bukuTerkunci->get(
                $item->buku_id
            );

            if (!$buku) {
                throw new Exception(
                    'Buku pada detail pengajuan tidak ditemukan.'
                );
            }

            if ((int) $item->jumlah < 1) {
                throw new Exception(
                    'Jumlah buku pada detail pengajuan tidak valid.'
                );
            }

            if (
                $buku->stok_tersedia + $item->jumlah >
                $buku->total_stok
            ) {
                throw new Exception(
                    'Pengembalian stok melebihi total stok buku: ' .
                    $buku->judul
                );
            }
        }

        foreach ($detail as $item) {
            $bukuTerkunci
                ->get($item->buku_id)
                ->increment(
                    'stok_tersedia',
                    $item->jumlah
                );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR JUDUL BUKU UNTUK NOTIFIKASI
    |--------------------------------------------------------------------------
    |
    | Mendukung pengajuan paket berisi banyak buku.
    |
    */

    private function daftarJudulBuku(
        Pengajuan $pengajuan
    ): string {
        $detail = $pengajuan
            ->detailPengajuan()
            ->with('buku')
            ->orderBy('buku_id')
            ->get();

        $daftar = $detail
            ->map(function ($item) {
                $judul = $item->buku?->judul
                    ?? 'Buku tidak ditemukan';

                $jumlah = (int) $item->jumlah;

                return $jumlah > 1
                    ? $judul . ' (' . $jumlah . ' eksemplar)'
                    : $judul;
            })
            ->all();

        return implode(', ', $daftar);
    }

    /*
    |--------------------------------------------------------------------------
    | ADMIN MENYETUJUI PENGAJUAN
    |--------------------------------------------------------------------------
    |
    | Status: menunggu -> siap
    | Notifikasi: Buku Siap Diambil
    |
    */

    public function siap(Pengajuan $pengajuan)
    {
        try {
            DB::transaction(function () use ($pengajuan) {
                $pengajuan = Pengajuan::where(
                    'pengajuan_id',
                    $pengajuan->pengajuan_id
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($pengajuan->status !== 'menunggu') {
                    throw new Exception(
                        'Pengajuan ini sudah diproses sebelumnya.'
                    );
                }

                if (
                    !$pengajuan
                        ->detailPengajuan()
                        ->exists()
                ) {
                    throw new Exception(
                        'Detail buku pengajuan tidak ditemukan.'
                    );
                }

                $tanggalDisiapkan = now();

                $batasPengambilan = $tanggalDisiapkan
                    ->copy()
                    ->addDays(5);

                $pengajuan->update([
                    'status' => 'siap',
                    'tanggal_disiapkan' => $tanggalDisiapkan,
                    'batas_pengambilan' => $batasPengambilan,
                    'tanggal_diambil' => null,
                    'alasan_ditolak' => null,
                ]);

                /*
                |----------------------------------------------
                | NOTIFIKASI BUKU SIAP DIAMBIL
                |----------------------------------------------
                */

                $judulBuku = $this->daftarJudulBuku(
                    $pengajuan
                );

                $pesan =
                    'Pengajuan peminjaman buku kamu telah disetujui. ' .
                    'Buku berikut sudah siap diambil: ' .
                    $judulBuku . '. ' .
                    'Silakan mengambil buku di perpustakaan ' .
                    'paling lambat ' .
                    $batasPengambilan
                        ->locale('id')
                        ->translatedFormat('d F Y, H:i') .
                    ' WIB. ' .
                    'Apabila melewati batas waktu tersebut, ' .
                    'pengajuan akan ditolak dan stok dikembalikan.';

                NotifikasiMemberService::kirim(
                    (int) $pengajuan->user_id,
                    'Buku Siap Diambil',
                    $pesan,
                    'pengingat'
                );

                // Stok sudah dikurangi saat Member mengajukan.
            }, 3);

            return back()->with(
                'success', 'Pengajuan berhasil dikonfirmasi. Buku siap diambil dalam 5 hari.'
            );

        } catch (Exception $e) {
            return back()->with(
                'error',
                $e->getMessage()
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ADMIN MENOLAK PENGAJUAN
    |--------------------------------------------------------------------------
    |
    | Status: menunggu/siap -> ditolak
    | Notifikasi: Pengajuan Ditolak
    |
    */

    public function tolak(
        Request $request,
        Pengajuan $pengajuan
    ) {
        $request->validate([
            'alasan_ditolak' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        try {
            DB::transaction(function () use (
                $request,
                $pengajuan
            ) {
                $pengajuan = Pengajuan::where(
                    'pengajuan_id',
                    $pengajuan->pengajuan_id
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    !in_array(
                        $pengajuan->status,
                        ['menunggu', 'siap'],
                        true
                    )
                ) {
                    throw new Exception(
                        'Pengajuan ini tidak dapat ditolak.'
                    );
                }

                $this->kembalikanStok(
                    $pengajuan
                );

                $alasan = $request->input(
                    'alasan_ditolak'
                ) ?: 'Pengajuan ditolak oleh admin.';

                $pengajuan->update([
                    'status' => 'ditolak',
                    'alasan_ditolak' => $alasan,
                ]);

                /*
                |----------------------------------------------
                | NOTIFIKASI PENGAJUAN DITOLAK
                |----------------------------------------------
                */

                $judulBuku = $this->daftarJudulBuku(
                    $pengajuan
                );

                $pesan =
                    'Maaf, pengajuan peminjaman buku kamu ' .
                    'untuk: ' .
                    $judulBuku .
                    ' telah ditolak oleh admin perpustakaan.' .
                    "\n\n" .
                    'Alasan penolakan: ' .
                    $alasan .
                    "\n\n" .
                    'Stok buku yang sebelumnya dipesan ' .
                    'telah dikembalikan ke sistem.';

                NotifikasiMemberService::kirim(
                    (int) $pengajuan->user_id,
                    'Pengajuan Peminjaman Ditolak',
                    $pesan,
                    'peringatan'
                );
            }, 3);

            return back()->with(
                'success',
                'Pengajuan berhasil ditolak dan stok buku dikembalikan.'
            );

        } catch (Exception $e) {
            return back()->with(
                'error',
                $e->getMessage()
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ADMIN MENGONFIRMASI BUKU DIAMBIL
    |--------------------------------------------------------------------------
    |
    | Jika masih dalam batas waktu:
    |   - Membuat peminjaman
    |   - Pengajuan menjadi disetujui
    |   - Notifikasi Buku Telah Dipinjam
    |
    | Jika batas waktu sudah lewat:
    |   - Pengajuan ditolak
    |   - Stok dikembalikan
    |   - Notifikasi Batas Pengambilan Berakhir
    |
    */

    public function diambil(Pengajuan $pengajuan)
    {
        try {
            $hasil = DB::transaction(function () use (
                $pengajuan
            ) {
                $pengajuan = Pengajuan::where(
                    'pengajuan_id',
                    $pengajuan->pengajuan_id
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($pengajuan->status !== 'siap') {
                    throw new Exception(
                        'Pengajuan ini belum berstatus siap diambil.'
                    );
                }

                /*
                |----------------------------------------------
                | BATAS PENGAMBILAN TELAH BERAKHIR
                |----------------------------------------------
                */

                if (
                    $pengajuan->batas_pengambilan &&
                    now()->greaterThan(
                        $pengajuan->batas_pengambilan
                    )
                ) {
                    $this->kembalikanStok(
                        $pengajuan
                    );

                    $pengajuan->update([
                        'status' => 'ditolak',
                        'alasan_ditolak' =>
                            'Batas waktu pengambilan buku telah berakhir.',
                    ]);

                    $judulBuku = $this->daftarJudulBuku(
                        $pengajuan
                    );

                    $pesan =
                        'Batas waktu pengambilan buku untuk ' .
                        'pengajuan kamu telah berakhir.' .
                        "\n\n" .
                        'Buku: ' .
                        $judulBuku .
                        "\n\n" .
                        'Pengajuan otomatis ditolak karena buku ' .
                        'tidak diambil sampai batas waktu yang ditentukan. ' .
                        'Stok buku telah dikembalikan ke sistem.';

                    NotifikasiMemberService::kirim(
                        (int) $pengajuan->user_id,
                        'Batas Waktu Pengambilan Telah Berakhir',
                        $pesan,
                        'peringatan'
                    );

                    return 'kedaluwarsa';
                }

                /*
                |----------------------------------------------
                | VALIDASI DETAIL PENGAJUAN
                |----------------------------------------------
                */

                $detail = $pengajuan
                    ->detailPengajuan()
                    ->orderBy('buku_id')
                    ->get();

                if ($detail->isEmpty()) {
                    throw new Exception(
                        'Detail pengajuan tidak ditemukan.'
                    );
                }

                foreach ($detail as $item) {
                    if ((int) $item->jumlah < 1) {
                        throw new Exception(
                            'Jumlah detail pengajuan tidak valid.'
                        );
                    }
                }

                /*
                |----------------------------------------------
                | MENCEGAH PEMINJAMAN GANDA
                |----------------------------------------------
                */

                if (
                    Peminjaman::where(
                        'pengajuan_id',
                        $pengajuan->pengajuan_id
                    )->exists()
                ) {
                    throw new Exception(
                        'Peminjaman untuk pengajuan ini sudah dibuat.'
                    );
                }

                /*
                |----------------------------------------------
                | BUAT PEMINJAMAN
                |----------------------------------------------
                */

                $tanggalDiambil = now();

                $tanggalJatuhTempo = $tanggalDiambil
                    ->copy()
                    ->addDays(7);

                // Satu pengajuan menghasilkan satu peminjaman.
                $peminjaman = Peminjaman::create([
                    'user_id' => $pengajuan->user_id,
                    'pengajuan_id' => $pengajuan->pengajuan_id,
                    'tanggal_pinjam' => $tanggalDiambil,
                    'tanggal_jatuh_tempo' => $tanggalJatuhTempo,
                    'status' => 'dipinjam',
                ]);

                // Semua buku disalin ke detail peminjaman.
                foreach ($detail as $item) {
                    $peminjaman
                        ->detailPeminjaman()
                        ->create([
                            'buku_id' => $item->buku_id,
                            'jumlah' => (int) $item->jumlah,
                        ]);
                }

                $pengajuan->update([
                    'status' => 'disetujui',
                    'tanggal_diambil' => $tanggalDiambil,
                ]);

                /*
                |----------------------------------------------
                | NOTIFIKASI BUKU TELAH DIPINJAM
                |----------------------------------------------
                */

                $judulBuku = $this->daftarJudulBuku(
                    $pengajuan
                );

                $pesan =
                    'Pengambilan buku kamu telah dikonfirmasi ' .
                    'oleh admin perpustakaan.' .
                    "\n\n" .
                    'Buku yang dipinjam: ' .
                    $judulBuku .
                    "\n\n" .
                    'Tanggal peminjaman: ' .
                    $tanggalDiambil
                        ->locale('id')
                        ->translatedFormat('d F Y') .
                    '.' .
                    "\n" .
                    'Batas pengembalian: ' .
                    $tanggalJatuhTempo
                        ->locale('id')
                        ->translatedFormat('d F Y') .
                    '.' .
                    "\n\n" .
                    'Silakan kembalikan buku tepat waktu. ' .
                    'Informasi peminjaman dapat dilihat ' .
                    'melalui menu Riwayat Peminjaman.';

                NotifikasiMemberService::kirim(
                    (int) $pengajuan->user_id,
                    'Buku Telah Dipinjam',
                    $pesan,
                    'informasi'
                );

                // Tidak mengurangi stok untuk kedua kalinya.
                return 'berhasil';

            }, 3);

            if ($hasil === 'kedaluwarsa') {
                return back()->with(
                    'error',
                    'Batas pengambilan telah berakhir. ' .
                    'Pengajuan otomatis ditolak dan stok dikembalikan.'
                );
            }

            return back()->with(
                'success',
                'Buku berhasil diambil dan peminjaman dibuat.'
            );

        } catch (Exception $e) {
            return back()->with(
                'error',
                $e->getMessage()
            );
        }
    }
}
