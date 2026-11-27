

<?php $__env->startSection('title', 'Keranjang Pengajuan'); ?>
<?php $__env->startSection('page-title', 'Keranjang Pengajuan'); ?>

<?php echo app('Illuminate\Foundation\Vite')(['resources/css/memberKeranjangPengajuan.css', 'resources/js/memberKeranjangPengajuan.js']); ?>

<?php $__env->startSection('content'); ?>
<div class="keranjang-page">
    <div class="keranjang-card">
        <div class="keranjang-heading">
            <div>
                <h2>Keranjang Pengajuan</h2>
                <p>Periksa buku sebelum mengajukan peminjaman.</p>
            </div>
            <div class="keranjang-count">
                <i class="bi bi-cart-check"></i>
                <span><?php echo e($totalJudul); ?> Judul Buku</span>
            </div>
        </div>

        <?php if(session('success')): ?>
            <div class="keranjang-alert success">
                <i class="bi bi-check-circle"></i>
                <?php echo e(session('success')); ?>

            </div>
        <?php endif; ?>

        <?php if(session('error')): ?>
            <div class="keranjang-alert error">
                <i class="bi bi-exclamation-circle"></i>
                <?php echo e(session('error')); ?>

            </div>
        <?php endif; ?>

        <?php if($errors->any()): ?>
            <div class="keranjang-alert error">
                <i class="bi bi-exclamation-circle"></i>
                <?php echo e($errors->first()); ?>

            </div>
        <?php endif; ?>

        <?php if($items->isEmpty()): ?>
            <div class="keranjang-empty">
                <div class="keranjang-empty-icon">
                    <i class="bi bi-cart"></i>
                </div>

                <h3>Keranjang Masih Kosong</h3>
                <p>Belum ada buku yang ditambahkan. Yuk, cari buku yang ingin dipinjam!</p>

                <a href="<?php echo e(route('member.katalog.index')); ?>" class="keranjang-btn primary">
                    <i class="bi bi-search"></i>
                    Cari Buku
                </a>
            </div>
        <?php else: ?>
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
                        <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr data-cart-row data-book-id="<?php echo e($item['id']); ?>" data-stock="<?php echo e($item['stok']); ?>" data-update-url="<?php echo e(route('member.keranjangPengajuan.ubah', $item['id'])); ?>">
                                <td class="keranjang-number"><?php echo e($loop->iteration); ?></td>

                                <td>
                                    <div class="keranjang-book">
                                        <div class="keranjang-cover">
                                            <?php if($item['sampul']): ?>
                                                <img src="<?php echo e($item['sampul']); ?>" alt="Sampul <?php echo e($item['judul']); ?>">
                                            <?php else: ?>
                                                <i class="bi bi-book"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="keranjang-book-text">
                                            <strong><?php echo e($item['judul']); ?></strong>
                                            <span><?php echo e($item['penerbit']); ?></span>
                                        </div>
                                    </div>
                                </td>

                                <td><?php echo e($item['kategori']); ?></td>
                                <td>
                                    <span class="keranjang-stock <?php echo e($item['stok'] < 1 ? 'empty' : ''); ?>"><?php echo e($item['stok']); ?> tersedia</span>
                                </td>

                                <td>
                                    <div class="keranjang-quantity">
                                        <button type="button" data-quantity-minus aria-label="Kurangi jumlah">
                                            <i class="bi bi-dash-lg"></i>
                                        </button>
                                        <input type="number" min="1" max="<?php echo e(max(1, $item['stok'])); ?>" value="<?php echo e($item['jumlah']); ?>" data-quantity-input>
                                        <button type="button" data-quantity-plus aria-label="Tambah jumlah">
                                            <i class="bi bi-plus-lg"></i>
                                        </button>
                                    </div>
                                    <span class="keranjang-quantity-note" data-quantity-note></span>
                                </td>

                                <td>
                                    <form action="<?php echo e(route('member.keranjangPengajuan.hapus', $item['id'])); ?>" method="POST" class="keranjang-remove-form">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="keranjang-remove" title="Hapus Buku" aria-label="Hapus buku <?php echo e($item['judul']); ?>">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>

            <div class="keranjang-bottom-actions">
                <a href="<?php echo e(route('member.katalog.index')); ?>" class="keranjang-btn add">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Buku
                </a>

                <form action="<?php echo e(route('member.keranjangPengajuan.kosongkan')); ?>" method="POST" id="keranjangClearForm">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('DELETE'); ?>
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
                    <strong><?php echo e($totalJudul); ?></strong>
                </div>

                <div class="keranjang-summary-row">
                    <span>Total Buku</span>
                    <strong id="keranjangTotalBuku"><?php echo e($totalBuku); ?></strong>
                </div>

                <div class="keranjang-info">
                    <i class="bi bi-info-circle"></i>
                    <span>Pengajuan akan diproses admin. Setelah berstatus siap, buku harus diambil sebelum batas waktu berakhir.</span>
                </div>

                <form action="<?php echo e(route('member.pengajuan.store')); ?>" method="POST" id="keranjangAjukanForm">
                    <?php echo csrf_field(); ?>
                    <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <input type="hidden" name="buku_ids[]" value="<?php echo e($item['id']); ?>">
                        <input type="hidden" name="jumlah[<?php echo e($item['id']); ?>]" value="<?php echo e($item['jumlah']); ?>" data-submit-quantity="<?php echo e($item['id']); ?>">
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <button type="submit" class="keranjang-btn submit" id="keranjangSubmitButton">
                        <i class="bi bi-clipboard-check"></i>
                        Ajukan Peminjaman
                    </button>
                </form>
            </div>
        <?php endif; ?>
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

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Aplikasi_peminjaman_buku_paket(PKL)\resources\views/member/keranjangPengajuan/index.blade.php ENDPATH**/ ?>