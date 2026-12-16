{{-- Navigasi antarhalaman modul Pengaturan Akademik --}}
@php
    $menu = [
        ['label' => 'Tahun Akademik', 'route' => 'admin.pengaturan.tahun-akademik.index', 'aktif' => 'admin.pengaturan.tahun-akademik.*'],
        ['label' => 'Periode KRS & Nilai', 'route' => 'admin.pengaturan.periode.index', 'aktif' => 'admin.pengaturan.periode.*'],
        ['label' => 'Kenaikan Semester', 'route' => 'admin.pengaturan.kenaikan-semester.index', 'aktif' => 'admin.pengaturan.kenaikan-semester.*'],
        ['label' => 'Laporan Akademik', 'route' => 'admin.laporan.index', 'aktif' => 'admin.laporan.*'],
    ];
@endphp

<ul class="nav nav-pills flex-nowrap overflow-auto gap-2 mb-4">
    @foreach ($menu as $item)
        <li class="nav-item">
            <a href="{{ route($item['route']) }}"
               class="nav-link text-nowrap {{ request()->routeIs($item['aktif']) ? 'active' : 'bg-white border' }}">
                {{ $item['label'] }}
            </a>
        </li>
    @endforeach
</ul>
