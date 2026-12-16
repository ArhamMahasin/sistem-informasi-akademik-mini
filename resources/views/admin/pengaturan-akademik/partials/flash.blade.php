{{-- Pesan hasil proses untuk modul Pengaturan Akademik --}}
@foreach (['success', 'danger', 'warning', 'info'] as $jenis)
    @if (session($jenis))
        <x-alert :type="$jenis">
            {{ session($jenis) }}
        </x-alert>
    @endif
@endforeach

@if ($errors->any())
    <x-alert type="danger">
        <div class="fw-semibold mb-1">Data belum dapat disimpan:</div>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </x-alert>
@endif
