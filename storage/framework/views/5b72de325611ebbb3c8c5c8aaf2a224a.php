

<?php $__env->startSection('title', 'Riwayat Peminjaman'); ?>
<?php $__env->startSection('page-title', 'Riwayat Peminjaman'); ?>

<?php $__env->startSection('content'); ?>

<?php echo app('Illuminate\Foundation\Vite')(['resources/css/memberRiwayat.css', 'resources/js/memberRiwayat.js']); ?>

<div class="transaksi-page">
    <div class="transaksi-card">

        <div class="transaksi-title">
            <h2>Daftar seluruh riwayat peminjaman buku</h2>
        </div>

        <!-- FILTER STATUS -->
        <div class="transaksi-filter">
            <div class="transaksi-filter-group">
                <label>Status</label>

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

            <button type="button" class="transaksi-btn-refresh" id="transaksiRefresh">
                <i class="bi bi-arrow-clockwise"></i>
                <span>Refresh</span>
            </button>
        </div>

        <!-- SHOW ENTRIES DAN SEARCH -->
        <div class="transaksi-controls">
            <div class="transaksi-controls-left">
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
            </div>

            <div class="transaksi-search">
                <i class="bi bi-search"></i>
                <input type="text" id="transaksiSearch" placeholder="Cari peminjaman..." autocomplete="off">
            </div>
        </div>

        <!-- TABEL RIWAYAT -->
        <div class="transaksi-table-wrapper">
            <table class="transaksi-table" id="transaksiTable">
                <thead>
                    <tr>
                        <th>Nama Lengkap</th>
                        <th>Kelas</th>
                        <th>Judul Buku — Jumlah</th>
                        <th class="col-status">Status</th>
                        <th class="col-action">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $riwayat; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $tanggalPengajuan = $item->pengajuan?->tanggal_pengajuan;

                            // Buku berasal dari detail_peminjaman.
                            $detailBuku = $item->detailPeminjaman
                                ->filter(fn ($detail) => $detail->buku !== null)
                                ->values();

                            $detailPertama = $detailBuku->first();
                            $bukuPertama = $detailPertama?->buku;
                            $jumlahPertama = $detailPertama ? (int) $detailPertama->jumlah : 0;
                            $jumlahJudulLain = max(0, $detailBuku->count() - 1);
                            $judulBuku = $bukuPertama?->judul ?? '-';

                            // Ringkasan untuk tabel.
                            $ringkasanBuku = $judulBuku;

                            if ($bukuPertama) {
                                $ringkasanBuku .= ' × ' . $jumlahPertama;
                            }

                            if ($jumlahJudulLain > 0) {
                                $ringkasanBuku .= ' (+' . $jumlahJudulLain . ' judul lainnya)';
                            }

                            // Semua judul untuk pencarian.
                            $semuaJudulBuku = $detailBuku
                                ->map(fn ($detail) => $detail->buku?->judul)
                                ->filter()
                                ->implode(' ');

                            // Sampul buku pertama.
                            $sampul = $bukuPertama?->sampul ? asset('storage/' . $bukuPertama->sampul) : '';

                            // Kelas member.
                            $kelasMember = $item->user?->role === 'siswa' ? ($item->user?->kelas ?? '-') : 'Guru';

                            // Tanggal pengembalian terakhir.
                            $pengembalianTerakhir = $item->pengembalian
                                ->sortByDesc('tanggal_pengembalian')
                                ->first();

                            $tanggalKembali = $pengembalianTerakhir
                                ? \Carbon\Carbon::parse($pengembalianTerakhir->tanggal_pengembalian)->format('d M Y')
                                : '-';

                            // Buku untuk modal detail.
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

                        <tr class="transaksi-row"
                            data-transaksi-row
                            data-status="<?php echo e($item->status); ?>"
                            data-search="<?php echo e($item->user?->name ?? ''); ?> <?php echo e($kelasMember); ?> <?php echo e($semuaJudulBuku); ?> <?php echo e($item->status); ?>">

                            <!-- NAMA LENGKAP -->
                            <td class="transaksi-member-name"><?php echo e($item->user?->name ?? '-'); ?></td>

                            <!-- KELAS -->
                            <td><?php echo e($kelasMember); ?></td>

                            <!-- BUKU DAN JUMLAH -->
                            <td class="transaksi-book-name"><?php echo e($ringkasanBuku); ?></td>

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
                            <td colspan="5">
                                <div class="transaksi-empty">
                                    <i class="bi bi-inbox"></i>
                                    <strong>Belum ada riwayat peminjaman</strong>
                                    <span>Riwayat peminjaman buku akan muncul di sini.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <!-- EMPTY SEARCH -->
                    <tr class="transaksi-search-empty" id="transaksiSearchEmpty">
                        <td colspan="5">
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

