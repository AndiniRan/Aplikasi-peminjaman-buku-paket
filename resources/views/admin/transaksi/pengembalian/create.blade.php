@extends('layouts.dashboard')

@section('title', 'Tambah Pengembalian')
@section('page-title', 'Tambah Pengembalian')

@section('content')

@vite(['resources/css/adminPengembalian.css', 'resources/js/adminPengembalian.js'])

<div class="transaksi-form-page" data-form="pengembalian">
    <div class="transaksi-form-card">
        <div class="transaksi-form-title">
            <h2>Pengembalian Buku</h2>
            <p>Silakan pilih transaksi aktif untuk pengembalian buku</p>
        </div>

        @if(session('error'))
            <div class="transaksi-alert transaksi-alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="transaksi-alert transaksi-alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form action="{{ route('admin.transaksi.pengembalian.store') }}" method="POST" class="transaksi-form" id="formPengembalian"
            data-old-jumlah='@json(old("jumlah", []), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG)'>
            @csrf

            <!-- TRANSAKSI AKTIF -->
            <div class="transaksi-form-row">
                <label for="transaksi_id">Transaksi Aktif</label>

                <div class="transaksi-custom-select" data-form-select data-target="transaksi_id">
                    <button type="button" class="transaksi-custom-select-button" data-form-select-button aria-label="Pilih transaksi aktif">
                        <span data-form-select-text>Pilih Transaksi Aktif</span>
                        <i class="bi bi-chevron-down"></i>
                    </button>

                    <div class="transaksi-custom-select-menu transaksi-return-menu">
                        <div class="transaksi-select-toolbar">
                            <div class="transaksi-return-search-box">
                                <i class="bi bi-search"></i>
                                <input type="text" id="searchTransaksiAktif" class="transaksi-return-search-input" placeholder="Cari nama, NIS, email, kelas, buku..." autocomplete="off" aria-label="Cari transaksi aktif">
                            </div>

                            <div class="transaksi-role-filter">
                                <button type="button" class="active" data-role-filter="">Semua</button>
                                <button type="button" data-role-filter="siswa">Siswa</button>
                                <button type="button" data-role-filter="guru">Guru</button>
                            </div>
                        </div>

                        <div class="transaksi-select-options" data-select-options>
                            @forelse($transaksiAktif as $item)
                                @php
                                    $detailAktif = $item->detailPeminjaman
                                        ->filter(function ($detail) {
                                            $jumlahPinjam = (int) $detail->jumlah;
                                            $sudahKembali = (int) $detail->detailPengembalian->sum('jumlah');

                                            return $detail->buku !== null && $jumlahPinjam > $sudahKembali;
                                        })
                                        ->values();

                                    $bukuPertama = $detailAktif->first()?->buku;
                                    $judulPertama = $bukuPertama?->judul ?? '-';
                                    $jumlahLain = max(0, $detailAktif->count() - 1);
                                    $ringkasanBuku = $judulPertama;

                                    if ($jumlahLain > 0) {
                                        $ringkasanBuku .= ' +' . $jumlahLain . ' buku lainnya';
                                    }

                                    $semuaJudul = $detailAktif
                                        ->map(fn ($detail) => $detail->buku?->judul)
                                        ->filter()
                                        ->implode(' ');

                                    $namaMember = $item->user?->name ?? '-';
                                    $role = $item->user?->role ?? '';
                                    $isSiswa = $role === 'siswa';
                                    $nis = $item->user?->nis ?? '-';
                                    $email = $item->user?->email ?? '-';
                                    $kelas = $item->user?->kelas ?? '-';

                                    $identitas = $isSiswa ? 'NIS: ' . $nis . ' • Kelas ' . $kelas : $email;
                                    $memberText = $namaMember . ' - ' . ($isSiswa ? 'NIS: ' . $nis : $email);

                                    $searchText = implode(' ', [
                                        $namaMember,
                                        $nis,
                                        $email,
                                        $kelas,
                                        $role,
                                        $semuaJudul,
                                    ]);
                                @endphp

                                <button type="button"
                                    class="transaksi-custom-select-option {{ old('transaksi_id', old('peminjaman_id')) == $item->peminjaman_id ? 'active' : '' }}"
                                    data-form-select-option
                                    data-value="{{ $item->peminjaman_id }}"
                                    data-label="{{ $memberText }} - {{ $ringkasanBuku }}"
                                    data-role="{{ $role }}"
                                    data-search="{{ $searchText }}">

                                    <span class="transaksi-option-icon">
                                        <i class="bi {{ $isSiswa ? 'bi-mortarboard' : 'bi-person' }}"></i>
                                    </span>

                                    <span class="transaksi-option-info">
                                        <strong class="transaksi-option-main">{{ $namaMember }}</strong>
                                        <small class="transaksi-option-sub">{{ $identitas }}</small>

                                        <small class="transaksi-option-book">
                                            <i class="bi bi-book"></i>
                                            {{ $ringkasanBuku }}
                                        </small>
                                    </span>

                                    <span class="transaksi-option-role {{ $role }}">{{ ucfirst($role) }}</span>
                                </button>
                            @empty
                                <div class="transaksi-return-empty-option">
                                    <i class="bi bi-inbox"></i>
                                    <span>Belum ada peminjaman aktif</span>
                                </div>
                            @endforelse

                            <div class="transaksi-return-search-empty" id="transaksiSearchEmptyOption" hidden>
                                <i class="bi bi-search"></i>
                                <span>Transaksi tidak ditemukan</span>
                            </div>
                        </div>
                    </div>

                    <!-- SELECT ASLI UNTUK FORM DAN DATA BUKU -->
                    <select name="transaksi_id" id="transaksi_id" class="transaksi-hidden-select" required>
                        <option value="">Pilih Transaksi Aktif</option>

                        @foreach($transaksiAktif as $item)
                            @php
                                $detailAktif = $item->detailPeminjaman
                                    ->filter(function ($detail) {
                                        $jumlahPinjam = (int) $detail->jumlah;
                                        $sudahKembali = (int) $detail->detailPengembalian->sum('jumlah');

                                        return $detail->buku !== null && $jumlahPinjam > $sudahKembali;
                                    })
                                    ->values();

                                $bukuPertama = $detailAktif->first()?->buku;
                                $ringkasanBuku = $bukuPertama?->judul ?? '-';
                                $jumlahLain = max(0, $detailAktif->count() - 1);

                                if ($jumlahLain > 0) {
                                    $ringkasanBuku .= ' +' . $jumlahLain . ' buku lainnya';
                                }

                                $daftarBuku = $detailAktif
                                    ->map(function ($detail) {
                                        $jumlahPinjam = (int) $detail->jumlah;
                                        $sudahKembali = (int) $detail->detailPengembalian->sum('jumlah');
                                        $detailId = $detail->detail_peminjaman_id ?? $detail->getKey();

                                        return [
                                            'detail_peminjaman_id' => $detailId,
                                            'judul' => $detail->buku?->judul ?? '-',
                                            'jumlah_pinjam' => $jumlahPinjam,
                                            'sudah_kembali' => $sudahKembali,
                                            'sisa' => max(0, $jumlahPinjam - $sudahKembali),
                                        ];
                                    })
                                    ->values()
                                    ->all();
                            @endphp

                            <option value="{{ $item->peminjaman_id }}"
                                data-member="{{ $item->user?->name ?? '-' }}"
                                data-buku="{{ $ringkasanBuku }}"
                                data-pinjam="{{ $item->tanggal_pinjam ? \Carbon\Carbon::parse($item->tanggal_pinjam)->format('Y-m-d') : '' }}"
                                data-jatuh-tempo="{{ $item->tanggal_jatuh_tempo ? \Carbon\Carbon::parse($item->tanggal_jatuh_tempo)->format('Y-m-d') : '' }}"
                                data-books="{{ json_encode($daftarBuku, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                                @selected(old('transaksi_id', old('peminjaman_id')) == $item->peminjaman_id)>
                                {{ $item->user?->name ?? '-' }} - {{ $ringkasanBuku }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- NAMA MEMBER -->
            <div class="transaksi-form-row">
                <label for="returnMember">Nama Member</label>

                <div class="transaksi-readonly">
                    <input type="text" id="returnMember" value="-" readonly>
                    <span>(readonly)</span>
                </div>
            </div>

            <!-- DAFTAR BUKU -->
            <div class="transaksi-form-row transaksi-return-books-row">
                <label>Judul Buku</label>

                <div class="transaksi-return-books-container">
                    <div class="transaksi-return-books-heading">
                        <div>
                            <strong>Daftar Buku Dikembalikan</strong>
                            <p>Tentukan jumlah buku yang dikembalikan oleh member.</p>
                        </div>

                        <button type="button" class="transaksi-return-all-button" id="returnAllButton" disabled>
                            <i class="bi bi-check2-all"></i>
                            Kembalikan Semua
                        </button>
                    </div>

                    <div class="transaksi-return-table-wrapper">
                        <table class="transaksi-return-table">
                            <thead>
                                <tr>
                                    <th class="return-col-no">No</th>
                                    <th class="return-col-book">Judul Buku</th>
                                    <th>Dipinjam</th>
                                    <th>Sudah Kembali</th>
                                    <th>Sisa</th>
                                    <th>Jumlah Kembali</th>
                                </tr>
                            </thead>

                            <tbody id="returnBooksBody">
                                <tr>
                                    <td colspan="6">
                                        <div class="transaksi-return-empty">
                                            <i class="bi bi-journal-bookmark"></i>
                                            <strong>Belum ada buku dipilih</strong>
                                            <span>Pilih transaksi aktif terlebih dahulu.</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="transaksi-return-summary">
                        <span>Total Buku Dikembalikan</span>
                        <strong id="returnTotal">0 dari 0 buku</strong>
                    </div>

                    <p class="transaksi-return-help">
                        <i class="bi bi-info-circle"></i>
                        Jumlah pengembalian dapat diatur sebagian atau seluruhnya sesuai buku yang diterima.
                    </p>
                </div>
            </div>

            <!-- TANGGAL PINJAM -->
            <div class="transaksi-form-row">
                <label for="returnTanggalPinjam">Tanggal Pinjam</label>

                <div class="transaksi-readonly">
                    <input type="text" id="returnTanggalPinjam" value="-" readonly>
                    <span>(readonly)</span>
                </div>
            </div>

            <!-- JATUH TEMPO -->
            <div class="transaksi-form-row">
                <label for="returnJatuhTempo">Jatuh Tempo</label>

                <div class="transaksi-readonly">
                    <input type="text" id="returnJatuhTempo" value="-" readonly>
                    <span>(readonly)</span>
                </div>
            </div>

            <!-- TANGGAL KEMBALI -->
            <div class="transaksi-form-row">
                <label for="tanggal_kembali">Tanggal Kembali</label>

                <div class="transaksi-custom-date" data-date-picker>
                    <input type="text" class="transaksi-custom-date-display" data-date-display placeholder="DD/MM/YYYY" readonly>

                    <button type="button" class="transaksi-custom-date-button" data-date-button aria-label="Pilih tanggal">
                        <i class="bi bi-calendar3"></i>
                    </button>

                    <input type="hidden" name="tanggal_kembali" id="tanggal_kembali" data-date-input value="{{ old('tanggal_kembali') }}">

                    <div class="transaksi-calendar" data-calendar>
                        <div class="transaksi-calendar-header">
                            <button type="button" class="transaksi-calendar-nav" data-calendar-prev>
                                <i class="bi bi-chevron-left"></i>
                            </button>

                            <div class="transaksi-calendar-title" data-calendar-title></div>

                            <button type="button" class="transaksi-calendar-nav" data-calendar-next>
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>

                        <div class="transaksi-calendar-weekdays">
                            <span>Min</span>
                            <span>Sen</span>
                            <span>Sel</span>
                            <span>Rab</span>
                            <span>Kam</span>
                            <span>Jum</span>
                            <span>Sab</span>
                        </div>

                        <div class="transaksi-calendar-days" data-calendar-days></div>
                    </div>
                </div>
            </div>

            <!-- STATUS PENGEMBALIAN -->
            <div class="transaksi-form-row transaksi-return-status-row">
                <label>Status Pengembalian</label>

                <div class="transaksi-return-status" id="returnStatus">
                    <div class="return-option tepat" id="statusTepat">
                        <div class="return-status-icon">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>

                        <div class="return-status-text">
                            <strong>Tepat Waktu</strong>
                            <span>Dikembalikan sesuai batas waktu</span>
                        </div>
                    </div>

                    <div class="return-option terlambat" id="statusTerlambat">
                        <div class="return-status-icon">
                            <i class="bi bi-exclamation-circle-fill"></i>
                        </div>

                        <div class="return-status-text">
                            <strong>Terlambat</strong>
                            <span>Melewati tanggal jatuh tempo</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TOMBOL AKSI -->
            <div class="transaksi-form-actions">
                <a href="{{ route('admin.transaksi.peminjaman.index') }}" class="transaksi-form-btn cancel">Batal</a>
                <button type="submit" class="transaksi-form-btn save" id="savePengembalian">Simpan</button>
            </div>
        </form>
    </div>
</div>

@endsection