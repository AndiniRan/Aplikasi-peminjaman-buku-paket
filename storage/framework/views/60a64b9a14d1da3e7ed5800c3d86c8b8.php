

<?php $__env->startSection('title', 'Tambah Pengembalian'); ?>
<?php $__env->startSection('page-title', 'Tambah Pengembalian'); ?>

<?php $__env->startSection('content'); ?>

<?php echo app('Illuminate\Foundation\Vite')(['resources/css/adminPengembalian.css', 'resources/js/adminPengembalian.js']); ?>

<div class="transaksi-form-page" data-form="pengembalian">
    <div class="transaksi-form-card">
        <div class="transaksi-form-title">
            <h2>Pengembalian Buku</h2>
            <p>Silakan pilih transaksi aktif untuk pengembalian buku</p>
        </div>

        <?php if(session('error')): ?>
            <div class="transaksi-alert transaksi-alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <span><?php echo e(session('error')); ?></span>
            </div>
        <?php endif; ?>

        <?php if($errors->any()): ?>
            <div class="transaksi-alert transaksi-alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <span><?php echo e($errors->first()); ?></span>
            </div>
        <?php endif; ?>

        <form action="<?php echo e(route('admin.transaksi.pengembalian.store')); ?>" method="POST" class="transaksi-form" id="formPengembalian"
            data-old-jumlah='<?php echo json_encode(old("jumlah", []), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) ?>'>
            <?php echo csrf_field(); ?>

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
                            <?php $__empty_1 = true; $__currentLoopData = $transaksiAktif; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <?php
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
                                ?>

                                <button type="button"
                                    class="transaksi-custom-select-option <?php echo e(old('transaksi_id', old('peminjaman_id')) == $item->peminjaman_id ? 'active' : ''); ?>"
                                    data-form-select-option
                                    data-value="<?php echo e($item->peminjaman_id); ?>"
                                    data-label="<?php echo e($memberText); ?> - <?php echo e($ringkasanBuku); ?>"
                                    data-role="<?php echo e($role); ?>"
                                    data-search="<?php echo e($searchText); ?>">

                                    <span class="transaksi-option-icon">
                                        <i class="bi <?php echo e($isSiswa ? 'bi-mortarboard' : 'bi-person'); ?>"></i>
                                    </span>

                                    <span class="transaksi-option-info">
                                        <strong class="transaksi-option-main"><?php echo e($namaMember); ?></strong>
                                        <small class="transaksi-option-sub"><?php echo e($identitas); ?></small>

                                        <small class="transaksi-option-book">
                                            <i class="bi bi-book"></i>
                                            <?php echo e($ringkasanBuku); ?>

                                        </small>
                                    </span>

                                    <span class="transaksi-option-role <?php echo e($role); ?>"><?php echo e(ucfirst($role)); ?></span>
                                </button>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <div class="transaksi-return-empty-option">
                                    <i class="bi bi-inbox"></i>
                                    <span>Belum ada peminjaman aktif</span>
                                </div>
                            <?php endif; ?>

                            <div class="transaksi-return-search-empty" id="transaksiSearchEmptyOption" hidden>
                                <i class="bi bi-search"></i>
                                <span>Transaksi tidak ditemukan</span>
                            </div>
                        </div>
                    </div>

                    <!-- SELECT ASLI UNTUK FORM DAN DATA BUKU -->
                    <select name="transaksi_id" id="transaksi_id" class="transaksi-hidden-select" required>
                        <option value="">Pilih Transaksi Aktif</option>

                        <?php $__currentLoopData = $transaksiAktif; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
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
                            ?>

                            <option value="<?php echo e($item->peminjaman_id); ?>"
                                data-member="<?php echo e($item->user?->name ?? '-'); ?>"
                                data-buku="<?php echo e($ringkasanBuku); ?>"
                                data-pinjam="<?php echo e($item->tanggal_pinjam ? \Carbon\Carbon::parse($item->tanggal_pinjam)->format('Y-m-d') : ''); ?>"
                                data-jatuh-tempo="<?php echo e($item->tanggal_jatuh_tempo ? \Carbon\Carbon::parse($item->tanggal_jatuh_tempo)->format('Y-m-d') : ''); ?>"
                                data-books="<?php echo e(json_encode($daftarBuku, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG)); ?>"
                                <?php if(old('transaksi_id', old('peminjaman_id')) == $item->peminjaman_id): echo 'selected'; endif; ?>>
                                <?php echo e($item->user?->name ?? '-'); ?> - <?php echo e($ringkasanBuku); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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

                    <input type="hidden" name="tanggal_kembali" id="tanggal_kembali" data-date-input value="<?php echo e(old('tanggal_kembali')); ?>">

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
                <a href="<?php echo e(route('admin.transaksi.peminjaman.index')); ?>" class="transaksi-form-btn cancel">Batal</a>
                <button type="submit" class="transaksi-form-btn save" id="savePengembalian">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Aplikasi_peminjaman_buku_paket(PKL)\resources\views/admin/transaksi/pengembalian/create.blade.php ENDPATH**/ ?>