<!-- MODAL DETAIL -->
<div class="transaksi-modal" id="transaksiDetailModal">
    <div class="transaksi-modal-overlay" data-modal-close></div>

    <div class="transaksi-modal-box">

        <div class="transaksi-modal-header">
            <h3>Detail Transaksi</h3>
            <button type="button" class="transaksi-modal-x" data-modal-close></button>
        </div>

        <div class="transaksi-modal-content">
            <div class="transaksi-detail-left">

                <!-- DETAIL BUKU -->
                <div class="transaksi-book-detail">
                    <h4>Buku</h4>

                    <img src="" alt="Sampul Buku" id="detailSampul" onerror="this.style.visibility='hidden'">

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
                    <div class="transaksi-book-navigation" data-book-navigation style="display: none; align-items: center; justify-content: center; gap: 12px; margin-top: 12px;">

                        <button type="button" data-book-prev aria-label="Buku sebelumnya"
                            style="width: 30px; height: 30px; border: 1px solid #82bce6; border-radius: 6px; background: #eef8ff; color: #348fd0; cursor: pointer;">
                            <i class="bi bi-chevron-left"></i>
                        </button>

                        <span data-book-counter style="font-size: 13px; color: #348fd0; font-weight: 600;">1 / 1</span>

                        <button type="button" data-book-next aria-label="Buku selanjutnya"
                            style="width: 30px; height: 30px; border: 1px solid #82bce6; border-radius: 6px; background: #eef8ff; color: #348fd0; cursor: pointer;">
                            <i class="bi bi-chevron-right"></i>
                        </button>

                    </div>

                    <div data-book-quantity style="margin-top: 8px; color: #596269; font-size: 14px; text-align: center;"></div>
                </div>

                <!-- DETAIL MEMBER -->
                <div class="transaksi-member-detail">
                    <h4>Member</h4>

                    <div class="transaksi-member-row">
                        <div class="transaksi-member-avatar">
                            <i class="bi bi-person"></i>
                        </div>

                        <div>
                            <strong id="detailMember">-</strong>
                            <p>Kelas : <span id="detailKelas">-</span></p>
                        </div>
                    </div>
                </div>

            </div>

            <div class="transaksi-detail-divider"></div>

            <div class="transaksi-detail-right">

                <!-- TANGGAL PENGAJUAN -->
                <div class="transaksi-detail-row">
                    <i class="bi bi-calendar3"></i>
                    <span>Tanggal Pengajuan</span>
                    <b>:</b>
                    <span id="detailPengajuan">-</span>
                </div>

                <!-- TANGGAL PINJAM -->
                <div class="transaksi-detail-row">
                    <i class="bi bi-calendar-check"></i>
                    <span>Tanggal Pinjam</span>
                    <b>:</b>
                    <span id="detailPinjam">-</span>
                </div>

                <!-- JATUH TEMPO -->
                <div class="transaksi-detail-row">
                    <i class="bi bi-clock"></i>
                    <span>Jatuh Tempo</span>
                    <b>:</b>
                    <span id="detailJatuhTempo">-</span>
                </div>

                <!-- TANGGAL KEMBALI -->
                <div class="transaksi-detail-row">
                    <i class="bi bi-calendar-check"></i>
                    <span>Tanggal Kembali</span>
                    <b>:</b>
                    <span id="detailKembali">-</span>
                </div>

                <!-- STATUS -->
                <div class="transaksi-detail-status">
                    <div>
                        <i class="bi bi-clipboard-check"></i>
                        <span>Status</span>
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
<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Aplikasi_peminjaman_buku_paket(PKL)\resources\views/member/riwayat/index.blade.php ENDPATH**/ ?>