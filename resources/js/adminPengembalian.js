document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formPengembalian');

    if (!form) return;

    const el = id => document.getElementById(id);

    const native = el('transaksi_id');
    const body = el('returnBooksBody');
    const total = el('returnTotal');
    const all = el('returnAllButton');

    if (!native || !body || !total || !all) return;

    /*
    |--------------------------------------------------------------------------
    | ELEMENT DROPDOWN DAN SEARCH
    |--------------------------------------------------------------------------
    */
    const custom = form.querySelector('[data-form-select][data-target="transaksi_id"]');
    const trigger = custom?.querySelector('[data-form-select-button]');
    const label = custom?.querySelector('[data-form-select-text]');
    const menu = custom?.querySelector('.transaksi-custom-select-menu');
    const options = [...(custom?.querySelectorAll('[data-form-select-option]') || [])];
    const optionsWrapper = custom?.querySelector('[data-select-options]');
    const roleFilters = [...(custom?.querySelectorAll('[data-role-filter]') || [])];

    const search = el('searchTransaksiAktif');
    const noSearch = el('transaksiSearchEmptyOption');
    const emptyOption = custom?.querySelector('.transaksi-return-empty-option');

    let selectedRole = '';

    trigger?.setAttribute('aria-expanded', 'false');

    /*
    |--------------------------------------------------------------------------
    | ELEMENT KALENDER
    |--------------------------------------------------------------------------
    */
    const datePicker = form.querySelector('[data-date-picker]');
    const dateInput = el('tanggal_kembali');

    const dateDisplay = datePicker?.querySelector('[data-date-display]');
    const dateButton = datePicker?.querySelector('[data-date-button]');
    const dateTitle = datePicker?.querySelector('[data-calendar-title]');
    const dateGrid = datePicker?.querySelector('[data-calendar-days]');
    const prevMonth = datePicker?.querySelector('[data-calendar-prev]');
    const nextMonth = datePicker?.querySelector('[data-calendar-next]');

    const months = [
        'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];

    /*
    |--------------------------------------------------------------------------
    | HELPER TANGGAL
    |--------------------------------------------------------------------------
    */
    const selectedOption = () => native.selectedOptions[0] || null;

    const dateValue = date => [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0')
    ].join('-');

    function parseDate(value) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(String(value || ''))) {
            return null;
        }

        const [year, month, day] = value.split('-').map(Number);
        const date = new Date(year, month - 1, day);

        return (
            date.getFullYear() === year &&
            date.getMonth() === month - 1 &&
            date.getDate() === day
        ) ? date : null;
    }

    function dateText(value) {
        const d = parseDate(value);

        if (!d) return '';

        return [
            String(d.getDate()).padStart(2, '0'),
            String(d.getMonth() + 1).padStart(2, '0'),
            d.getFullYear()
        ].join('/');
    }

    /*
    |--------------------------------------------------------------------------
    | SINKRONISASI SELECT
    |--------------------------------------------------------------------------
    */
    function syncSelect() {
        const chosen = options.find(item => String(item.dataset.value) === native.value);

        options.forEach(item => {
            item.classList.toggle('active', item === chosen);
        });

        if (label) {
            label.textContent = chosen
                ? chosen.dataset.label || selectedOption()?.textContent.trim() || chosen.textContent.trim()
                : 'Pilih Transaksi Aktif';

            label.title = label.textContent;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SEARCH TRANSAKSI
    |--------------------------------------------------------------------------
    */
    function filterOptions() {
        const keyword = (search?.value || '').trim().toLocaleLowerCase('id');
        const keywords = keyword.split(/\s+/).filter(Boolean);

        let count = 0;

        options.forEach(option => {
            const haystack = (option.dataset.search || option.textContent || '').toLocaleLowerCase('id');
            const role = option.dataset.role || '';

            const matchKeyword = keywords.every(word => haystack.includes(word));
            const matchRole = !selectedRole || role === selectedRole;
            const visible = matchKeyword && matchRole;

            option.hidden = !visible;

            if (visible) count++;
        });

        if (noSearch) {
            noSearch.hidden = count > 0 || options.length === 0;
        }

        if (emptyOption) {
            emptyOption.hidden = options.length > 0;
        }

        if (optionsWrapper) {
            optionsWrapper.scrollTop = 0;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER ROLE MEMBER
    |--------------------------------------------------------------------------
    */
    function updateRoleFilter() {
        roleFilters.forEach(filter => {
            const active = (filter.dataset.roleFilter || '') === selectedRole;

            filter.classList.toggle('active', active);
            filter.setAttribute('aria-pressed', String(active));
        });
    }

    roleFilters.forEach(filter => {
        filter.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();

            selectedRole = filter.dataset.roleFilter || '';

            updateRoleFilter();
            filterOptions();
        });
    });

    /*
    |--------------------------------------------------------------------------
    | RESET PENCARIAN
    |--------------------------------------------------------------------------
    */
    function resetSearch() {
        if (search) search.value = '';

        selectedRole = '';

        updateRoleFilter();
        filterOptions();
    }

    /*
    |--------------------------------------------------------------------------
    | BUKA DAN TUTUP DROPDOWN
    |--------------------------------------------------------------------------
    */
    function closeDropdown() {
        custom?.classList.remove('open');
        trigger?.setAttribute('aria-expanded', 'false');
    }

    trigger?.addEventListener('click', event => {
        event.preventDefault();
        event.stopPropagation();

        const opening = !custom.classList.contains('open');

        datePicker?.classList.remove('active');
        custom.classList.toggle('open', opening);
        trigger.setAttribute('aria-expanded', String(opening));

        if (opening) {
            resetSearch();
            search?.focus();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | PILIH OPTION TRANSAKSI
    |--------------------------------------------------------------------------
    */
    options.forEach(option => {
        option.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();

            if (option.hidden || option.disabled) return;

            const value = option.dataset.value || '';
            const changed = native.value !== value;

            native.value = value;

            syncSelect();
            closeDropdown();

            if (changed) {
                native.dispatchEvent(new Event('change', { bubbles: true }));
            }

            trigger?.focus();
        });
    });

    menu?.addEventListener('click', event => {
        event.stopPropagation();
    });

    search?.addEventListener('input', filterOptions);

    search?.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();

            const visibleOptions = options.filter(option => !option.hidden && !option.disabled);

            if (visibleOptions.length === 1) {
                visibleOptions[0].click();
            }
        }
    });

    menu?.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();

            closeDropdown();
            trigger?.focus();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | KALENDER
    |--------------------------------------------------------------------------
    */
    let viewing = parseDate(dateInput?.value) || new Date();

    function renderCalendar() {
        if (!dateGrid || !dateTitle || !dateInput) return;

        const year = viewing.getFullYear();
        const month = viewing.getMonth();

        dateTitle.textContent = `${months[month]} ${year}`;
        dateGrid.replaceChildren();

        const offset = new Date(year, month, 1).getDay();

        for (let n = 0; n < offset; n++) {
            const blank = document.createElement('div');

            blank.className = 'transaksi-calendar-empty';

            dateGrid.append(blank);
        }

        const days = new Date(year, month + 1, 0).getDate();

        for (let n = 1; n <= days; n++) {
            const value = dateValue(new Date(year, month, n));
            const button = document.createElement('button');

            button.type = 'button';
            button.className = 'transaksi-calendar-day';
            button.textContent = n;

            if (value === dateValue(new Date())) {
                button.classList.add('today');
            }

            if (value === dateInput.value) {
                button.classList.add('selected');
            }

            button.addEventListener('click', event => {
                event.preventDefault();
                event.stopPropagation();

                dateInput.value = value;

                datePicker.classList.remove('active');
                dateInput.dispatchEvent(new Event('change', { bubbles: true }));

                renderCalendar();
            });

            dateGrid.append(button);
        }
    }

    function toggleCalendar(event) {
        event.preventDefault();
        event.stopPropagation();

        if (!datePicker) return;

        const opening = !datePicker.classList.contains('active');

        closeDropdown();
        datePicker.classList.toggle('active', opening);

        if (opening) {
            viewing = parseDate(dateInput?.value) || new Date();

            renderCalendar();
        }
    }

    dateDisplay?.addEventListener('click', toggleCalendar);
    dateButton?.addEventListener('click', toggleCalendar);

    prevMonth?.addEventListener('click', event => {
        event.preventDefault();
        event.stopPropagation();

        viewing = new Date(viewing.getFullYear(), viewing.getMonth() - 1, 1);

        renderCalendar();
    });

    nextMonth?.addEventListener('click', event => {
        event.preventDefault();
        event.stopPropagation();

        viewing = new Date(viewing.getFullYear(), viewing.getMonth() + 1, 1);

        renderCalendar();
    });

    datePicker?.addEventListener('click', event => {
        event.stopPropagation();
    });

    dateInput?.addEventListener('change', () => {
        if (dateDisplay) {
            dateDisplay.value = dateText(dateInput.value);
        }

        updateStatus();
    });

    document.addEventListener('click', event => {
        if (!custom?.contains(event.target)) {
            closeDropdown();
        }

        if (!datePicker?.contains(event.target)) {
            datePicker?.classList.remove('active');
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeDropdown();
            datePicker?.classList.remove('active');
        }
    });

    /*
    |--------------------------------------------------------------------------
    | INFORMASI MEMBER DAN STATUS PENGEMBALIAN
    |--------------------------------------------------------------------------
    */
    function updateStatus() {
        el('statusTepat')?.classList.remove('active');
        el('statusTerlambat')?.classList.remove('active');

        const due = parseDate(selectedOption()?.dataset.jatuhTempo);
        const returned = parseDate(dateInput?.value);

        if (!native.value || !due || !returned) return;

        el(returned > due ? 'statusTerlambat' : 'statusTepat')?.classList.add('active');
    }

    function updateMember() {
        const opt = selectedOption();
        const valid = Boolean(native.value && opt);

        if (el('returnMember')) {
            el('returnMember').value = valid ? (opt.dataset.member || '-') : '-';
        }

        if (el('returnTanggalPinjam')) {
            el('returnTanggalPinjam').value = valid ? (dateText(opt.dataset.pinjam) || '-') : '-';
        }

        if (el('returnJatuhTempo')) {
            el('returnJatuhTempo').value = valid ? (dateText(opt.dataset.jatuhTempo) || '-') : '-';
        }

        updateStatus();
    }

    /*
    |--------------------------------------------------------------------------
    | OLD INPUT
    |--------------------------------------------------------------------------
    */
    let oldJumlah = {};

    try {
        const parsed = JSON.parse(form.dataset.oldJumlah || '{}');

        if (parsed && typeof parsed === 'object') {
            oldJumlah = parsed;
        }
    } catch (error) {
        console.warn('Old jumlah invalid', error);
    }

    const clamp = (value, max) => Math.max(
        0,
        Math.min(Number.isFinite(Number(value)) ? Math.trunc(Number(value)) : 0, max)
    );

    /*
    |--------------------------------------------------------------------------
    | BACA DATA BUKU DARI OPTION TRANSAKSI
    |--------------------------------------------------------------------------
    */
    function readBooks() {
        const opt = selectedOption();

        if (!native.value || !opt) return [];

        const raw = opt.getAttribute('data-books') || '[]';

        let books;

        try {
            books = JSON.parse(raw);
        } catch (error) {
            console.error('data-books invalid', error, raw);
            return [];
        }

        if (!Array.isArray(books)) return [];

        return books
            .map(book => {
                const borrowed = Math.max(0, Number(book.jumlah_pinjam) || 0);
                const returned = Math.max(0, Number(book.sudah_kembali) || 0);

                return {
                    id: book.detail_peminjaman_id,
                    judul: String(book.judul || '-'),
                    borrowed,
                    returned,
                    remaining: Math.max(0, Number(book.sisa ?? borrowed - returned) || 0)
                };
            })
            .filter(book => String(book.id ?? '').trim() !== '' && book.remaining > 0);
    }

    /*
    |--------------------------------------------------------------------------
    | TAMPILKAN PESAN KOSONG
    |--------------------------------------------------------------------------
    */
    function showEmpty(message) {
        body.replaceChildren();

        const row = document.createElement('tr');
        const cell = document.createElement('td');
        const box = document.createElement('div');

        cell.colSpan = 6;
        box.className = 'transaksi-return-empty';

        const icon = document.createElement('i');
        const title = document.createElement('strong');
        const note = document.createElement('span');

        icon.className = 'bi bi-journal-bookmark';
        title.textContent = 'Belum ada buku dipilih';
        note.textContent = message;

        box.append(icon, title, note);
        cell.append(box);
        row.append(cell);
        body.append(row);

        total.textContent = '0 dari 0 buku';
        all.disabled = true;
    }

    /*
    |--------------------------------------------------------------------------
    | HITUNG TOTAL BUKU
    |--------------------------------------------------------------------------
    */
    function recalculate() {
        let chosen = 0;
        let remaining = 0;

        body.querySelectorAll('[data-return-quantity]').forEach(input => {
            const max = Number(input.dataset.max) || 0;
            const value = clamp(input.value, max);

            input.value = value;

            chosen += value;
            remaining += max;

            const wrap = input.closest('.transaksi-return-quantity');
            const minus = wrap?.querySelector('[data-return-minus]');
            const plus = wrap?.querySelector('[data-return-plus]');

            if (minus) {
                minus.disabled = value <= 0;
            }

            if (plus) {
                plus.disabled = value >= max;
            }
        });

        total.textContent = `${chosen} dari ${remaining} buku`;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER DAFTAR BUKU
    |--------------------------------------------------------------------------
    */
    function renderBooks(restore = false) {
        const books = readBooks();

        body.replaceChildren();

        if (!native.value) {
            return showEmpty('Pilih transaksi aktif terlebih dahulu.');
        }

        if (!books.length) {
            return showEmpty('Tidak ada sisa buku atau data detail peminjaman belum terbaca.');
        }

        books.forEach((book, index) => {
            const row = document.createElement('tr');

            row.innerHTML = `
                <td class="return-index"></td>
                <td class="return-book-title"></td>
                <td class="return-borrowed"></td>
                <td class="return-returned"></td>
                <td class="return-book-sisa"></td>

                <td>
                    <div class="transaksi-return-quantity">
                        <button type="button" data-return-minus aria-label="Kurangi jumlah">
                            <i class="bi bi-dash-lg"></i>
                        </button>

                        <input type="number" min="0" step="1" data-return-quantity>

                        <button type="button" data-return-plus aria-label="Tambah jumlah">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                </td>
            `;

            row.querySelector('.return-index').textContent = index + 1;
            row.querySelector('.return-book-title').textContent = book.judul;
            row.querySelector('.return-borrowed').textContent = book.borrowed;
            row.querySelector('.return-returned').textContent = book.returned;
            row.querySelector('.return-book-sisa').textContent = book.remaining;

            const input = row.querySelector('[data-return-quantity]');

            input.name = `jumlah[${book.id}]`;
            input.dataset.max = book.remaining;
            input.max = book.remaining;

            input.value = clamp(restore ? (oldJumlah[String(book.id)] ?? 0) : 0, book.remaining);
            input.setAttribute('aria-label', `Jumlah kembali ${book.judul}`);

            body.append(row);
        });

        all.disabled = false;

        recalculate();
    }

    /*
    |--------------------------------------------------------------------------
    | TOMBOL PLUS DAN MINUS
    |--------------------------------------------------------------------------
    */
    body.addEventListener('click', event => {
        const button = event.target.closest('[data-return-minus], [data-return-plus]');

        if (!button || button.disabled) return;

        const input = button.closest('.transaksi-return-quantity')?.querySelector('[data-return-quantity]');

        if (!input) return;

        const delta = button.hasAttribute('data-return-plus') ? 1 : -1;

        input.value = clamp(Number(input.value) + delta, Number(input.dataset.max) || 0);

        recalculate();
    });

    /*
    |--------------------------------------------------------------------------
    | INPUT MANUAL
    |--------------------------------------------------------------------------
    */
    body.addEventListener('input', event => {
        if (event.target.matches('[data-return-quantity]')) {
            recalculate();
        }
    });

    body.addEventListener('change', event => {
        if (event.target.matches('[data-return-quantity]')) {
            recalculate();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | KEMBALIKAN SEMUA
    |--------------------------------------------------------------------------
    */
    all.addEventListener('click', () => {
        body.querySelectorAll('[data-return-quantity]').forEach(input => {
            input.value = input.dataset.max;
        });

        recalculate();
    });

    /*
    |--------------------------------------------------------------------------
    | SAAT TRANSAKSI DIPILIH
    |--------------------------------------------------------------------------
    */
    native.addEventListener('change', () => {
        syncSelect();
        updateMember();
        renderBooks(false);
    });

    /*
    |--------------------------------------------------------------------------
    | VALIDASI FORM
    |--------------------------------------------------------------------------
    */
    form.addEventListener('submit', event => {
        if (!native.value) {
            event.preventDefault();

            alert('Silakan pilih transaksi aktif terlebih dahulu.');

            return;
        }

        recalculate();

        const count = [...body.querySelectorAll('[data-return-quantity]')]
            .reduce((sum, input) => sum + (Number(input.value) || 0), 0);

        if (count < 1) {
            event.preventDefault();

            alert('Pilih minimal satu buku untuk dikembalikan.');
        }
    });

    /*
    |--------------------------------------------------------------------------
    | INITIAL LOAD
    |--------------------------------------------------------------------------
    */
    syncSelect();
    resetSearch();

    if (dateDisplay) {
        dateDisplay.value = dateText(dateInput?.value);
    }

    renderCalendar();
    updateMember();
    renderBooks(Object.keys(oldJumlah).length > 0);
});