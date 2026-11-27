@extends('layouts.dashboard')

@section('title', 'Manajemen Notifikasi')
@section('page-title', 'Manajemen Notifikasi')

@section('content')

@vite(['resources/css/adminNotifikasi.css', 'resources/js/adminNotifikasi.js'])

<div class="admin-notif-page"
    data-member-url="{{ route('admin.notifikasi.cari-member') }}"
    data-detail-base="{{ url('/admin/notifikasi') }}">

    <div class="admin-notif-card">

        <!-- HEADER -->
        <div class="admin-notif-heading">
            <div>
                <h2>Manajemen Notifikasi</h2>
                <p>Kelola pengumuman dan pesan untuk member perpustakaan.</p>
            </div>

            <button type="button" class="admin-notif-primary" id="openKirimNotifikasi">
                <i class="bi bi-plus-lg"></i>
                Kirim Notifikasi
            </button>
        </div>

        @if(session('success'))
            <div class="admin-notif-alert success">
                <i class="bi bi-check-circle"></i>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="admin-notif-alert error">
                <i class="bi bi-exclamation-circle"></i>
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="admin-notif-alert error">
                <i class="bi bi-exclamation-circle"></i>
                {{ $errors->first() }}
            </div>
        @endif

        <!-- FILTER -->
        <form method="GET" action="{{ route('admin.notifikasi.index') }}" class="admin-notif-filters">

            <!-- CARI NOTIFIKASI -->
            <div class="admin-notif-field admin-notif-search-field">
                <label for="filterCariNotif">Cari Notifikasi</label>

                <div class="admin-notif-search-input">
                    <i class="bi bi-search"></i>
                    <input type="search" id="filterCariNotif" name="search" value="{{ request('search') }}" placeholder="Cari judul atau isi...">
                </div>
            </div>

            <!-- KATEGORI FILTER -->
            <div class="admin-notif-field">
                <label id="filterKategoriLabel">Kategori</label>

                <div class="admin-notif-select" data-notif-select>
                    <input type="hidden" id="filterKategoriNotif" name="kategori" value="{{ request('kategori', '') }}">

                    <button type="button" class="admin-notif-select-button" aria-labelledby="filterKategoriLabel" aria-expanded="false">
                        <span class="admin-notif-select-text">Semua Kategori</span>
                        <i class="bi bi-chevron-down"></i>
                    </button>

                    <div class="admin-notif-select-options">
                        @foreach([
                            '' => 'Semua Kategori',
                            'pengumuman' => 'Pengumuman',
                            'informasi' => 'Informasi',
                            'pengingat' => 'Pengingat',
                            'peringatan' => 'Peringatan'
                        ] as $value => $label)
                            <button type="button" class="admin-notif-select-option" data-value="{{ $value }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- TANGGAL AWAL -->
            <div class="admin-notif-field">
                <label for="tanggalAwalButton">Tanggal Awal</label>

                <div class="admin-notif-date" data-notif-date>
                    <input type="hidden" id="filterTanggalAwal" name="tanggal_awal" value="{{ request('tanggal_awal') }}">

                    <button type="button" id="tanggalAwalButton" class="admin-notif-date-button" aria-expanded="false">
                        <span class="admin-notif-date-text">Pilih Tanggal</span>
                        <i class="bi bi-calendar3"></i>
                    </button>

                    <div class="admin-notif-calendar">
                        <div class="admin-notif-calendar-header">
                            <button type="button" data-month-prev aria-label="Bulan sebelumnya">
                                <i class="bi bi-chevron-left"></i>
                            </button>

                            <strong class="admin-notif-calendar-title"></strong>

                            <button type="button" data-month-next aria-label="Bulan berikutnya">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>

                        <div class="admin-notif-calendar-weekdays">
                            <span>Min</span>
                            <span>Sen</span>
                            <span>Sel</span>
                            <span>Rab</span>
                            <span>Kam</span>
                            <span>Jum</span>
                            <span>Sab</span>
                        </div>

                        <div class="admin-notif-calendar-grid"></div>
                    </div>
                </div>
            </div>

            <!-- TANGGAL AKHIR -->
            <div class="admin-notif-field">
                <label for="tanggalAkhirButton">Tanggal Akhir</label>

                <div class="admin-notif-date" data-notif-date>
                    <input type="hidden" id="filterTanggalAkhir" name="tanggal_akhir" value="{{ request('tanggal_akhir') }}">

                    <button type="button" id="tanggalAkhirButton" class="admin-notif-date-button" aria-expanded="false">
                        <span class="admin-notif-date-text">Pilih Tanggal</span>
                        <i class="bi bi-calendar3"></i>
                    </button>

                    <div class="admin-notif-calendar">
                        <div class="admin-notif-calendar-header">
                            <button type="button" data-month-prev aria-label="Bulan sebelumnya">
                                <i class="bi bi-chevron-left"></i>
                            </button>

                            <strong class="admin-notif-calendar-title"></strong>

                            <button type="button" data-month-next aria-label="Bulan berikutnya">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>

                        <div class="admin-notif-calendar-weekdays">
                            <span>Min</span>
                            <span>Sen</span>
                            <span>Sel</span>
                            <span>Rab</span>
                            <span>Kam</span>
                            <span>Jum</span>
                            <span>Sab</span>
                        </div>

                        <div class="admin-notif-calendar-grid"></div>
                    </div>
                </div>
            </div>

            <!-- TOMBOL FILTER -->
            <div class="admin-notif-filter-actions">
                <button type="submit" class="admin-notif-primary">
                    <i class="bi bi-search"></i>
                    Tampilkan
                </button>

                <a href="{{ route('admin.notifikasi.index') }}" class="admin-notif-secondary">
                    <i class="bi bi-arrow-clockwise"></i>
                    Refresh
                </a>
            </div>

        </form>

        <!-- TABEL -->
        <div class="admin-notif-table-wrap">
            <table class="admin-notif-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul</th>
                        <th>Kategori</th>
                        <th>Penerima</th>
                        <th>Sudah Dibaca</th>
                        <th>Tanggal Kirim</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($notifikasi as $item)
                        <tr>
                            <td class="text-center">{{ $notifikasi->firstItem() + $loop->index }}</td>

                            <td>
                                <div class="admin-notif-title-cell">
                                    <strong>{{ $item->judul }}</strong>
                                    <small>{{ \Illuminate\Support\Str::limit($item->pesan, 75) }}</small>
                                </div>
                            </td>

                            <td class="text-center">
                                <span class="admin-notif-category {{ $item->kategori }}">{{ ucfirst($item->kategori) }}</span>
                            </td>

                            <td class="text-center">{{ $item->penerima_count }}</td>
                            <td class="text-center">{{ $item->jumlah_dibaca }}/{{ $item->penerima_count }}</td>
                            <td class="text-center">{{ $item->created_at?->format('d/m/Y H:i') ?? '-' }}</td>

                            <td class="text-center">
                                <button type="button" class="admin-notif-view" data-view-notif="{{ $item->notifikasi_id }}" title="Detail Notifikasi">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="admin-notif-empty">
                                    <i class="bi bi-inbox"></i>
                                    <strong>Belum ada notifikasi</strong>
                                    <span>Belum ada pesan Admin sesuai filter.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- FOOTER TABEL -->
        <div class="admin-notif-footer">
            <span>
                @if($notifikasi->total())
                    Menampilkan {{ $notifikasi->firstItem() }} sampai {{ $notifikasi->lastItem() }} dari {{ $notifikasi->total() }} notifikasi
                @else
                    Belum ada data notifikasi
                @endif
            </span>

            {{ $notifikasi->links() }}
        </div>

    </div>

    <!-- MODAL KIRIM -->
    <div class="admin-notif-modal" id="kirimNotifikasiModal" role="dialog" aria-modal="true" aria-labelledby="judulKirimModal" aria-hidden="true">
        <div class="admin-notif-modal-overlay"></div>

        <div class="admin-notif-modal-dialog">

            <!-- HEADER -->
            <div class="admin-notif-modal-header">
                <div>
                    <h3 id="judulKirimModal">Kirim Notifikasi</h3>
                    <p>Isi pesan dan pilih siapa yang akan menerima.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.notifikasi.store') }}" id="formKirimNotifikasi" class="admin-notif-modal-form">
                @csrf

                <!-- BODY -->
                <div class="admin-notif-modal-body">

                    <!-- PENERIMA -->
                    <div class="admin-notif-field">
                        <label id="notifTargetLabel">Penerima <b>*</b></label>

                        <div class="admin-notif-select admin-notif-modal-select" data-notif-select>
                            <input type="hidden" id="notifTarget" name="target_penerima" value="{{ old('target_penerima', 'semua') }}">

                            <button type="button" class="admin-notif-select-button" aria-labelledby="notifTargetLabel" aria-expanded="false">
                                <span class="admin-notif-select-text">Semua Member</span>
                                <i class="bi bi-chevron-down"></i>
                            </button>

                            <div class="admin-notif-select-options">
                                @foreach([
                                    'semua' => 'Semua Member',
                                    'siswa' => 'Semua Siswa',
                                    'guru' => 'Semua Guru',
                                    'tertentu' => 'Member Tertentu'
                                ] as $value => $label)
                                    <button type="button" class="admin-notif-select-option" data-value="{{ $value }}">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- MEMBER TERTENTU -->
                    <div class="admin-notif-member-section" id="notifMemberSection" hidden>
                        <div class="admin-notif-field">
                            <label for="cariMemberNotif">Cari Member</label>

                            <div class="admin-notif-search-input">
                                <i class="bi bi-search"></i>
                                <input type="search" id="cariMemberNotif" placeholder="Cari nama, NIS, atau kelas..." autocomplete="off">
                            </div>
                        </div>

                        <div class="admin-notif-member-results" id="hasilCariMember">
                            <div class="admin-notif-member-hint">Cari member yang akan menerima notifikasi.</div>
                        </div>

                        <div class="admin-notif-selected">
                            <strong>Member Dipilih: <span id="jumlahMemberDipilih">0</span></strong>
                            <div id="daftarMemberDipilih"></div>
                        </div>

                        <div id="hiddenMemberIds"></div>
                    </div>

                    <!-- KATEGORI -->
                    <div class="admin-notif-field">
                        <label id="notifKategoriLabel">Kategori <b>*</b></label>

                        <div class="admin-notif-select admin-notif-modal-select" data-notif-select>
                            <input type="hidden" id="notifKategori" name="kategori" value="{{ old('kategori', 'pengumuman') }}">

                            <button type="button" class="admin-notif-select-button" aria-labelledby="notifKategoriLabel" aria-expanded="false">
                                <span class="admin-notif-select-text">Pengumuman</span>
                                <i class="bi bi-chevron-down"></i>
                            </button>

                            <div class="admin-notif-select-options">
                                @foreach([
                                    'pengumuman' => 'Pengumuman',
                                    'informasi' => 'Informasi',
                                    'pengingat' => 'Pengingat',
                                    'peringatan' => 'Peringatan'
                                ] as $value => $label)
                                    <button type="button" class="admin-notif-select-option" data-value="{{ $value }}">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- JUDUL -->
                    <div class="admin-notif-field">
                        <label for="notifJudul">Judul Notifikasi <b>*</b></label>
                        <input type="text" id="notifJudul" name="judul" maxlength="200" value="{{ old('judul') }}" placeholder="Masukkan judul notifikasi..." required>
                    </div>

                    <!-- PESAN -->
                    <div class="admin-notif-field">
                        <label for="notifPesan">Isi Pesan <b>*</b></label>
                        <textarea id="notifPesan" name="pesan" rows="5" maxlength="5000" placeholder="Tulis pesan yang ingin dikirim..." required>{{ old('pesan') }}</textarea>
                    </div>

                    <!-- INFORMASI -->
                    <div class="admin-notif-note">
                        <i class="bi bi-info-circle"></i>
                        <span>Notifikasi akan dikirim ke member yang dipilih. Setiap member memiliki status baca masing-masing.</span>
                    </div>

                </div>

                <!-- FOOTER MODAL -->
                <div class="admin-notif-modal-footer">
                    <button type="button" class="admin-notif-secondary" data-close-modal>Tutup</button>

                    <button type="submit" class="admin-notif-primary" id="submitKirimNotif">
                        <i class="bi bi-envelope"></i>
                        Kirim Notifikasi
                    </button>
                </div>

            </form>
        </div>
    </div>

    <!-- MODAL DETAIL -->
    <div class="admin-notif-modal" id="detailNotifikasiModal" role="dialog" aria-modal="true" aria-labelledby="judulDetailNotif" aria-hidden="true">
        <div class="admin-notif-modal-overlay"></div>

        <div class="admin-notif-modal-dialog">

            <!-- HEADER -->
            <div class="admin-notif-modal-header">
                <h3 id="judulDetailNotif">Detail Notifikasi</h3>
            </div>

            <!-- BODY -->
            <div class="admin-notif-modal-body">
                <div class="admin-notif-detail">
                    <span class="admin-notif-category" id="detailNotifKategori"></span>
                    <h4 id="detailNotifJudul">-</h4>
                    <p class="admin-notif-message" id="detailNotifPesan">-</p>

                    <!-- INFORMASI NOTIFIKASI -->
                    <div class="admin-notif-detail-grid">
                        <div>
                            <span>Pengirim</span>
                            <strong id="detailNotifPengirim">-</strong>
                        </div>

                        <div>
                            <span>Tanggal Kirim</span>
                            <strong id="detailNotifTanggal">-</strong>
                        </div>

                        <div>
                            <span>Jumlah Penerima</span>
                            <strong id="detailNotifTotal">0</strong>
                        </div>

                        <div>
                            <span>Sudah Dibaca</span>
                            <strong id="detailNotifDibaca">0</strong>
                        </div>
                    </div>

                    <!-- DAFTAR PENERIMA -->
                    <h4>Daftar Penerima</h4>
                    <div class="admin-notif-recipients" id="detailNotifPenerima"></div>
                </div>
            </div>

            <!-- FOOTER -->
            <div class="admin-notif-modal-footer">
                <button type="button" class="admin-notif-secondary" data-close-modal>Tutup</button>
            </div>

        </div>
    </div>

</div>

@endsection