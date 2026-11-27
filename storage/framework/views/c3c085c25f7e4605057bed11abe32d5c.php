

<?php $__env->startSection('title', 'Peminjaman'); ?>
<?php $__env->startSection('page-title', 'Peminjaman'); ?>

<?php $__env->startSection('content'); ?>

<?php echo app('Illuminate\Foundation\Vite')(['resources/css/adminPeminjaman.css', 'resources/js/adminPeminjaman.js']); ?>

<div class="transaksi-page" data-page="peminjaman">
    <div class="transaksi-card">
        <div class="transaksi-title">
            <h2>Daftar seluruh peminjaman buku</h2>
        </div>

        <?php if(session('success')): ?>
            <div class="transaksi-alert transaksi-alert-success">
                <i class="bi bi-check-circle"></i>
                <span><?php echo e(session('success')); ?></span>
            </div>
        <?php endif; ?>

        <?php if(session('error')): ?>
            <div class="transaksi-alert transaksi-alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <span><?php echo e(session('error')); ?></span>
            </div>
        <?php endif; ?>

        <!-- TOMBOL TAMBAH PEMINJAMAN -->
        <div class="transaksi-top-actions">
            <a href="<?php echo e(route('admin.transaksi.peminjaman.create')); ?>" class="transaksi-top-btn transaksi-add-loan">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Peminjaman</span>
            </a>
        </div>

        <!-- FILTER DAN SEARCH -->
        <div class="transaksi-controls">
            <div class="transaksi-controls-left">

                <!-- SHOW ENTRIES -->
                <div class="transaksi-show-control">
                    <span>Show</span>

                    <div class="transaksi-dropdown" data-dropdown>
                        <button type="button" class="transaksi-dropdown-button" data-dropdown-button>
                            <span data-entries-text>10</span>
                            <i class="bi bi-chevron-down"></i>
                        </button>

                        <div class="transaksi-dropdown-menu">
                            <button type="button" data-entries="5">5</button>
                            <button type="button" data-entries="10" class="active">10</button>
                            <button type="button" data-entries="25">25</button>
                            <button type="button" data-entries="50">50</button>
                        </div>
                    </div>

                    <span>entries</span>
                </div>

                <!-- FILTER STATUS -->
                <div class="transaksi-status-control">
                    <span>Status</span>

                    <div class="transaksi-dropdown" data-dropdown>
                        <button type="button" class="transaksi-dropdown-button transaksi-status-button" data-dropdown-button>
                            <span data-status-text>Semua</span>
                            <i class="bi bi-chevron-down"></i>
                        </button>

                        <div class="transaksi-dropdown-menu">
                            <button type="button" data-status="" class="active">Semua</button>
                            <button type="button" data-status="dipinjam">Dipinjam</button>
                            <button type="button" data-status="terlambat">Terlambat</button>
                            <button type="button" data-status="dikembalikan">Selesai</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="transaksi-search">
                <i class="bi bi-search"></i>
                <input type="text" id="transaksiSearch" placeholder="Cari peminjaman..." autocomplete="off">
            </div>
        </div>

        <!-- TABEL PEMINJAMAN -->
        <div class="transaksi-table-wrapper">
            <table class="transaksi-table" id="transaksiTable">
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th>Member</th>
                        <th>Buku</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Tanggal Pinjam</th>
                        <th>Jatuh Tempo</th>
                        <th>Tanggal Kembali</th>
                        <th class="col-status">Status</th>
                        <th class="col-action">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $peminjaman; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $tanggalPengajuan = $item->pengajuan?->tanggal_pengajuan;

                            // Semua buku dari detail_peminjaman.
                            $detailBuku = $item->detailPeminjaman
                                ->filter(fn ($detail) => $detail->buku !== null)
                                ->values();

                            $detailPertama = $detailBuku->first();
                            $bukuPertama = $detailPertama?->buku;
                            $jumlahBukuLain = max(0, $detailBuku->count() - 1);
                            $judulBuku = $bukuPertama?->judul ?? '-';

                            if ($jumlahBukuLain > 0) {
                                $judulBuku .= ' +' . $jumlahBukuLain . ' buku lainnya';
                            }

                            $sampul = $bukuPertama?->sampul ? asset('storage/' . $bukuPertama->sampul) : '';
                            $kelasMember = $item->user?->role === 'siswa' ? ($item->user?->kelas ?? '-') : 'Guru';

                            // Ambil tanggal dari pengembalian terakhir.
                            $pengembalianTerakhir = $item->pengembalian
                                ->sortByDesc('tanggal_pengembalian')
                                ->first();

                            $tanggalKembali = $pengembalianTerakhir
                                ? \Carbon\Carbon::parse($pengembalianTerakhir->tanggal_pengembalian)->format('d M Y')
                                : '-';

                            // Data seluruh buku untuk modal.
                            $daftarBukuModal = $detailBuku
                                ->map(function ($detail) {
                                    $buku = $detail->buku;

                                    return [
                                        'judul' => $buku->judul,
                                        'penerbit' => $buku->penerbit ?? '-',
                                        'kategori' => $buku->kategori?->nama_kategori ?? '-',
                                        'jumlah' => (int) $detail->jumlah,
                                        'sampul' => $buku->sampul ? asset('storage/' . $buku->sampul) : '',
                                    ];
                                })
                                ->values()
                                ->all();
                        ?>

                        <tr class="transaksi-row" data-transaksi-row data-status="<?php echo e($item->status); ?>">

                            <!-- NOMOR -->
                            <td class="transaksi-number"><?php echo e($loop->iteration); ?></td>

                            <!-- MEMBER -->
                            <td class="transaksi-member-name"><?php echo e($item->user?->name ?? '-'); ?></td>

                            <!-- JUDUL BUKU -->
                            <td class="transaksi-book-name"><?php echo e($judulBuku); ?></td>

                            <!-- TANGGAL PENGAJUAN -->
                            <td><?php echo e($tanggalPengajuan ? \Carbon\Carbon::parse($tanggalPengajuan)->format('d M Y') : '-'); ?></td>

                            <!-- TANGGAL PINJAM -->
                            <td><?php echo e($item->tanggal_pinjam ? $item->tanggal_pinjam->format('d M Y') : '-'); ?></td>

                            <!-- JATUH TEMPO -->
                            <td><?php echo e($item->tanggal_jatuh_tempo ? $item->tanggal_jatuh_tempo->format('d M Y') : '-'); ?></td>

                            <!-- TANGGAL KEMBALI -->
                            <td><?php echo e($tanggalKembali); ?></td>

                            <!-- STATUS -->
                            <td>
                                <?php if($item->status === 'dipinjam'): ?>
                                    <span class="transaksi-badge badge-dipinjam">Dipinjam</span>
                                <?php elseif($item->status === 'terlambat'): ?>
                                    <span class="transaksi-badge badge-terlambat">Terlambat</span>
                                <?php else: ?>
                                    <span class="transaksi-badge badge-selesai">Selesai</span>
                                <?php endif; ?>
                            </td>

                            <!-- AKSI -->
                            <td>
                                <div class="transaksi-actions">
                                    <button type="button" class="transaksi-action-btn detail" title="Detail"
                                        data-detail
                                        data-member="<?php echo e($item->user?->name ?? '-'); ?>"
                                        data-kelas="<?php echo e($kelasMember); ?>"
                                        data-buku="<?php echo e($bukuPertama?->judul ?? '-'); ?>"
                                        data-penerbit="<?php echo e($bukuPertama?->penerbit ?? '-'); ?>"
                                        data-kategori="<?php echo e($bukuPertama?->kategori?->nama_kategori ?? '-'); ?>"
                                        data-sampul="<?php echo e($sampul); ?>"
                                        data-pengajuan="<?php echo e($tanggalPengajuan ? \Carbon\Carbon::parse($tanggalPengajuan)->format('d M Y') : '-'); ?>"
                                        data-pinjam="<?php echo e($item->tanggal_pinjam ? $item->tanggal_pinjam->format('d M Y') : '-'); ?>"
                                        data-jatuh-tempo="<?php echo e($item->tanggal_jatuh_tempo ? $item->tanggal_jatuh_tempo->format('d M Y') : '-'); ?>"
                                        data-kembali="<?php echo e($tanggalKembali); ?>"
                                        data-status="<?php echo e($item->status); ?>"
                                        data-books='<?php echo json_encode($daftarBukuModal, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG, 512) ?>'>
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr class="transaksi-empty-row">
                            <td colspan="9">
                                <div class="transaksi-empty">
                                    <i class="bi bi-inbox"></i>
                                    <strong>Belum ada peminjaman</strong>
                                    <span>Data peminjaman akan muncul di sini.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <!-- DATA TIDAK DITEMUKAN -->
                    <tr class="transaksi-search-empty" id="transaksiSearchEmpty">
                        <td colspan="9">
                            <div class="transaksi-empty">
                                <i class="bi bi-search"></i>
                                <strong>Data tidak ditemukan</strong>
                                <span>Coba gunakan kata kunci atau filter lain.</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- FOOTER TABEL -->
        <div class="transaksi-footer">
            <div class="transaksi-info" id="transaksiInfo"></div>
            <div class="transaksi-pagination" id="transaksiPagination"></div>
        </div>
    </div>
