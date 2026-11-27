document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('#notifikasi-member');
    const modal = document.querySelector('#memberNotifModal');

    if (!root || !modal) return;

    const $ = (selector, parent = document) => parent.querySelector(selector);
    const $$ = (selector, parent = document) => Array.from(parent.querySelectorAll(selector));

    let popupAktif = null;
    let detailController = null;
    let detailSequence = 0;
    let fokusSebelumnya = null;

    // Popup dropdown dan kalender
    function tutupPopup(kembalikanFokus = false) {
        if (!popupAktif) return;

        const popup = popupAktif;
        popupAktif = null;

        popup.wrapper.classList.remove('open');
        popup.trigger.setAttribute('aria-expanded', 'false');

        popup.menu.classList.remove('member-notif-floating');
        popup.menu.removeAttribute('style');
        popup.wrapper.appendChild(popup.menu);

        if (kembalikanFokus && popup.trigger.isConnected) {
            popup.trigger.focus();
        }
    }

    function posisiPopup() {
        if (!popupAktif) return;

        const { trigger, menu, tipe } = popupAktif;

        if (!trigger.isConnected) {
            tutupPopup();
            return;
        }

        const rect = trigger.getBoundingClientRect();

        if (!rect.width || !rect.height) {
            tutupPopup();
            return;
        }

        const margin = 10;
        const jarak = 6;
        const viewportWidth = window.innerWidth;
        const viewportHeight = window.innerHeight;

        const lebarIdeal = tipe === 'calendar' ? 280 : rect.width;
        const lebar = Math.max(1, Math.min(lebarIdeal, viewportWidth - margin * 2));
        const kiri = Math.max(margin, Math.min(rect.left, viewportWidth - lebar - margin));

        menu.style.position = 'fixed';
        menu.style.display = 'block';
        menu.style.visibility = 'hidden';
        menu.style.left = `${kiri}px`;
        menu.style.top = '0px';
        menu.style.bottom = 'auto';
        menu.style.width = `${lebar}px`;
        menu.style.minWidth = '0';
        menu.style.maxWidth = `${lebar}px`;
        menu.style.maxHeight = 'none';

        const tinggiAsli = menu.scrollHeight;
        const ruangBawah = viewportHeight - rect.bottom - margin - jarak;
        const ruangAtas = rect.top - margin - jarak;

        const bukaKeAtas = ruangBawah < tinggiAsli && ruangAtas > ruangBawah;
        const ruangTersedia = Math.max(35, bukaKeAtas ? ruangAtas : ruangBawah);

        const tinggi = Math.min(tinggiAsli, ruangTersedia, tipe === 'calendar' ? 350 : 220);
        const atas = bukaKeAtas ? rect.top - jarak - tinggi : rect.bottom + jarak;

        menu.style.top = `${Math.max(margin, atas)}px`;
        menu.style.maxHeight = `${tinggi}px`;
        menu.style.overflowY = tinggi < tinggiAsli ? 'auto' : 'hidden';
        menu.style.visibility = 'visible';
        menu.style.zIndex = '12000';
    }

    function bukaPopup(wrapper, trigger, menu, tipe) {
        if (popupAktif?.wrapper === wrapper) {
            tutupPopup(true);
            return;
        }

        tutupPopup();

        wrapper.classList.add('open');
        trigger.setAttribute('aria-expanded', 'true');

        document.body.appendChild(menu);
        menu.classList.add('member-notif-floating');

        popupAktif = { wrapper, trigger, menu, tipe };

        posisiPopup();
    }

    document.addEventListener('pointerdown', event => {
        if (!popupAktif) return;

        const { wrapper, menu } = popupAktif;

        if (!wrapper.contains(event.target) && !menu.contains(event.target)) {
            tutupPopup();
        }
    });

    window.addEventListener('resize', posisiPopup);

    document.addEventListener('scroll', event => {
        if (!popupAktif) return;

        if (popupAktif.menu.contains(event.target)) {
            return;
        }

        posisiPopup();
    }, true);

    // Custom dropdown
    $$('[data-member-select]', root).forEach(wrapper => {
        const input = $('input[type="hidden"]', wrapper);
        const trigger = $('.member-notif-select-button', wrapper);
        const label = $('.member-notif-select-text', wrapper);
        const menu = $('.member-notif-select-menu', wrapper);

        if (!input || !trigger || !label || !menu) {
            return;
        }

        const options = $$('.member-notif-select-option', menu);

        function sinkronPilihan() {
            let pilihanAktif = null;

            options.forEach(option => {
                const selected = (option.dataset.value ?? '') === input.value;

                option.classList.toggle('active', selected);
                option.setAttribute('aria-selected', String(selected));

                if (selected) {
                    pilihanAktif = option;
                }
            });

            if (pilihanAktif) {
                label.textContent = $('span', pilihanAktif)?.textContent.trim() || '';
            }
        }

        sinkronPilihan();

        trigger.addEventListener('click', event => {
            event.preventDefault();

            bukaPopup(wrapper, trigger, menu, 'select');
        });

        trigger.addEventListener('keydown', event => {
            if (event.key !== 'ArrowDown') {
                return;
            }

            event.preventDefault();

            if (popupAktif?.wrapper !== wrapper) {
                bukaPopup(wrapper, trigger, menu, 'select');
            }

            const active = options.find(option => option.classList.contains('active'));

            (active || options[0])?.focus();
        });

        options.forEach((option, index) => {
            option.addEventListener('click', event => {
                event.preventDefault();

                input.value = option.dataset.value ?? '';

                sinkronPilihan();

                input.dispatchEvent(new Event('change', { bubbles: true }));

                tutupPopup(true);
            });

            option.addEventListener('keydown', event => {
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    options[(index + 1) % options.length]?.focus();
                }

                if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    options[(index - 1 + options.length) % options.length]?.focus();
                }
            });
        });
    });

    // Kalender
    const namaBulan = [
        'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];

    function tanggalDariISO(value) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value || '')) {
            return null;
        }

        const [year, month, day] = value.split('-').map(Number);
        const date = new Date(year, month - 1, day);

        if (
            date.getFullYear() !== year ||
            date.getMonth() !== month - 1 ||
            date.getDate() !== day
        ) {
            return null;
        }

        return date;
    }

    function tanggalKeISO(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    function formatTanggal(date) {
        return [
            String(date.getDate()).padStart(2, '0'),
            namaBulan[date.getMonth()],
            date.getFullYear()
        ].join(' ');
    }

    $$('[data-member-date]', root).forEach(wrapper => {
        const input = $('input[type="hidden"]', wrapper);
        const trigger = $('.member-notif-date-button', wrapper);
        const label = $('.member-notif-date-text', wrapper);
        const menu = $('.member-notif-calendar', wrapper);

        if (!input || !trigger || !label || !menu) {
            return;
        }

        const title = $('.member-notif-calendar-title', menu);
        const grid = $('.member-notif-calendar-grid', menu);
        const prev = $('[data-month-prev]', menu);
        const next = $('[data-month-next]', menu);

        if (!title || !grid || !prev || !next) {
            return;
        }

        let selected = tanggalDariISO(input.value);
        let viewYear = (selected || new Date()).getFullYear();
        let viewMonth = (selected || new Date()).getMonth();

        function updateLabel() {
            label.textContent = selected ? formatTanggal(selected) : 'Pilih Tanggal';
        }

        function renderCalendar() {
            title.textContent = `${namaBulan[viewMonth]} ${viewYear}`;
            grid.replaceChildren();

            const hariPertama = new Date(viewYear, viewMonth, 1).getDay();
            const jumlahHari = new Date(viewYear, viewMonth + 1, 0).getDate();
            const today = new Date();

            for (let i = 0; i < hariPertama; i++) {
                const empty = document.createElement('span');
                empty.className = 'member-notif-calendar-empty';

                grid.appendChild(empty);
            }

            for (let day = 1; day <= jumlahHari; day++) {
                const date = new Date(viewYear, viewMonth, day);
                const button = document.createElement('button');

                button.type = 'button';
                button.className = 'member-notif-calendar-day';
                button.textContent = String(day);
                button.setAttribute('aria-label', formatTanggal(date));

                if (tanggalKeISO(date) === tanggalKeISO(today)) {
                    button.classList.add('today');
                }

                if (selected && tanggalKeISO(date) === tanggalKeISO(selected)) {
                    button.classList.add('selected');
                    button.setAttribute('aria-pressed', 'true');
                }

                button.addEventListener('click', () => {
                    selected = date;
                    input.value = tanggalKeISO(date);

                    updateLabel();
                    tutupPopup(true);
                });

                grid.appendChild(button);
            }
        }

        prev.addEventListener('click', () => {
            viewMonth--;

            if (viewMonth < 0) {
                viewMonth = 11;
                viewYear--;
            }

            renderCalendar();
            posisiPopup();
        });

        next.addEventListener('click', () => {
            viewMonth++;

            if (viewMonth > 11) {
                viewMonth = 0;
                viewYear++;
            }

            renderCalendar();
            posisiPopup();
        });

        trigger.addEventListener('click', event => {
            event.preventDefault();

            if (popupAktif?.wrapper !== wrapper) {
                renderCalendar();
            }

            bukaPopup(wrapper, trigger, menu, 'calendar');
        });

        updateLabel();
        renderCalendar();
    });

    // Filter dan Show Entries
    const filterForm = $('#memberNotifFilter');
    const entriesInput = $('#memberNotifEntries');

    filterForm?.addEventListener('submit', () => {
        tutupPopup();

        const actionUrl = new URL(filterForm.action, window.location.origin);

        actionUrl.hash = 'notifikasi-member';
        filterForm.action = actionUrl.toString();
    });

    entriesInput?.addEventListener('change', () => {
        if (!filterForm) return;

        filterForm.requestSubmit();
    });

    // Modal detail
    const modalTitle = $('#memberNotifModalTitle');
    const modalMessage = $('#memberNotifModalMessage');
    const modalDate = $('#memberNotifModalDate');
    const modalCategory = $('#memberNotifModalCategory');
    const modalClose = $('#memberNotifClose');

    function bukaModal() {
        tutupPopup();

        fokusSebelumnya = document.activeElement;

        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');

        modalClose?.focus();
    }

    function tutupModal() {
        detailSequence++;
        detailController?.abort();

        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');

        if (fokusSebelumnya?.isConnected) {
            fokusSebelumnya.focus();
        }

        fokusSebelumnya = null;
    }

    modalClose?.addEventListener('click', tutupModal);
    $('.member-notif-modal-overlay', modal)?.addEventListener('click', tutupModal);

    function renderDetail(data) {
        modalTitle.textContent = data.judul || '-';
        modalMessage.textContent = data.pesan || '-';
        modalDate.textContent = data.tanggal || '-';

        const allowed = ['pengumuman', 'informasi', 'pengingat', 'peringatan'];
        const kategori = allowed.includes(data.kategori) ? data.kategori : 'pengumuman';

        modalCategory.className = 'member-notification-category ' + kategori;
        modalCategory.textContent = kategori.charAt(0).toUpperCase() + kategori.slice(1);
    }

    // CSRF
    function ambilCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');

        if (meta?.content) {
            return meta.content;
        }

        const hiddenInput = document.querySelector('input[name="_token"]');

        return hiddenInput?.value || '';
    }

    // Tandai sudah dibaca
    async function tandaiDibaca(button, signal) {
        const token = ambilCsrfToken();

        if (!token) {
            throw new Error('CSRF token tidak ditemukan pada layout dashboard.');
        }

        const response = await fetch(button.dataset.readUrl, {
            method: 'POST',
            credentials: 'same-origin',
            signal,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token
            }
        });

        if (!response.ok) {
            throw new Error('Gagal memperbarui status baca.');
        }

        const result = await response.json();

        if (signal?.aborted) return;

        const row = button.closest('[data-notif-row]');
        const status = row?.querySelector('[data-read-status]');

        row?.classList.remove('is-unread');

        if (status) {
            status.textContent = 'Sudah Dibaca';
            status.classList.add('read');
        }

        const badge = $('#memberNotifUnreadCount');

        if (badge) {
            badge.textContent = `${result.jumlah_belum_dibaca} Belum Dibaca`;
        }
    }

    // Memuat detail notifikasi
    $$('[data-notif-detail]', root).forEach(button => {
        button.addEventListener('click', async () => {
            detailController?.abort();
            detailController = new AbortController();

            const signal = detailController.signal;
            const sequence = ++detailSequence;

            modalTitle.textContent = 'Memuat notifikasi...';
            modalMessage.textContent = '';
            modalDate.textContent = '';
            modalCategory.textContent = '';

            bukaModal();

            try {
                const response = await fetch(button.dataset.detailUrl, {
                    credentials: 'same-origin',
                    signal,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    throw new Error('Detail notifikasi tidak dapat dimuat.');
                }

                const result = await response.json();

                if (sequence !== detailSequence || !modal.classList.contains('show')) {
                    return;
                }

                renderDetail(result.data);

                const row = button.closest('[data-notif-row]');
                const belumDibaca = row?.classList.contains('is-unread');

                if (belumDibaca) {
                    try {
                        await tandaiDibaca(button, signal);
                    } catch (error) {
                        if (error.name === 'AbortError') {
                            return;
                        }

                        console.error('Gagal memperbarui status baca:', error);
                    }
                }
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                if (sequence !== detailSequence) {
                    return;
                }

                modalTitle.textContent = 'Gagal memuat notifikasi';
                modalMessage.textContent = error.message;
                modalDate.textContent = '';
            }
        });
    });

    // Keyboard
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') {
            return;
        }

        if (popupAktif) {
            event.preventDefault();
            tutupPopup(true);
            return;
        }

        if (modal.classList.contains('show')) {
            event.preventDefault();
            tutupModal();
        }
    });

    modal.addEventListener('keydown', event => {
        if (event.key !== 'Tab' || !modal.classList.contains('show')) {
            return;
        }

        const focusable = $$('button:not([disabled]), a[href], input:not([disabled])', modal)
            .filter(element => element.offsetParent !== null);

        if (!focusable.length) {
            event.preventDefault();
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
});