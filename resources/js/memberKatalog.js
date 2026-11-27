document.addEventListener('DOMContentLoaded', function () {
    /*
    |--------------------------------------------------------------------------
    | KATALOG BUKU MEMBER
    |--------------------------------------------------------------------------
    */
    const searchInput = document.getElementById('memberKatalogSearch');
    const categoryInput = document.getElementById('memberKatalogKategori');
    const items = Array.from(document.querySelectorAll('.member-katalog-item'));
    const emptyState = document.getElementById('memberKatalogEmpty');
    const pagination = document.getElementById('memberKatalogPagination');

    let currentPage = 1;
    const perPage = 10;

    /*
    |--------------------------------------------------------------------------
    | FILTER DATA KATALOG
    |--------------------------------------------------------------------------
    */
    function getFilteredItems() {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        const category = (categoryInput?.value || '').trim().toLowerCase();

        return items.filter(function (item) {
            const searchData = (item.dataset.search || '').toLowerCase();
            const itemCategory = (item.dataset.category || '').toLowerCase();

            const matchSearch = searchData.includes(keyword);
            const matchCategory = category === '' || itemCategory === category;

            return matchSearch && matchCategory;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER KATALOG
    |--------------------------------------------------------------------------
    */
    function renderKatalog() {
        const filteredItems = getFilteredItems();
        const totalPages = Math.max(1, Math.ceil(filteredItems.length / perPage));

        if (currentPage > totalPages) {
            currentPage = totalPages;
        }

        if (currentPage < 1) {
            currentPage = 1;
        }

        items.forEach(function (item) {
            item.style.display = 'none';
        });

        const start = (currentPage - 1) * perPage;
        const end = start + perPage;
        const visibleItems = filteredItems.slice(start, end);

        visibleItems.forEach(function (item) {
            item.style.display = '';
        });

        if (emptyState) {
            emptyState.classList.toggle('show', filteredItems.length === 0);
        }

        renderPagination(filteredItems.length, totalPages);
    }

    /*
    |--------------------------------------------------------------------------
    | PAGINATION KATALOG
    |--------------------------------------------------------------------------
    */
    function renderPagination(total, totalPages) {
        if (!pagination) {
            return;
        }

        pagination.innerHTML = '';

        if (total === 0) {
            return;
        }

        /*
        |----------------------------------------------------------
        | PREVIOUS
        |----------------------------------------------------------
        */
        const previousButton = document.createElement('button');

        previousButton.type = 'button';
        previousButton.innerHTML = '<i class="bi bi-chevron-left"></i>';
        previousButton.disabled = currentPage === 1;

        previousButton.addEventListener('click', function () {
            if (currentPage > 1) {
                currentPage--;
                renderKatalog();
            }
        });

        pagination.appendChild(previousButton);

        /*
        |----------------------------------------------------------
        | NOMOR HALAMAN
        |----------------------------------------------------------
        */
        for (let page = 1; page <= totalPages; page++) {
            const button = document.createElement('button');

            button.type = 'button';
            button.textContent = page;

            if (page === currentPage) {
                button.classList.add('active');
            }

            button.addEventListener('click', function () {
                currentPage = page;
                renderKatalog();
            });

            pagination.appendChild(button);
        }

        /*
        |----------------------------------------------------------
        | NEXT
        |----------------------------------------------------------
        */
        const nextButton = document.createElement('button');

        nextButton.type = 'button';
        nextButton.innerHTML = '<i class="bi bi-chevron-right"></i>';
        nextButton.disabled = currentPage === totalPages;

        nextButton.addEventListener('click', function () {
            if (currentPage < totalPages) {
                currentPage++;
                renderKatalog();
            }
        });

        pagination.appendChild(nextButton);
    }

    /*
    |--------------------------------------------------------------------------
    | SEARCH KATALOG
    |--------------------------------------------------------------------------
    */
    searchInput?.addEventListener('input', function () {
        currentPage = 1;
        renderKatalog();
    });

    /*
    |--------------------------------------------------------------------------
    | FILTER KATEGORI
    |--------------------------------------------------------------------------
    */
    categoryInput?.addEventListener('change', function () {
        currentPage = 1;
        renderKatalog();
    });

    /*
    |--------------------------------------------------------------------------
    | CUSTOM DROPDOWN KATEGORI
    |--------------------------------------------------------------------------
    */
    const filterSelect = document.querySelector('.member-katalog-filter-select');

    if (filterSelect) {
        const filterButton = filterSelect.querySelector('.member-katalog-filter-button');
        const filterText = filterButton?.querySelector('span');
        const filterOptions = filterSelect.querySelectorAll('.member-katalog-filter-options button');

        const targetId = filterSelect.dataset.target;
        const targetInput = targetId ? document.getElementById(targetId) : null;

        /*
        |----------------------------------------------------------
        | BUKA / TUTUP DROPDOWN
        |----------------------------------------------------------
        */
        filterButton?.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            filterSelect.classList.toggle('open');
        });

        /*
        |----------------------------------------------------------
        | PILIH KATEGORI
        |----------------------------------------------------------
        */
        filterOptions.forEach(function (option) {
            option.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();

                filterOptions.forEach(function (item) {
                    item.classList.remove('active');
                });

                option.classList.add('active');

                if (filterText) {
                    filterText.textContent = option.textContent.trim();
                }

                if (targetInput) {
                    targetInput.value = option.dataset.value || '';
                    targetInput.dispatchEvent(new Event('change', { bubbles: true }));
                }

                filterSelect.classList.remove('open');
            });
        });

        /*
        |----------------------------------------------------------
        | TUTUP DROPDOWN JIKA KLIK DI LUAR
        |----------------------------------------------------------
        */
        document.addEventListener('click', function (event) {
            if (!filterSelect.contains(event.target)) {
                filterSelect.classList.remove('open');
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | TAMPILKAN KATALOG SAAT HALAMAN DIBUKA
    |--------------------------------------------------------------------------
    */
    renderKatalog();

    /*
    |--------------------------------------------------------------------------
    | KONFIRMASI PENGAJUAN MEMBER
    | JUMLAH BUKU DAN KERANJANG
    |--------------------------------------------------------------------------
    */
    const jumlahInput = document.getElementById('jumlahBukuPengajuan');

    /*
    | PERBAIKAN UTAMA:
    | Blade menggunakan class .member-jumlah-control,
    | bukan ID memberJumlahControl.
    */
    const jumlahControl = document.querySelector('.member-detail-page .member-jumlah-control');

    /*
    | Kode di bawah hanya berjalan pada halaman
    | Konfirmasi Pengajuan.
    */
    if (jumlahInput && jumlahControl) {
        /*
        |----------------------------------------------------------
        | AMBIL ELEMENT TOMBOL JUMLAH
        |----------------------------------------------------------
        */
        const tombolMinus = document.getElementById('kurangiJumlahBuku');
        const tombolPlus = document.getElementById('tambahJumlahBuku');
        const jumlahHint = document.getElementById('jumlahBukuHint');

        /*
        |----------------------------------------------------------
        | INPUT HIDDEN KEDUA FORM
        |----------------------------------------------------------
        */
        const inputAjukan = document.getElementById('jumlahAjukanLangsung');
        const inputKeranjang = document.getElementById('jumlahTambahKeranjang');

        /*
        |----------------------------------------------------------
        | FORM DAN TOMBOL SUBMIT
        |----------------------------------------------------------
        */
        const formAjukan = document.getElementById('formAjukanLangsung');
        const formKeranjang = document.getElementById('formTambahKeranjang');
        const btnAjukan = document.getElementById('btnAjukanLangsung');
        const btnKeranjang = document.getElementById('btnTambahKeranjang');

        /*
        |----------------------------------------------------------
        | AMBIL STOK TERSEDIA
        |----------------------------------------------------------
        */
        const stok = Math.max(0, parseInt(jumlahControl.dataset.stok || '0', 10) || 0);

        /*
        |----------------------------------------------------------
        | BATASI JUMLAH
        |----------------------------------------------------------
        */
        function batasiJumlah(value) {
            if (stok <= 0) {
                return 0;
            }

            const angka = Number(value);

            if (!Number.isFinite(angka)) {
                return 1;
            }

            return Math.max(1, Math.min(stok, Math.trunc(angka)));
        }

        /*
        |----------------------------------------------------------
        | PERBARUI TAMPILAN TOMBOL
        |----------------------------------------------------------
        */
        function perbaruiTombol(jumlah) {
            if (tombolMinus) {
                tombolMinus.disabled = stok <= 0 || jumlah <= 1;
            }

            if (tombolPlus) {
                tombolPlus.disabled = stok <= 0 || jumlah >= stok;
            }

            if (btnAjukan) {
                btnAjukan.disabled = stok <= 0;
            }

            if (btnKeranjang) {
                btnKeranjang.disabled = stok <= 0;
            }
        }

        /*
        |----------------------------------------------------------
        | SINKRONKAN JUMLAH KE KEDUA FORM
        |----------------------------------------------------------
        */
        function sinkronJumlah(value) {
            const jumlah = batasiJumlah(value);

            /*
            | Update input yang terlihat.
            */
            jumlahInput.value = jumlah;

            /*
            | Update jumlah untuk Ajukan langsung.
            */
            if (inputAjukan) {
                inputAjukan.value = jumlah;
            }

            /*
            | Update jumlah untuk Tambah ke Keranjang.
            */
            if (inputKeranjang) {
                inputKeranjang.value = jumlah;
            }

            /*
            | Update tombol plus dan minus.
            */
            perbaruiTombol(jumlah);

            /*
            | Update keterangan stok.
            */
            if (jumlahHint) {
                jumlahHint.classList.remove('error');
                jumlahHint.textContent = stok > 0 ? `Maksimal ${stok} buku` : 'Stok buku sedang habis';
            }

            return jumlah;
        }

        /*
        |----------------------------------------------------------
        | TOMBOL TAMBAH JUMLAH (+)
        |----------------------------------------------------------
        */
        tombolPlus?.addEventListener('click', function (event) {
            event.preventDefault();

            if (stok <= 0) {
                return;
            }

            const jumlahSekarang = batasiJumlah(jumlahInput.value);

            if (jumlahSekarang < stok) {
                sinkronJumlah(jumlahSekarang + 1);
            }
        });

        /*
        |----------------------------------------------------------
        | TOMBOL KURANG JUMLAH (-)
        |----------------------------------------------------------
        */
        tombolMinus?.addEventListener('click', function (event) {
            event.preventDefault();

            if (stok <= 0) {
                return;
            }

            const jumlahSekarang = batasiJumlah(jumlahInput.value);

            if (jumlahSekarang > 1) {
                sinkronJumlah(jumlahSekarang - 1);
            }
        });

        /*
        |----------------------------------------------------------
        | INPUT JUMLAH MANUAL
        |----------------------------------------------------------
        */
        jumlahInput.addEventListener('change', function () {
            const nilai = Number(jumlahInput.value);

            const tidakValid =
                jumlahInput.value.trim() === '' ||
                !Number.isInteger(nilai) ||
                nilai < 1 ||
                nilai > stok;

            if (tidakValid && jumlahHint) {
                jumlahHint.classList.add('error');

                jumlahHint.textContent = stok <= 0
                    ? 'Stok buku sedang habis.'
                    : `Jumlah disesuaikan dengan batas 1 sampai ${stok} buku.`;
            }

            /*
            | Batasi ke jumlah yang diperbolehkan.
            */
            sinkronJumlah(jumlahInput.value);
        });

        /*
        |----------------------------------------------------------
        | VALIDASI FORM SEBELUM SUBMIT
        |----------------------------------------------------------
        */
        function validasiPengajuan(event) {
            const jumlah = Number(jumlahInput.value);

            const tidakValid =
                stok <= 0 ||
                jumlahInput.value.trim() === '' ||
                !Number.isInteger(jumlah) ||
                jumlah < 1 ||
                jumlah > stok;

            if (tidakValid) {
                event.preventDefault();

                if (jumlahHint) {
                    jumlahHint.classList.add('error');

                    jumlahHint.textContent = stok <= 0
                        ? 'Stok buku sedang habis.'
                        : `Masukkan jumlah buku antara 1 sampai ${stok}.`;
                }

                jumlahInput.focus();

                return false;
            }

            /*
            | Pastikan input hidden selalu mengikuti
            | jumlah yang dipilih.
            */
            sinkronJumlah(jumlah);

            return true;
        }

        /*
        |----------------------------------------------------------
        | FORM AJUKAN LANGSUNG
        |----------------------------------------------------------
        */
        formAjukan?.addEventListener('submit', validasiPengajuan);

        /*
        |----------------------------------------------------------
        | FORM TAMBAH KE KERANJANG
        |----------------------------------------------------------
        */
        formKeranjang?.addEventListener('submit', validasiPengajuan);

        /*
        |----------------------------------------------------------
        | INITIAL LOAD
        |----------------------------------------------------------
        */
        sinkronJumlah(jumlahInput.value);
    }
});