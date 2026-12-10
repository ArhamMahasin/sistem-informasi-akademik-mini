{{-- Form bersama untuk tambah dan ubah kelas kuliah --}}
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-8">
                <label for="mata_kuliah_id" class="form-label">Mata Kuliah <span class="text-danger">*</span></label>
                <select id="mata_kuliah_id" name="mata_kuliah_id" class="form-select @error('mata_kuliah_id') is-invalid @enderror" required>
                    <option value="">Pilih mata kuliah</option>
                    @foreach ($daftarMataKuliah as $item)
                        <option value="{{ $item->id }}" @selected((string) old('mata_kuliah_id', $kelasKuliah->mata_kuliah_id) === (string) $item->id)>
                            {{ $item->kode_mk }} — {{ $item->nama_mk }} (Semester {{ $item->semester }}, {{ $item->sks }} SKS)
                        </option>
                    @endforeach
                </select>
                @error('mata_kuliah_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @if ($daftarMataKuliah->isEmpty())
                    <div class="form-text text-warning-emphasis">
                        Belum ada mata kuliah.
                        <a href="{{ route('admin.akademik.mata-kuliah.create') }}">Tambahkan mata kuliah terlebih dahulu</a>.
                    </div>
                @endif
            </div>

            <div class="col-md-4">
                <label for="tahun_akademik_id" class="form-label">Tahun Akademik <span class="text-danger">*</span></label>
                <select id="tahun_akademik_id" name="tahun_akademik_id" class="form-select @error('tahun_akademik_id') is-invalid @enderror" required>
                    <option value="">Pilih tahun akademik</option>
                    @foreach ($daftarTahunAkademik as $item)
                        <option value="{{ $item->id }}" @selected((string) old('tahun_akademik_id', $kelasKuliah->tahun_akademik_id) === (string) $item->id)>
                            {{ $item->tahun_akademik }} {{ $item->semester }}{{ $item->status_aktif ? ' (aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
                @error('tahun_akademik_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @if ($daftarTahunAkademik->isEmpty())
                    <div class="form-text text-warning-emphasis">
                        Belum ada tahun akademik. Tahun akademik diatur melalui modul Pengaturan Akademik.
                    </div>
                @endif
            </div>

            <div class="col-md-4">
                <label for="nama_kelas" class="form-label">Nama Kelas <span class="text-danger">*</span></label>
                <select id="nama_kelas" name="nama_kelas" class="form-select @error('nama_kelas') is-invalid @enderror" required>
                    <option value="">Pilih kelas</option>
                    @foreach (['A', 'B', 'C', 'D'] as $huruf)
                        <option value="{{ $huruf }}" @selected(old('nama_kelas', $kelasKuliah->nama_kelas) === $huruf)>Kelas {{ $huruf }}</option>
                    @endforeach
                </select>
                @error('nama_kelas')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="kapasitas" class="form-label">Kapasitas <span class="text-danger">*</span></label>
                <input type="number" id="kapasitas" name="kapasitas" min="1" max="35"
                       value="{{ old('kapasitas', $kelasKuliah->kapasitas) }}"
                       class="form-control @error('kapasitas') is-invalid @enderror" required>
                <div class="form-text">Maksimal 35 mahasiswa per kelas.</div>
                @error('kapasitas')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="card-footer bg-white border-0 px-4 pb-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="{{ route('admin.akademik.kelas-kuliah.index') }}" class="btn btn-light border">Batal</a>
    </div>
</div>
