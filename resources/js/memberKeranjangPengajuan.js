document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('.keranjang-page');
    if (!page) return;

    const rows = Array.from(page.querySelectorAll('[data-cart-row]'));
    const totalBuku = document.getElementById('keranjangTotalBuku');

    const formAjukan = document.getElementById('keranjangAjukanForm');
    const buttonAjukan = document.getElementById('keranjangSubmitButton');
    const formKosongkan = document.getElementById('keranjangClearForm');

    const confirmModal = document.getElementById('keranjangConfirmModal');
    const confirmTitle = document.getElementById('keranjangConfirmTitle');
    const confirmDescription = document.getElementById('keranjangConfirmDescription');
    const confirmInfo = document.getElementById('keranjangConfirmInfo');
    const confirmBack = document.getElementById('keranjangConfirmBack');
    const confirmSubmit = document.getElementById('keranjangConfirmSubmit');
    const confirmSubmitText = document.getElementById('keranjangConfirmSubmitText');
    const confirmOverlay = confirmModal?.querySelector('.keranjang-confirm-overlay');

    const csrf = formAjukan?.querySelector('input[name="_token"]')?.value ||
        document.querySelector('meta[name="csrf-token"]')?.content;

    let requestAktif = 0;
    let adaKesalahan = false;
    let formMenungguKonfirmasi = null;
    let tombolSebelumnya = null;
    let sedangMenghapus = false;

    function clamp(value, stok) {
        const angka = Number(value);

        if (!Number.isFinite(angka) || stok < 1) {
            return 1;
        }

        return Math.max(1, Math.min(stok, Math.trunc(angka)));
    }

    function hitungTotal() {
        let total = 0;

        rows.forEach(row => {
            const input = row.querySelector('[data-quantity-input]');

            total += Number(input?.value) || 0;
        });

        if (totalBuku) {
            totalBuku.textContent = total;
        }
    }

    function tampilkanPesan(row, pesan = '') {
        const note = row.querySelector('[data-quantity-note]');

        if (note) {
            note.textContent = pesan;
        }
    }

    function sinkronkanForm(row) {
        const id = row.dataset.bookId;
        const input = row.querySelector('[data-quantity-input]');
        const hidden = formAjukan?.querySelector(`[data-submit-quantity="${id}"]`);

        if (hidden && input) {
            hidden.value = input.value;
        }
    }

    function aturTombol(row) {
        const stok = Number(row.dataset.stock) || 0;

        const input = row.querySelector('[data-quantity-input]');
        const minus = row.querySelector('[data-quantity-minus]');
        const plus = row.querySelector('[data-quantity-plus]');

        const nilai = Number(input?.value) || 0;
        const sibuk = row.dataset.saving === 'true';

        if (input) {
            input.disabled = sibuk || stok < 1;
        }

        if (minus) {
            minus.disabled = sibuk || stok < 1 || nilai <= 1;
        }

        if (plus) {
            plus.disabled = sibuk || stok < 1 || nilai >= stok;
        }
    }

    function perbaruiStatusAjukan() {
        if (buttonAjukan) {
            buttonAjukan.disabled = requestAktif > 0 || adaKesalahan;
        }
    }

    async function simpanJumlah(row, jumlah) {
        if (row.dataset.saving === 'true') {
            return;
        }

        const input = row.querySelector('[data-quantity-input]');
        const stok = Number(row.dataset.stock) || 0;
        const sebelumnya = Number(row.dataset.savedQuantity);

        if (!input || stok < 1) {
            tampilkanPesan(row, 'Stok buku tidak tersedia.');

            adaKesalahan = true;
            perbaruiStatusAjukan();
            return;
        }

        const nilaiBaru = clamp(jumlah, stok);
        input.value = nilaiBaru;

        if (nilaiBaru === sebelumnya) {
            aturTombol(row);
            hitungTotal();
            return;
        }

        row.dataset.saving = 'true';
        requestAktif++;

        aturTombol(row);
        perbaruiStatusAjukan();
        tampilkanPesan(row, '');

        try {
            const formData = new FormData();

            formData.append('_token', csrf || '');
            formData.append('_method', 'PATCH');
            formData.append('jumlah', String(nilaiBaru));

            const response = await fetch(row.dataset.updateUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });

            const hasil = await response.json().catch(() => null);

            if (!response.ok || !hasil?.success) {
                throw new Error(hasil?.message || 'Gagal menyimpan jumlah buku.');
            }

            const tersimpan = Number(hasil.jumlah ?? nilaiBaru);

            row.dataset.savedQuantity = tersimpan;
            input.value = tersimpan;
            adaKesalahan = false;

        } catch (error) {
            input.value = sebelumnya;

            tampilkanPesan(row, error.message || 'Gagal menyimpan perubahan.');

            adaKesalahan = true;

        } finally {
            row.dataset.saving = 'false';
            requestAktif--;

            aturTombol(row);
            sinkronkanForm(row);
            hitungTotal();
            perbaruiStatusAjukan();
        }
    }

    function bukaModalKonfirmasi(form, tipe, judulBuku = '') {
        if (!confirmModal || !form || sedangMenghapus) {
            return;
        }

        formMenungguKonfirmasi = form;
        tombolSebelumnya = document.activeElement;

        if (confirmSubmit) {
            confirmSubmit.disabled = false;
        }

        if (tipe === 'kosongkan') {
            if (confirmTitle) {
                confirmTitle.textContent = 'Kosongkan Keranjang?';
            }

            if (confirmDescription) {
                confirmDescription.textContent = 'Yakin ingin menghapus seluruh buku ' +
                    'dari keranjang pengajuan?';
            }

            if (confirmInfo) {
                confirmInfo.textContent = 'Semua buku dalam keranjang akan dihapus. ' +
                    'Kamu perlu menambahkannya kembali ' +
                    'jika ingin mengajukan peminjaman.';
            }

            if (confirmSubmitText) {
                confirmSubmitText.textContent = 'Ya, Kosongkan';
            }

        } else {
            if (confirmTitle) {
                confirmTitle.textContent = 'Hapus Buku?';
            }

            if (confirmDescription) {
                confirmDescription.textContent = 'Yakin ingin menghapus "' +
                    (judulBuku || 'buku ini') + '" dari keranjang?';
            }

            if (confirmInfo) {
                confirmInfo.textContent = 'Buku yang dihapus tidak akan ikut ' +
                    'dalam pengajuan peminjaman.';
            }

            if (confirmSubmitText) {
                confirmSubmitText.textContent = 'Ya, Hapus';
            }
        }

        confirmModal.classList.add('show');
        confirmModal.setAttribute('aria-hidden', 'false');

        confirmBack?.focus();
    }

    function tutupModalKonfirmasi() {
        if (!confirmModal || sedangMenghapus) {
            return;
        }

        confirmModal.classList.remove('show');
        confirmModal.setAttribute('aria-hidden', 'true');

        formMenungguKonfirmasi = null;

        if (tombolSebelumnya?.isConnected) {
            tombolSebelumnya.focus();
        }

        tombolSebelumnya = null;
    }

    formKosongkan?.addEventListener('submit', event => {
        event.preventDefault();

        bukaModalKonfirmasi(formKosongkan, 'kosongkan');
    });

    page.querySelectorAll('.keranjang-remove-form').forEach(form => {
        form.addEventListener('submit', event => {
            event.preventDefault();

            const row = form.closest('[data-cart-row]');
            const judulBuku = row?.querySelector('.keranjang-book-text strong')?.textContent?.trim() || '';

            bukaModalKonfirmasi(form, 'hapus', judulBuku);
        });
    });

    confirmBack?.addEventListener('click', () => {
        tutupModalKonfirmasi();
    });

    confirmOverlay?.addEventListener('click', () => {
        tutupModalKonfirmasi();
    });

    confirmSubmit?.addEventListener('click', () => {
        if (!formMenungguKonfirmasi || sedangMenghapus) {
            return;
        }

        if (requestAktif > 0) {
            if (confirmInfo) {
                confirmInfo.textContent = 'Perubahan jumlah sedang disimpan. ' +
                    'Selesaikan perubahan sebelum menghapus.';
            }

            return;
        }

        const form = formMenungguKonfirmasi;

        sedangMenghapus = true;
        confirmSubmit.disabled = true;

        if (confirmSubmitText) {
            confirmSubmitText.textContent = 'Memproses...';
        }

        HTMLFormElement.prototype.submit.call(form);
    });

    document.addEventListener('keydown', event => {
        if (!confirmModal?.classList.contains('show')) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            tutupModalKonfirmasi();
            return;
        }

        if (event.key === 'Tab') {
            const buttons = [confirmBack, confirmSubmit]
                .filter(button => button && !button.disabled);

            if (!buttons.length) return;

            const first = buttons[0];
            const last = buttons[buttons.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();

            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    rows.forEach(row => {
        const input = row.querySelector('[data-quantity-input]');
        const minus = row.querySelector('[data-quantity-minus]');
        const plus = row.querySelector('[data-quantity-plus]');

        if (!input) return;

        row.dataset.savedQuantity = input.value;
        row.dataset.saving = 'false';

        const stok = Number(row.dataset.stock) || 0;

        minus?.addEventListener('click', () => {
            simpanJumlah(row, Number(input.value) - 1);
        });

        plus?.addEventListener('click', () => {
            simpanJumlah(row, Number(input.value) + 1);
        });

        input.addEventListener('change', () => {
            const nilai = Number(input.value);

            if (!Number.isInteger(nilai) || nilai < 1 || nilai > stok) {
                input.value = row.dataset.savedQuantity;

                tampilkanPesan(row, 'Jumlah harus antara 1 dan ' + stok + '.');

                aturTombol(row);
                return;
            }

            simpanJumlah(row, nilai);
        });

        aturTombol(row);
        sinkronkanForm(row);
    });

    formAjukan?.addEventListener('submit', event => {
        if (requestAktif > 0) {
            event.preventDefault();

            alert('Perubahan jumlah sedang disimpan.');
            return;
        }

        const bermasalah = rows.some(row => {
            const input = row.querySelector('[data-quantity-input]');
            const jumlah = Number(input?.value);
            const stok = Number(row.dataset.stock);

            return (
                !Number.isInteger(jumlah) ||
                jumlah < 1 ||
                jumlah > stok
            );
        });

        if (bermasalah) {
            event.preventDefault();

            alert('Periksa jumlah buku. Ada jumlah ' + 'yang tidak sesuai dengan stok.');

            return;
        }

        rows.forEach(sinkronkanForm);

        if (buttonAjukan) {
            buttonAjukan.disabled = true;
        }
    });

    hitungTotal();
    perbaruiStatusAjukan();
});