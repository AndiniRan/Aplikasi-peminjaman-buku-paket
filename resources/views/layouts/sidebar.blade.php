<aside class="admin-sidebar" id="adminSidebar">

    <!-- Brand -->
    <div class="sidebar-brand">
        <img src="{{ asset('images/logo-perpustakaan.png') }}" alt="Logo Perpustakaan" class="sidebar-logo">

        <div class="sidebar-brand-text">
            <strong>Perpustakaan</strong>
            <span>Peminjaman Buku Paket</span>
        </div>
    </div>

    <div class="sidebar-divider"></div>

    <nav class="sidebar-navigation">

        <!-- Admin Menu -->
        @if(Auth::user()->role === 'admin')

            <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-house-door"></i>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('admin.kategori.index') }}" class="sidebar-link {{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}">
                <i class="bi bi-grid"></i>
                <span>Kelola Kategori</span>
            </a>

            <a href="{{ route('admin.buku.index') }}" class="sidebar-link {{ request()->routeIs('admin.buku.*') ? 'active' : '' }}">
                <i class="bi bi-book"></i>
                <span>Katalog Buku</span>
            </a>

            <!-- Kelola Member -->
            <div class="sidebar-dropdown {{ request()->routeIs('admin.member.*') ? 'open' : '' }}">
                <button type="button" class="sidebar-link sidebar-dropdown-toggle">
                    <span class="sidebar-link-left">
                        <i class="bi bi-people"></i>
                        <span>Kelola Member</span>
                    </span>
                    <i class="bi bi-chevron-down sidebar-chevron"></i>
                </button>

                <div class="sidebar-submenu">
                    <a href="{{ route('admin.member.guru.index') }}" class="sidebar-link {{ request()->routeIs('admin.member.guru.*') ? 'active' : '' }}">
                        <i class="bi bi-person-badge"></i>
                        <span>Data Guru</span>
                    </a>

                    <a href="{{ route('admin.member.siswa.index') }}" class="sidebar-link {{ request()->routeIs('admin.member.siswa.*') ? 'active' : '' }}">
                        <i class="bi bi-mortarboard"></i>
                        <span>Data Siswa</span>
                    </a>
                </div>
            </div>

            <a href="{{ route('admin.pengajuan.index') }}" class="sidebar-link {{ request()->routeIs('admin.pengajuan.*') ? 'active' : '' }}">
                <i class="bi bi-clipboard-check"></i>
                <span>Pengajuan Pinjaman</span>
            </a>

            <!-- Transaksi -->
            <div class="sidebar-dropdown {{ request()->routeIs('admin.transaksi.*') ? 'open' : '' }}">
                <button type="button" class="sidebar-link sidebar-dropdown-toggle">
                    <span class="sidebar-link-left">
                        <i class="bi bi-arrow-left-right"></i>
                        <span>Transaksi</span>
                    </span>
                    <i class="bi bi-chevron-down sidebar-chevron"></i>
                </button>

                <div class="sidebar-submenu">
                    <a href="{{ route('admin.transaksi.peminjaman.index') }}" class="sidebar-link {{ request()->routeIs('admin.transaksi.peminjaman.*') ? 'active' : '' }}">
                        <i class="bi bi-box-arrow-up"></i>
                        <span>Peminjaman</span>
                    </a>

                    <a href="{{ route('admin.transaksi.pengembalian.create') }}" class="sidebar-link {{ request()->routeIs('admin.transaksi.pengembalian.*') ? 'active' : '' }}">
                        <i class="bi bi-box-arrow-in-down"></i>
                        <span>Pengembalian</span>
                    </a>
                </div>
            </div>

            <!-- Laporan -->
            <div class="sidebar-dropdown {{ request()->routeIs('admin.laporan.*') ? 'open' : '' }}">
                <button type="button" class="sidebar-link sidebar-dropdown-toggle">
                    <span class="sidebar-link-left">
                        <i class="bi bi-bar-chart"></i>
                        <span>Laporan</span>
                    </span>
                    <i class="bi bi-chevron-down sidebar-chevron"></i>
                </button>

                <div class="sidebar-submenu">
                    <a href="{{ route('admin.laporan.peminjaman') }}" class="sidebar-link {{ request()->routeIs('admin.laporan.peminjaman') ? 'active' : '' }}">
                        <i class="bi bi-journal-arrow-up"></i>
                        <span>Peminjaman</span>
                    </a>

                    <a href="{{ route('admin.laporan.pengembalian') }}" class="sidebar-link {{ request()->routeIs('admin.laporan.pengembalian') ? 'active' : '' }}">
                        <i class="bi bi-journal-arrow-down"></i>
                        <span>Pengembalian</span>
                    </a>

                    <a href="{{ route('admin.laporan.buku') }}" class="sidebar-link {{ request()->routeIs('admin.laporan.buku') ? 'active' : '' }}">
                        <i class="bi bi-journal-bookmark"></i>
                        <span>Buku</span>
                    </a>

                    <a href="{{ route('admin.laporan.member') }}" class="sidebar-link {{ request()->routeIs('admin.laporan.member') ? 'active' : '' }}">
                        <i class="bi bi-person-lines-fill"></i>
                        <span>Member</span>
                    </a>
                </div>
            </div>

            <a href="{{ route('admin.notifikasi.index') }}" class="sidebar-link {{ request()->routeIs('admin.notifikasi.*') ? 'active' : '' }}">
                <i class="bi bi-bell"></i>
                <span>Manajemen Notifikasi</span>
            </a>

            <a href="{{ route('admin.profile.index') }}" class="sidebar-link {{ request()->routeIs('admin.profile.*') ? 'active' : '' }}">
                <i class="bi bi-person-circle"></i>
                <span>Profil</span>
            </a>

        @endif

        <!-- Member Menu (Guru & Siswa) -->
        @if(in_array(Auth::user()->role, ['guru', 'siswa']))

            <a href="{{ route('member.dashboard') }}" class="sidebar-link {{ request()->routeIs('member.dashboard') ? 'active' : '' }}">
                <i class="bi bi-house-door"></i>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('member.katalog.index') }}" class="sidebar-link {{ request()->routeIs('member.katalog.*') ? 'active' : '' }}">
                <i class="bi bi-book"></i>
                <span>Katalog Buku</span>
            </a>

            <a href="{{ route('member.keranjangPengajuan.index') }}" class="sidebar-link {{ request()->routeIs('member.keranjangPengajuan.*') ? 'active' : '' }}">
                <i class="bi bi-cart"></i>
                <span>Keranjang Pengajuan</span>
            </a>

            <a href="{{ route('member.pengajuan.index') }}" class="sidebar-link {{ request()->routeIs('member.pengajuan.*') ? 'active' : '' }}">
                <i class="bi bi-clipboard-check"></i>
                <span>Pengajuan Saya</span>
            </a>

            <a href="{{ route('member.riwayat.index') }}" class="sidebar-link {{ request()->routeIs('member.riwayat.*') ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i>
                <span>Riwayat Peminjaman</span>
            </a>

            <a href="{{ route('member.profile.index') }}" class="sidebar-link {{ request()->routeIs('member.profile.*') ? 'active' : '' }}">
                <i class="bi bi-person-circle"></i>
                <span>Profil</span>
            </a>

        @endif

    </nav>

    <!-- Logout -->
    <div class="sidebar-footer">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sidebar-link sidebar-logout">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </button>
        </form>
    </div>

</aside>