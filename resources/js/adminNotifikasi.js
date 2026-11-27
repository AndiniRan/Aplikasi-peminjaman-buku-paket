
document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('.admin-notif-page');
    if (!page) return;

    const $ = (selector, root = document) =>
        root.querySelector(selector);

    const $$ = (selector, root = document) =>
        Array.from(root.querySelectorAll(selector));

    const kirimModal = $('#kirimNotifikasiModal');
    const detailModal = $('#detailNotifikasiModal');
    const openKirim = $('#openKirimNotifikasi');
    const formKirim = $('#formKirimNotifikasi');
    const submitKirim = $('#submitKirimNotif');

    const targetInput = $('#notifTarget');
    const memberSection = $('#notifMemberSection');
    const searchMember = $('#cariMemberNotif');
    const hasilMember = $('#hasilCariMember');
    const daftarDipilih = $('#daftarMemberDipilih');
    const jumlahDipilih = $('#jumlahMemberDipilih');
    const hiddenMemberIds = $('#hiddenMemberIds');

    const memberUrl = page.dataset.memberUrl;
    const detailBase = page.dataset.detailBase;
    const memberDipilih = new Map();

    let popupAktif = null;
    let modalAktif = null;
    let fokusSebelumnya = null;
    let sedangMengirim = false;
    let debounceTimer = null;
    let searchController = null;
    let searchSequence = 0;
    let detailSequence = 0;

    /*
    |--------------------------------------------------------------------------
    | FLOATING POPUP
    |--------------------------------------------------------------------------
    */
    function tutupPopup(kembalikanFokus = false) {
        if (!popupAktif) return;

        const popup = popupAktif;
        popupAktif = null;

        popup.wrapper.classList.remove('open');
        popup.trigger.setAttribute('aria-expanded', 'false');

        popup.menu.classList.remove('admin-notif-floating');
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
        const gap = 6;
        const viewportWidth = window.innerWidth;
        const viewportHeight = window.innerHeight;

        const idealWidth = tipe === 'date'
            ? 280
            : rect.width;

        const width = Math.min(
            idealWidth,
            viewportWidth - margin * 2
        );

        const left = Math.max(
            margin,
            Math.min(
                rect.left,
                viewportWidth - width - margin
            )
        );

        // Ukur tinggi popup sesungguhnya.
        menu.style.position = 'fixed';
        menu.style.display = 'block';
        menu.style.visibility = 'hidden';
        menu.style.left = `${left}px`;
        menu.style.width = `${width}px`;
        menu.style.minWidth = '0';
        menu.style.maxWidth = `${width}px`;
        menu.style.maxHeight = 'none';
        menu.style.top = '0px';
        menu.style.bottom = 'auto';

        const realHeight = menu.scrollHeight;
        const below = viewportHeight - rect.bottom - margin - gap;
        const above = rect.top - margin - gap;

        const openUp = below < realHeight && above > below;
        const room = Math.max(35, openUp ? above : below);

        const height = Math.min(realHeight, room);
        const top = openUp
            ? rect.top - gap - height
            : rect.bottom + gap;

        menu.style.top = `${Math.max(margin, top)}px`;
        menu.style.maxHeight = `${height}px`;
        menu.style.overflowY = height < realHeight
            ? 'auto'
            : 'hidden';

        // Scroll tetap bisa dipakai bila perlu,
        // tetapi scrollbar disembunyikan oleh CSS.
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
        menu.classList.add('admin-notif-floating');

        popupAktif = { wrapper, trigger, menu, tipe };

        posisiPopup();
    }

    document.addEventListener('pointerdown', event => {
        if (!popupAktif) return;

        const { wrapper, menu } = popupAktif;

        if (
            !wrapper.contains(event.target) &&
            !menu.contains(event.target)
        ) {
            tutupPopup();
        }
    });

    window.addEventListener('resize', posisiPopup);

    document.addEventListener('scroll', event => {
        if (!popupAktif) return;
        if (popupAktif.menu.contains(event.target)) return;
        posisiPopup();
    }, true);

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && popupAktif) {
            event.preventDefault();
            tutupPopup(true);
        }
    });

    /*
    |--------------------------------------------------------------------------
    | CUSTOM DROPDOWN
    |--------------------------------------------------------------------------
    */
    $$('[data-notif-select]', page).forEach(wrapper => {
        const input = $('input[type="hidden"]', wrapper);
        const trigger = $('.admin-notif-select-button', wrapper);
        const label = $('.admin-notif-select-text', wrapper);
        const menu = $('.admin-notif-select-options', wrapper);

        if (!input || !trigger || !label || !menu) return;

        const options = $$('.admin-notif-select-option', menu);

        if (wrapper.classList.contains('admin-notif-modal-select')) {
            menu.dataset.modalOptions = 'true';
        }

        function sinkronPilihan() {
            let active = null;

            options.forEach(option => {
                const selected =
                    (option.dataset.value ?? '') === input.value;

                option.classList.toggle('active', selected);
                option.setAttribute(
                    'aria-selected',
                    String(selected)
                );

                if (selected) active = option;
            });

            if (active) {
                label.textContent = active.textContent.trim();
            }
        }

        sinkronPilihan();

        trigger.addEventListener('click', event => {
            event.preventDefault();
            bukaPopup(wrapper, trigger, menu, 'select');
        });

        trigger.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();

                if (popupAktif?.wrapper !== wrapper) {
                    bukaPopup(wrapper, trigger, menu, 'select');
                }

                const selected = options.find(
                    option => option.classList.contains('active')
                );

                (selected || options[0])?.focus();
            }
        });

        options.forEach((option, index) => {
            option.addEventListener('click', event => {
                event.preventDefault();

                input.value = option.dataset.value ?? '';
                sinkronPilihan();

                input.dispatchEvent(
                    new Event('change', { bubbles: true })
                );

                tutupPopup(true);
            });

            option.addEventListener('keydown', event => {
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    options[(index + 1) % options.length].focus();
                }

                if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    options[
                        (index - 1 + options.length) % options.length
                    ].focus();
                }
            });
        });
    });

    /*
    |--------------------------------------------------------------------------
    | CUSTOM CALENDAR - TANPA FOOTER
    |--------------------------------------------------------------------------
    */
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

    $$('[data-notif-date]', page).forEach(wrapper => {
        const input = $('input[type="hidden"]', wrapper);
        const trigger = $('.admin-notif-date-button', wrapper);
        const label = $('.admin-notif-date-text', wrapper);
        const calendar = $('.admin-notif-calendar', wrapper);
        const title = $('.admin-notif-calendar-title', calendar);
        const grid = $('.admin-notif-calendar-grid', calendar);
        const prev = $('[data-month-prev]', calendar);
        const next = $('[data-month-next]', calendar);

        if (!input || !trigger || !calendar || !grid) return;

        let selected = tanggalDariISO(input.value);

        let viewYear = (selected || new Date()).getFullYear();
        let viewMonth = (selected || new Date()).getMonth();

        function updateLabel() {
            label.textContent = selected
                ? formatTanggal(selected)
                : 'Pilih Tanggal';
        }

        function renderKalender() {
            title.textContent =
                `${namaBulan[viewMonth]} ${viewYear}`;

            grid.replaceChildren();

            const offset = new Date(
                viewYear,
                viewMonth,
                1
            ).getDay();

            const days = new Date(
                viewYear,
                viewMonth + 1,
                0
            ).getDate();

            const today = new Date();

            for (let i = 0; i < offset; i++) {
                const empty = document.createElement('span');
                empty.className = 'admin-notif-calendar-empty';
                grid.appendChild(empty);
            }

            for (let day = 1; day <= days; day++) {
                const date = new Date(viewYear, viewMonth, day);

                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'admin-notif-calendar-day';
                button.textContent = String(day);
                button.setAttribute('aria-label', formatTanggal(date));

                if (
                    date.getFullYear() === today.getFullYear() &&
                    date.getMonth() === today.getMonth() &&
                    date.getDate() === today.getDate()
                ) {
                    button.classList.add('today');
                }

                if (
                    selected &&
                    tanggalKeISO(selected) === tanggalKeISO(date)
                ) {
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

        prev?.addEventListener('click', () => {
            viewMonth--;

            if (viewMonth < 0) {
                viewMonth = 11;
                viewYear--;
            }

            renderKalender();
            posisiPopup();
        });

        next?.addEventListener('click', () => {
            viewMonth++;

            if (viewMonth > 11) {
                viewMonth = 0;
                viewYear++;
            }

            renderKalender();
            posisiPopup();
        });

        trigger.addEventListener('click', event => {
            event.preventDefault();

            if (popupAktif?.wrapper !== wrapper) {
                renderKalender();
            }

            bukaPopup(wrapper, trigger, calendar, 'date');
        });

        updateLabel();
        renderKalender();
    });

    /*
    |--------------------------------------------------------------------------
    | MODAL
    |--------------------------------------------------------------------------
    */
    function bukaModal(modal) {
        if (!modal) return;

        tutupPopup();

        fokusSebelumnya = document.activeElement;
        modalAktif = modal;

        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');

        const first = $(
            '.admin-notif-select-button, input:not([type="hidden"]), button',
            modal
        );

        first?.focus();
    }

    function tutupModal(modal) {
        if (!modal || sedangMengirim) return;

        tutupPopup();

        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');

        if (modalAktif === modal) {
            modalAktif = null;
        }

        detailSequence++;

        if (fokusSebelumnya?.isConnected) {
            fokusSebelumnya.focus();
        }

        fokusSebelumnya = null;
    }

    $$('[data-close-modal]', page).forEach(button => {
        button.addEventListener('click', () => {
            tutupModal(button.closest('.admin-notif-modal'));
        });
    });

    /*
    |--------------------------------------------------------------------------
    | MEMBER TERTENTU
    |--------------------------------------------------------------------------
    */
    function sinkronTarget() {
        const tertentu = targetInput?.value === 'tertentu';

        if (memberSection) {
            memberSection.hidden = !tertentu;
        }

        if (searchMember) {
            searchMember.disabled = !tertentu;
        }

        $$('input[name="member_ids[]"]', hiddenMemberIds)
            .forEach(input => {
                input.disabled = !tertentu;
            });

        if (!tertentu) {
            clearTimeout(debounceTimer);
            searchController?.abort();
            searchSequence++;
        } else {
            cariMember();
        }
    }

    targetInput?.addEventListener('change', sinkronTarget);

    openKirim?.addEventListener('click', () => {
        bukaModal(kirimModal);
        sinkronTarget();
    });

    function tampilkanHint(pesan) {
        if (!hasilMember) return;

        hasilMember.replaceChildren();

        const element = document.createElement('div');
        element.className = 'admin-notif-member-hint';
        element.textContent = pesan;

        hasilMember.appendChild(element);
    }

    function renderMemberDipilih() {
        if (!daftarDipilih || !hiddenMemberIds) return;

        daftarDipilih.replaceChildren();
        hiddenMemberIds.replaceChildren();

        memberDipilih.forEach(member => {
            const chip = document.createElement('span');
            chip.className = 'admin-notif-chip';

            const name = document.createElement('span');
            name.textContent = member.name;

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.setAttribute(
                'aria-label',
                `Hapus ${member.name}`
            );

            remove.addEventListener('click', () => {
                memberDipilih.delete(Number(member.id));
                renderMemberDipilih();
                cariMember();
            });

            chip.append(name, remove);
            daftarDipilih.appendChild(chip);

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'member_ids[]';
            input.value = String(member.id);
            input.disabled = targetInput.value !== 'tertentu';

            hiddenMemberIds.appendChild(input);
        });

        jumlahDipilih.textContent = String(memberDipilih.size);
    }

    function renderHasilMember(members) {
        hasilMember.replaceChildren();

        if (!Array.isArray(members) || members.length === 0) {
            tampilkanHint('Member tidak ditemukan.');
            return;
        }

        members.forEach(member => {
            const id = Number(member.id);
            const selected = memberDipilih.has(id);

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'admin-notif-member-option';
            button.disabled = selected;

            const info = document.createElement('div');

            const name = document.createElement('strong');
            name.textContent = member.name || '-';

            const detail = document.createElement('small');
            detail.textContent = [
                member.nis || '-',
                member.kelas || (
                    member.role === 'guru' ? 'Guru' : 'Siswa'
                )
            ].join(' · ');

            const icon = document.createElement('i');
            icon.className = selected
                ? 'bi bi-check-circle-fill'
                : 'bi bi-plus-circle';

            info.append(name, detail);
            button.append(info, icon);

            button.addEventListener('click', () => {
                memberDipilih.set(id, member);
                renderMemberDipilih();
                cariMember();
            });

            hasilMember.appendChild(button);
        });
    }

    async function cariMember() {
        if (
            !memberUrl ||
            targetInput?.value !== 'tertentu'
        ) {
            return;
        }

        searchController?.abort();
        searchController = new AbortController();

        const sequence = ++searchSequence;
        const keyword = searchMember.value.trim();

        tampilkanHint('Mencari member...');

        try {
            const url = new URL(memberUrl, window.location.origin);
            url.searchParams.set('q', keyword);

            const response = await fetch(url.toString(), {
                signal: searchController.signal,
                headers: {
                    Accept: 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Gagal memuat member.');
            }

            const members = await response.json();

            if (
                sequence !== searchSequence ||
                targetInput.value !== 'tertentu'
            ) {
                return;
            }

            renderHasilMember(members);

        } catch (error) {
            if (error.name === 'AbortError') return;

            if (sequence === searchSequence) {
                tampilkanHint(
                    'Gagal mencari member. Coba lagi.'
                );
            }
        }
    }

    searchMember?.addEventListener('input', () => {
        clearTimeout(debounceTimer);

        debounceTimer = setTimeout(cariMember, 300);
    });

    /*
    |--------------------------------------------------------------------------
    | SUBMIT NOTIFIKASI
    |--------------------------------------------------------------------------
    */
    formKirim?.addEventListener('submit', event => {
        if (sedangMengirim) {
            event.preventDefault();
            return;
        }

        const judul = $('#notifJudul');
        const pesan = $('#notifPesan');

        if (
            targetInput.value === 'tertentu' &&
            memberDipilih.size === 0
        ) {
            event.preventDefault();
            tampilkanHint(
                'Pilih minimal satu member sebelum mengirim.'
            );
            searchMember.focus();
            return;
        }

        if (!judul.value.trim()) {
            event.preventDefault();
            judul.focus();
            return;
        }

        if (!pesan.value.trim()) {
            event.preventDefault();
            pesan.focus();
            return;
        }

        if (!formKirim.checkValidity()) {
            event.preventDefault();
            formKirim.reportValidity();
            return;
        }

        tutupPopup();
        sedangMengirim = true;

        submitKirim.disabled = true;
        submitKirim.innerHTML =
            '<i class="bi bi-hourglass-split"></i> Mengirim...';
    });

    /*
    |--------------------------------------------------------------------------
    | DETAIL NOTIFIKASI
    |--------------------------------------------------------------------------
    */
    function setText(selector, value) {
        const el = $(selector);

        if (el) {
            el.textContent =
                value === null || value === undefined
                    ? '-'
                    : String(value);
        }
    }

    function renderDetail(data) {
        setText('#detailNotifJudul', data.judul);
        setText('#detailNotifPesan', data.pesan);
        setText('#detailNotifPengirim', data.pengirim);
        setText('#detailNotifTanggal', data.tanggal);
        setText('#detailNotifTotal', data.jumlah_penerima);
        setText('#detailNotifDibaca', data.jumlah_dibaca);

        const badge = $('#detailNotifKategori');

        if (badge) {
            const allowed = [
                'pengumuman',
                'informasi',
                'pengingat',
                'peringatan'
            ];

            const kategori = allowed.includes(data.kategori)
                ? data.kategori
                : 'informasi';

            badge.className =
                'admin-notif-category ' + kategori;

            badge.textContent =
                kategori.charAt(0).toUpperCase() +
                kategori.slice(1);
        }

        const container = $('#detailNotifPenerima');
        container.replaceChildren();

        const members = Array.isArray(data.penerima)
            ? data.penerima
            : [];

        if (!members.length) {
            const empty = document.createElement('div');
            empty.className = 'admin-notif-member-hint';
            empty.textContent = 'Belum ada penerima.';
            container.appendChild(empty);
            return;
        }

        members.forEach(member => {
            const row = document.createElement('div');
            row.className = 'admin-notif-recipient-row';

            const info = document.createElement('div');

            const name = document.createElement('strong');
            name.textContent = member.nama || '-';

            const detail = document.createElement('small');
            detail.textContent = [
                member.nis || '-',
                member.kelas || '-'
            ].join(' · ');

            info.append(name, detail);

            const status = document.createElement('span');
            status.className = member.dibaca
                ? 'admin-notif-read done'
                : 'admin-notif-read';

            status.textContent = member.dibaca
                ? 'Sudah Dibaca'
                : 'Belum Dibaca';

            if (member.dibaca && member.read_at) {
                status.title = member.read_at;
            }

            row.append(info, status);
            container.appendChild(row);
        });
    }

    $$('[data-view-notif]', page).forEach(button => {
        button.addEventListener('click', async () => {
            const id = button.dataset.viewNotif;
            if (!id || !detailBase) return;

            const sequence = ++detailSequence;

            bukaModal(detailModal);

            setText('#detailNotifJudul', 'Memuat...');
            setText('#detailNotifPesan', '');
            setText('#detailNotifPengirim', '-');
            setText('#detailNotifTanggal', '-');
            setText('#detailNotifTotal', '0');
            setText('#detailNotifDibaca', '0');

            $('#detailNotifPenerima').replaceChildren();

            try {
                const response = await fetch(
                    `${detailBase}/${encodeURIComponent(id)}`,
                    {
                        headers: {
                            Accept: 'application/json'
                        }
                    }
                );

                if (!response.ok) {
                    throw new Error('Gagal memuat detail.');
                }

                const data = await response.json();

                if (
                    sequence !== detailSequence ||
                    !detailModal.classList.contains('show')
                ) {
                    return;
                }

                renderDetail(data);

            } catch (error) {
                if (sequence !== detailSequence) return;

                setText(
                    '#detailNotifJudul',
                    'Detail tidak tersedia'
                );
                setText('#detailNotifPesan', error.message);
            }
        });
    });

    /*
    |--------------------------------------------------------------------------
    | INITIALIZE
    |--------------------------------------------------------------------------
    */
    renderMemberDipilih();
    sinkronTarget();

    if ($('.admin-notif-alert.error', page)) {
        bukaModal(kirimModal);
    }
});