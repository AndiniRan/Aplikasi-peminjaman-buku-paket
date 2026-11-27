<?php

use Illuminate\Support\Facades\Route;

use App\Models\Buku;
use App\Models\Kategori;

// Controller Admin
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\BukuController;
use App\Http\Controllers\Admin\MemberGuruController;
use App\Http\Controllers\Admin\MemberSiswaController;
use App\Http\Controllers\Admin\PengajuanController;
use App\Http\Controllers\Admin\PeminjamanController;
use App\Http\Controllers\Admin\PengembalianController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\NotifikasiController;

// Controller Member
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\Member\KatalogController as MemberKatalogController;
use App\Http\Controllers\Member\PengajuanController as MemberPengajuanController;
use App\Http\Controllers\Member\KeranjangPengajuanController as MemberKeranjangPengajuanController;
use App\Http\Controllers\Member\RiwayatPeminjamanController as MemberRiwayatPeminjamanController;
use App\Http\Controllers\Member\ProfileController as MemberProfileController;
use App\Http\Controllers\Member\NotifikasiController as MemberNotifikasiController;

// Landing Page
Route::get('/', function () {
    $books = Buku::with('kategori')
        ->orderBy('judul')
        ->take(4)
        ->get();

    return view('landing.landingPage', compact('books'));
})->name('landing.landingPage');

// Katalog Publik
Route::get('/katalog', function () {
    $buku = Buku::with('kategori')
        ->orderBy('judul', 'asc')
        ->get();

    $kategori = Kategori::orderBy('nama_kategori', 'asc')->get();

    return view('landing.katalog', compact('buku', 'kategori'));
})->name('landing.katalog');

// Route Admin
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard Admin
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/statistik', [DashboardController::class, 'statistik'])->name('dashboard.statistik');

        // Data Kategori
        Route::resource('kategori', KategoriController::class);

        // Data Buku
        Route::get('/buku/katalog', [BukuController::class, 'katalog'])->name('buku.katalog');
        Route::post('/buku/import', [BukuController::class, 'import'])->name('buku.import');
        Route::resource('buku', BukuController::class);

        // Member Guru
        Route::resource('member/guru', MemberGuruController::class)
            ->except('show')
            ->names('member.guru');

        Route::post('/member/guru/import', [MemberGuruController::class, 'import'])->name('member.guru.import');

        // Member Siswa
        Route::resource('member/siswa', MemberSiswaController::class)
            ->except('show')
            ->names('member.siswa');

        Route::post('/member/siswa/import', [MemberSiswaController::class, 'import'])->name('member.siswa.import');

        // Pengajuan Peminjaman Admin
        Route::get('/pengajuan', [PengajuanController::class, 'index'])->name('pengajuan.index');
        Route::patch('/pengajuan/{pengajuan}/siap', [PengajuanController::class, 'siap'])->name('pengajuan.siap');
        Route::patch('/pengajuan/{pengajuan}/tolak', [PengajuanController::class, 'tolak'])->name('pengajuan.tolak');
        Route::patch('/pengajuan/{pengajuan}/diambil', [PengajuanController::class, 'diambil'])->name('pengajuan.diambil');

        // Transaksi Peminjaman Admin
        Route::get('/transaksi/peminjaman', [PeminjamanController::class, 'index'])->name('transaksi.peminjaman.index');
        Route::get('/transaksi/peminjaman/tambah', [PeminjamanController::class, 'create'])->name('transaksi.peminjaman.create');
        Route::post('/transaksi/peminjaman', [PeminjamanController::class, 'store'])->name('transaksi.peminjaman.store');

        // Transaksi Pengembalian Admin
        Route::get('/transaksi/pengembalian/create', [PengembalianController::class, 'create'])->name('transaksi.pengembalian.create');
        Route::post('/transaksi/pengembalian', [PengembalianController::class, 'store'])->name('transaksi.pengembalian.store');

        // Laporan Admin
        Route::prefix('laporan')
            ->name('laporan.')
            ->group(function () {

                // Laporan Peminjaman
                Route::get('/peminjaman', [LaporanController::class, 'peminjaman'])->name('peminjaman');
                Route::get('/peminjaman/export/excel', [LaporanController::class, 'exportPeminjamanExcel'])->name('peminjaman.export.excel');
                Route::get('/peminjaman/export/pdf', [LaporanController::class, 'exportPeminjamanPdf'])->name('peminjaman.export.pdf');

                // Laporan Pengembalian
                Route::get('/pengembalian', [LaporanController::class, 'pengembalian'])->name('pengembalian');
                Route::get('/pengembalian/export/excel', [LaporanController::class, 'exportPengembalianExcel'])->name('pengembalian.export.excel');
                Route::get('/pengembalian/export/pdf', [LaporanController::class, 'exportPengembalianPdf'])->name('pengembalian.export.pdf');

                // Laporan Buku
                Route::get('/buku', [LaporanController::class, 'buku'])->name('buku');
                Route::get('/buku/export/excel', [LaporanController::class, 'exportBukuExcel'])->name('buku.export.excel');
                Route::get('/buku/export/pdf', [LaporanController::class, 'exportBukuPdf'])->name('buku.export.pdf');

                // Laporan Member
                Route::get('/member', [LaporanController::class, 'member'])->name('member');
                Route::get('/member/export/excel', [LaporanController::class, 'exportMemberExcel'])->name('member.export.excel');
                Route::get('/member/export/pdf', [LaporanController::class, 'exportMemberPdf'])->name('member.export.pdf');
            });

        // Manajemen Notifikasi Admin
        Route::prefix('notifikasi')
            ->name('notifikasi.')
            ->controller(NotifikasiController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/cari-member', 'cariMember')->name('cari-member');
                Route::post('/', 'store')->name('store');
                Route::get('/{notifikasi}', 'show')->whereNumber('notifikasi')->name('show');
            });

        // Profile Admin
        Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    });

