@extends('layouts.dashboard')

@section('title', 'Ajukan Peminjaman')
@section('page-title', 'Ajukan Peminjaman')

@section('content')

@vite(['resources/css/memberKatalog.css', 'resources/js/memberKatalog.js'])

<div class="member-detail-page">
    <div class="member-detail-card">

        <div class="member-detail-header">
            <h2>Konfirmasi Pengajuan Peminjaman</h2>
            <p>Pastikan data peminjaman sudah benar sebelum diajukan.</p>
        </div>

        @if(session('error'))
            <div class="member-detail-alert error">
                <i class="bi bi-exclamation-circle"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if(session('success'))
            <div class="member-detail-alert success">
                <i class="bi bi-check-circle"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="member-detail-alert error">
                <i class="bi bi-exclamation-circle"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="member-detail-form">

            <!-- {{-- NAMA MEMBER --}} -->
            <div class="member-detail-row">
                <label>Nama Member</label>
                <div class="member-detail-field">
                    <span>{{ auth()->user()->name }}</span>
                    <small>(otomatis)</small>
                </div>
            </div>

            <!-- {{-- KELAS --}} -->
            <div class="member-detail-row">
                <label>Kelas</label>
                <div class="member-detail-field">
                    <span>{{ auth()->user()->kelas ?? '-' }}</span>
                    <small>(otomatis)</small>
                </div>
            </div>

            <!-- {{-- JUDUL BUKU --}} -->
            <div class="member-detail-row">
                <label>Judul Buku</label>
                <div class="member-detail-field">
                    <span>{{ $buku->judul }}</span>
                    <small>(otomatis)</small>
                </div>
            </div>

            <!-- {{-- KATEGORI --}} -->
            <div class="member-detail-row">
                <label>Kategori</label>
                <div class="member-detail-field">
                    <span>{{ $buku->kategori?->nama_kategori ?? '-' }}</span>
                    <small>(otomatis)</small>
                </div>
            </div>

            <!-- {{-- STOK TERSEDIA --}} -->
            <div class="member-detail-row member-detail-gap">
                <label>Stok Tersedia</label>
                <div class="member-detail-field readonly">
                    <span>{{ $buku->stok_tersedia }}</span>
                    <small>(readonly)</small>
                </div>
            </div>

            <!-- {{-- JUMLAH BUKU --}} -->
            <div class="member-detail-row member-jumlah-row">
                <label for="jumlahBukuPengajuan">Jumlah Buku</label>
                <div class="member-jumlah-container">
                    <div class="member-jumlah-control" data-stok="{{ (int) $buku->stok_tersedia }}">

                        <button type="button" class="member-jumlah-btn" id="kurangiJumlahBuku" aria-label="Kurangi jumlah buku">
                            <i class="bi bi-dash-lg"></i>
                        </button>

                        <input type="number" id="jumlahBukuPengajuan" value="{{ old('jumlah_buku', 1) }}" min="1" max="{{ max(1, (int) $buku->stok_tersedia) }}" step="1" inputmode="numeric" @disabled($buku->stok_tersedia < 1)>

                        <button type="button" class="member-jumlah-btn" id="tambahJumlahBuku" aria-label="Tambah jumlah buku">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>

                    <span class="member-jumlah-hint" id="jumlahBukuHint">Maksimal {{ $buku->stok_tersedia }} buku</span>
                </div>
            </div>

            <!-- {{-- TANGGAL PENGAJUAN --}} -->
            <div class="member-detail-row">
                <label>Tanggal Pengajuan</label>
                <div class="member-detail-field">
                    <span>{{ now()->format('d-m-Y') }}</span>
                    <small>(otomatis)</small>
                </div>
            </div>

            <!-- {{-- STATUS --}} -->
            <div class="member-detail-row">
                <label>Status</label>
                <div class="member-detail-field readonly">
                    <span>Menunggu</span>
                    <small>(readonly)</small>
                </div>
            </div>
        </div>

        <!-- {{-- FORM AJUKAN LANGSUNG --}} -->
        <!-- {{-- Format multi-buku supaya jumlah diproses controller --}} -->
        <form action="{{ route('member.pengajuan.store') }}" method="POST" id="formAjukanLangsung">
            @csrf
            <input type="hidden" name="buku_ids[]" value="{{ $buku->id }}">
            <input type="hidden" name="jumlah[{{ $buku->id }}]" id="jumlahAjukanLangsung" value="1">
        </form>

        <!-- {{-- FORM TAMBAH KE KERANJANG --}} -->
        <form action="{{ route('member.keranjangPengajuan.tambah') }}" method="POST" id="formTambahKeranjang">
            @csrf
            <input type="hidden" name="buku_id" value="{{ $buku->id }}">
            <input type="hidden" name="jumlah" id="jumlahTambahKeranjang" value="1">
        </form>

        <!-- {{-- TOMBOL AKSI --}} -->
        <div class="member-detail-actions member-konfirmasi-actions">

            <a href="{{ route('member.katalog.show', $buku) }}" class="member-detail-cancel">Batal</a>

            <button type="submit" form="formTambahKeranjang" class="member-detail-cart" id="btnTambahKeranjang" @disabled($buku->stok_tersedia < 1)>
                <i class="bi bi-cart-plus"></i>
                <span>Tambah ke Keranjang</span>
            </button>

            <button type="submit" form="formAjukanLangsung" class="member-detail-submit" id="btnAjukanLangsung" @disabled($buku->stok_tersedia < 1)>
                Ajukan
            </button>
        </div>

        @if($buku->stok_tersedia < 1)
            <p class="member-konfirmasi-stok-habis">
                <i class="bi bi-exclamation-circle"></i>
                Stok buku sedang habis sehingga belum bisa diajukan.
            </p>
        @endif
    </div>
</div>

@endsection