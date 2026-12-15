{{-- Navigasi antarhalaman modul Data Akademik (Anggota 3) --}}
@php
    $menu = [
        ['label' => 'Program Studi', 'route' => 'admin.akademik.program-studi.index', 'aktif' => 'admin.akademik.program-studi.*'],
        ['label' => 'Angkatan', 'route' => 'admin.akademik.angkatan.index', 'aktif' => 'admin.akademik.angkatan.*'],
        ['label' => 'Mata Kuliah', 'route' => 'admin.akademik.mata-kuliah.index', 'aktif' => 'admin.akademik.mata-kuliah.*'],
        ['label' => 'Kelas Kuliah', 'route' => 'admin.akademik.kelas-kuliah.index', 'aktif' => 'admin.akademik.kelas-kuliah.*'],
        ['label' => 'Jadwal Kuliah', 'route' => 'admin.akademik.jadwal-kuliah.index', 'aktif' => 'admin.akademik.jadwal-kuliah.*'],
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
