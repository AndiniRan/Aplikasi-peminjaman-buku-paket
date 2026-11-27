<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $query = Notifikasi::query()
            ->where('sumber', 'admin')
            ->with('pengirim')
            ->withCount([
                'penerima',
                'penerima as jumlah_dibaca' => function ($q) {
                    $q->whereNotNull('read_at');
                },
            ]);

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where(
                    'judul',
                    'like',
                    '%' . $search . '%'
                )->orWhere(
                    'pesan',
                    'like',
                    '%' . $search . '%'
                );
            });
        }

        if ($request->filled('kategori')) {
            $query->where(
                'kategori',
                $request->kategori
            );
        }

        if ($request->filled('tanggal_awal')) {
            $query->whereDate(
                'created_at',
                '>=',
                $request->tanggal_awal
            );
        }

        if ($request->filled('tanggal_akhir')) {
            $query->whereDate(
                'created_at',
                '<=',
                $request->tanggal_akhir
            );
        }

        $notifikasi = $query
            ->orderByDesc('created_at')
            ->orderByDesc('notifikasi_id')
            ->paginate(10)
            ->withQueryString();

        return view(
            'admin.notifikasi.index',
            compact('notifikasi')
        );
    }

    public function cariMember(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $keyword = trim(
            (string) $request->query('q', '')
        );

        $member = User::query()
            ->whereIn('role', ['guru', 'siswa'])
            ->where('status', 'aktif');

        if ($keyword !== '') {
            $member->where(function ($q) use ($keyword) {
                $q->where(
                    'name',
                    'like',
                    '%' . $keyword . '%'
                )
                ->orWhere(
                    'nis',
                    'like',
                    '%' . $keyword . '%'
                )
                ->orWhere(
                    'kelas',
                    'like',
                    '%' . $keyword . '%'
                );
            });
        }

        return response()->json(
            $member
                ->orderBy('name')
                ->limit(20)
                ->get([
                    'id',
                    'name',
                    'nis',
                    'kelas',
                    'role',
                ])
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'judul' => [
                'required',
                'string',
                'max:200',
            ],
            'pesan' => [
                'required',
                'string',
                'max:5000',
            ],
            'kategori' => [
                'required',
                Rule::in(Notifikasi::KATEGORI),
            ],
            'target_penerima' => [
                'required',
                Rule::in([
                    'semua',
                    'siswa',
                    'guru',
                    'tertentu',
                ]),
            ],
            'member_ids' => [
                'required_if:target_penerima,tertentu',
                'array',
            ],
            'member_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')
                    ->where(function ($q) {
                        $q->whereIn(
                            'role',
                            ['guru', 'siswa']
                        )->where('status', 'aktif');
                    }),
            ],
        ]);

        $target = $data['target_penerima'];

        $queryPenerima = User::query()
            ->whereIn('role', ['guru', 'siswa'])
            ->where('status', 'aktif');

        if ($target === 'siswa') {
            $queryPenerima->where('role', 'siswa');
        } elseif ($target === 'guru') {
            $queryPenerima->where('role', 'guru');
        } elseif ($target === 'tertentu') {
            $ids = array_unique(
                $data['member_ids'] ?? []
            );

            $queryPenerima->whereIn('id', $ids);
        }

        $penerimaIds = $queryPenerima
            ->pluck('id')
            ->all();

        if (count($penerimaIds) === 0) {
            return back()
                ->withInput()
                ->with(
                    'error', 'Tidak ada member aktif yang sesuai dengan penerima yang dipilih.'
                );
        }

        DB::transaction(function () use (
            $data,
            $target,
            $penerimaIds
        ) {
            $notifikasi = Notifikasi::create([
                'judul' => $data['judul'],
                'pesan' => $data['pesan'],
                'kategori' => $data['kategori'],
                'sumber' => 'admin',
                'pengirim_id' => auth()->id(),
                'target_penerima' => $target,
            ]);

            $waktu = now();

            /*
             * Simpan penerima secara bertahap
             * supaya bisa dipakai untuk banyak member.
             */
            foreach (array_chunk($penerimaIds, 500) as $chunk) {
                $rows = [];

                foreach ($chunk as $userId) {
                    $rows[] = [
                        'notifikasi_id' => $notifikasi->notifikasi_id,
                        'user_id' => $userId,
                        'read_at' => null,
                        'created_at' => $waktu,
                        'updated_at' => $waktu,
                    ];
                }

                DB::table('notifikasi_penerima')
                    ->insert($rows);
            }
        });

        return redirect()
            ->route('admin.notifikasi.index')
            ->with(
                'success',
                'Notifikasi berhasil dikirim ke ' .
                count($penerimaIds) . ' member.'
            );
    }

    public function show(Notifikasi $notifikasi)
    {
        abort_unless(
            $notifikasi->sumber === 'admin',
            404
        );

        $notifikasi->load('pengirim');

        $penerima = $notifikasi->penerima()
            ->with('user:id,name,nis,kelas,role')
            ->orderBy('notifikasi_penerima_id')
            ->get();

        return response()->json([
            'id' => $notifikasi->notifikasi_id,
            'judul' => $notifikasi->judul,
            'pesan' => $notifikasi->pesan,
            'kategori' => $notifikasi->kategori,
            'target_penerima' => $notifikasi->target_penerima,
            'pengirim' => $notifikasi->pengirim?->name
                ?? 'Admin',
            'tanggal' => $notifikasi->created_at
                ?->format('d/m/Y H:i'),
            'jumlah_penerima' => $penerima->count(),
            'jumlah_dibaca' => $penerima
                ->whereNotNull('read_at')
                ->count(),
            'penerima' => $penerima->map(function ($item) {
                return [
                    'nama' => $item->user?->name
                        ?? 'Member tidak tersedia',
                    'nis' => $item->user?->nis ?? '-',
                    'kelas' => $item->user?->kelas ?? '-',
                    'role' => $item->user?->role ?? '-',
                    'dibaca' => $item->read_at !== null,
                    'read_at' => $item->read_at
                        ?->format('d/m/Y H:i'),
                ];
            })->values(),
        ]);
    }
}
