

<?php $__env->startSection('title', 'Edit Peminjaman'); ?>
<?php $__env->startSection('page-title', 'Edit Peminjaman'); ?>

<?php $__env->startSection('content'); ?>

<?php echo app('Illuminate\Foundation\Vite')(['resources/css/adminPeminjaman.css', 'resources/js/adminPeminjaman.js']); ?>

<?php
    $jumlahLama = $peminjaman->detailPeminjaman
        ->groupBy('buku_id')
        ->map(fn ($detail) => $detail->sum('jumlah'))
        ->all();

    $memberTerpilih = old('user_id', $peminjaman->user_id);
    $bukuTerpilih = old('buku_ids', array_keys($jumlahLama));
    $jumlahTerpilih = old('jumlah', $jumlahLama);
    $tanggalPinjam = old('tanggal_pinjam', $peminjaman->tanggal_pinjam?->format('Y-m-d'));
?>

<div class="transaksi-form-page" data-form="peminjaman">
    <div class="transaksi-form-card">
        <div class="transaksi-form-title">
            <h2>Edit Data Peminjaman Buku</h2>
            <p>Silakan ubah data peminjaman buku pada form di bawah ini</p>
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

        <form action="<?php echo e(route('admin.transaksi.peminjaman.update', $peminjaman)); ?>" method="POST" class="transaksi-form" id="formPeminjamanManual">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>

            <!-- MEMBER -->
            <div class="transaksi-form-row">
                <label>Member</label>

                <div class="transaksi-custom-select" data-form-select data-target="user_id">
                    <button type="button" class="transaksi-custom-select-button" data-form-select-button>
                        <span data-form-select-text>Pilih Member</span>
                        <i class="bi bi-chevron-down"></i>
                    </button>

                    <div class="transaksi-custom-select-menu">
                        <div class="transaksi-select-toolbar">
                            <div class="transaksi-select-search">
                                <i class="bi bi-search"></i>
                                <input type="text" data-select-search placeholder="Cari nama, NIS, email, kelas..." autocomplete="off" aria-label="Cari member">
                            </div>

                            <div class="transaksi-role-filter">
                                <button type="button" class="active" data-role-filter="">Semua</button>
                                <button type="button" data-role-filter="siswa">Siswa</button>
                                <button type="button" data-role-filter="guru">Guru</button>
                            </div>
                        </div>

                        <div class="transaksi-select-options" data-select-options>
                            <?php $__currentLoopData = $member; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $isSiswa = $item->role === 'siswa';
                                    $identitas = $isSiswa ? 'NIS: ' . ($item->nis ?? '-') : ($item->email ?? '-');
                                    $memberText = $item->name . ' - ' . $identitas;
                                ?>

                                <button type="button"
                                    class="transaksi-custom-select-option <?php echo e($memberTerpilih == $item->id ? 'active' : ''); ?>"
                                    data-form-select-option
                                    data-value="<?php echo e($item->id); ?>"
                                    data-label="<?php echo e($memberText); ?>"
                                    data-role="<?php echo e($item->role); ?>"
                                    data-search="<?php echo e($item->name); ?> <?php echo e($item->nis ?? ''); ?> <?php echo e($item->email ?? ''); ?> <?php echo e($item->kelas ?? ''); ?> <?php echo e($item->role); ?>">

                                    <span class="transaksi-option-icon">
                                        <i class="bi <?php echo e($isSiswa ? 'bi-mortarboard' : 'bi-person'); ?>"></i>
                                    </span>

                                    <span class="transaksi-option-info">
                                        <strong><?php echo e($item->name); ?></strong>
                                        <small>
                                            <?php echo e($identitas); ?>


                                            <?php if($isSiswa): ?>
                                                • Kelas <?php echo e($item->kelas ?? '-'); ?>

                                            <?php endif; ?>
                                        </small>
                                    </span>

                                    <span class="transaksi-option-role <?php echo e($item->role); ?>">
                                        <?php echo e(ucfirst($item->role)); ?>

                                    </span>
                                </button>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                            <div class="transaksi-select-empty" data-select-empty hidden>
                                <i class="bi bi-search"></i>
                                <span>Member tidak ditemukan.</span>
                            </div>
                        </div>
                    </div>

                    <select name="user_id" id="user_id" class="transaksi-hidden-select" required>
                        <option value="">Pilih Member</option>

                        <?php $__currentLoopData = $member; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($item->id); ?>" <?php if($memberTerpilih == $item->id): echo 'selected'; endif; ?>>
                                <?php echo e($item->name); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
            </div>

            <!-- BUKU -->
            <div class="transaksi-form-row">
                <label>Buku</label>

                <div class="transaksi-book-picker">
                    <div class="transaksi-custom-select" data-form-select data-target="buku_id">
                        <button type="button" class="transaksi-custom-select-button" data-form-select-button>
                            <span data-form-select-text>Pilih Buku</span>
                            <i class="bi bi-chevron-down"></i>
                        </button>

                        <div class="transaksi-custom-select-menu">
                            <div class="transaksi-select-toolbar">
                                <div class="transaksi-select-search">
                                    <i class="bi bi-search"></i>
                                    <input type="text" data-select-search placeholder="Cari judul atau penerbit..." autocomplete="off" aria-label="Cari buku">
                                </div>

                                <div class="transaksi-category-filter">
                                    <i class="bi bi-funnel"></i>

                                    <select data-category-filter aria-label="Filter kategori buku">
                                        <option value="">Semua Kategori</option>

                                        <?php $__currentLoopData = $buku->pluck('kategori.nama_kategori')->filter()->unique()->sort(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kategori): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($kategori); ?>"><?php echo e($kategori); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>

                                    <i class="bi bi-chevron-down"></i>
                                </div>
                            </div>

                            <div class="transaksi-select-options" data-select-options>
                                <?php $__currentLoopData = $buku; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $kategori = $item->kategori?->nama_kategori ?? '-';
                                        $stokUntukEdit = $item->stok_tersedia + ($jumlahLama[$item->id] ?? 0);
                                    ?>

                                    <?php if($stokUntukEdit > 0): ?>
                                        <button type="button"
                                            class="transaksi-custom-select-option"
                                            data-form-select-option
                                            data-value="<?php echo e($item->id); ?>"
                                            data-label="<?php echo e($item->judul); ?>"
                                            data-category="<?php echo e($kategori); ?>"
                                            data-search="<?php echo e($item->judul); ?> <?php echo e($kategori); ?> <?php echo e($item->penerbit); ?>">

                                            <span class="transaksi-option-icon book">
                                                <i class="bi bi-book"></i>
                                            </span>

                                            <span class="transaksi-option-info">
                                                <strong><?php echo e($item->judul); ?></strong>
                                                <small><?php echo e($kategori); ?> • <?php echo e($item->penerbit ?? '-'); ?></small>
                                            </span>

                                            <span class="transaksi-option-stock">
                                                Stok: <?php echo e($stokUntukEdit); ?>

                                            </span>
                                        </button>
                                    <?php endif; ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                                <div class="transaksi-select-empty" data-select-empty hidden>
                                    <i class="bi bi-search"></i>
                                    <span>Buku tidak ditemukan.</span>
                                </div>
                            </div>
                        </div>

                        <select id="buku_id" class="transaksi-hidden-select">
                            <option value="" data-stock="0">Pilih Buku</option>

                            <?php $__currentLoopData = $buku; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $stokUntukEdit = $item->stok_tersedia + ($jumlahLama[$item->id] ?? 0);
                                ?>

                                <?php if($stokUntukEdit > 0): ?>
                                    <option value="<?php echo e($item->id); ?>"
                                        data-stock="<?php echo e($stokUntukEdit); ?>"
                                        data-judul="<?php echo e($item->judul); ?>"
                                        data-kategori="<?php echo e($item->kategori?->nama_kategori ?? '-'); ?>">
                                        <?php echo e($item->judul); ?>

                                    </option>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <button type="button" class="transaksi-add-book-btn" id="tambahBukuPeminjaman">
                        <i class="bi bi-plus-lg"></i>
                        Tambah
                    </button>
                </div>
            </div>

            <!-- STOK TERSEDIA -->
            <div class="transaksi-form-row">
                <label>Stok Tersedia</label>

                <div class="transaksi-readonly">
                    <input type="text" id="stokTersedia" value="0" readonly>
                    <span>(readonly)</span>
                </div>
            </div>

            <!-- DAFTAR BUKU -->
            <div class="transaksi-form-row transaksi-book-list-row">
                <label>Daftar Buku</label>

                <div class="transaksi-selected-books">
                    <div class="transaksi-selected-table-wrapper">
                        <table class="transaksi-selected-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Judul Buku</th>
                                    <th>Stok</th>
                                    <th>Jumlah</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody id="daftarBukuPeminjaman">
                                <tr>
                                    <td colspan="5">
                                        <div class="transaksi-selected-empty">
                                            <i class="bi bi-journal-bookmark"></i>
                                            <strong>Belum ada buku dipilih</strong>
                                            <span>Tambahkan buku yang akan dipinjam.</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="transaksi-selected-footer">
                        <span id="jumlahJudulPeminjaman">0 judul buku</span>
                        <strong>Total: <span id="totalBukuPeminjaman">0</span> buku</strong>
                    </div>

                    <p class="transaksi-book-error" id="pesanBukuPeminjaman" role="alert" hidden></p>
                </div>
            </div>

            <!-- TANGGAL PINJAM -->
            <div class="transaksi-form-row">
                <label>Tanggal Pinjam</label>

                <div class="transaksi-custom-date" data-date-picker>
                    <input type="text" class="transaksi-custom-date-display" data-date-display placeholder="DD/MM/YYYY" readonly>

                    <button type="button" class="transaksi-custom-date-button" data-date-button aria-label="Pilih tanggal">
                        <i class="bi bi-calendar3"></i>
                    </button>

                    <input type="hidden" name="tanggal_pinjam" id="tanggal_pinjam" data-date-input value="<?php echo e($tanggalPinjam); ?>">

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

            <!-- JATUH TEMPO -->
            <div class="transaksi-form-row">
                <label>Jatuh Tempo</label>

                <div class="transaksi-readonly">
                    <input type="text" id="jatuhTempoPreview" value="<?php echo e($peminjaman->tanggal_jatuh_tempo?->format('d-m-Y') ?? '00-00-0000'); ?>" readonly>
                    <span>(otomatis)</span>
                </div>
            </div>

            <!-- STATUS -->
            <div class="transaksi-form-row">
                <label>Status</label>

                <div class="transaksi-readonly">
                    <input type="text" id="statusPeminjamanPreview" value="<?php echo e($peminjaman->status === 'terlambat' ? 'Terlambat' : 'Dipinjam'); ?>" readonly>
                    <span>(otomatis)</span>
                </div>
            </div>

            <!-- DATA BUKU TERPILIH -->
            <?php
                $dataBukuPeminjaman = [
                    'buku_ids' => $bukuTerpilih,
                    'jumlah' => $jumlahTerpilih,
                ];
            ?>

            <script type="application/json" id="dataBukuPeminjaman">
                <?php echo json_encode($dataBukuPeminjaman, 15, 512) ?>
            </script>

            <!-- ACTION -->
            <div class="transaksi-form-actions">
                <a href="<?php echo e(route('admin.transaksi.peminjaman.index')); ?>" class="transaksi-form-btn cancel">
                    Batal
                </a>

                <button type="submit" class="transaksi-form-btn save" id="simpanPeminjamanManual">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Aplikasi_peminjaman_buku_paket(PKL)\resources\views/admin/transaksi/peminjaman/edit.blade.php ENDPATH**/ ?>