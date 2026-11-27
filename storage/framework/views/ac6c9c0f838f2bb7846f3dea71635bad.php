

<?php $__env->startSection('title', 'Pengajuan Saya'); ?>
<?php $__env->startSection('page-title', 'Pengajuan Saya'); ?>

<?php $__env->startSection('content'); ?>

<?php echo app('Illuminate\Foundation\Vite')(['resources/css/memberPengajuan.css', 'resources/js/memberPengajuan.js']); ?>

<div class="pengajuan-page">
    <div class="pengajuan-card">

        <div class="pengajuan-title">
            <h2>Daftar pengajuan peminjaman saya</h2>
        </div>

        <?php if(session('success')): ?>
            <div class="pengajuan-alert success">
                <i class="bi bi-check-circle"></i>
                <span><?php echo e(session('success')); ?></span>
            </div>
        <?php endif; ?>

        <?php if(session('error')): ?>
            <div class="pengajuan-alert error">
                <i class="bi bi-exclamation-circle"></i>
                <span><?php echo e(session('error')); ?></span>
            </div>
        <?php endif; ?>

        <?php if($errors->any()): ?>
            <div class="pengajuan-alert error">
                <i class="bi bi-exclamation-circle"></i>
                <span><?php echo e($errors->first()); ?></span>
            </div>
        <?php endif; ?>

        <!-- FILTER STATUS -->
        <form action="<?php echo e(route('member.pengajuan.index')); ?>" method="GET" class="pengajuan-filter-form" id="pengajuanStatusForm">
            <div class="pengajuan-filter-group">
                <label>Status</label>

                <div class="pengajuan-filter-select" id="statusFilterDropdown">
                    <input type="hidden" name="status" id="statusFilterInput" value="<?php echo e($statusFilter ?? ''); ?>">

                    <button type="button" class="pengajuan-filter-button" id="statusFilterButton" aria-expanded="false">
                        <span id="statusFilterText">Semua</span>
                        <i class="bi bi-chevron-down"></i>
                    </button>

                    <div class="pengajuan-filter-options">
                        <button type="button" data-value="">Semua</button>
                        <button type="button" data-value="menunggu">Menunggu</button>
                        <button type="button" data-value="siap">Siap</button>
                        <button type="button" data-value="disetujui">Disetujui</button>
                        <button type="button" data-value="ditolak">Ditolak</button>
                        <button type="button" data-value="dibatalkan">Dibatalkan</button>
                    </div>
                </div>
            </div>

            <div class="pengajuan-filter-actions">
                <a href="<?php echo e(route('member.pengajuan.index')); ?>" class="pengajuan-btn-refresh">
                    <i class="bi bi-arrow-clockwise"></i>
                    Refresh
                </a>
            </div>
        </form>

        <!-- SHOW ENTRIES DAN SEARCH -->
        <div class="pengajuan-control-row">
            <div class="pengajuan-show-control">
                <span>Show</span>

                <div class="entries-filter-select" id="entriesDropdown">
                    <button type="button" class="entries-filter-button" id="entriesButton" aria-expanded="false">
                        <span id="entriesValue">10</span>
                        <i class="bi bi-chevron-down"></i>
                    </button>

                    <div class="entries-filter-options">
                        <button type="button" data-value="5">5</button>
                        <button type="button" data-value="10" class="active">10</button>
                        <button type="button" data-value="25">25</button>
                        <button type="button" data-value="50">50</button>
                    </div>
                </div>

                <span>entries</span>
            </div>

            <div class="pengajuan-search">
                <i class="bi bi-search"></i>
                <input type="text" id="pengajuanSearch" placeholder="Cari pengajuan..." autocomplete="off">
            </div>
        </div>

        <!-- TABEL PENGAJUAN MEMBER -->
        <div class="pengajuan-table-wrapper">
            <table class="pengajuan-table">
                <thead>
                    <tr>
                        <th class="col-nama">Nama Lengkap</th>
                        <th class="col-kelas">Kelas</th>
                        <th class="col-buku">Judul Buku — Jumlah</th>
                        <th class="col-status">Status</th>
                        <th class="col-aksi">Aksi</th>
                    </tr>
                </thead>

                <tbody id="pengajuanTableBody">
                    <?php $__empty_1 = true; $__currentLoopData = $pengajuan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            // Data multi-buku dari detail_pengajuan.
                            $detailBuku = collect($item->detailPengajuan ?? [])
                                ->filter(function ($detail) {
                                    return $detail->buku !== null;
                                })
                                ->values();

                            $daftarBuku = $detailBuku
                                ->map(function ($detail) {
                                    $buku = $detail->buku;

                                    return [
                                        'judul' => $buku?->judul ?? '-',
                                        'pengarang' => $buku?->pengarang ?? '-',
                                        'penerbit' => $buku?->penerbit ?? '-',
                                        'kategori' => $buku?->kategori?->nama_kategori ?? '-',
                                        'cover' => $buku?->sampul ? asset('storage/' . $buku->sampul) : '',
                                        'jumlah' => max(1, (int) ($detail->jumlah ?? 1)),
                                    ];
                                })
                                ->all();

                            // Fallback untuk pengajuan lama satu buku.
                            if (count($daftarBuku) === 0 && $item->buku) {
                                $bukuLama = $item->buku;

                                $daftarBuku[] = [
                                    'judul' => $bukuLama->judul ?? '-',
                                    'pengarang' => $bukuLama->pengarang ?? '-',
                                    'penerbit' => $bukuLama->penerbit ?? '-',
                                    'kategori' => $bukuLama->kategori?->nama_kategori ?? '-',
                                    'cover' => $bukuLama->sampul ? asset('storage/' . $bukuLama->sampul) : '',
                                    'jumlah' => 1,
                                ];
                            }

                            $jumlahJudul = count($daftarBuku);
                            $judulPertama = $daftarBuku[0]['judul'] ?? '-';
                            $jumlahPertama = $daftarBuku[0]['jumlah'] ?? 0;
                            $jumlahLain = max(0, $jumlahJudul - 1);

                            $semuaJudul = collect($daftarBuku)->pluck('judul')->implode(' ');
                            $kelasMember = $item->user?->role === 'guru' ? 'Guru' : ($item->user?->kelas ?? '-');
                            $status = $item->status ?? '';
                            $teksBuku = $judulPertama;

                            if ($jumlahJudul > 0) {
                                $teksBuku .= ' × ' . $jumlahPertama;
                            }

                            if ($jumlahLain > 0) {
                                $teksBuku .= ' (+' . $jumlahLain . ' judul lainnya)';
                            }

                            $urlBatalkan = $status === 'menunggu' ? route('member.pengajuan.batalkan', $item->pengajuan_id) : '';
                        ?>

                        <tr class="pengajuan-row"
                            data-id="<?php echo e($item->pengajuan_id); ?>"
                            data-search="<?php echo e($item->user?->name ?? ''); ?> <?php echo e($kelasMember); ?> <?php echo e($semuaJudul); ?> <?php echo e($status); ?>"
                            data-nama="<?php echo e($item->user?->name ?? '-'); ?>"
                            data-kelas="<?php echo e($kelasMember); ?>"
                            data-buku="<?php echo e($judulPertama); ?>"
                            data-books="<?php echo e(json_encode($daftarBuku, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG)); ?>"
                            data-status="<?php echo e($status); ?>"
                            data-tanggal-pengajuan="<?php echo e($item->tanggal_pengajuan ? $item->tanggal_pengajuan->format('d/m/Y H:i') : '-'); ?>"
                            data-tanggal-disiapkan="<?php echo e($item->tanggal_disiapkan ? $item->tanggal_disiapkan->format('d/m/Y H:i') : ''); ?>"
                            data-batas-pengambilan="<?php echo e($item->batas_pengambilan ? $item->batas_pengambilan->format('d/m/Y H:i') : ''); ?>"
                            data-tanggal-diambil="<?php echo e($item->tanggal_diambil ? $item->tanggal_diambil->format('d/m/Y H:i') : ''); ?>"
                            data-alasan="<?php echo e($item->alasan_ditolak ?? ''); ?>"
                            data-url-batalkan="<?php echo e($urlBatalkan); ?>">

                            <td class="pengajuan-name-cell"><?php echo e($item->user?->name ?? '-'); ?></td>
                            <td class="text-center"><?php echo e($kelasMember); ?></td>
                            <td class="pengajuan-book-cell"><?php echo e($teksBuku); ?></td>

                            <td class="text-center">
                                <?php if($status === 'menunggu'): ?>
                                    <span class="pengajuan-status menunggu">Menunggu</span>
                                <?php elseif($status === 'siap'): ?>
                                    <span class="pengajuan-status siap">Siap</span>
                                <?php elseif($status === 'disetujui'): ?>
                                    <span class="pengajuan-status disetujui">Disetujui</span>
                                <?php elseif($status === 'ditolak'): ?>
                                    <span class="pengajuan-status ditolak">Ditolak</span>
                                <?php elseif($status === 'dibatalkan'): ?>
                                    <span class="pengajuan-status dibatalkan">Dibatalkan</span>
                                <?php else: ?>
                                    <span class="pengajuan-status"><?php echo e(ucfirst($status)); ?></span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="pengajuan-actions">
                                    <button type="button" class="pengajuan-action-btn view btn-detail-pengajuan" title="Detail" aria-label="Lihat detail pengajuan">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr id="pengajuan-empty-row">
                            <td colspan="5">
                                <div class="pengajuan-empty">
                                    <i class="bi bi-inbox"></i>
                                    <strong>Belum ada data pengajuan peminjaman</strong>
                                    <span>Kamu belum mengajukan peminjaman buku</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- FOOTER TABEL -->
        <div class="pengajuan-table-footer">
            <div class="pengajuan-info" id="pengajuanInfo">Belum ada data pengajuan</div>
            <div class="pengajuan-pagination" id="pengajuanPagination"></div>
        </div>

    </div>