// Route Member
Route::middleware(['auth'])
    ->prefix('member')
    ->name('member.')
    ->group(function () {

        // Dashboard Member
        Route::get('/dashboard', [MemberDashboardController::class, 'index'])->name('dashboard');

        // Katalog Member
        Route::get('/katalog', [MemberKatalogController::class, 'index'])->name('katalog.index');
        Route::get('/katalog/{buku}', [MemberKatalogController::class, 'show'])->name('katalog.show');
        Route::get('/katalog/{buku}/pengajuan', [MemberKatalogController::class, 'pengajuan'])->name('katalog.pengajuan');

        // Keranjang Pengajuan Member
        Route::prefix('keranjang-pengajuan')
            ->name('keranjangPengajuan.')
            ->controller(MemberKeranjangPengajuanController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/tambah', 'tambah')->name('tambah');
                Route::patch('/{bukuId}/ubah', 'ubah')->whereNumber('bukuId')->name('ubah');
                Route::delete('/{bukuId}/hapus', 'hapus')->whereNumber('bukuId')->name('hapus');
                Route::delete('/kosongkan', 'kosongkan')->name('kosongkan');
            });

        // Pengajuan Peminjaman Member
        Route::get('/pengajuan', [MemberPengajuanController::class, 'index'])->name('pengajuan.index');
        Route::get('/pengajuan/buku/{buku}', [MemberPengajuanController::class, 'create'])->name('pengajuan.create');
        Route::post('/pengajuan', [MemberPengajuanController::class, 'store'])->name('pengajuan.store');
        Route::patch('/pengajuan/{pengajuan}/batalkan', [MemberPengajuanController::class, 'batalkan'])->name('pengajuan.batalkan');

        // Riwayat Peminjaman Member
        Route::get('/riwayat-peminjaman', [MemberRiwayatPeminjamanController::class, 'index'])->name('riwayat.index');

        // Notifikasi Member
        Route::prefix('notifikasi')
            ->name('notifikasi.')
            ->controller(MemberNotifikasiController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/baca-semua', 'bacaSemua')->name('baca-semua');
                Route::post('/{id}/baca', 'baca')->whereNumber('id')->name('baca');
                Route::get('/{id}', 'show')->whereNumber('id')->name('show');
            });

        // Profile Member
        Route::get('/profile', [MemberProfileController::class, 'index'])->name('profile.index');
        Route::put('/profile', [MemberProfileController::class, 'updatePhoto'])->name('profile.update');
    });

// Authentication
require __DIR__ . '/auth.php';