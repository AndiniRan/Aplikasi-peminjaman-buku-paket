<?php

namespace App\Http\Controllers\Admin;

use App\Exports\BukuExport;
use App\Exports\MemberExport;
use App\Exports\PeminjamanExport;
use App\Exports\PengembalianExport;
use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    /* LAPORAN PEMINJAMAN */
    public function peminjaman(Request $request)
    {
        $peminjaman = $this->queryPeminjaman($request);

        return view(
            'admin.laporan.peminjaman',
            compact('peminjaman')
        );
    }

    /* LAPORAN PENGEMBALIAN */
    public function pengembalian(Request $request)
    {
        $pengembalian = $this->queryPengembalian($request);

        return view(
            'admin.laporan.pengembalian',
            compact('pengembalian')
        );
    }

    /* LAPORAN BUKU */
    public function buku(Request $request)
    {
        $buku = $this->queryBuku($request)
            ->orderBy('judul')
            ->get();

        $kategori = Kategori::orderBy('nama_kategori')
            ->get();

        return view(
            'admin.laporan.buku',
            compact('buku', 'kategori')
        );
    }

    /* LAPORAN MEMBER */
    public function member(Request $request)
    {
        $member = $this->queryMember($request)
            ->orderBy('name')
            ->get();

        $kelas = User::query()
            ->whereIn('role', ['guru', 'siswa'])
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->distinct()
            ->orderBy('kelas')
            ->pluck('kelas');

        return view(
            'admin.laporan.member',
            compact('member', 'kelas')
        );
    }

    /* EXPORT PEMINJAMAN */
    public function exportPeminjamanExcel(Request $request)
    {
        $data = $this->queryPeminjaman($request);

        return Excel::download(
            new PeminjamanExport($data),
            'laporan-peminjaman-aktif-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    /* EXPORT PENGEMBALIAN */
    public function exportPengembalianExcel(Request $request)
    {
        $data = $this->queryPengembalian($request);

        return Excel::download(
            new PengembalianExport($data),
            'laporan-pengembalian-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    /* EXPORT BUKU */
    public function exportBukuExcel(Request $request)
    {
        $data = $this->queryBuku($request)
            ->orderBy('judul')
            ->get();

        return Excel::download(
            new BukuExport($data),
            'laporan-buku-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    /* EXPORT MEMBER */
    public function exportMemberExcel(Request $request)
    {
        $data = $this->queryMember($request)
            ->orderBy('name')
            ->get();

        return Excel::download(
            new MemberExport($data),
            'laporan-member-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    /* PDF PEMINJAMAN */
    public function exportPeminjamanPdf(Request $request)
    {
        $peminjaman = $this->queryPeminjaman($request);

        $pdf = Pdf::loadView(
            'admin.laporan.pdf.peminjaman',
            compact('peminjaman')
        )->setPaper('a4', 'landscape');

        return $pdf->download(
            'laporan-peminjaman-aktif-' . now()->format('Y-m-d') . '.pdf'
        );
    }

    /* PDF PENGEMBALIAN */
    public function exportPengembalianPdf(Request $request)
    {
        $pengembalian = $this->queryPengembalian($request);

        $pdf = Pdf::loadView(
            'admin.laporan.pdf.pengembalian',
            compact('pengembalian')
        )->setPaper('a4', 'landscape');

        return $pdf->download(
            'laporan-pengembalian-' . now()->format('Y-m-d') . '.pdf'
        );
    }

    /* PDF BUKU */
    public function exportBukuPdf(Request $request)
    {
        $buku = $this->queryBuku($request)
            ->orderBy('judul')
            ->get();

        $kategoriDipilih = null;

        if ($request->filled('kategori_id')) {
            $kategoriDipilih = Kategori::find(
                $request->kategori_id
            );
        }

        $pdf = Pdf::loadView(
            'admin.laporan.pdf.buku',
            compact('buku', 'kategoriDipilih')
        )->setPaper('a4', 'landscape');

        return $pdf->download(
            'laporan-buku-' . now()->format('Y-m-d') . '.pdf'
        );
    }

    /* PDF MEMBER */
    public function exportMemberPdf(Request $request)
    {
        $member = $this->queryMember($request)
            ->orderBy('name')
            ->get();

        $pdf = Pdf::loadView(
            'admin.laporan.pdf.member',
            compact('member')
        )->setPaper('a4', 'landscape');

        return $pdf->download(
            'laporan-member-' . now()->format('Y-m-d') . '.pdf'
        );
    }

    /* DATA PEMINJAMAN AKTIF */
    private function queryPeminjaman(Request $request)
    {
        $query = Peminjaman::with([
            'user',
            'pengajuan',
            'detailPeminjaman.buku',
            'detailPeminjaman.detailPengembalian',
        ]);

        if ($request->filled('tanggal_awal')) {
            $query->whereDate(
                'tanggal_pinjam',
                '>=',
                $request->tanggal_awal
            );
        }

        if ($request->filled('tanggal_akhir')) {
            $query->whereDate(
                'tanggal_pinjam',
                '<=',
                $request->tanggal_akhir
            );
        }

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery
                        ->where('name', 'like', '%' . $search . '%')
                        ->orWhere('nis', 'like', '%' . $search . '%');
                });

                $q->orWhereHas(
                    'detailPeminjaman.buku',
                    function ($bukuQuery) use ($search) {
                        $bukuQuery
                            ->where('judul', 'like', '%' . $search . '%')
                            ->orWhere('pengarang', 'like', '%' . $search . '%');
                    }
                );
            });
        }

        $data = $query
            ->orderByDesc('tanggal_pinjam')
            ->orderByDesc('peminjaman_id')
            ->get();

        $hasil = [];

        foreach ($data as $pinjam) {
            $tanggalPinjam = $this->tanggal(
                $pinjam->tanggal_pinjam
            );

            $tanggalJatuhTempo = $this->tanggal(
                $pinjam->tanggal_jatuh_tempo
            );

            foreach ($pinjam->detailPeminjaman as $detail) {
                $jumlahDipinjam = max(
                    0,
                    (int) $detail->jumlah
                );

                $jumlahDikembalikan = (int) $detail
                    ->detailPengembalian
                    ->sum('jumlah');

                $sisaPinjaman = max(
                    0,
                    $jumlahDipinjam - $jumlahDikembalikan
                );

                if ($sisaPinjaman <= 0) {
                    continue;
                }

                $status = (
                    $tanggalJatuhTempo &&
                    Carbon::today()->greaterThan($tanggalJatuhTempo)
                ) ? 'terlambat' : 'dipinjam';

                $bukuId = $detail->buku_id;

                $key = $pinjam->peminjaman_id . '|' . $bukuId;

                if (!isset($hasil[$key])) {
                    $hasil[$key] = (object) [
                        'peminjaman_id' => $pinjam->peminjaman_id,
                        'detail_peminjaman_id' => $detail->detail_peminjaman_id,
                        'user' => $pinjam->user,
                        'buku' => $detail->buku,
                        'pengajuan' => $pinjam->pengajuan,
                        'jumlah' => 0,
                        'tanggal_pinjam' => $tanggalPinjam,
                        'tanggal_jatuh_tempo' => $tanggalJatuhTempo,
                        'status' => $status,
                    ];
                }

                $hasil[$key]->jumlah += $sisaPinjaman;
            }
        }

        $collection = collect(array_values($hasil));

        if ($request->filled('search')) {
            $collection = $this->filterHasil(
                $collection,
                $request->search
            );
        }

        return $collection->values();
    }

    /* DATA PENGEMBALIAN */
    private function queryPengembalian(Request $request)
    {
        $query = Pengembalian::with([
            'peminjaman.user',
            'peminjaman.pengajuan',
            'detailPengembalian.detailPeminjaman.buku',
        ]);

        if ($request->filled('tanggal_awal')) {
            $query->whereDate(
                'tanggal_pengembalian',
                '>=',
                $request->tanggal_awal
            );
        }

        if ($request->filled('tanggal_akhir')) {
            $query->whereDate(
                'tanggal_pengembalian',
                '<=',
                $request->tanggal_akhir
            );
        }

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->whereHas(
                    'peminjaman.user',
                    function ($userQuery) use ($search) {
                        $userQuery
                            ->where('name', 'like', '%' . $search . '%')
                            ->orWhere('nis', 'like', '%' . $search . '%');
                    }
                );

                $q->orWhereHas(
                    'detailPengembalian.detailPeminjaman.buku',
                    function ($bukuQuery) use ($search) {
                        $bukuQuery
                            ->where('judul', 'like', '%' . $search . '%')
                            ->orWhere('pengarang', 'like', '%' . $search . '%');
                    }
                );
            });
        }

        $data = $query
            ->orderByDesc('tanggal_pengembalian')
            ->orderByDesc('pengembalian_id')
            ->get();

        $hasil = [];

        foreach ($data as $kembali) {
            $pinjam = $kembali->peminjaman;

            if (!$pinjam) {
                continue;
            }

            $tanggalKembali = $this->tanggal(
                $kembali->tanggal_pengembalian
            );

            $tanggalJatuhTempo = $this->tanggal(
                $pinjam->tanggal_jatuh_tempo
            );

            $tanggalPinjam = $this->tanggal(
                $pinjam->tanggal_pinjam
            );

            $terlambat = $tanggalKembali &&
                $tanggalJatuhTempo &&
                $tanggalKembali->greaterThan(
                    $tanggalJatuhTempo
                );

            foreach ($kembali->detailPengembalian as $detailKembali) {
                $detailPinjam = $detailKembali->detailPeminjaman;

                if (!$detailPinjam) {
                    continue;
                }

                $jumlahKembali = max(
                    0,
                    (int) $detailKembali->jumlah
                );

                if ($jumlahKembali <= 0) {
                    continue;
                }

                $bukuId = $detailPinjam->buku_id;

                $tanggalKey = $tanggalKembali
                    ? $tanggalKembali->format('Y-m-d')
                    : 'tanpa-tanggal';

                $key = $pinjam->peminjaman_id
                    . '|' . $bukuId
                    . '|' . $tanggalKey;

                if (!isset($hasil[$key])) {
                    $hasil[$key] = (object) [
                        'pengembalian_id' => $kembali->pengembalian_id,
                        'peminjaman_id' => $pinjam->peminjaman_id,
                        'detail_peminjaman_id' => $detailPinjam->detail_peminjaman_id,
                        'user' => $pinjam->user,
                        'buku' => $detailPinjam->buku,
                        'pengajuan' => $pinjam->pengajuan,
                        'jumlah' => 0,
                        'tanggal_pinjam' => $tanggalPinjam,
                        'tanggal_jatuh_tempo' => $tanggalJatuhTempo,
                        'tanggal_kembali' => $tanggalKembali,
                        'status' => $terlambat
                            ? 'terlambat'
                            : 'dikembalikan',
                    ];
                }

                $hasil[$key]->jumlah += $jumlahKembali;
            }
        }

        $collection = collect(array_values($hasil));

        if ($request->filled('search')) {
            $collection = $this->filterHasil(
                $collection,
                $request->search
            );
        }

        return $collection->values();
    }

    /* FILTER HASIL */
    private function filterHasil($collection, $search)
    {
        $keyword = mb_strtolower(trim($search));

        return $collection->filter(function ($item) use ($keyword) {
            $teks = implode(' ', [
                $item->user?->nis ?? '',
                $item->user?->name ?? '',
                $item->buku?->judul ?? '',
                $item->buku?->pengarang ?? '',
            ]);

            return mb_stripos($teks, $keyword) !== false;
        });
    }

    /* DATA BUKU */
    private function queryBuku(Request $request)
    {
        $query = Buku::with('kategori');

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', '%' . $search . '%')
                    ->orWhere('penerbit', 'like', '%' . $search . '%')
                    ->orWhere('pengarang', 'like', '%' . $search . '%')
                    ->orWhere('tahun_terbit', 'like', '%' . $search . '%');
            });
        }

        return $query;
    }

    /* DATA MEMBER */
    private function queryMember(Request $request)
    {
        $query = User::query()
            ->whereIn('role', ['guru', 'siswa']);

        if ($request->filled('kelas')) {
            $query->where('kelas', $request->kelas);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('nis', 'like', '%' . $search . '%')
                    ->orWhere('kelas', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        return $query;
    }

    private function tanggal($value)
    {
        return $value
            ? Carbon::parse($value)->startOfDay()
            : null;
    }
}
