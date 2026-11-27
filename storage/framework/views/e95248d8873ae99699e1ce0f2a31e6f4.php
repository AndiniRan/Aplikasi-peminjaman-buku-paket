<!-- MODAL PANDUAN IMPORT BUKU -->
<div class="import-guide-modal" id="importGuideBuku" aria-hidden="true" inert>
    <div class="import-guide-overlay" data-import-guide-close></div>

    <div class="import-guide-dialog" role="dialog" aria-modal="true" aria-labelledby="importGuideBukuTitle" tabindex="-1">
        <!-- HEADER MODAL -->
        <div class="import-guide-header">
            <div class="import-guide-title">
                <h3 id="importGuideBukuTitle">Panduan Import Data Buku</h3>
            </div>
        </div>

        <!-- BODY MODAL -->
        <div class="import-guide-body">
            <!-- FORMAT FILE -->
            <div class="import-guide-section">
                <h4>
                    <i class="bi bi-table"></i>
                    Format Kolom Excel
                </h4>

                <p>Gunakan nama kolom sesuai format berikut pada baris pertama file Excel. Data buku diisi mulai dari baris kedua.</p>

                <div class="import-guide-table-wrapper">
                    <table class="import-guide-table">
                        <thead>
                            <tr class="import-guide-column-row">
                                <th></th>
                                <th>A</th>
                                <th>B</th>
                                <th>C</th>
                                <th>D</th>
                                <th>E</th>
                                <th>F</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr class="import-guide-header-row">
                                <th>1</th>
                                <td>kategori</td>
                                <td>judul</td>
                                <td>penerbit</td>
                                <td>pengarang</td>
                                <td>tahun_terbit</td>
                                <td>total_stok</td>
                            </tr>

                            <tr>
                                <th>2</th>
                                <td>Matematika</td>
                                <td>Matematika Kelas VII</td>
                                <td>Kemendikbudristek</td>
                                <td>Tim Penulis</td>
                                <td>2022</td>
                                <td>120</td>
                            </tr>

                            <tr>
                                <th>3</th>
                                <td>Bahasa Indonesia</td>
                                <td>Bahasa Indonesia Kelas VIII</td>
                                <td>Kemendikbudristek</td>
                                <td>Tim Penulis</td>
                                <td>2023</td>
                                <td>100</td>
                            </tr>

                            <tr>
                                <th>4</th>
                                <td>IPA</td>
                                <td>Ilmu Pengetahuan Alam Kelas IX</td>
                                <td>Kemendikbudristek</td>
                                <td>Tim Penulis</td>
                                <td>2022</td>
                                <td>150</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <span class="import-guide-table-caption">Contoh format pengisian data buku paket pada file Excel.</span>
            </div>

            <!-- KETENTUAN FILE -->
            <div class="import-guide-section">
                <h4>
                    <i class="bi bi-file-earmark-check"></i>
                    Ketentuan File
                </h4>

                <ul class="import-guide-list">
                    <li>
                        <i class="bi bi-check-circle"></i>
                        <span>Format file yang didukung: <strong>.xlsx, .xls, atau .csv.</strong></span>
                    </li>
                    <li>
                        <i class="bi bi-check-circle"></i>
                        <span>Ukuran file maksimal <strong>5 MB.</strong></span>
                    </li>
                    <li>
                        <i class="bi bi-check-circle"></i>
                        <span>Baris pertama wajib berisi nama kolom atau header.</span>
                    </li>
                    <li>
                        <i class="bi bi-check-circle"></i>
                        <span>Data buku diisi mulai dari baris kedua.</span>
                    </li>
                    <li>
                        <i class="bi bi-check-circle"></i>
                        <span>Nama header harus sesuai dengan contoh, termasuk huruf kecil dan underscore.</span>
                    </li>
                </ul>
            </div>

            <!-- CATATAN PENTING -->
            <div class="import-guide-notes">
                <div class="import-guide-notes-title">
                    <i class="bi bi-info-circle-fill"></i>
                    <strong>Catatan Penting</strong>
                </div>

                <ul>
                    <li>Nama kategori harus sesuai dengan kategori yang sudah terdaftar pada menu Kategori.</li>
                    <li>Judul, penerbit, pengarang, dan tahun terbit diisi sesuai dengan identitas buku paket.</li>
                    <li>Tahun terbit dan total stok diisi menggunakan angka.</li>
                    <li>Tidak perlu menambahkan kolom id atau sampul karena sudah diatur oleh sistem.</li>
                </ul>
            </div>
        </div>

        <!-- FOOTER MODAL -->
        <div class="import-guide-footer">
            <button type="button" class="import-guide-button" data-import-guide-close>Tutup</button>
        </div>
    </div>
</div><?php /**PATH C:\xampp\htdocs\Aplikasi_peminjaman_buku_paket(PKL)\resources\views/admin/components/importBuku.blade.php ENDPATH**/ ?>