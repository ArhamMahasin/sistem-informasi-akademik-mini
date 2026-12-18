<aside class="sidebar" id="sidebar">

    <style>
        .sidebar {
            width: 260px;
            min-width: 260px;
            min-height: 100vh;
            height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 24px 18px 18px;
            background: #ffffff;
            border-right: 1px solid #e5e7eb;
            box-shadow: 4px 0 18px rgba(15, 23, 42, 0.035);
            font-family: 'Inter', sans-serif;
            overflow-y: auto;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 4px 8px 22px;
        }

        .brand-icon {
            width: 52px;
            height: 52px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            border-radius: 15px;
            font-size: 19px;
            font-weight: 800;
            box-shadow: 0 5px 12px rgba(37, 99, 235, 0.2);
        }

        .sidebar-brand h6 {
            color: #111827;
            font-size: 17px;
            letter-spacing: -0.3px;
        }

        .sidebar-brand small {
            color: #8a94a6;
            font-size: 11px;
        }

        .sidebar-divider {
            border: 0;
            border-top: 1px solid #edf0f4;
            margin: 0 5px 25px;
        }

        .sidebar-heading {
            display: block;
            padding: 0 12px;
            margin-bottom: 12px;
            color: #9ca3af;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.3px;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            padding: 12px 13px;
            border-radius: 10px;
            color: #64748b;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none !important;
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }

        .sidebar-link:hover:not(.disabled) {
            background: #f1f5ff;
            color: #2563eb;
            transform: translateX(2px);
        }

        .sidebar-link.active {
            background: #eff6ff;
            color: #2563eb;
            border-color: #dbeafe;
            font-weight: 700;
        }

        .sidebar-icon {
            width: 34px;
            height: 34px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background: #f3f4f6;
            color: #64748b;
            font-size: 16px;
        }

        .sidebar-link.active .sidebar-icon {
            background: #2563eb;
            color: #ffffff;
        }

        .sidebar-link:hover:not(.disabled) .sidebar-icon {
            background: #dbeafe;
            color: #2563eb;
        }

        .sidebar-link.disabled {
            color: #b4bdca;
            cursor: not-allowed;
        }

        .sidebar-link.disabled .sidebar-icon {
            color: #aeb8c6;
            background: #f8fafc;
        }

        .sidebar-badge {
            margin-left: auto;
            padding: 4px 7px;
            border-radius: 6px;
            background: #f3f4f6;
            color: #9ca3af;
            font-size: 9px;
            font-weight: 600;
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 20px 8px 2px;
            border-top: 1px solid #edf0f4;
            color: #9ca3af;
            font-size: 10px;
            line-height: 1.6;
        }

        .sidebar-footer strong {
            color: #64748b;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 260px;
                min-width: 260px;
            }
        }
    </style>

    <!-- BRAND -->
    <div class="sidebar-brand">
        <div class="brand-icon">SIA</div>
        <div>
            <h6 class="mb-1 fw-bold">SIA Mini</h6>
            <small>UIN Sunan Gunung Djati</small>
        </div>
    </div>

    <hr class="sidebar-divider">

    <!-- MENU -->
    <div class="sidebar-menu">
        @auth

            @if (Auth::user()->role === 'admin')

                <small class="sidebar-heading">MENU ADMINISTRATOR</small>

                <a href="{{ route('admin.dashboard') }}"
                   class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <span class="sidebar-icon">⌂</span>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('admin.users.index') }}"
                   class="sidebar-link {{ request()->routeIs('admin.users.*', 'admin.mahasiswa.*', 'admin.dosen.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">♙</span>
                    <span>Data Pengguna</span>
                </a>

                <a href="{{ route('admin.akademik.program-studi.index') }}"
                   class="sidebar-link {{ request()->routeIs('admin.akademik.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">▦</span>
                    <span>Data Akademik</span>
                </a>

                <a href="{{ route('admin.pengaturan.tahun-akademik.index') }}"
                   class="sidebar-link {{ request()->routeIs('admin.pengaturan.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">⚙</span>
                    <span>Pengaturan Akademik</span>
                </a>

                <a href="{{ route('admin.laporan.index') }}"
                   class="sidebar-link {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">▤</span>
                    <span>Laporan</span>
                </a>

            @elseif (Auth::user()->role === 'dosen')

                <small class="sidebar-heading">MENU AKADEMIK DOSEN</small>

                <a href="{{ route('dosen.dashboard') }}"
                   class="sidebar-link {{ request()->routeIs('dosen.dashboard') ? 'active' : '' }}">
                    <span class="sidebar-icon">⌂</span>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('dosen.kelas.index') }}"
                   class="sidebar-link {{ request()->routeIs('dosen.kelas.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">▦</span>
                    <span>Kelas &amp; Input Nilai</span>
                </a>

                <a href="{{ route('dosen.jadwal.index') }}"
                   class="sidebar-link {{ request()->routeIs('dosen.jadwal.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">◷</span>
                    <span>Jadwal Mengajar</span>
                </a>

                <a href="{{ route('dosen.rekap.index') }}"
                   class="sidebar-link {{ request()->routeIs('dosen.rekap.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">▤</span>
                    <span>Rekap Nilai</span>
                </a>

                <a href="{{ route('dosen.riwayat.index') }}"
                   class="sidebar-link {{ request()->routeIs('dosen.riwayat.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">↻</span>
                    <span>Riwayat Nilai</span>
                </a>

            @elseif (Auth::user()->role === 'mahasiswa')

                <small class="sidebar-heading">MENU MAHASISWA</small>

                <a href="{{ route('mahasiswa.dashboard') }}"
                   class="sidebar-link {{ request()->routeIs('mahasiswa.dashboard') ? 'active' : '' }}">
                    <span class="sidebar-icon">⌂</span>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('mahasiswa.akademik.index') }}"
                   class="sidebar-link {{ request()->routeIs('mahasiswa.akademik.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">▦</span>
                    <span>Informasi Akademik</span>
                </a>

                <a href="{{ route('mahasiswa.krs.index') }}"
                   class="sidebar-link {{ request()->routeIs('mahasiswa.krs.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">▤</span>
                    <span>Kartu Rencana Studi</span>
                </a>

                <a href="{{ route('mahasiswa.jadwal.index') }}"
                   class="sidebar-link {{ request()->routeIs('mahasiswa.jadwal.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">◷</span>
                    <span>Jadwal Kuliah</span>
                </a>

                <a href="{{ route('mahasiswa.riwayat-nilai.index') }}"
                   class="sidebar-link {{ request()->routeIs('mahasiswa.riwayat-nilai.*') ? 'active' : '' }}">
                    <span class="sidebar-icon">▦</span>
                    <span>Riwayat Nilai</span>
                </a>

            @endif

        @endauth
    </div>

    <!-- FOOTER -->
    <div class="sidebar-footer">
        <strong>SIA Mini</strong> · Sistem Informasi Akademik<br>
        &copy; 2026 UIN Sunan Gunung Djati
    </div>

</aside>