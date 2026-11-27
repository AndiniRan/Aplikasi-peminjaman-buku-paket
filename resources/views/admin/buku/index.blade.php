@extends('layouts.dashboard')

@section('title', 'Data Buku')
@section('page-title', 'Data Buku')

@section('content')

@vite([
    'resources/css/adminBuku.css',
    'resources/js/adminBuku.js',
    'resources/css/adminImportGuide.css',
    'resources/js/adminImportGuide.js'
])

<div class="buku-page">
    <div class="buku-card">
        <div class="buku-title">
            <h2>Daftar seluruh buku yang tersedia</h2>
        </div>

        <div class="buku-main-actions">
            <a href="{{ route('admin.buku.create') }}" class="buku-btn buku-btn-add">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Buku</span>
            </a>

            <form action="{{ route('admin.buku.import') }}" method="POST" enctype="multipart/form-data" id="importForm" class="buku-import-form">
                @csrf
                <input type="file" name="file_excel" id="importFile" accept=".xlsx,.xls,.csv" hidden>

                <button type="button" class="buku-btn buku-btn-import" id="importButton">
                    <i class="bi bi-file-earmark-arrow-up"></i>
                    <span>Import Excel</span>
                </button>
            </form>

            <button type="button" class="import-guide-trigger" data-import-guide-open="importGuideBuku" aria-haspopup="dialog" aria-controls="importGuideBuku" aria-expanded="false">
                <i class="bi bi-info-circle"></i>
                <span>Panduan Import</span>
            </button>

            <a href="{{ route('admin.buku.katalog') }}" class="buku-btn buku-btn-catalog">
                <i class="bi bi-grid"></i>
                <span>Katalog Buku</span>
            </a>
        </div>

        @if(session('success'))
            <div class="buku-alert success">
                <i class="bi bi-check-circle-fill"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="buku-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @error('file_excel')
            <div class="buku-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span>{{ $message }}</span>
            </div>
        @enderror

        <div class="buku-control-row">
            <div class="buku-show-control">
                <span>Show</span>
                <input type="hidden" id="bukuEntries" value="10">

                <div class="entries-filter-select" data-target="bukuEntries">
                    <button type="button" class="entries-filter-button">
                        <span>10</span>
                        <i class="bi bi-chevron-down"></i>
                    </button>

                    <div class="entries-filter-options">
                        <button type="button" data-value="5">5</button>
                        <button type="button" data-value="10" class="active">10</button>
                        <button type="button" data-value="25">25</button>
                        <button type="button" data-value="50">50</button>
                    </div>
                </div>
                <span>entries</span>
            </div>

            <div class="buku-search">
                <i class="bi bi-search"></i>
                <input type="text" id="bukuSearch" placeholder="Cari buku..." autocomplete="off">
            </div>
        </div>

        <div class="buku-table-wrapper">
            <table class="buku-table">
                <thead>
                    <tr>
                        <th class="col-cover">Sampul</th>
                        <th class="col-title">Judul Buku</th>
                        <th class="col-category">Kategori</th>
                        <th class="col-publisher">Penerbit</th>
                        <th class="col-author">Pengarang</th>
                        <th class="col-year">Tahun</th>
                        <th class="col-stock">Total Stok</th>
                        <th class="col-stock">Tersedia</th>
                        <th class="col-action">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($buku as $item)
                        <tr class="buku-row" data-search="{{ strtolower($item->judul . ' ' . $item->kategori->nama_kategori . ' ' . $item->penerbit . ' ' . $item->pengarang . ' ' . $item->tahun_terbit) }}">
                            <td class="buku-cover-cell">
                                @if($item->sampul)
                                    <img src="{{ asset('storage/' . $item->sampul) }}" alt="{{ $item->judul }}" class="buku-cover-image">
                                @else
                                    <div class="buku-cover-placeholder">
                                        <i class="bi bi-book"></i>
                                    </div>
                                @endif
                            </td>

                            <td class="buku-title-cell">
                                {{ $item->judul }}
                            </td>

                            <td class="text-center">
                                <span class="buku-category-badge">
                                    {{ $item->kategori->nama_kategori }}
                                </span>
                            </td>

                            <td>{{ $item->penerbit }}</td>
                            <td>{{ $item->pengarang }}</td>

                            <td class="text-center">
                                {{ $item->tahun_terbit }}
                            </td>

                            <td class="text-center">
                                <span class="stock-total">
                                    {{ $item->total_stok }}
                                </span>
                            </td>

                            <td class="text-center">
                                @if($item->stok_tersedia > 0)
                                    <span class="stock-available">
                                        {{ $item->stok_tersedia }}
                                    </span>
                                @else
                                    <span class="stock-empty">0</span>
                                @endif
                            </td>

                            <td>
                                <div class="buku-actions">
                                    <a href="{{ route('admin.buku.show', $item) }}" class="buku-action-btn view" title="Detail">
                                        <i class="bi bi-eye-fill"></i>
                                    </a>

                                    <a href="{{ route('admin.buku.edit', $item) }}" class="buku-action-btn edit" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <button type="button" class="buku-action-btn delete buku-delete" data-form="deleteBuku{{ $item->id }}" title="Hapus">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </div>

                                <form action="{{ route('admin.buku.destroy', $item) }}" method="POST" id="deleteBuku{{ $item->id }}" class="buku-delete-form">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr id="bukuDatabaseEmpty">
                            <td colspan="9">
                                <div class="buku-empty">
                                    <i class="bi bi-journal-x"></i>
                                    <strong>Belum ada data buku</strong>
                                    <span>Silakan tambahkan buku terlebih dahulu.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse

                    @if($buku->count() > 0)
                        <tr id="bukuSearchEmpty">
                            <td colspan="9">
                                <div class="buku-empty">
                                    <i class="bi bi-search"></i>
                                    <strong>Buku tidak ditemukan</strong>
                                    <span>Coba gunakan kata kunci lainnya.</span>
                                </div>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <div class="buku-footer">
            <div class="buku-info" id="bukuInfo">
                Menampilkan data buku
            </div>

            <div class="buku-pagination" id="bukuPagination"></div>
        </div>
    </div>
</div>

<div class="buku-delete-modal" id="bukuDeleteModal">
    <div class="buku-delete-box">
        <div class="buku-delete-icon">
            <i class="bi bi-trash3"></i>
        </div>

        <h3>Hapus Buku?</h3>
        <p>Data buku yang sudah dihapus tidak dapat dikembalikan.</p>

        <div class="buku-delete-actions">
            <button type="button" class="modal-cancel" id="bukuCancelDelete">
                Batal
            </button>

            <button type="button" class="modal-delete" id="bukuConfirmDelete">
                Hapus
            </button>
        </div>
    </div>
</div>

@include('admin.components.importBuku')

@endsection