</div>

<!-- MODAL DETAIL TRANSAKSI -->
<div class="transaksi-modal" id="transaksiDetailModal">
    <div class="transaksi-modal-overlay" data-modal-close></div>

    <div class="transaksi-modal-box">

        <!-- HEADER -->
        <div class="transaksi-modal-header">
            <h3>Detail Peminjaman</h3>
        </div>

        <!-- CONTENT -->
        <div class="transaksi-modal-content">

            <!-- KIRI -->
            <div class="transaksi-detail-left">

                <!-- DETAIL BUKU -->
                <div class="transaksi-book-detail">
                    <h4>Buku</h4>

                    <img src="" alt="Sampul Buku" id="detailSampul">

                    <strong id="detailBuku">-</strong>

                    <div class="transaksi-book-info">
                        <span>Penerbit</span>
                        <b>:</b>
                        <span id="detailPenerbit">-</span>
                    </div>

                    <div class="transaksi-book-info">
                        <span>Kategori</span>
                        <b>:</b>
                        <span id="detailKategori">-</span>
                    </div>

                    <!-- NAVIGASI BUKU PAKET -->
                    <div class="transaksi-book-navigation" data-book-navigation>
                        <button type="button" data-book-prev aria-label="Buku sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </button>

                        <span data-book-counter>1 / 1</span>

                        <button type="button" data-book-next aria-label="Buku selanjutnya">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>

                    <div data-book-quantity></div>
                </div>

                <!-- MEMBER -->
                <div class="transaksi-member-detail">
                    <h4>Member</h4>

                    <div class="transaksi-member-row">
                        <div class="transaksi-member-avatar">
                            <i class="bi bi-person"></i>
                        </div>

                        <div class="transaksi-member-text">
                            <strong id="detailMember">-</strong>
                            <p>Kelas : <span id="detailKelas">-</span></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PEMBATAS -->
            <div class="transaksi-detail-divider"></div>

            <!-- KANAN -->
            <div class="transaksi-detail-right">

                <!-- TANGGAL PENGAJUAN -->
                <div class="transaksi-detail-row">
                    <i class="bi bi-calendar3"></i>
                    <span class="transaksi-detail-label">Tanggal Pengajuan</span>
                    <b>:</b>
                    <span class="transaksi-detail-value" id="detailPengajuan">-</span>
                </div>

                <!-- TANGGAL PINJAM -->
                <div class="transaksi-detail-row">
                    <i class="bi bi-calendar-check"></i>
                    <span class="transaksi-detail-label">Tanggal Pinjam</span>
                    <b>:</b>
                    <span class="transaksi-detail-value" id="detailPinjam">-</span>
                </div>

                <!-- JATUH TEMPO -->
                <div class="transaksi-detail-row">
                    <i class="bi bi-clock"></i>
                    <span class="transaksi-detail-label">Jatuh Tempo</span>
                    <b>:</b>
                    <span class="transaksi-detail-value" id="detailJatuhTempo">-</span>
                </div>

                <!-- TANGGAL KEMBALI -->
                <div class="transaksi-detail-row">
                    <i class="bi bi-calendar-check"></i>
                    <span class="transaksi-detail-label">Tanggal Kembali</span>
                    <b>:</b>
                    <span class="transaksi-detail-value" id="detailKembali">-</span>
                </div>

                <!-- STATUS PEMINJAMAN -->
                <div class="transaksi-detail-status">
                    <div class="transaksi-detail-status-title">
                        <i class="bi bi-clipboard-check"></i>
                        <span>Status Peminjaman</span>
                    </div>

                    <span class="transaksi-badge" id="detailStatus">-</span>
                </div>
            </div>
        </div>

        <!-- FOOTER MODAL -->
        <div class="transaksi-modal-footer">
            <button type="button" class="transaksi-close-btn" data-modal-close>Tutup</button>
        </div>
    </div>
</div>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Aplikasi_peminjaman_buku_paket(PKL)\resources\views/admin/transaksi/peminjaman/index.blade.php ENDPATH**/ ?>