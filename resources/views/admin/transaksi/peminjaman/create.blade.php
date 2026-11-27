@extends('layouts.dashboard')

@section('title', 'Tambah Peminjaman')
@section('page-title', 'Tambah Peminjaman')

@section('content')

@vite(['resources/css/adminPeminjaman.css', 'resources/js/adminPeminjaman.js'])

<div class="transaksi-form-page" data-form="peminjaman">
    <div class="transaksi-form-card">
        <div class="transaksi-form-title">
            <h2>Tambah Data Peminjaman Buku</h2>
            <p>Silakan isi data peminjaman buku pada form di bawah ini</p>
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

        <form action="{{ route('admin.transaksi.peminjaman.store') }}" method="POST" class="transaksi-form" id="formPeminjamanManual">
            @csrf

            <!-- MEMBER -->
            <div class="transaksi-form-row">
                <label>Member</label>

                <div class="transaksi-custom-select" data-form-select data-target="user_id">
                    <button type="button" class="transaksi-custom-select-button" data-form-select-button>
                        <span data-form-select-text>Pilih Member</span>
                        <i class="bi bi-chevron-down"></i>
                    </button>

                    <div class="transaksi-custom-select-menu">
                        <div class="transaksi-select-toolbar">
                            <div class="transaksi-select-search">
                                <i class="bi bi-search"></i>
                                <input type="text" data-select-search placeholder="Cari nama, NIS, email, kelas..." autocomplete="off" aria-label="Cari member">
                            </div>

                            <div class="transaksi-role-filter">
                                <button type="button" class="active" data-role-filter="">Semua</button>
                                <button type="button" data-role-filter="siswa">Siswa</button>
                                <button type="button" data-role-filter="guru">Guru</button>
                            </div>
                        </div>

                        <div class="transaksi-select-options" data-select-options>
                            @foreach($member as $item)
                                @php
                                    $isSiswa = $item->role === 'siswa';
                                    $identitas = $isSiswa ? 'NIS: ' . ($item->nis ?? '-') : ($item->email ?? '-');
                                    $memberText = $item->name . ' - ' . $identitas;
                                @endphp

                                <button type="button"
                                    class="transaksi-custom-select-option {{ old('user_id') == $item->id ? 'active' : '' }}"
                                    data-form-select-option
                                    data-value="{{ $item->id }}"
                                    data-label="{{ $memberText }}"
                                    data-role="{{ $item->role }}"
                                    data-search="{{ $item->name }} {{ $item->nis ?? '' }} {{ $item->email ?? '' }} {{ $item->kelas ?? '' }} {{ $item->role }}">

                                    <span class="transaksi-option-icon">
                                        <i class="bi {{ $isSiswa ? 'bi-mortarboard' : 'bi-person' }}"></i>
                                    </span>

                                    <span class="transaksi-option-info">
                                        <strong>{{ $item->name }}</strong>
                                        <small>
                                            {{ $identitas }}

                                            @if($isSiswa)
                                                • Kelas {{ $item->kelas ?? '-' }}
                                            @endif
                                        </small>
                                    </span>

                                    <span class="transaksi-option-role {{ $item->role }}">
                                        {{ ucfirst($item->role) }}
                                    </span>
                                </button>
                            @endforeach

                            <div class="transaksi-select-empty" data-select-empty hidden>
                                <i class="bi bi-search"></i>
                                <span>Member tidak ditemukan.</span>
                            </div>
                        </div>
                    </div>

                    <select name="user_id" id="user_id" class="transaksi-hidden-select" required>
                        <option value="">Pilih Member</option>

                        @foreach($member as $item)
                            <option value="{{ $item->id }}" @selected(old('user_id') == $item->id)>
                                {{ $item->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- BUKU -->
            <div class="transaksi-form-row">
                <label>Buku</label>

                <div class="transaksi-book-picker">
                    <div class="transaksi-custom-select" data-form-select data-target="buku_id">
                        <button type="button" class="transaksi-custom-select-button" data-form-select-button>
                            <span data-form-select-text>Pilih Buku</span>
                            <i class="bi bi-chevron-down"></i>
                        </button>

                        <div class="transaksi-custom-select-menu">
                            <div class="transaksi-select-toolbar">
                                <div class="transaksi-select-search">
                                    <i class="bi bi-search"></i>
                                    <input type="text" data-select-search placeholder="Cari judul atau penerbit..." autocomplete="off" aria-label="Cari buku">
                                </div>

                                <div class="transaksi-category-filter">
                                    <i class="bi bi-funnel"></i>

                                    <select data-category-filter aria-label="Filter kategori buku">
                                        <option value="">Semua Kategori</option>

                                        @foreach($buku->pluck('kategori.nama_kategori')->filter()->unique()->sort() as $kategori)
                                            <option value="{{ $kategori }}">{{ $kategori }}</option>
                                        @endforeach
                                    </select>

                                    <i class="bi bi-chevron-down"></i>
                                </div>
                            </div>

                            <div class="transaksi-select-options" data-select-options>
                                @foreach($buku as $item)
                                    @php
                                        $kategori = $item->kategori?->nama_kategori ?? '-';
                                    @endphp

                                    <button type="button"
                                        class="transaksi-custom-select-option"
                                        data-form-select-option
                                        data-value="{{ $item->id }}"
                                        data-label="{{ $item->judul }}"
                                        data-category="{{ $kategori }}"
                                        data-search="{{ $item->judul }} {{ $kategori }} {{ $item->penerbit }}">

                                        <span class="transaksi-option-icon book">
                                            <i class="bi bi-book"></i>
                                        </span>

                                        <span class="transaksi-option-info">
                                            <strong>{{ $item->judul }}</strong>
                                            <small>{{ $kategori }} • {{ $item->penerbit ?? '-' }}</small>
                                        </span>

                                        <span class="transaksi-option-stock">
                                            Stok: {{ $item->stok_tersedia }}
                                        </span>
                                    </button>
                                @endforeach

                                <div class="transaksi-select-empty" data-select-empty hidden>
                                    <i class="bi bi-search"></i>
                                    <span>Buku tidak ditemukan.</span>
                                </div>
                            </div>
                        </div>

                        <select id="buku_id" class="transaksi-hidden-select">
                            <option value="" data-stock="0">Pilih Buku</option>

                            @foreach($buku as $item)
                                <option value="{{ $item->id }}"
                                    data-stock="{{ $item->stok_tersedia }}"
                                    data-judul="{{ $item->judul }}"
                                    data-kategori="{{ $item->kategori?->nama_kategori ?? '-' }}">
                                    {{ $item->judul }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="button" class="transaksi-add-book-btn" id="tambahBukuPeminjaman">
                        <i class="bi bi-plus-lg"></i>
                        Tambah
                    </button>
                </div>
            </div>

            <!-- STOK TERSEDIA -->
            <div class="transaksi-form-row">
                <label>Stok Tersedia</label>

                <div class="transaksi-readonly">
                    <input type="text" id="stokTersedia" value="0" readonly>
                    <span>(readonly)</span>
                </div>
            </div>

            <!-- DAFTAR BUKU -->
            <div class="transaksi-form-row transaksi-book-list-row">
                <label>Daftar Buku</label>

                <div class="transaksi-selected-books">
                    <div class="transaksi-selected-table-wrapper">
                        <table class="transaksi-selected-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Judul Buku</th>
                                    <th>Stok</th>
                                    <th>Jumlah</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody id="daftarBukuPeminjaman">
                                <tr>
                                    <td colspan="5">
                                        <div class="transaksi-selected-empty">
                                            <i class="bi bi-journal-bookmark"></i>
                                            <strong>Belum ada buku dipilih</strong>
                                            <span>Tambahkan buku yang akan dipinjam.</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="transaksi-selected-footer">
                        <span id="jumlahJudulPeminjaman">0 judul buku</span>
                        <strong>Total: <span id="totalBukuPeminjaman">0</span> buku</strong>
                    </div>

                    <p class="transaksi-book-error" id="pesanBukuPeminjaman" role="alert" hidden></p>
                </div>
            </div>

            <!-- TANGGAL PINJAM -->
            <div class="transaksi-form-row">
                <label>Tanggal Pinjam</label>

                <div class="transaksi-custom-date" data-date-picker>
                    <input type="text" class="transaksi-custom-date-display" data-date-display placeholder="DD/MM/YYYY" readonly>

                    <button type="button" class="transaksi-custom-date-button" data-date-button aria-label="Pilih tanggal">
                        <i class="bi bi-calendar3"></i>
                    </button>

                    <input type="hidden" name="tanggal_pinjam" id="tanggal_pinjam" data-date-input value="{{ old('tanggal_pinjam') }}">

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

            <!-- JATUH TEMPO -->
            <div class="transaksi-form-row">
                <label>Jatuh Tempo</label>

                <div class="transaksi-readonly">
                    <input type="text" id="jatuhTempoPreview" value="00-00-0000" readonly>
                    <span>(otomatis)</span>
                </div>
            </div>

            <!-- STATUS -->
            <div class="transaksi-form-row">
                <label>Status</label>

                <div class="transaksi-readonly">
                    <input type="text" id="statusPeminjamanPreview" value="Dipinjam" readonly>
                    <span>(otomatis)</span>
                </div>
            </div>

            <!-- DATA BUKU TERPILIH -->
            @php
                $dataBukuPeminjaman = [
                    'buku_ids' => old('buku_ids', []),
                    'jumlah' => old('jumlah', []),
                ];
            @endphp

            <script type="application/json" id="dataBukuPeminjaman">
                @json($dataBukuPeminjaman)
            </script>

            <!-- ACTION -->
            <div class="transaksi-form-actions">
                <a href="{{ route('admin.transaksi.peminjaman.index') }}" class="transaksi-form-btn cancel">
                    Batal
                </a>

                <button type="submit" class="transaksi-form-btn save" id="simpanPeminjamanManual">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

@endsection