</div>

<!-- MODAL DETAIL PENGAJUAN -->
<div class="pengajuan-modal" id="pengajuanModal" role="dialog" aria-modal="true" aria-labelledby="judulModalDetail" aria-hidden="true">
    <div class="pengajuan-modal-overlay"></div>

    <div class="pengajuan-modal-dialog">

        <!-- HEADER -->
        <div class="pengajuan-modal-header">
            <h3 id="judulModalDetail">Detail Pengajuan Peminjaman</h3>

            <button type="button" class="pengajuan-modal-close" id="closePengajuanModal" aria-label="Tutup detail">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <!-- BODY -->
        <div class="pengajuan-modal-body">
            <div class="pengajuan-detail-layout">

                <!-- KARTU INFORMASI BUKU -->
                <div class="pengajuan-book-preview">
                    <h4 class="pengajuan-book-label">Buku</h4>

                    <!-- NAVIGASI BUKU -->
                    <div class="pengajuan-book-navigation" id="pengajuanBookNavigation">
                        <button type="button" class="pengajuan-book-arrow" id="prevPengajuanBook" aria-label="Buku sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </button>

                        <div class="pengajuan-cover-wrapper">
                            <img id="detailCover" src="" alt="Sampul Buku">

                            <div class="pengajuan-cover-placeholder" id="detailCoverPlaceholder">
                                <i class="bi bi-book"></i>
                            </div>
                        </div>

                        <button type="button" class="pengajuan-book-arrow" id="nextPengajuanBook" aria-label="Buku berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>

                    <!-- COUNTER BUKU -->
                    <div class="pengajuan-book-counter" id="pengajuanBookCounter" hidden></div>

                    <!-- JUDUL -->
                    <h4 id="detailJudulBuku">-</h4>

                    <!-- JUMLAH EKSEMPLAR -->
                    <div class="pengajuan-book-quantity" id="detailJumlahBuku">Jumlah: -</div>

                    <!-- INFORMASI BUKU -->
                    <div class="pengajuan-book-meta">
                        <div>
                            <span>Penerbit</span>
                            <b>:</b>
                            <span id="detailPenerbit">-</span>
                        </div>

                        <div>
                            <span>Kategori</span>
                            <b>:</b>
                            <span id="detailKategori">-</span>
                        </div>
                    </div>

                    <span id="detailPengarang" hidden></span>
                </div>

                <!-- DETAIL PENGAJUAN -->
                <div class="pengajuan-detail-content">
                    <div class="pengajuan-detail-list">

                        <!-- TANGGAL PENGAJUAN -->
                        <div class="pengajuan-detail-row">
                            <i class="bi bi-calendar3"></i>
                            <span class="pengajuan-detail-label">Tanggal Pengajuan</span>
                            <span class="pengajuan-detail-separator">:</span>
                            <span class="pengajuan-detail-value" id="detailTanggalPengajuan">-</span>
                        </div>

                        <!-- TANGGAL DISIAPKAN -->
                        <div class="pengajuan-detail-row" id="rowTanggalDisiapkan">
                            <i class="bi bi-calendar3"></i>
                            <span class="pengajuan-detail-label">Tanggal Disiapkan</span>
                            <span class="pengajuan-detail-separator">:</span>
                            <span class="pengajuan-detail-value" id="detailTanggalDisiapkan">-</span>
                        </div>

                        <!-- BATAS PENGAMBILAN -->
                        <div class="pengajuan-detail-row" id="rowBatasPengambilan">
                            <i class="bi bi-calendar3"></i>
                            <span class="pengajuan-detail-label">Batas Pengambilan</span>
                            <span class="pengajuan-detail-separator">:</span>
                            <span class="pengajuan-detail-value" id="detailBatasPengambilan">-</span>
                        </div>

                        <!-- TANGGAL DIAMBIL -->
                        <div class="pengajuan-detail-row" id="rowTanggalDiambil">
                            <i class="bi bi-calendar3"></i>
                            <span class="pengajuan-detail-label">Tanggal Diambil</span>
                            <span class="pengajuan-detail-separator">:</span>
                            <span class="pengajuan-detail-value" id="detailTanggalDiambil">-</span>
                        </div>

                        <!-- NAMA MEMBER -->
                        <div class="pengajuan-detail-row">
                            <i class="bi bi-person"></i>
                            <span class="pengajuan-detail-label">Nama Lengkap</span>
                            <span class="pengajuan-detail-separator">:</span>
                            <span class="pengajuan-detail-value" id="detailNama">-</span>
                        </div>

                        <!-- KELAS -->
                        <div class="pengajuan-detail-row">
                            <i class="bi bi-mortarboard"></i>
                            <span class="pengajuan-detail-label">Kelas</span>
                            <span class="pengajuan-detail-separator">:</span>
                            <span class="pengajuan-detail-value" id="detailKelas">-</span>
                        </div>

                        <!-- STATUS -->
                        <div class="pengajuan-detail-row">
                            <i class="bi bi-clipboard-check"></i>
                            <span class="pengajuan-detail-label">Status</span>
                            <span class="pengajuan-detail-separator">:</span>
                            <span class="pengajuan-detail-value">
                                <span class="pengajuan-status" id="detailStatus">-</span>
                            </span>
                        </div>

                    </div>

                    <!-- STATUS MENUNGGU -->
                    <div class="pengajuan-state-box" id="sectionMenunggu">
                        <div class="pengajuan-state-title">
                            <i class="bi bi-clock"></i>
                            <span>Menunggu Konfirmasi</span>
                        </div>
                        <p>Pengajuan ini menunggu konfirmasi dari petugas.</p>
                    </div>

                    <!-- STATUS SIAP -->
                    <div class="pengajuan-state-box" id="sectionSiap">
                        <div class="pengajuan-state-title">
                            <i class="bi bi-check-circle"></i>
                            <span>Buku Siap Diambil</span>
                        </div>
                        <p>Pengajuan telah dikonfirmasi. Silakan ambil buku di perpustakaan.</p>
                    </div>

                    <!-- STATUS DISETUJUI -->
                    <div class="pengajuan-state-box" id="sectionDisetujui">
                        <div class="pengajuan-state-title">
                            <i class="bi bi-check-circle"></i>
                            <span>Pengajuan Disetujui</span>
                        </div>
                        <p>Buku sudah diambil dan peminjaman tercatat.</p>
                    </div>

                    <!-- STATUS DITOLAK -->
                    <div class="pengajuan-state-box" id="sectionDitolak">
                        <div class="pengajuan-reject-title">
                            <i class="bi bi-exclamation-circle"></i>
                            <span>Alasan Ditolak</span>
                        </div>

                        <div class="pengajuan-reject-result" id="detailAlasanDitolak">-</div>
                    </div>

                    <!-- STATUS DIBATALKAN -->
                    <div class="pengajuan-state-box" id="sectionDibatalkan">
                        <div class="pengajuan-state-title">
                            <i class="bi bi-x-circle"></i>
                            <span>Pengajuan Dibatalkan</span>
                        </div>
                        <p>Pengajuan ini telah dibatalkan oleh member.</p>
                    </div>

                </div>
            </div>
        </div>

        <!-- FOOTER MODAL DETAIL -->
        <div class="pengajuan-modal-footer member-pengajuan-modal-footer">
            <button type="button" class="pengajuan-modal-btn close" id="closePengajuanModalFooter">Tutup</button>

            <button type="button" class="pengajuan-modal-btn member-pengajuan-cancel-btn" id="btnBukaKonfirmasiBatalkan" hidden>
                <i class="bi bi-x-circle"></i>
                Batalkan Pengajuan
            </button>
        </div>

    </div>
