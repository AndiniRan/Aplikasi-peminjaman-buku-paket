@extends('layouts.dashboard')

@section('title', 'Keranjang Pengajuan')
@section('page-title', 'Keranjang Pengajuan')

@vite(['resources/css/memberKeranjangPengajuan.css', 'resources/js/memberKeranjangPengajuan.js'])

@section('content')
<div class="keranjang-page">
    <div class="keranjang-card">
        <div class="keranjang-heading">
            <div>
                <h2>Keranjang Pengajuan</h2>
                <p>Periksa buku sebelum mengajukan peminjaman.</p>
            </div>
            <div class="keranjang-count">
                <i class="bi bi-cart-check"></i>
                <span>{{ $totalJudul }} Judul Buku</span>
            </div>
        </div>

        @if(session('success'))
            <div class="keranjang-alert success">
                <i class="bi bi-check-circle"></i>
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="keranjang-alert error">
                <i class="bi bi-exclamation-circle"></i>
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="keranjang-alert error">
                <i class="bi bi-exclamation-circle"></i>
                {{ $errors->first() }}
            </div>
        @endif

        @if($items->isEmpty())
            <div class="keranjang-empty">
                <div class="keranjang-empty-icon">
                    <i class="bi bi-cart"></i>
                </div>

                <h3>Keranjang Masih Kosong</h3>
                <p>Belum ada buku yang ditambahkan. Yuk, cari buku yang ingin dipinjam!</p>

                <a href="{{ route('member.katalog.index') }}" class="keranjang-btn primary">
                    <i class="bi bi-search"></i>
                    Cari Buku
                </a>
            </div>
        @else
            <div class="keranjang-table-wrap">
                <table class="keranjang-table">
                    <thead>
                        <tr>
                            <th class="keranjang-col-no">No</th>
                            <th>Judul Buku</th>
                            <th>Kategori</th>
                            <th>Stok Tersedia</th>
                            <th>Jumlah</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($items as $item)
                            <tr data-cart-row data-book-id="{{ $item['id'] }}" data-stock="{{ $item['stok'] }}" data-update-url="{{ route('member.keranjangPengajuan.ubah', $item['id']) }}">
                                <td class="keranjang-number">{{ $loop->iteration }}</td>

                                <td>
                                    <div class="keranjang-book">
                                        <div class="keranjang-cover">
                                            @if($item['sampul'])
                                                <img src="{{ $item['sampul'] }}" alt="Sampul {{ $item['judul'] }}">
                                            @else
                                                <i class="bi bi-book"></i>
                                            @endif
                                        </div>
                                        <div class="keranjang-book-text">
                                            <strong>{{ $item['judul'] }}</strong>
                                            <span>{{ $item['penerbit'] }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td>{{ $item['kategori'] }}</td>
                                <td>
                                    <span class="keranjang-stock {{ $item['stok'] < 1 ? 'empty' : '' }}">{{ $item['stok'] }} tersedia</span>
                                </td>

                                <td>
                                    <div class="keranjang-quantity">
                                        <button type="button" data-quantity-minus aria-label="Kurangi jumlah">
                                            <i class="bi bi-dash-lg"></i>
                                        </button>
                                        <input type="number" min="1" max="{{ max(1, $item['stok']) }}" value="{{ $item['jumlah'] }}" data-quantity-input>
                                        <button type="button" data-quantity-plus aria-label="Tambah jumlah">
                                            <i class="bi bi-plus-lg"></i>
                                        </button>
                                    </div>
                                    <span class="keranjang-quantity-note" data-quantity-note></span>
                                </td>

                                <td>
                                    <form action="{{ route('member.keranjangPengajuan.hapus', $item['id']) }}" method="POST" class="keranjang-remove-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="keranjang-remove" title="Hapus Buku" aria-label="Hapus buku {{ $item['judul'] }}">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="keranjang-bottom-actions">
                <a href="{{ route('member.katalog.index') }}" class="keranjang-btn add">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Buku
                </a>

                <form action="{{ route('member.keranjangPengajuan.kosongkan') }}" method="POST" id="keranjangClearForm">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="keranjang-btn clear">
                        <i class="bi bi-trash3"></i>
                        Kosongkan
                    </button>
                </form>
            </div>

            <div class="keranjang-summary">
                <div class="keranjang-summary-heading">
                    <i class="bi bi-clipboard-check"></i>
                    <h3>Ringkasan Pengajuan</h3>
                </div>

                <div class="keranjang-summary-row">
                    <span>Total Judul</span>
                    <strong>{{ $totalJudul }}</strong>
                </div>

                <div class="keranjang-summary-row">
                    <span>Total Buku</span>
                    <strong id="keranjangTotalBuku">{{ $totalBuku }}</strong>
                </div>

                <div class="keranjang-info">
                    <i class="bi bi-info-circle"></i>
                    <span>Pengajuan akan diproses admin. Setelah berstatus siap, buku harus diambil sebelum batas waktu berakhir.</span>
                </div>

                <form action="{{ route('member.pengajuan.store') }}" method="POST" id="keranjangAjukanForm">
                    @csrf
                    @foreach($items as $item)
                        <input type="hidden" name="buku_ids[]" value="{{ $item['id'] }}">
                        <input type="hidden" name="jumlah[{{ $item['id'] }}]" value="{{ $item['jumlah'] }}" data-submit-quantity="{{ $item['id'] }}">
                    @endforeach
                    <button type="submit" class="keranjang-btn submit" id="keranjangSubmitButton">
                        <i class="bi bi-clipboard-check"></i>
                        Ajukan Peminjaman
                    </button>
                </form>
            </div>
        @endif
    </div>

    <div class="keranjang-confirm-modal" id="keranjangConfirmModal" role="dialog" aria-modal="true" aria-labelledby="keranjangConfirmTitle" aria-describedby="keranjangConfirmDescription" aria-hidden="true">
        <div class="keranjang-confirm-overlay"></div>

        <div class="keranjang-confirm-dialog">
            <div class="keranjang-confirm-icon">
                <i class="bi bi-trash3"></i>
            </div>

            <h3 id="keranjangConfirmTitle">Hapus Buku?</h3>
            <p class="keranjang-confirm-description" id="keranjangConfirmDescription">Yakin ingin menghapus buku ini dari keranjang?</p>

            <div class="keranjang-confirm-info">
                <i class="bi bi-info-circle"></i>
                <span id="keranjangConfirmInfo">Buku yang dihapus tidak akan ikut dalam pengajuan peminjaman.</span>
            </div>

            <div class="keranjang-confirm-actions">
                <button type="button" class="keranjang-confirm-back" id="keranjangConfirmBack">
                    <i class="bi bi-arrow-left"></i>
                    Kembali
                </button>
                
                <button type="button" class="keranjang-confirm-submit" id="keranjangConfirmSubmit">
                    <i class="bi bi-trash3"></i>
                    <span id="keranjangConfirmSubmitText">Ya, Hapus</span>
                </button>
            </div>
        </div>
    </div>
</div>

@endsection