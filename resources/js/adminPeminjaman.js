document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('.transaksi-page[data-page="peminjaman"]');
    const formPage = document.querySelector('.transaksi-form-page');

    if (!page && !formPage) return;

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

    // DROPDOWN TABEL
    const dropdowns = $$('[data-dropdown]');

    function closeDropdowns(except = null) {
        dropdowns.forEach(dropdown => {
            if (dropdown !== except) dropdown.classList.remove('open');
        });
    }

    dropdowns.forEach(dropdown => {
        const button = $('[data-dropdown-button]', dropdown);

        if (!button) return;

        button.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();

            const open = dropdown.classList.contains('open');

            closeDropdowns();
            closeFormSelects();
            closeCalendars();

            dropdown.classList.toggle('open', !open);
        });
    });

    // DROPDOWN FORM
    const formSelects = $$('[data-form-select]');

    function closeFormSelects(except = null) {
        formSelects.forEach(select => {
            if (select !== except) {
                select.classList.remove('open');
                $('[data-form-select-button]', select)?.setAttribute('aria-expanded', 'false');
            }
        });
    }

    formSelects.forEach(custom => {
        const button = $('[data-form-select-button]', custom);
        const label = $('[data-form-select-text]', custom);
        const native = document.getElementById(custom.dataset.target);
        const menu = $('.transaksi-custom-select-menu', custom);

        if (!button || !native || !menu) return;

        const options = $$('[data-form-select-option]', custom);
        const searchField = $('[data-select-search]', custom);
        const roleFilters = $$('[data-role-filter]', custom);
        const categoryFilter = $('[data-category-filter]', custom);
        const emptyMessage = $('[data-select-empty]', custom);
        const optionsWrapper = $('[data-select-options]', custom);

        let selectedRole = '';

        button.setAttribute('aria-expanded', 'false');

        // FILTER PENCARIAN
        function filterOptions() {
            const keyword = (searchField?.value || '').trim().toLowerCase();
            const category = categoryFilter?.value || '';

            let total = 0;

            options.forEach(option => {
                const text = (option.dataset.search || option.textContent).toLowerCase();
                const role = option.dataset.role || '';
                const bookCategory = option.dataset.category || '';

                const matchKeyword = !keyword || keyword.split(/\s+/).every(word => text.includes(word));
                const matchRole = !selectedRole || role === selectedRole;
                const matchCategory = !category || bookCategory === category;
                const visible = matchKeyword && matchRole && matchCategory;

                option.hidden = !visible;

                if (visible) total++;
            });

            if (emptyMessage) {
                emptyMessage.hidden = total > 0;
            }

            if (optionsWrapper) {
                optionsWrapper.scrollTop = 0;
            }
        }

        // RESET PENCARIAN
        function resetSearch() {
            if (searchField) searchField.value = '';
            if (categoryFilter) categoryFilter.value = '';

            selectedRole = '';

            roleFilters.forEach(filter => {
                const active = filter.dataset.roleFilter === '';

                filter.classList.toggle('active', active);
                filter.setAttribute('aria-pressed', String(active));
            });

            filterOptions();
        }

        // SINKRONISASI LABEL
        function syncLabel() {
            const selected = options.find(option => option.dataset.value === native.value);

            options.forEach(option => {
                option.classList.toggle('active', option === selected);
            });

            if (label) {
                label.textContent = selected
                    ? selected.dataset.label || selected.textContent.trim()
                    : native.options[0]?.textContent.trim() || 'Pilih';

                label.title = label.textContent;
            }
        }

        // BUKA DROPDOWN
        button.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();

            const open = custom.classList.contains('open');

            closeDropdowns();
            closeFormSelects();
            closeCalendars();

            custom.classList.toggle('open', !open);
            button.setAttribute('aria-expanded', String(!open));

            if (!open) {
                resetSearch();
                searchField?.focus();
            }
        });

        // PENCARIAN MEMBER DAN BUKU
        searchField?.addEventListener('input', filterOptions);

        searchField?.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();

                const visibleOptions = options.filter(option => !option.hidden && !option.disabled);

                if (visibleOptions.length === 1) {
                    visibleOptions[0].click();
                }
            }
        });

        // FILTER ROLE MEMBER
        roleFilters.forEach(filter => {
            filter.addEventListener('click', event => {
                event.preventDefault();
                event.stopPropagation();

                selectedRole = filter.dataset.roleFilter || '';

                roleFilters.forEach(item => {
                    const active = item === filter;

                    item.classList.toggle('active', active);
                    item.setAttribute('aria-pressed', String(active));
                });

                filterOptions();
            });
        });

        // FILTER KATEGORI BUKU
        categoryFilter?.addEventListener('change', filterOptions);

        // PILIH OPTION
        options.forEach(option => {
            option.addEventListener('click', event => {
                event.preventDefault();
                event.stopPropagation();

                if (option.disabled || option.hidden) return;

                native.value = option.dataset.value;

                syncLabel();

                native.dispatchEvent(new Event('change', { bubbles: true }));

                closeFormSelects();
                button.focus();
            });
        });

        // KEYBOARD
        menu.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();

                closeFormSelects();
                button.focus();
            }
        });

        menu.addEventListener('click', event => {
            event.stopPropagation();
        });

        native.addEventListener('change', syncLabel);

        syncLabel();
        resetSearch();
    });

    document.addEventListener('click', () => {
        closeDropdowns();
        closeFormSelects();
    });

    // TABEL PEMINJAMAN
    const table = $('#transaksiTable');
    const search = $('#transaksiSearch');
    const info = $('#transaksiInfo');
    const pagination = $('#transaksiPagination');
    const empty = $('#transaksiSearchEmpty');

    let perPage = 10;
    let currentPage = 1;
    let selectedStatus = '';

    function rows() {
        return table ? $$('[data-transaksi-row]', table) : [];
    }

    function filteredRows() {
        const keyword = (search?.value || '').trim().toLowerCase();

        return rows().filter(row => {
            const content = (row.dataset.search || row.textContent).toLowerCase();

            return (
                (!keyword || content.includes(keyword)) &&
                (!selectedStatus || row.dataset.status === selectedStatus)
            );
        });
    }

    function pageButton(label, target, active = false, disabled = false) {
        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'transaksi-page-btn';
        button.disabled = disabled;

        if (active) button.classList.add('active');

        if (label === 'prev' || label === 'next') {
            const icon = document.createElement('i');

            icon.className = label === 'prev' ? 'bi bi-chevron-left' : 'bi bi-chevron-right';

            button.appendChild(icon);
        } else {
            button.textContent = label;
        }

        if (!disabled) {
            button.addEventListener('click', () => {
                currentPage = target;
                renderTable();
            });
        }

        return button;
    }

    function renderPagination(totalPages) {
        if (!pagination) return;

        pagination.innerHTML = '';

        if (totalPages <= 1) return;

        pagination.appendChild(pageButton('prev', currentPage - 1, false, currentPage === 1));

        const pages = [];

        if (totalPages <= 7) {
            for (let n = 1; n <= totalPages; n++) pages.push(n);
        } else {
            pages.push(1);

            if (currentPage > 4) pages.push('...');

            const start = currentPage <= 4 ? 2 : Math.max(2, currentPage - 1);

            const end = currentPage <= 4
                ? 5
                : currentPage >= totalPages - 3
                    ? totalPages - 1
                    : Math.min(totalPages - 1, currentPage + 1);

            const adjustedStart = currentPage >= totalPages - 3
                ? Math.max(2, totalPages - 4)
                : start;

            for (let n = adjustedStart; n <= end; n++) pages.push(n);

            if (currentPage < totalPages - 3) pages.push('...');

            pages.push(totalPages);
        }

        pages.forEach(n => {
            if (n === '...') {
                pagination.appendChild(pageButton('...', 0, false, true));
            } else {
                pagination.appendChild(pageButton(String(n), n, n === currentPage));
            }
        });

        pagination.appendChild(pageButton('next', currentPage + 1, false, currentPage === totalPages));
    }

    function renderTable() {
        if (!table) return;

        const all = rows();
        const filtered = filteredRows();

        all.forEach(row => {
            row.style.display = 'none';
        });

        if (empty) {
            empty.style.display = filtered.length === 0 && all.length > 0 ? 'table-row' : 'none';
        }

        if (filtered.length === 0) {
            currentPage = 1;

            if (info) {
                info.textContent = all.length
                    ? 'Tidak ada peminjaman ditemukan'
                    : 'Belum ada data peminjaman';
            }

            if (pagination) pagination.innerHTML = '';

            return;
        }

        const pages = Math.ceil(filtered.length / perPage);

        currentPage = Math.max(1, Math.min(currentPage, pages));

        const start = (currentPage - 1) * perPage;
        const end = Math.min(start + perPage, filtered.length);

        filtered.slice(start, end).forEach((row, index) => {
            row.style.display = '';

            const number = $('.transaksi-number', row);

            if (number) {
                number.textContent = start + index + 1;
            }
        });

        if (info) {
            info.textContent = `Showing ${start + 1} to ${end} of ${filtered.length} entries`;
        }

        renderPagination(pages);
    }

    search?.addEventListener('input', () => {
        currentPage = 1;
        renderTable();
    });

    $$('[data-entries]').forEach(option => {
        option.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();

            perPage = Number(option.dataset.entries) || 10;
            currentPage = 1;

            $$('[data-entries]').forEach(item => {
                item.classList.toggle('active', item === option);
            });

            const label = $('[data-entries-text]');

            if (label) label.textContent = perPage;

            closeDropdowns();
            renderTable();
        });
    });

    $$('[data-status]').forEach(option => {
        if (!option.matches('.transaksi-dropdown-menu button')) return;

        option.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();

            selectedStatus = option.dataset.status || '';
            currentPage = 1;

            $$('.transaksi-dropdown-menu button[data-status]').forEach(item => {
                item.classList.toggle('active', item === option);
            });

            const label = $('[data-status-text]');

            if (label) label.textContent = option.textContent.trim();

            closeDropdowns();
            renderTable();
        });
    });

    renderTable();

    // MODAL DETAIL PEMINJAMAN
    const modal = $('#transaksiDetailModal');
    const navigation = modal && $('[data-book-navigation]', modal);
    const prev = modal && $('[data-book-prev]', modal);
    const next = modal && $('[data-book-next]', modal);
    const counter = modal && $('[data-book-counter]', modal);
    const quantity = modal && $('[data-book-quantity]', modal);
    const cover = $('#detailSampul');

    let books = [];
    let bookIndex = 0;

    function setText(id, value) {
        const element = document.getElementById(id);

        if (!element) return;

        element.textContent = value === null || value === undefined || String(value).trim() === ''
            ? '-'
            : value;
    }

    function showCover(src) {
        if (!cover) return;

        if (!src) {
            cover.removeAttribute('src');
            cover.style.visibility = 'hidden';
            return;
        }

        cover.style.visibility = 'visible';
        cover.src = src;
    }

    cover?.addEventListener('error', () => {
        cover.style.visibility = 'hidden';
    });

    function renderBook() {
        const book = books[bookIndex];

        setText('detailBuku', book?.judul);
        setText('detailPenerbit', book?.penerbit);
        setText('detailKategori', book?.kategori);

        showCover(book?.sampul || '');

        if (quantity) {
            quantity.textContent = book ? `Jumlah: ${book.jumlah ?? 1} buku` : '';
        }

        if (counter) {
            counter.textContent = books.length ? `${bookIndex + 1} / ${books.length}` : '';
        }

        if (navigation) {
            navigation.classList.toggle('visible', books.length > 1);
        }
    }

    function closeModal() {
        if (!modal) return;

        modal.classList.remove('open');

        document.body.style.overflow = '';
    }

    $$('[data-detail]', page || document).forEach(button => {
        button.addEventListener('click', () => {
            if (!modal) return;

            setText('detailMember', button.dataset.member);
            setText('detailKelas', button.dataset.kelas);
            setText('detailPengajuan', button.dataset.pengajuan);
            setText('detailPinjam', button.dataset.pinjam);
            setText('detailJatuhTempo', button.dataset.jatuhTempo);
            setText('detailKembali', button.dataset.kembali);

            const status = $('#detailStatus');

            if (status) {
                status.className = 'transaksi-badge';

                const value = button.dataset.status;

                const types = {
                    dipinjam: ['badge-dipinjam', 'Dipinjam'],
                    terlambat: ['badge-terlambat', 'Terlambat'],
                    dikembalikan: ['badge-selesai', 'Selesai']
                };

                const type = types[value] || types.dikembalikan;

                status.classList.add(type[0]);
                status.textContent = type[1];
            }

            try {
                books = JSON.parse(button.dataset.books || '[]');

                if (!Array.isArray(books)) books = [];
            } catch {
                books = [];
            }

            if (books.length === 0 && button.dataset.buku) {
                books = [{
                    judul: button.dataset.buku,
                    penerbit: button.dataset.penerbit,
                    kategori: button.dataset.kategori,
                    sampul: button.dataset.sampul,
                    jumlah: 1
                }];
            }

            bookIndex = 0;

            renderBook();

            modal.classList.add('open');

            document.body.style.overflow = 'hidden';
        });
    });

    prev?.addEventListener('click', () => {
        if (books.length <= 1) return;

        bookIndex = (bookIndex - 1 + books.length) % books.length;

        renderBook();
    });

    next?.addEventListener('click', () => {
        if (books.length <= 1) return;

        bookIndex = (bookIndex + 1) % books.length;

        renderBook();
    });

    modal && $$('[data-modal-close]', modal).forEach(button => {
        button.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeDropdowns();
            closeFormSelects();
            closeCalendars();

            if (modal?.classList.contains('open')) {
                closeModal();
            }
        }
    });

    // TANGGAL PEMINJAMAN DAN FORM
    const monthNames = [
        'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];

    function parseDate(value) {
        if (!value) return null;

        const parts = value.split('-').map(Number);

        if (parts.length !== 3) return null;

        const [year, month, day] = parts;
        const date = new Date(year, month - 1, day);

        return date.getFullYear() === year &&
            date.getMonth() === month - 1 &&
            date.getDate() === day ? date : null;
    }

    function dateValue(date) {
        return [
            date.getFullYear(),
            String(date.getMonth() + 1).padStart(2, '0'),
            String(date.getDate()).padStart(2, '0')
        ].join('-');
    }

    function displayDate(value) {
        const date = parseDate(value);

        if (!date) return '';

        return [
            String(date.getDate()).padStart(2, '0'),
            String(date.getMonth() + 1).padStart(2, '0'),
            date.getFullYear()
        ].join('/');
    }

    const pickers = $$('[data-date-picker]');

    function closeCalendars(except = null) {
        pickers.forEach(picker => {
            if (picker !== except) picker.classList.remove('active');
        });
    }

    pickers.forEach(picker => {
        const display = $('[data-date-display]', picker);
        const button = $('[data-date-button]', picker);
        const input = $('[data-date-input]', picker);
        const title = $('[data-calendar-title]', picker);
        const grid = $('[data-calendar-days]', picker);
        const previous = $('[data-calendar-prev]', picker);
        const following = $('[data-calendar-next]', picker);

        if (!display || !button || !input || !title || !grid || !previous || !following) return;

        let view = parseDate(input.value) || new Date();

        function renderCalendar() {
            const year = view.getFullYear();
            const month = view.getMonth();

            title.textContent = `${monthNames[month]} ${year}`;

            grid.replaceChildren();

            const offset = new Date(year, month, 1).getDay();
            const count = new Date(year, month + 1, 0).getDate();

            for (let n = 0; n < offset; n++) {
                const empty = document.createElement('div');

                empty.className = 'transaksi-calendar-empty';

                grid.appendChild(empty);
            }

            for (let n = 1; n <= count; n++) {
                const date = new Date(year, month, n);
                const value = dateValue(date);
                const day = document.createElement('button');

                day.type = 'button';
                day.className = 'transaksi-calendar-day';
                day.textContent = n;

                if (value === dateValue(new Date())) {
                    day.classList.add('today');
                }

                if (value === input.value) {
                    day.classList.add('selected');
                }

                day.addEventListener('click', event => {
                    event.preventDefault();
                    event.stopPropagation();

                    input.value = value;
                    display.value = displayDate(value);

                    input.dispatchEvent(new Event('change', { bubbles: true }));

                    picker.classList.remove('active');

                    renderCalendar();
                });

                grid.appendChild(day);
            }
        }

        function toggleCalendar(event) {
            event.preventDefault();
            event.stopPropagation();

            const opening = !picker.classList.contains('active');

            closeDropdowns();
            closeFormSelects();
            closeCalendars();

            if (opening) {
                view = parseDate(input.value) || new Date();

                renderCalendar();

                picker.classList.add('active');
            }
        }

        button.addEventListener('click', toggleCalendar);
        display.addEventListener('click', toggleCalendar);

        previous.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();

            view = new Date(view.getFullYear(), view.getMonth() - 1, 1);

            renderCalendar();
        });

        following.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();

            view = new Date(view.getFullYear(), view.getMonth() + 1, 1);

            renderCalendar();
        });

        picker.addEventListener('click', event => {
            event.stopPropagation();
        });

        input.addEventListener('change', () => {
            display.value = displayDate(input.value);
        });

        display.value = displayDate(input.value);

        renderCalendar();
    });

    document.addEventListener('click', () => closeCalendars());

    // ELEMENT PEMINJAMAN MANUAL
    const bukuSelect = $('#buku_id');
    const stock = $('#stokTersedia');
    const tanggalPinjam = $('#tanggal_pinjam');
    const duePreview = $('#jatuhTempoPreview');
    const statusPreview = $('#statusPeminjamanPreview');

    const formManual = $('#formPeminjamanManual');
    const tambahBuku = $('#tambahBukuPeminjaman');
    const daftarBuku = $('#daftarBukuPeminjaman');
    const jumlahJudul = $('#jumlahJudulPeminjaman');
    const totalBuku = $('#totalBukuPeminjaman');
    const pesanBuku = $('#pesanBukuPeminjaman');
    const dataBuku = $('#dataBukuPeminjaman');
    const tombolSimpan = $('#simpanPeminjamanManual');

    const bukuDipilih = new Map();

    let sedangMengirim = false;

    // STOK TERSEDIA
    function updateStock() {
        if (!bukuSelect || !stock) return;

        const option = bukuSelect.options[bukuSelect.selectedIndex];
        const stok = Number(option?.dataset.stock) || 0;

        stock.value = stok;

        if (tambahBuku) {
            tambahBuku.disabled = !bukuSelect.value || stok < 1;
        }
    }

    // JATUH TEMPO DAN STATUS
    function updateDueDate() {
        if (!tanggalPinjam || !duePreview) return;

        const date = parseDate(tanggalPinjam.value);

        if (!date) {
            duePreview.value = '00-00-0000';

            if (statusPreview) {
                statusPreview.value = 'Dipinjam';
            }

            return;
        }

        date.setDate(date.getDate() + 7);

        duePreview.value = [
            String(date.getDate()).padStart(2, '0'),
            String(date.getMonth() + 1).padStart(2, '0'),
            date.getFullYear()
        ].join('-');

        if (statusPreview) {
            statusPreview.value = date < new Date() ? 'Terlambat' : 'Dipinjam';
        }
    }

    bukuSelect?.addEventListener('change', updateStock);
    tanggalPinjam?.addEventListener('change', updateDueDate);

    updateStock();
    updateDueDate();

    if (!formManual || !bukuSelect || !daftarBuku || !tambahBuku) return;

    // PESAN VALIDASI
    function tampilkanPesan(pesan = '') {
        if (!pesanBuku) return;

        pesanBuku.textContent = pesan;
        pesanBuku.hidden = pesan === '';
    }

    // AMBIL DATA BUKU
    function ambilDataBuku(id) {
        const option = Array.from(bukuSelect.options)
            .find(item => String(item.value) === String(id));

        if (!option || !option.value) return null;

        const stok = Number(option.dataset.stock) || 0;

        if (stok < 1) return null;

        return {
            id: String(option.value),
            judul: option.dataset.judul || option.textContent.trim(),
            kategori: option.dataset.kategori || '-',
            stok,
            jumlah: 1
        };
    }

    // BATASI JUMLAH BUKU
    function batasiJumlah(value, stok) {
        const angka = Number(value);

        if (!Number.isFinite(angka)) return 1;

        return Math.max(1, Math.min(stok, Math.trunc(angka)));
    }

    // HITUNG TOTAL BUKU
    function hitungTotalBuku() {
        let total = 0;

        bukuDipilih.forEach(buku => {
            total += buku.jumlah;
        });

        if (jumlahJudul) {
            jumlahJudul.textContent = `${bukuDipilih.size} judul buku`;
        }

        if (totalBuku) {
            totalBuku.textContent = total;
        }

        if (tombolSimpan) {
            tombolSimpan.disabled = bukuDipilih.size === 0 || sedangMengirim;
        }
    }

    // RENDER DAFTAR BUKU
    function renderDaftarBuku() {
        daftarBuku.replaceChildren();

        if (bukuDipilih.size === 0) {
            const row = document.createElement('tr');

            row.innerHTML = `
                <td colspan="5">
                    <div class="transaksi-selected-empty">
                        <i class="bi bi-journal-bookmark"></i>
                        <strong>Belum ada buku dipilih</strong>
                        <span>Tambahkan buku yang akan dipinjam.</span>
                    </div>
                </td>
            `;

            daftarBuku.appendChild(row);

            hitungTotalBuku();
            return;
        }

        let index = 1;

        bukuDipilih.forEach(buku => {
            const row = document.createElement('tr');

            row.dataset.bookId = buku.id;

            row.innerHTML = `
                <td class="transaksi-selected-number"></td>

                <td>
                    <div class="transaksi-selected-book-info">
                        <strong data-book-title></strong>
                        <small data-book-category></small>
                    </div>

                    <input type="hidden" name="buku_ids[]" data-book-id>
                </td>

                <td data-book-stock></td>

                <td>
                    <div class="transaksi-selected-quantity">
                        <button type="button" data-quantity-minus aria-label="Kurangi jumlah">
                            <i class="bi bi-dash-lg"></i>
                        </button>

                        <input type="number" min="1" step="1" data-quantity-input aria-label="Jumlah buku" required>

                        <button type="button" data-quantity-plus aria-label="Tambah jumlah">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                </td>

                <td>
                    <button type="button" class="transaksi-remove-book-btn" data-remove-book aria-label="Hapus buku" title="Hapus Buku">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            `;

            $('.transaksi-selected-number', row).textContent = index++;
            $('[data-book-title]', row).textContent = buku.judul;
            $('[data-book-category]', row).textContent = buku.kategori;
            $('[data-book-stock]', row).textContent = buku.stok;
            $('input[data-book-id]', row).value = buku.id;

            const input = $('[data-quantity-input]', row);
            const minus = $('[data-quantity-minus]', row);
            const plus = $('[data-quantity-plus]', row);

            input.name = `jumlah[${buku.id}]`;
            input.value = buku.jumlah;
            input.max = buku.stok;

            minus.disabled = buku.jumlah <= 1;
            plus.disabled = buku.jumlah >= buku.stok;

            daftarBuku.appendChild(row);
        });

        hitungTotalBuku();
    }

    // PERBARUI JUMLAH BUKU
    function updateJumlah(row, value) {
        const buku = bukuDipilih.get(row.dataset.bookId);

        if (!buku) return;

        const input = $('[data-quantity-input]', row);
        const minus = $('[data-quantity-minus]', row);
        const plus = $('[data-quantity-plus]', row);

        buku.jumlah = batasiJumlah(value, buku.stok);

        input.value = buku.jumlah;
        minus.disabled = buku.jumlah <= 1;
        plus.disabled = buku.jumlah >= buku.stok;

        tampilkanPesan();
        hitungTotalBuku();
    }

    // TAMBAH BUKU
    tambahBuku.addEventListener('click', () => {
        if (sedangMengirim) return;

        const id = bukuSelect.value;

        if (!id) {
            tampilkanPesan('Silakan pilih buku terlebih dahulu.');
            return;
        }

        if (bukuDipilih.has(id)) {
            tampilkanPesan('Buku sudah ditambahkan. Silakan ubah jumlah pada daftar buku.');
            return;
        }

        const buku = ambilDataBuku(id);

        if (!buku) {
            tampilkanPesan('Stok buku tidak tersedia.');
            return;
        }

        bukuDipilih.set(id, buku);

        bukuSelect.value = '';
        bukuSelect.dispatchEvent(new Event('change', { bubbles: true }));

        tampilkanPesan();
        renderDaftarBuku();
    });

    // TOMBOL PLUS, MINUS DAN HAPUS
    daftarBuku.addEventListener('click', event => {
        if (sedangMengirim) return;

        const button = event.target.closest('button');
        const row = button?.closest('tr[data-book-id]');

        if (!button || !row) return;

        const buku = bukuDipilih.get(row.dataset.bookId);

        if (!buku) return;

        if (button.hasAttribute('data-quantity-minus')) {
            updateJumlah(row, buku.jumlah - 1);
        }

        if (button.hasAttribute('data-quantity-plus')) {
            updateJumlah(row, buku.jumlah + 1);
        }

        if (button.hasAttribute('data-remove-book')) {
            bukuDipilih.delete(buku.id);

            tampilkanPesan();
            renderDaftarBuku();
        }
    });

    // INPUT JUMLAH MANUAL
    daftarBuku.addEventListener('change', event => {
        if (sedangMengirim || !event.target.matches('[data-quantity-input]')) return;

        const row = event.target.closest('tr[data-book-id]');

        if (!row) return;

        const buku = bukuDipilih.get(row.dataset.bookId);
        const nilai = Number(event.target.value);

        if (!buku) return;

        const tidakValid = !Number.isInteger(nilai) || nilai < 1 || nilai > buku.stok;

        updateJumlah(row, nilai);

        if (tidakValid) {
            tampilkanPesan(`Jumlah buku "${buku.judul}" harus antara 1 sampai ${buku.stok}.`);
        }
    });

    // DATA LAMA DAN EDIT
    function restoreDataBuku() {
        if (!dataBuku) return;

        try {
            const data = JSON.parse(dataBuku.textContent);
            const ids = Array.isArray(data.buku_ids) ? data.buku_ids : [];
            const jumlah = data.jumlah || {};

            const bukuTidakTersedia = [];
            const jumlahDisesuaikan = [];

            ids.forEach(id => {
                const buku = ambilDataBuku(id);

                if (!buku) {
                    bukuTidakTersedia.push(id);
                    return;
                }

                const jumlahAwal = Number(jumlah[id] ?? 1);

                buku.jumlah = batasiJumlah(jumlahAwal, buku.stok);

                if (buku.jumlah !== jumlahAwal) {
                    jumlahDisesuaikan.push(buku.judul);
                }

                bukuDipilih.set(buku.id, buku);
            });

            if (bukuTidakTersedia.length > 0) {
                tampilkanPesan('Terdapat buku yang sudah tidak tersedia. Periksa kembali daftar buku sebelum menyimpan.');
            } else if (jumlahDisesuaikan.length > 0) {
                tampilkanPesan('Jumlah beberapa buku disesuaikan dengan stok yang tersedia. Periksa kembali sebelum menyimpan.');
            }
        } catch (error) {
            console.error('Data buku peminjaman tidak valid:', error);

            tampilkanPesan('Data buku gagal dimuat. Muat ulang halaman sebelum melanjutkan.');
            sedangMengirim = true;
        }
    }

    // VALIDASI FORM
    formManual.addEventListener('submit', event => {
        if (sedangMengirim) {
            event.preventDefault();
            return;
        }

        const member = $('#user_id');

        if (!member?.value) {
            event.preventDefault();

            alert('Silakan pilih member terlebih dahulu.');
            return;
        }

        if (bukuDipilih.size === 0) {
            event.preventDefault();

            tampilkanPesan('Tambahkan minimal satu buku untuk dipinjam.');
            return;
        }

        if (!parseDate(tanggalPinjam?.value)) {
            event.preventDefault();

            alert('Silakan pilih tanggal pinjam.');
            return;
        }

        const inputs = $$('[data-quantity-input]', daftarBuku);

        for (const input of inputs) {
            const row = input.closest('tr[data-book-id]');
            const buku = bukuDipilih.get(row?.dataset.bookId);
            const jumlah = Number(input.value);

            if (!buku || !Number.isInteger(jumlah) || jumlah < 1 || jumlah > buku.stok) {
                event.preventDefault();

                tampilkanPesan('Periksa kembali jumlah buku yang akan dipinjam.');

                input.focus();
                return;
            }

            buku.jumlah = jumlah;
        }

        tampilkanPesan();

        sedangMengirim = true;

        if (tombolSimpan) {
            tombolSimpan.disabled = true;
            tombolSimpan.textContent = 'Menyimpan...';
        }
    });

    // INITIAL LOAD
    restoreDataBuku();
    renderDaftarBuku();
});