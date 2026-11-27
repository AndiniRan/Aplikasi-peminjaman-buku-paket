import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',

                'resources/css/landing.css',
                'resources/js/landing.js',

                'resources/css/landingKatalog.css',
                'resources/js/landingKatalog.js',

                'resources/css/login.css',
                'resources/js/login.js',

                'resources/css/adminDashboard.css',
                'resources/css/memberDashboard.css',
                'resources/css/adminSidebar.css',
                'resources/css/adminTopbar.css',

                'resources/js/adminDashboard.js',
                'resources/js/memberDashboard.js',
                'resources/js/adminSidebar.js',
                'resources/js/adminTopbar.js',

                'resources/css/adminKategori.css',
                'resources/js/adminKategori.js',

                'resources/css/adminBuku.css',
                'resources/js/adminBuku.js',
                'resources/css/memberKatalog.css',
                'resources/js/memberKatalog.js',

                'resources/css/adminMember.css',
                'resources/js/adminMember.js',

                'resources/css/adminImportGuide.css',
                'resources/js/adminImportGuide.js',

                'resources/css/adminPengajuan.css',
                'resources/js/adminPengajuan.js',
                'resources/css/memberPengajuan.css',
                'resources/js/memberPengajuan.js',

                'resources/css/memberKeranjangPengajuan.css',
                'resources/js/memberKeranjangPengajuan.js',

                'resources/css/adminPeminjaman.css',
                'resources/js/adminPeminjaman.js',
                'resources/css/adminPengembalian.css',
                'resources/js/adminPengembalian.js',
                'resources/css/memberRiwayat.css',
                'resources/js/memberRiwayat.js',

                'resources/css/adminLaporan.css',
                'resources/js/adminLaporan.js',

                'resources/css/adminNotifikasi.css',
                'resources/js/adminNotifikasi.js',

                'resources/css/adminProfile.css',
                'resources/js/adminProfile.js',
                'resources/css/memberProfile.css',
                'resources/js/memberProfile.js',
            ],

            refresh: true,
        }),
    ],
});