</div>

<!-- MODAL KONFIRMASI PEMBATALAN -->
<div class="member-cancel-confirm-modal" id="modalKonfirmasiBatalkan" role="dialog" aria-modal="true" aria-labelledby="judulKonfirmasiBatalkan" aria-hidden="true">
    <div class="member-cancel-confirm-overlay" id="overlayKonfirmasiBatalkan"></div>

    <div class="member-cancel-confirm-dialog">

        <div class="member-cancel-confirm-icon">
            <i class="bi bi-journal-x"></i>
        </div>

        <h3 id="judulKonfirmasiBatalkan">Batalkan Pengajuan?</h3>
        <p class="member-cancel-confirm-description">Apakah kamu yakin ingin membatalkan pengajuan peminjaman ini?</p>

        <div class="member-cancel-confirm-info">
            <i class="bi bi-info-circle"></i>
            <span>Seluruh buku dalam paket pengajuan akan dibatalkan dan stoknya dikembalikan.</span>
        </div>

        <div class="member-cancel-confirm-actions">
            <button type="button" class="member-cancel-confirm-back" id="btnKembaliKonfirmasiBatalkan">Kembali</button>

            <form id="formBatalkanPengajuan" method="POST" action="">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PATCH'); ?>

                <button type="submit" class="member-cancel-confirm-submit" id="btnKonfirmasiBatalkan">
                    <i class="bi bi-check-lg"></i>
                    Ya, Batalkan
                </button>
            </form>
        </div>

    </div>
</div>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Aplikasi_peminjaman_buku_paket(PKL)\resources\views/member/pengajuan/index.blade.php ENDPATH**/ ?>