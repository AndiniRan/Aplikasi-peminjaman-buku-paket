

<?php $__env->startSection('title', 'Ajukan Peminjaman'); ?>
<?php $__env->startSection('page-title', 'Ajukan Peminjaman'); ?>

<?php $__env->startSection('content'); ?>

<?php echo app('Illuminate\Foundation\Vite')(['resources/css/memberKatalog.css', 'resources/js/memberKatalog.js']); ?>

<div class="member-detail-page">
    <div class="member-detail-card">

        <div class="member-detail-header">
            <h2>Konfirmasi Pengajuan Peminjaman</h2>
            <p>Pastikan data peminjaman sudah benar sebelum diajukan.</p>
        </div>

        <?php if(session('error')): ?>
            <div class="member-detail-alert error">
                <i class="bi bi-exclamation-circle"></i>
                <span><?php echo e(session('error')); ?></span>
            </div>
        <?php endif; ?>

        <?php if(session('success')): ?>
            <div class="member-detail-alert success">
                <i class="bi bi-check-circle"></i>
                <span><?php echo e(session('success')); ?></span>
            </div>
        <?php endif; ?>

        <?php if($errors->any()): ?>
            <div class="member-detail-alert error">
                <i class="bi bi-exclamation-circle"></i>
                <span><?php echo e($errors->first()); ?></span>
            </div>
        <?php endif; ?>

        <div class="member-detail-form">

            <!--  -->
            <div class="member-detail-row">
                <label>Nama Member</label>
                <div class="member-detail-field">
                    <span><?php echo e(auth()->user()->name); ?></span>
                    <small>(otomatis)</small>
                </div>
            </div>

            <!--  -->
            <div class="member-detail-row">
                <label>Kelas</label>
                <div class="member-detail-field">
                    <span><?php echo e(auth()->user()->kelas ?? '-'); ?></span>
                    <small>(otomatis)</small>
                </div>
            </div>

            <!--  -->
            <div class="member-detail-row">
                <label>Judul Buku</label>
                <div class="member-detail-field">
                    <span><?php echo e($buku->judul); ?></span>
                    <small>(otomatis)</small>
                </div>
            </div>

            <!--  -->
            <div class="member-detail-row">
                <label>Kategori</label>
                <div class="member-detail-field">
                    <span><?php echo e($buku->kategori?->nama_kategori ?? '-'); ?></span>
                    <small>(otomatis)</small>
                </div>
            </div>

            <!--  -->
            <div class="member-detail-row member-detail-gap">
                <label>Stok Tersedia</label>
                <div class="member-detail-field readonly">
                    <span><?php echo e($buku->stok_tersedia); ?></span>
                    <small>(readonly)</small>
                </div>
            </div>

            <!--  -->
            <div class="member-detail-row member-jumlah-row">
                <label for="jumlahBukuPengajuan">Jumlah Buku</label>
                <div class="member-jumlah-container">
                    <div class="member-jumlah-control" data-stok="<?php echo e((int) $buku->stok_tersedia); ?>">

                        <button type="button" class="member-jumlah-btn" id="kurangiJumlahBuku" aria-label="Kurangi jumlah buku">
                            <i class="bi bi-dash-lg"></i>
                        </button>

                        <input type="number" id="jumlahBukuPengajuan" value="<?php echo e(old('jumlah_buku', 1)); ?>" min="1" max="<?php echo e(max(1, (int) $buku->stok_tersedia)); ?>" step="1" inputmode="numeric" <?php if($buku->stok_tersedia < 1): echo 'disabled'; endif; ?>>

                        <button type="button" class="member-jumlah-btn" id="tambahJumlahBuku" aria-label="Tambah jumlah buku">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>

                    <span class="member-jumlah-hint" id="jumlahBukuHint">Maksimal <?php echo e($buku->stok_tersedia); ?> buku</span>
                </div>
            </div>

            <!--  -->
            <div class="member-detail-row">
                <label>Tanggal Pengajuan</label>
                <div class="member-detail-field">
                    <span><?php echo e(now()->format('d-m-Y')); ?></span>
                    <small>(otomatis)</small>
                </div>
            </div>

            <!--  -->
            <div class="member-detail-row">
                <label>Status</label>
                <div class="member-detail-field readonly">
                    <span>Menunggu</span>
                    <small>(readonly)</small>
                </div>
            </div>
        </div>

        <!--  -->
        <!--  -->
        <form action="<?php echo e(route('member.pengajuan.store')); ?>" method="POST" id="formAjukanLangsung">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="buku_ids[]" value="<?php echo e($buku->id); ?>">
            <input type="hidden" name="jumlah[<?php echo e($buku->id); ?>]" id="jumlahAjukanLangsung" value="1">
        </form>

        <!--  -->
        <form action="<?php echo e(route('member.keranjangPengajuan.tambah')); ?>" method="POST" id="formTambahKeranjang">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="buku_id" value="<?php echo e($buku->id); ?>">
            <input type="hidden" name="jumlah" id="jumlahTambahKeranjang" value="1">
        </form>

        <!--  -->
        <div class="member-detail-actions member-konfirmasi-actions">

            <a href="<?php echo e(route('member.katalog.show', $buku)); ?>" class="member-detail-cancel">Batal</a>

            <button type="submit" form="formTambahKeranjang" class="member-detail-cart" id="btnTambahKeranjang" <?php if($buku->stok_tersedia < 1): echo 'disabled'; endif; ?>>
                <i class="bi bi-cart-plus"></i>
                <span>Tambah ke Keranjang</span>
            </button>

            <button type="submit" form="formAjukanLangsung" class="member-detail-submit" id="btnAjukanLangsung" <?php if($buku->stok_tersedia < 1): echo 'disabled'; endif; ?>>
                Ajukan
            </button>
        </div>

        <?php if($buku->stok_tersedia < 1): ?>
            <p class="member-konfirmasi-stok-habis">
                <i class="bi bi-exclamation-circle"></i>
                Stok buku sedang habis sehingga belum bisa diajukan.
            </p>
        <?php endif; ?>
    </div>
</div>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Aplikasi_peminjaman_buku_paket(PKL)\resources\views/member/katalog/pengajuan.blade.php ENDPATH**/ ?>