<!-- MODAL PANDUAN IMPORT GURU -->
<div class="import-guide-modal" id="importGuideGuru" aria-hidden="true" inert>
    <div class="import-guide-overlay" data-import-guide-close></div>

    <div class="import-guide-dialog" role="dialog" aria-modal="true" aria-labelledby="importGuideGuruTitle" tabindex="-1">
        <!-- HEADER MODAL -->
        <div class="import-guide-header">
            <div class="import-guide-title">
                <h3 id="importGuideGuruTitle">Panduan Import Member Guru</h3>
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

                <p>Gunakan nama kolom sesuai format berikut pada baris pertama file Excel. Data member guru diisi mulai dari baris kedua.</p>

                <div class="import-guide-table-wrapper">
                    <table class="import-guide-table">
                        <thead>
                            <tr class="import-guide-column-row">
                                <th></th>
                                <th>A</th>
                                <th>B</th>
                                <th>C</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr class="import-guide-header-row">
                                <th>1</th>
                                <td>name</td>
                                <td>email</td>
                                <td>password</td>
                            </tr>

                            <tr>
                                <th>2</th>
                                <td>Budi Santoso</td>
                                <td>budi@gmail.com</td>
                                <td>guru123</td>
                            </tr>

                            <tr>
                                <th>3</th>
                                <td>Siti Aminah</td>
                                <td>siti@gmail.com</td>
                                <td>guru456</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <span class="import-guide-table-caption">Contoh format pengisian data member guru pada file Excel.</span>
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
                        <span>Data member guru diisi mulai dari baris kedua.</span>
                    </li>
                    <li>
                        <i class="bi bi-check-circle"></i>
                        <span>Nama header harus sesuai dengan contoh.</span>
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
                    <li>Gunakan alamat email yang valid.</li>
                    <li>Email tidak boleh sama dengan akun yang sudah terdaftar.</li>
                    <li>Data dengan email yang sudah terdaftar akan dilewati.</li>
                    <li>Gunakan password yang kuat dan berbeda untuk setiap akun.</li>
                    <li>Tidak perlu menambahkan kolom id, role, status, atau foto karena sudah diatur oleh sistem.</li>
                </ul>
            </div>
        </div>

        <!-- FOOTER MODAL -->
        <div class="import-guide-footer">
            <button type="button" class="import-guide-button" data-import-guide-close>Tutup</button>
        </div>
    </div>
</div><?php /**PATH C:\xampp\htdocs\Aplikasi_peminjaman_buku_paket(PKL)\resources\views/admin/components/importGuru.blade.php ENDPATH**/ ?>