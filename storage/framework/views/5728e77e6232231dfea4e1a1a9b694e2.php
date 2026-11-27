

<?php $__env->startSection('title', 'Detail Buku'); ?>
<?php $__env->startSection('page-title', 'Detail Buku'); ?>

<?php $__env->startSection('content'); ?>

<?php echo app('Illuminate\Foundation\Vite')(['resources/css/memberKatalog.css', 'resources/js/memberKatalog.js']); ?>

<div class="member-book-detail-page">
    <div class="member-book-detail-card">

        <div class="member-book-detail-top">
            <a href="<?php echo e(route('member.katalog.index')); ?>" class="member-book-back">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali</span>
            </a>
        </div>

        <div class="member-book-detail-content">

            <!-- COVER BUKU -->
            <div class="member-book-detail-cover">
                <?php if($buku->sampul): ?>
                    <img src="<?php echo e(asset('storage/' . $buku->sampul)); ?>" alt="<?php echo e($buku->judul); ?>">
                <?php else: ?>
                    <div class="member-book-detail-placeholder">
                        <i class="bi bi-book"></i>
                    </div>
                <?php endif; ?>
            </div>

            <!-- INFORMASI BUKU -->
            <div class="member-book-detail-info">

                <!-- JUDUL -->
                <div class="member-book-info-row">
                    <span class="member-book-label">Judul Buku</span>
                    <span class="member-book-separator">:</span>
                    <strong><?php echo e($buku->judul); ?></strong>
                </div>

                <!-- KATEGORI -->
                <div class="member-book-info-row">
                    <span class="member-book-label">Kategori</span>
                    <span class="member-book-separator">:</span>
                    <strong class="member-book-category"><?php echo e($buku->kategori->nama_kategori ?? '-'); ?></strong>
                </div>

                <!-- PENGARANG -->
                <div class="member-book-info-row">
                    <span class="member-book-label">Pengarang</span>
                    <span class="member-book-separator">:</span>
                    <strong><?php echo e($buku->pengarang); ?></strong>
                </div>

                <!-- PENERBIT -->
                <div class="member-book-info-row">
                    <span class="member-book-label">Penerbit</span>
                    <span class="member-book-separator">:</span>
                    <strong><?php echo e($buku->penerbit); ?></strong>
                </div>

                <!-- TAHUN TERBIT -->
                <div class="member-book-info-row">
                    <span class="member-book-label">Tahun Terbit</span>
                    <span class="member-book-separator">:</span>
                    <strong><?php echo e($buku->tahun_terbit); ?></strong>
                </div>

                <!-- STOK BUKU -->
                <div class="member-book-info-row">
                    <span class="member-book-label">Stok Buku</span>
                    <span class="member-book-separator">:</span>
                    <div class="member-book-stock">
                        <span class="member-stock-total"><?php echo e($buku->total_stok); ?></span>
                        <strong>Buku</strong>
                    </div>
                </div>

                <!-- STOK TERSEDIA -->
                <div class="member-book-info-row">
                    <span class="member-book-label">Stok Tersedia</span>
                    <span class="member-book-separator">:</span>
                    <div class="member-book-stock">
                        <span class="member-stock-available <?php echo e($buku->stok_tersedia <= 0 ? 'empty' : ''); ?>"><?php echo e($buku->stok_tersedia); ?></span>
                        <strong>Buku</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- STATUS DAN TOMBOL -->
        <div class="member-book-detail-bottom">

            <!-- STATUS BUKU -->
            <div class="member-book-status-card">
                <h3>Status Buku</h3>

                <?php if($buku->stok_tersedia > 0): ?>
                    <div class="member-status-box available">
                        <div class="member-status-title">
                            <i class="bi bi-check-circle"></i>
                            <span>Tersedia</span>
                        </div>
                        <p>Buku ini tersedia dan dapat dipinjam</p>
                    </div>
                <?php else: ?>
                    <div class="member-status-box unavailable">
                        <div class="member-status-title">
                            <i class="bi bi-x-circle"></i>
                            <span>Tidak Tersedia</span>
                        </div>
                        <p>Stok buku sedang habis</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- STATUS PEMINJAMAN SAYA -->
            <div class="member-book-status-card">
                <h3>Status Peminjaman Saya</h3>

                <?php if($statusPeminjaman === 'dipinjam'): ?>
                    <div class="member-status-box loan">
                        <div class="member-status-title">
                            <i class="bi bi-bookmark-check"></i>
                            <span>Sedang Dipinjam</span>
                        </div>
                        <p>Anda sedang meminjam <?php echo e($jumlahMasihDipinjam); ?> eksemplar buku ini.</p>
                    </div>

                <?php elseif($statusPeminjaman === 'terlambat'): ?>
                    <div class="member-status-box loan">
                        <div class="member-status-title">
                            <i class="bi bi-exclamation-circle"></i>
                            <span>Terlambat</span>
                        </div>
                        <p>Anda masih meminjam <?php echo e($jumlahMasihDipinjam); ?> eksemplar buku ini dan peminjamannya berstatus terlambat.</p>
                    </div>

                <?php elseif($statusPeminjaman === 'menunggu'): ?>
                    <div class="member-status-box loan">
                        <div class="member-status-title">
                            <i class="bi bi-clock"></i>
                            <span>Menunggu</span>
                        </div>
                        <p>Pengajuan buku ini sedang menunggu proses dari Admin.</p>
                    </div>

                <?php elseif($statusPeminjaman === 'siap'): ?>
                    <div class="member-status-box loan">
                        <div class="member-status-title">
                            <i class="bi bi-check-circle"></i>
                            <span>Siap Diambil</span>
                        </div>
                        <p>Pengajuan buku ini sudah siap. Silakan ambil buku di perpustakaan.</p>
                    </div>

                <?php else: ?>
                    <div class="member-status-box loan">
                        <div class="member-status-title">
                            <i class="bi bi-info-circle"></i>
                            <span>Belum Dipinjam</span>
                        </div>
                        <p>Anda belum meminjam buku ini</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- TOMBOL PENGAJUAN -->
            <div class="member-book-action">
                <?php if($buku->stok_tersedia > 0): ?>
                    <a href="<?php echo e(route('member.katalog.pengajuan', $buku)); ?>" class="member-book-submit">Ajukan Peminjaman</a>
                <?php else: ?>
                    <button type="button" class="member-book-submit disabled" disabled>Stok Habis</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Aplikasi_peminjaman_buku_paket(PKL)\resources\views/member/katalog/show.blade.php ENDPATH**/ ?>