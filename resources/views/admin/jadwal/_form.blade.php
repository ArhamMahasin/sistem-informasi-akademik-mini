{{-- Form bersama untuk tambah dan ubah jadwal kuliah --}}
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-12">
                <label for="kelas_kuliah_id" class="form-label">Kelas Kuliah <span class="text-danger">*</span></label>
                <select id="kelas_kuliah_id" name="kelas_kuliah_id" class="form-select @error('kelas_kuliah_id') is-invalid @enderror" required>
                    <option value="">Pilih kelas</option>
                    @foreach ($daftarKelas as $item)
                        <option value="{{ $item->id }}" @selected((string) old('kelas_kuliah_id', $jadwalKuliah->kelas_kuliah_id) === (string) $item->id)>
                            {{ $item->tahunAkademik->tahun_akademik }} {{ $item->tahunAkademik->semester }} —
                            {{ $item->mataKuliah->kode_mk }} {{ $item->mataKuliah->nama_mk }} (Kelas {{ $item->nama_kelas }})
                        </option>
                    @endforeach
                </select>
                @error('kelas_kuliah_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @if ($daftarKelas->isEmpty())
                    <div class="form-text text-warning-emphasis">
                        Belum ada kelas kuliah.
                        <a href="{{ route('admin.akademik.kelas-kuliah.create') }}">Buat kelas terlebih dahulu</a>.
                    </div>
                @endif
            </div>

            <div class="col-md-12">
                <label for="dosen_id" class="form-label">Dosen Pengampu <span class="text-danger">*</span></label>
                <select id="dosen_id" name="dosen_id" class="form-select @error('dosen_id') is-invalid @enderror" required>
                    <option value="">Pilih dosen</option>
                    @foreach ($daftarDosen as $item)
                        <option value="{{ $item->id }}" @selected((string) old('dosen_id', $jadwalKuliah->dosen_id) === (string) $item->id)>
                            {{ $item->nama }} ({{ $item->nidn }})
                        </option>
                    @endforeach
                </select>
                @error('dosen_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @if ($daftarDosen->isEmpty())
                    <div class="form-text text-warning-emphasis">
                        Belum ada data dosen. Data dosen ditambahkan melalui modul Data Pengguna.
                    </div>
                @endif
            </div>

            <div class="col-md-3">
                <label for="hari" class="form-label">Hari <span class="text-danger">*</span></label>
                <select id="hari" name="hari" class="form-select @error('hari') is-invalid @enderror" required>
                    <option value="">Pilih hari</option>
                    @foreach ($daftarHari as $nama)
                        <option value="{{ $nama }}" @selected(old('hari', $jadwalKuliah->hari) === $nama)>{{ $nama }}</option>
                    @endforeach
                </select>
                @error('hari')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="jam_mulai" class="form-label">Jam Mulai <span class="text-danger">*</span></label>
                <input type="time" id="jam_mulai" name="jam_mulai"
                       value="{{ old('jam_mulai', $jadwalKuliah->jam_mulai ? substr($jadwalKuliah->jam_mulai, 0, 5) : '') }}"
                       class="form-control @error('jam_mulai') is-invalid @enderror" required>
                @error('jam_mulai')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="jam_selesai" class="form-label">Jam Selesai <span class="text-danger">*</span></label>
                <input type="time" id="jam_selesai" name="jam_selesai"
                       value="{{ old('jam_selesai', $jadwalKuliah->jam_selesai ? substr($jadwalKuliah->jam_selesai, 0, 5) : '') }}"
                       class="form-control @error('jam_selesai') is-invalid @enderror" required>
                @error('jam_selesai')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="ruangan" class="form-label">Ruangan <span class="text-danger">*</span></label>
                <input type="text" id="ruangan" name="ruangan" maxlength="50"
                       value="{{ old('ruangan', $jadwalKuliah->ruangan) }}"
                       class="form-control @error('ruangan') is-invalid @enderror"
                       placeholder="Lab 1" required>
                @error('ruangan')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="card-footer bg-white border-0 px-4 pb-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="{{ route('admin.akademik.jadwal-kuliah.index') }}" class="btn btn-light border">Batal</a>
    </div>
</div>
