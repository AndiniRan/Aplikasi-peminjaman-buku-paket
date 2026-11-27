document.addEventListener('DOMContentLoaded', function () {
    /*
    |--------------------------------------------------------------------------
    | ELEMENT UTAMA
    |--------------------------------------------------------------------------
    */
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

    const tableBody = $('#pengajuanTableBody');
    const searchInput = $('#pengajuanSearch');
    const infoText = $('#pengajuanInfo');
    const pagination = $('#pengajuanPagination');
    const emptyRow = $('#pengajuan-empty-row');

    let entriesPerPage = 10;
    let currentPage = 1;

    const statusLabels = {
        menunggu: 'Menunggu',
        siap: 'Siap',
        disetujui: 'Disetujui',
        ditolak: 'Ditolak',
        dibatalkan: 'Dibatalkan'
    };

    /*
    |--------------------------------------------------------------------------
    | FILTER STATUS
    |--------------------------------------------------------------------------
    */
    const statusDropdown = $('#statusFilterDropdown');
    const statusButton = $('#statusFilterButton');
    const statusInput = $('#statusFilterInput');
    const statusText = $('#statusFilterText');
    const statusForm = $('#pengajuanStatusForm');

    const entriesDropdown = $('#entriesDropdown');
    const entriesButton = $('#entriesButton');
    const entriesValue = $('#entriesValue');

    function closeStatusDropdown() {
        statusDropdown?.classList.remove('open');
        statusButton?.setAttribute('aria-expanded', 'false');
    }

    function closeEntriesDropdown() {
        entriesDropdown?.classList.remove('open');
        entriesButton?.setAttribute('aria-expanded', 'false');
    }

    function syncStatus() {
        if (!statusInput || !statusText) return;

        statusText.textContent = statusLabels[statusInput.value] || 'Semua';

        $$('.pengajuan-filter-options button', statusDropdown || document).forEach(option => {
            option.classList.toggle('active', option.dataset.value === statusInput.value);
        });
    }

    if (statusDropdown && statusButton && statusInput) {
        statusButton.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();

            closeEntriesDropdown();

            const willOpen = !statusDropdown.classList.contains('open');

            closeStatusDropdown();

            if (willOpen) {
                statusDropdown.classList.add('open');
                statusButton.setAttribute('aria-expanded', 'true');
            }
        });

        $$('.pengajuan-filter-options button', statusDropdown).forEach(option => {
            option.addEventListener('click', event => {
                event.preventDefault();

                statusInput.value = option.dataset.value || '';

                syncStatus();
                closeStatusDropdown();

                statusForm?.requestSubmit();
            });
        });

        syncStatus();
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW ENTRIES
    |--------------------------------------------------------------------------
    */
    if (entriesDropdown && entriesButton && entriesValue) {
        entriesButton.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();

            closeStatusDropdown();

            const willOpen = !entriesDropdown.classList.contains('open');

            closeEntriesDropdown();

            if (willOpen) {
                entriesDropdown.classList.add('open');
                entriesButton.setAttribute('aria-expanded', 'true');
            }
        });

        $$('.entries-filter-options button', entriesDropdown).forEach(option => {
            option.addEventListener('click', event => {
                event.preventDefault();

                const value = Number(option.dataset.value);

                entriesPerPage = Number.isInteger(value) && value > 0 ? value : 10;
                entriesValue.textContent = String(entriesPerPage);

                $$('.entries-filter-options button', entriesDropdown).forEach(item => {
                    item.classList.toggle('active', item === option);
                });

                closeEntriesDropdown();

                currentPage = 1;
                renderTable();
            });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | TUTUP DROPDOWN SAAT KLIK DI LUAR
    |--------------------------------------------------------------------------
    */
    document.addEventListener('click', event => {
        if (statusDropdown && !statusDropdown.contains(event.target)) {
            closeStatusDropdown();
        }

        if (entriesDropdown && !entriesDropdown.contains(event.target)) {
            closeEntriesDropdown();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | DATA TABEL
    |--------------------------------------------------------------------------
    */
    function getRows() {
        return tableBody ? $$('.pengajuan-row', tableBody) : [];
    }

    function getFilteredRows() {
        const keyword = (searchInput?.value || '').trim().toLowerCase();

        return getRows().filter(row => {
            const searchData = (row.dataset.search || row.textContent || '').toLowerCase();

            return searchData.includes(keyword);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | PAGINATION
    |--------------------------------------------------------------------------
    */
    function createPageButton(label, page, active = false, disabled = false) {
        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'pengajuan-page-button';
        button.disabled = disabled;

        if (active) {
            button.classList.add('active');
        }

        if (label === 'prev' || label === 'next') {
            const icon = document.createElement('i');
            icon.className = label === 'prev' ? 'bi bi-chevron-left' : 'bi bi-chevron-right';

            button.appendChild(icon);
        } else {
            button.textContent = label;
        }

        if (!disabled && page > 0) {
            button.addEventListener('click', () => {
                currentPage = page;
                renderTable();
            });
        }

        return button;
    }

    function renderPagination(totalPages) {
        if (!pagination) return;

        pagination.innerHTML = '';

        if (totalPages <= 1) return;

        pagination.appendChild(createPageButton('prev', currentPage - 1, false, currentPage <= 1));

        const pages = [];

        if (totalPages <= 7) {
            for (let i = 1; i <= totalPages; i++) {
                pages.push(i);
            }
        } else {
            pages.push(1);

            if (currentPage <= 4) {
                for (let i = 2; i <= 5; i++) {
                    pages.push(i);
                }

                pages.push('dots-start');
            } else if (currentPage >= totalPages - 3) {
                pages.push('dots-start');

                for (let i = totalPages - 4; i < totalPages; i++) {
                    pages.push(i);
                }
            } else {
                pages.push('dots-start');

                for (let i = currentPage - 1; i <= currentPage + 1; i++) {
                    pages.push(i);
                }

                pages.push('dots-end');
            }

            pages.push(totalPages);
        }

        pages.forEach(page => {
            if (page === 'dots-start' || page === 'dots-end') {
                pagination.appendChild(createPageButton('...', 0, false, true));
            } else {
                pagination.appendChild(createPageButton(String(page), page, page === currentPage));
            }
        });

        pagination.appendChild(createPageButton('next', currentPage + 1, false, currentPage >= totalPages));
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER TABEL
    |--------------------------------------------------------------------------
    */
    function renderTable() {
        const allRows = getRows();
        const filteredRows = getFilteredRows();
        const totalItems = filteredRows.length;

        allRows.forEach(row => {
            row.style.display = 'none';
        });

        if (emptyRow) {
            emptyRow.style.display = totalItems === 0 ? '' : 'none';
        }

        if (totalItems === 0) {
            currentPage = 1;

            if (infoText) {
                infoText.textContent = 'Showing 0 to 0 of 0 entries';
            }

            if (pagination) {
                pagination.innerHTML = '';
            }

            return;
        }

        const totalPages = Math.ceil(totalItems / entriesPerPage);

        currentPage = Math.max(1, Math.min(currentPage, totalPages));

        const startIndex = (currentPage - 1) * entriesPerPage;
        const endIndex = Math.min(startIndex + entriesPerPage, totalItems);

        filteredRows.slice(startIndex, endIndex).forEach(row => {
            row.style.display = '';
        });

        if (infoText) {
            infoText.textContent = `Showing ${startIndex + 1} to ${endIndex} of ${totalItems} entries`;
        }

        renderPagination(totalPages);
    }

    searchInput?.addEventListener('input', () => {
        currentPage = 1;
        renderTable();
    });

    renderTable();

    /*
    |--------------------------------------------------------------------------
    | ELEMENT MODAL DETAIL
    |--------------------------------------------------------------------------
    */
    const modal = $('#pengajuanModal');
    const closeButton = $('#closePengajuanModal');
    const closeFooter = $('#closePengajuanModalFooter');
    const overlay = modal ? $('.pengajuan-modal-overlay', modal) : null;

    const detailCover = $('#detailCover');
    const coverPlaceholder = $('#detailCoverPlaceholder');

    const detailJudul = $('#detailJudulBuku');
    const detailPengarang = $('#detailPengarang');
    const detailPenerbit = $('#detailPenerbit');
    const detailKategori = $('#detailKategori');
    const detailJumlah = $('#detailJumlahBuku');

    const detailTanggalPengajuan = $('#detailTanggalPengajuan');
    const detailTanggalDisiapkan = $('#detailTanggalDisiapkan');
    const detailBatasPengambilan = $('#detailBatasPengambilan');
    const detailTanggalDiambil = $('#detailTanggalDiambil');

    const detailNama = $('#detailNama');
    const detailKelas = $('#detailKelas');
    const detailStatus = $('#detailStatus');
    const detailAlasan = $('#detailAlasanDitolak');

    const rowDisiapkan = $('#rowTanggalDisiapkan');
    const rowBatas = $('#rowBatasPengambilan');
    const rowDiambil = $('#rowTanggalDiambil');

    const sectionMenunggu = $('#sectionMenunggu');
    const sectionSiap = $('#sectionSiap');
    const sectionDisetujui = $('#sectionDisetujui');
    const sectionDitolak = $('#sectionDitolak');
    const sectionDibatalkan = $('#sectionDibatalkan');

    /*
    |--------------------------------------------------------------------------
    | NAVIGASI MULTI-BUKU
    |--------------------------------------------------------------------------
    */
    const bookNavigation = $('#pengajuanBookNavigation');
    const bookCounter = $('#pengajuanBookCounter');
    const prevBook = $('#prevPengajuanBook');
    const nextBook = $('#nextPengajuanBook');

    let daftarBukuModal = [];
    let indeksBukuModal = 0;

    function setText(element, value, fallback = '-') {
        if (!element) return;

        element.textContent = value === null || value === undefined || String(value).trim() === ''
            ? fallback
            : String(value);
    }

    /*
    |--------------------------------------------------------------------------
    | SAMPUL BUKU
    |--------------------------------------------------------------------------
    */
    function hideCover() {
        if (detailCover) {
            detailCover.onload = null;
            detailCover.onerror = null;
            detailCover.style.display = 'none';
            detailCover.removeAttribute('src');
        }

        if (coverPlaceholder) {
            coverPlaceholder.style.display = 'flex';
        }
    }

    function showCover(url) {
        if (!detailCover) return;

        const cover = String(url || '').trim();

        if (!cover) {
            hideCover();
            return;
        }

        detailCover.style.display = 'none';

        if (coverPlaceholder) {
            coverPlaceholder.style.display = 'flex';
        }

        detailCover.onload = function () {
            detailCover.style.display = 'block';

            if (coverPlaceholder) {
                coverPlaceholder.style.display = 'none';
            }
        };

        detailCover.onerror = function () {
            detailCover.style.display = 'none';

            if (coverPlaceholder) {
                coverPlaceholder.style.display = 'flex';
            }
        };

        detailCover.src = cover;
    }

    /*
    |--------------------------------------------------------------------------
    | DATA MULTI-BUKU
    |--------------------------------------------------------------------------
    */
    function getBooks(row) {
        try {
            const parsed = JSON.parse(row.dataset.books || '[]');

            if (Array.isArray(parsed)) {
                return parsed.filter(book =>
                    book !== null &&
                    typeof book === 'object' &&
                    !Array.isArray(book)
                );
            }
        } catch (error) {
            console.error('Data buku pengajuan tidak valid:', error);
        }

        return [];
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER INFORMASI BUKU
    |--------------------------------------------------------------------------
    */
    function renderBook() {
        const buku = daftarBukuModal[indeksBukuModal];

        if (!buku) {
            setText(detailJudul, '-');
            setText(detailPengarang, '-');
            setText(detailPenerbit, '-');
            setText(detailKategori, '-');
            setText(detailJumlah, 'Jumlah: -');

            hideCover();

            bookNavigation?.classList.add('single-book');

            if (bookCounter) {
                bookCounter.hidden = true;
            }

            if (prevBook) prevBook.disabled = true;
            if (nextBook) nextBook.disabled = true;

            return;
        }

        setText(detailJudul, buku.judul);
        setText(detailPengarang, buku.pengarang);
        setText(detailPenerbit, buku.penerbit);
        setText(detailKategori, buku.kategori);

        const jumlah = Math.max(1, parseInt(buku.jumlah, 10) || 1);

        setText(detailJumlah, `Jumlah: ${jumlah} eksemplar`);

        showCover(buku.cover);

        const total = daftarBukuModal.length;
        const banyakBuku = total > 1;

        bookNavigation?.classList.toggle('single-book', !banyakBuku);

        if (bookCounter) {
            bookCounter.hidden = !banyakBuku;
            bookCounter.textContent = banyakBuku ? `Buku ${indeksBukuModal + 1} dari ${total}` : '';
        }

        if (prevBook) {
            prevBook.disabled = !banyakBuku;
        }

        if (nextBook) {
            nextBook.disabled = !banyakBuku;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PANAH BUKU
    |--------------------------------------------------------------------------
    */
    function pindahBuku(arah) {
        const total = daftarBukuModal.length;

        if (total <= 1) return;

        indeksBukuModal = (indeksBukuModal + arah + total) % total;

        renderBook();
    }

    prevBook?.addEventListener('click', event => {
        event.preventDefault();
        pindahBuku(-1);
    });

    nextBook?.addEventListener('click', event => {
        event.preventDefault();
        pindahBuku(1);
    });

    /*
    |--------------------------------------------------------------------------
    | STATUS DAN TANGGAL
    |--------------------------------------------------------------------------
    */
    function hideSections() {
        [
            sectionMenunggu,
            sectionSiap,
            sectionDisetujui,
            sectionDitolak,
            sectionDibatalkan
        ].forEach(section => {
            if (!section) return;

            section.classList.remove('active');
            section.style.display = 'none';
        });
    }

    function showSection(section) {
        if (!section) return;

        section.classList.add('active');
        section.style.display = 'block';
    }

    function setRowVisibility(element, value) {
        if (!element) return;

        element.style.display = value && value !== '-' ? 'grid' : 'none';
    }

    function setStatus(status) {
        if (!detailStatus) return;

        detailStatus.className = `pengajuan-status ${status}`;
        detailStatus.textContent = statusLabels[status] || status || '-';
    }

    /*
    |--------------------------------------------------------------------------
    | MODAL KONFIRMASI PEMBATALAN
    |--------------------------------------------------------------------------
    */
    const modalKonfirmasi = $('#modalKonfirmasiBatalkan');
    const overlayKonfirmasi = $('#overlayKonfirmasiBatalkan');
    const btnBukaKonfirmasi = $('#btnBukaKonfirmasiBatalkan');
    const btnKembaliKonfirmasi = $('#btnKembaliKonfirmasiBatalkan');
    const formBatalkan = $('#formBatalkanPengajuan');
    const btnKonfirmasiBatalkan = $('#btnKonfirmasiBatalkan');

    let urlBatalkanAktif = '';
    let sedangMengirim = false;

    function updateCancelButton(row) {
        const status = row.dataset.status || '';
        const url = row.dataset.urlBatalkan || '';

        const bolehBatalkan = status === 'menunggu' && url !== '';

        urlBatalkanAktif = bolehBatalkan ? url : '';

        if (btnBukaKonfirmasi) {
            btnBukaKonfirmasi.hidden = !bolehBatalkan;
            btnBukaKonfirmasi.disabled = !bolehBatalkan;
        }

        if (formBatalkan) {
            if (bolehBatalkan) {
                formBatalkan.setAttribute('action', url);
            } else {
                formBatalkan.removeAttribute('action');
            }
        }
    }

    function bukaModalKonfirmasi() {
        if (!modalKonfirmasi || !formBatalkan || !urlBatalkanAktif) {
            return;
        }

        sedangMengirim = false;

        formBatalkan.setAttribute('action', urlBatalkanAktif);

        if (btnKonfirmasiBatalkan) {
            btnKonfirmasiBatalkan.disabled = false;
            btnKonfirmasiBatalkan.innerHTML = '<i class="bi bi-check-lg"></i> Ya, Batalkan';
        }

        modalKonfirmasi.classList.add('show');
        modalKonfirmasi.setAttribute('aria-hidden', 'false');

        btnKembaliKonfirmasi?.focus();
    }

    function tutupModalKonfirmasi() {
        if (!modalKonfirmasi || sedangMengirim) {
            return;
        }

        modalKonfirmasi.classList.remove('show');
        modalKonfirmasi.setAttribute('aria-hidden', 'true');

        if (modal?.classList.contains('show')) {
            btnBukaKonfirmasi?.focus();
        }
    }

    btnBukaKonfirmasi?.addEventListener('click', event => {
        event.preventDefault();
        bukaModalKonfirmasi();
    });

    btnKembaliKonfirmasi?.addEventListener('click', tutupModalKonfirmasi);
    overlayKonfirmasi?.addEventListener('click', tutupModalKonfirmasi);

    /*
    |--------------------------------------------------------------------------
    | SUBMIT BATALKAN
    |--------------------------------------------------------------------------
    */
    formBatalkan?.addEventListener('submit', event => {
        const action = formBatalkan.getAttribute('action');

        if (
            sedangMengirim ||
            !modalKonfirmasi?.classList.contains('show') ||
            !urlBatalkanAktif ||
            !action ||
            action !== urlBatalkanAktif
        ) {
            event.preventDefault();
            return;
        }

        sedangMengirim = true;

        if (btnKonfirmasiBatalkan) {
            btnKonfirmasiBatalkan.disabled = true;
            btnKonfirmasiBatalkan.innerHTML = '<i class="bi bi-hourglass-split"></i> Memproses...';
        }
    });

    /*
    |--------------------------------------------------------------------------
    | BUKA MODAL DETAIL
    |--------------------------------------------------------------------------
    */
    function openModal(row) {
        if (!modal || !row) return;

        const status = row.dataset.status || '';

        setText(detailNama, row.dataset.nama);
        setText(detailKelas, row.dataset.kelas);

        setText(detailTanggalPengajuan, row.dataset.tanggalPengajuan);
        setText(detailTanggalDisiapkan, row.dataset.tanggalDisiapkan);
        setText(detailBatasPengambilan, row.dataset.batasPengambilan);
        setText(detailTanggalDiambil, row.dataset.tanggalDiambil);

        setRowVisibility(rowDisiapkan, row.dataset.tanggalDisiapkan);
        setRowVisibility(rowBatas, row.dataset.batasPengambilan);
        setRowVisibility(rowDiambil, row.dataset.tanggalDiambil);

        setStatus(status);
        hideSections();

        const sections = {
            menunggu: sectionMenunggu,
            siap: sectionSiap,
            disetujui: sectionDisetujui,
            ditolak: sectionDitolak,
            dibatalkan: sectionDibatalkan
        };

        showSection(sections[status]);

        setText(detailAlasan, row.dataset.alasan, 'Tidak ada alasan penolakan.');

        daftarBukuModal = getBooks(row);
        indeksBukuModal = 0;

        renderBook();
        updateCancelButton(row);

        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');

        document.body.style.overflow = 'hidden';
    }

    /*
    |--------------------------------------------------------------------------
    | TUTUP MODAL DETAIL
    |--------------------------------------------------------------------------
    */
    function closeModal() {
        if (!modal) return;

        if (modalKonfirmasi?.classList.contains('show')) {
            tutupModalKonfirmasi();
        }

        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');

        document.body.style.overflow = '';

        daftarBukuModal = [];
        indeksBukuModal = 0;
        urlBatalkanAktif = '';
    }

    /*
    |--------------------------------------------------------------------------
    | EVENT DETAIL
    |--------------------------------------------------------------------------
    */
    tableBody?.addEventListener('click', event => {
        const button = event.target.closest('.btn-detail-pengajuan');

        if (!button) return;

        event.preventDefault();

        const row = button.closest('.pengajuan-row');

        if (row) {
            openModal(row);
        }
    });

    closeButton?.addEventListener('click', closeModal);
    closeFooter?.addEventListener('click', closeModal);
    overlay?.addEventListener('click', closeModal);

    /*
    |--------------------------------------------------------------------------
    | ESCAPE
    |--------------------------------------------------------------------------
    */
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;

        if (modalKonfirmasi?.classList.contains('show')) {
            tutupModalKonfirmasi();
            return;
        }

        if (modal?.classList.contains('show')) {
            closeModal();
        }
    });
});