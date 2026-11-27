@extends('layouts.dashboard')

@section('title', 'Dashboard Member')
@section('page-title', 'Dashboard')

@section('content')

@vite(['resources/css/memberDashboard.css', 'resources/js/memberDashboard.js'])

<div class="member-dashboard-page">

    <!-- HEADER -->
    <div class="member-dashboard-header">
        <div class="member-dashboard-heading">
            <h2>Selamat Datang, {{ $user->name }}!</h2>
            <p>Yuk, mulai eksplorasi buku dan tambah pengetahuanmu hari ini.</p>
        </div>

        <!-- DATE -->
        <div class="member-date-card">
            <div class="member-date-icon">
                <i class="bi bi-calendar3"></i>
            </div>

            <div class="member-date-content">
                <strong>{{ now()->locale('id')->translatedFormat('d F Y') }}</strong>
                <span>{{ now()->locale('id')->translatedFormat('l, H.i') }} WIB</span>
            </div>
        </div>
    </div>

    <!-- STATISTIK -->
    <div class="member-summary-grid">

        <!-- BUKU SEDANG DIPINJAM -->
        <div class="member-summary-card">
            <div class="member-summary-icon blue">
                <i class="bi bi-journal-check"></i>
            </div>

            <div class="member-summary-content">
                <h3>Buku Sedang Dipinjam</h3>
                <strong>{{ $bukuDipinjam ?? 0 }}</strong>
                <span>Buku</span>
            </div>
        </div>

        <!-- JATUH TEMPO TERDEKAT -->
        <div class="member-summary-card">
            <div class="member-summary-icon orange">
                <i class="bi bi-calendar-event"></i>
            </div>

            <div class="member-summary-content">
                <h3>Jatuh Tempo Terdekat</h3>

                @if($jatuhTempoTerdekat)
                    <strong class="member-due-date">{{ \Carbon\Carbon::parse($jatuhTempoTerdekat->tanggal_jatuh_tempo)->translatedFormat('d M Y') }}</strong>
                    <span>Segera dikembalikan</span>
                @else
                    <strong>-</strong>
                    <span>Belum ada jatuh tempo</span>
                @endif
            </div>
        </div>

        <!-- TOTAL RIWAYAT PEMINJAMAN -->
        <div class="member-summary-card">
            <div class="member-summary-icon green">
                <i class="bi bi-clock-history"></i>
            </div>

            <div class="member-summary-content">
                <h3>Total Riwayat Peminjaman</h3>
                <strong>{{ $totalRiwayat ?? 0 }}</strong>
                <span>Transaksi</span>
            </div>
        </div>

        <!-- KERANJANG PENGAJUAN -->
        <a href="{{ route('member.keranjangPengajuan.index') }}" class="member-summary-card member-summary-cart">
            <div class="member-summary-icon purple">
                <i class="bi bi-cart"></i>
            </div>

            <div class="member-summary-content">
                <h3>Keranjang Pengajuan</h3>

                <strong class="member-cart-action">
                    Lihat
                    <i class="bi bi-arrow-right"></i>
                </strong>

                <span>Buka keranjang buku</span>
            </div>
        </a>

    </div>

    <!-- NOTIFIKASI -->
    <div class="member-notification-card" id="notifikasi-member">

        <div class="member-notification-header">
            <div class="member-notification-title">
                <div class="member-notification-title-icon">
                    <i class="bi bi-bell"></i>
                </div>

                <div>
                    <h3>Notifikasi Terbaru</h3>
                    <p>Informasi terbaru mengenai pengajuan dan peminjaman buku.</p>
                </div>
            </div>

            <span class="member-notification-count" id="memberNotifUnreadCount">{{ $jumlahBelumDibaca ?? 0 }} Belum Dibaca</span>
        </div>

        <!-- FILTER -->
        <form method="GET" action="{{ url()->current() }}" class="member-notification-filter" id="memberNotifFilter">

            <div class="member-notif-filter-group member-notif-search-group">
                <label for="memberNotifSearch">Cari Notifikasi</label>

                <div class="member-notif-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="memberNotifSearch" name="search" value="{{ $filterNotifikasi['search'] ?? '' }}" placeholder="Cari judul atau isi..." autocomplete="off">
                </div>
            </div>

            <!-- KATEGORI -->
            <div class="member-notif-filter-group">
                <label id="memberNotifKategoriLabel">Kategori</label>

                <div class="member-notif-select" data-member-select>
                    <input type="hidden" name="kategori" value="{{ $filterNotifikasi['kategori'] ?? '' }}">

                    <button type="button" class="member-notif-select-button" aria-labelledby="memberNotifKategoriLabel" aria-haspopup="listbox" aria-expanded="false">
                        <span class="member-notif-select-text">Semua Kategori</span>
                        <i class="bi bi-chevron-down"></i>
                    </button>

                    <div class="member-notif-select-menu" role="listbox">
                        @foreach([
                            '' => 'Semua Kategori',
                            'pengumuman' => 'Pengumuman',
                            'informasi' => 'Informasi',
                            'pengingat' => 'Pengingat',
                            'peringatan' => 'Peringatan'
                        ] as $value => $label)
                            <button type="button" class="member-notif-select-option" data-value="{{ $value }}" role="option">
                                <span>{{ $label }}</span>
                                <i class="bi bi-check-lg"></i>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- STATUS -->
            <div class="member-notif-filter-group">
                <label id="memberNotifStatusLabel">Status</label>

                <div class="member-notif-select" data-member-select>
                    <input type="hidden" name="status" value="{{ $filterNotifikasi['status'] ?? '' }}">

                    <button type="button" class="member-notif-select-button" aria-labelledby="memberNotifStatusLabel" aria-haspopup="listbox" aria-expanded="false">
                        <span class="member-notif-select-text">Semua Status</span>
                        <i class="bi bi-chevron-down"></i>
                    </button>

                    <div class="member-notif-select-menu" role="listbox">
                        @foreach([
                            '' => 'Semua Status',
                            'belum' => 'Belum Dibaca',
                            'dibaca' => 'Sudah Dibaca'
                        ] as $value => $label)
                            <button type="button" class="member-notif-select-option" data-value="{{ $value }}" role="option">
                                <span>{{ $label }}</span>
                                <i class="bi bi-check-lg"></i>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- TANGGAL AWAL -->
            <div class="member-notif-filter-group">
                <label id="memberNotifTanggalAwalLabel">Tanggal Awal</label>

                <div class="member-notif-date" data-member-date>
                    <input type="hidden" name="tanggal_awal" value="{{ $filterNotifikasi['tanggal_awal'] ?? '' }}">

                    <button type="button" class="member-notif-date-button" aria-labelledby="memberNotifTanggalAwalLabel" aria-haspopup="dialog" aria-expanded="false">
                        <span class="member-notif-date-text">Pilih Tanggal</span>
                        <i class="bi bi-calendar3"></i>
                    </button>

                    <div class="member-notif-calendar" role="dialog" aria-label="Pilih tanggal awal">
                        <div class="member-notif-calendar-header">
                            <button type="button" data-month-prev aria-label="Bulan sebelumnya">
                                <i class="bi bi-chevron-left"></i>
                            </button>

                            <strong class="member-notif-calendar-title"></strong>

                            <button type="button" data-month-next aria-label="Bulan berikutnya">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>

                        <div class="member-notif-calendar-weekdays">
                            <span>Min</span>
                            <span>Sen</span>
                            <span>Sel</span>
                            <span>Rab</span>
                            <span>Kam</span>
                            <span>Jum</span>
                            <span>Sab</span>
                        </div>

                        <div class="member-notif-calendar-grid"></div>
                    </div>
                </div>
            </div>

            <!-- TANGGAL AKHIR -->
            <div class="member-notif-filter-group">
                <label id="memberNotifTanggalAkhirLabel">Tanggal Akhir</label>

                <div class="member-notif-date" data-member-date>
                    <input type="hidden" name="tanggal_akhir" value="{{ $filterNotifikasi['tanggal_akhir'] ?? '' }}">

                    <button type="button" class="member-notif-date-button" aria-labelledby="memberNotifTanggalAkhirLabel" aria-haspopup="dialog" aria-expanded="false">
                        <span class="member-notif-date-text">Pilih Tanggal</span>
                        <i class="bi bi-calendar3"></i>
                    </button>

                    <div class="member-notif-calendar" role="dialog" aria-label="Pilih tanggal akhir">
                        <div class="member-notif-calendar-header">
                            <button type="button" data-month-prev aria-label="Bulan sebelumnya">
                                <i class="bi bi-chevron-left"></i>
                            </button>

                            <strong class="member-notif-calendar-title"></strong>

                            <button type="button" data-month-next aria-label="Bulan berikutnya">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>

                        <div class="member-notif-calendar-weekdays">
                            <span>Min</span>
                            <span>Sen</span>
                            <span>Sel</span>
                            <span>Rab</span>
                            <span>Kam</span>
                            <span>Jum</span>
                            <span>Sab</span>
                        </div>

                        <div class="member-notif-calendar-grid"></div>
                    </div>
                </div>
            </div>

            <!-- TOMBOL FILTER -->
            <div class="member-notif-filter-actions">
                <button type="submit" class="member-notif-btn-filter">
                    <i class="bi bi-search"></i>
                    Tampilkan
                </button>

                <a href="{{ url()->current() }}#notifikasi-member" class="member-notif-btn-refresh">
                    <i class="bi bi-arrow-clockwise"></i>
                    Refresh
                </a>
            </div>

        </form>

        <!-- SHOW ENTRIES -->
        <div class="member-notif-entries">
            <span>Show</span>

            <div class="member-notif-entries-control">
                <div class="member-notif-select" data-member-select>
                    <input type="hidden" id="memberNotifEntries" name="entries" form="memberNotifFilter" value="{{ $showEntries ?? 5 }}">

                    <button type="button" class="member-notif-select-button" aria-label="Jumlah notifikasi per halaman" aria-haspopup="listbox" aria-expanded="false">
                        <span class="member-notif-select-text">{{ $showEntries ?? 5 }}</span>
                        <i class="bi bi-chevron-down"></i>
                    </button>

                    <div class="member-notif-select-menu" role="listbox">
                        @foreach([5, 10, 25, 50] as $jumlah)
                            <button type="button" class="member-notif-select-option" data-value="{{ $jumlah }}" role="option">
                                <span>{{ $jumlah }}</span>
                                <i class="bi bi-check-lg"></i>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <span>entries</span>
        </div>

        <!-- DAFTAR NOTIFIKASI -->
        <div class="member-notification-list">
            @forelse($notifikasi as $item)
                @php
                    $kategoriIcon = match($item->kategori) {
                        'informasi' => 'bi bi-info-circle-fill',
                        'pengingat' => 'bi bi-clock-fill',
                        'peringatan' => 'bi bi-exclamation-triangle-fill',
                        default => 'bi bi-megaphone-fill',
                    };

                    $kategoriWarna = match($item->kategori) {
                        'informasi' => 'green',
                        'pengingat' => 'orange',
                        'peringatan' => 'red',
                        default => 'blue',
                    };
                @endphp

                <div class="member-notification-item {{ !$item->read_at ? 'is-unread' : '' }}" data-notif-row="{{ $item->notifikasi_id }}">
                    <div class="member-notification-icon {{ $kategoriWarna }}">
                        <i class="{{ $kategoriIcon }}"></i>
                    </div>

                    <div class="member-notification-content">
                        <div class="member-notification-top">
                            <h4>{{ $item->judul }}</h4>
                            <span>{{ \Carbon\Carbon::parse($item->created_at)->locale('id')->translatedFormat('d M Y, H:i') }}</span>
                        </div>

                        <p>{{ \Illuminate\Support\Str::limit($item->pesan, 160) }}</p>

                        <div class="member-notification-bottom">
                            <span class="member-notification-category {{ $item->kategori }}">{{ ucfirst($item->kategori) }}</span>

                            <span class="member-notification-status {{ $item->read_at ? 'read' : '' }}" data-read-status>{{ $item->read_at ? 'Sudah Dibaca' : 'Belum Dibaca' }}</span>

                            <button type="button" class="member-notification-detail"
                                data-notif-detail
                                data-detail-url="{{ route('member.notifikasi.show', $item->notifikasi_id) }}"
                                data-read-url="{{ route('member.notifikasi.baca', $item->notifikasi_id) }}">
                                <i class="bi bi-eye"></i>
                                Detail
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="member-notification-empty">
                    <div class="member-notification-empty-icon">
                        <i class="bi bi-bell"></i>
                    </div>

                    <h4>Belum Ada Notifikasi</h4>
                    <p>Notifikasi mengenai pengajuan dan peminjaman buku akan muncul di sini.</p>
                </div>
            @endforelse
        </div>

        <!-- FOOTER DAN PAGINATION -->
        <div class="member-notification-footer">
            <span class="member-notification-info">
                @if($notifikasi->total() > 0)
                    Menampilkan {{ $notifikasi->firstItem() }} sampai {{ $notifikasi->lastItem() }} dari {{ $notifikasi->total() }} notifikasi
                @else
                    Belum ada data notifikasi
                @endif
            </span>

            @php
                $halamanAktif = $notifikasi->currentPage();
                $halamanTerakhir = max(1, $notifikasi->lastPage());

                $halamanAwal = max(1, $halamanAktif - 2);
                $halamanAkhir = min($halamanTerakhir, $halamanAktif + 2);

                if ($halamanAkhir - $halamanAwal < 4) {
                    $halamanAwal = max(1, $halamanAkhir - 4);
                    $halamanAkhir = min($halamanTerakhir, $halamanAwal + 4);
                }
            @endphp

            <div class="member-notif-pagination-container">
                <span class="member-notif-page-info">Halaman {{ $halamanAktif }} dari {{ $halamanTerakhir }}</span>

                <nav class="member-notif-pagination" aria-label="Halaman notifikasi">

                    <!-- HALAMAN SEBELUMNYA -->
                    @if($notifikasi->onFirstPage())
                        <span class="member-notif-page-button disabled" aria-disabled="true" aria-label="Halaman sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </span>
                    @else
                        <a href="{{ $notifikasi->previousPageUrl() }}#notifikasi-member" class="member-notif-page-button" aria-label="Halaman sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    @endif

                    <!-- HALAMAN PERTAMA -->
                    @if($halamanAwal > 1)
                        <a href="{{ $notifikasi->url(1) }}#notifikasi-member" class="member-notif-page-button">1</a>

                        @if($halamanAwal > 2)
                            <span class="member-notif-page-dots">...</span>
                        @endif
                    @endif

                    <!-- NOMOR HALAMAN -->
                    @for($page = $halamanAwal; $page <= $halamanAkhir; $page++)
                        @if($page === $halamanAktif)
                            <span class="member-notif-page-button active" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $notifikasi->url($page) }}#notifikasi-member" class="member-notif-page-button">{{ $page }}</a>
                        @endif
                    @endfor

                    <!-- HALAMAN TERAKHIR -->
                    @if($halamanAkhir < $halamanTerakhir)
                        @if($halamanAkhir < $halamanTerakhir - 1)
                            <span class="member-notif-page-dots">...</span>
                        @endif

                        <a href="{{ $notifikasi->url($halamanTerakhir) }}#notifikasi-member" class="member-notif-page-button">{{ $halamanTerakhir }}</a>
                    @endif

                    <!-- HALAMAN BERIKUTNYA -->
                    @if($notifikasi->hasMorePages())
                        <a href="{{ $notifikasi->nextPageUrl() }}#notifikasi-member" class="member-notif-page-button" aria-label="Halaman berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    @else
                        <span class="member-notif-page-button disabled" aria-disabled="true" aria-label="Halaman berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </span>
                    @endif

                </nav>
            </div>
        </div>

    </div>
</div>

<!-- MODAL DETAIL -->
<div class="member-notif-modal" id="memberNotifModal" role="dialog" aria-modal="true" aria-labelledby="memberNotifModalHeading" aria-hidden="true">
    <div class="member-notif-modal-overlay"></div>

    <div class="member-notif-modal-dialog">

        <!-- HEADER -->
        <div class="member-notif-modal-header">
            <h3 id="memberNotifModalHeading">Detail Notifikasi</h3>
        </div>

        <!-- BODY -->
        <div class="member-notif-modal-body">
            <span class="member-notification-category" id="memberNotifModalCategory"></span>
            <h4 class="member-notif-modal-title" id="memberNotifModalTitle">-</h4>
            <div class="member-notif-modal-date" id="memberNotifModalDate">-</div>
            <p class="member-notif-modal-message" id="memberNotifModalMessage">-</p>
        </div>

        <!-- FOOTER -->
        <div class="member-notif-modal-footer">
            <button type="button" class="member-notif-modal-close" id="memberNotifClose">Tutup</button>
        </div>

    </div>
</div>

@endsection