{{-- Form bersama untuk tambah dan ubah mata kuliah --}}
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-4">
                <label for="kode_mk" class="form-label">Kode Mata Kuliah <span class="text-danger">*</span></label>
                <input type="text" id="kode_mk" name="kode_mk" maxlength="20"
                       value="{{ old('kode_mk', $mataKuliah->kode_mk) }}"
                       class="form-control @error('kode_mk') is-invalid @enderror"
                       placeholder="IF101" required>
                @error('kode_mk')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-8">
                <label for="nama_mk" class="form-label">Nama Mata Kuliah <span class="text-danger">*</span></label>
                <input type="text" id="nama_mk" name="nama_mk" maxlength="150"
                       value="{{ old('nama_mk', $mataKuliah->nama_mk) }}"
                       class="form-control @error('nama_mk') is-invalid @enderror"
                       placeholder="Pemrograman Berorientasi Objek" required>
                @error('nama_mk')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="program_studi_id" class="form-label">Program Studi <span class="text-danger">*</span></label>
                <select id="program_studi_id" name="program_studi_id" class="form-select @error('program_studi_id') is-invalid @enderror" required>
                    <option value="">Pilih program studi</option>
                    @foreach ($daftarProdi as $item)
                        <option value="{{ $item->id }}" @selected((string) old('program_studi_id', $mataKuliah->program_studi_id) === (string) $item->id)>
                            {{ $item->kode_prodi }} — {{ $item->nama_prodi }}
                        </option>
                    @endforeach
                </select>
                @error('program_studi_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                <select id="semester" name="semester" class="form-select @error('semester') is-invalid @enderror" required>
                    <option value="">Pilih</option>
                    @for ($i = 1; $i <= 8; $i++)
                        <option value="{{ $i }}" @selected((string) old('semester', $mataKuliah->semester) === (string) $i)>
                            Semester {{ $i }} ({{ $i % 2 === 1 ? 'Ganjil' : 'Genap' }})
                        </option>
                    @endfor
                </select>
                @error('semester')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="sks" class="form-label">SKS <span class="text-danger">*</span></label>
                <input type="number" id="sks" name="sks" min="1" max="6"
                       value="{{ old('sks', $mataKuliah->sks) }}"
                       class="form-control @error('sks') is-invalid @enderror"
                       placeholder="3" required>
                @error('sks')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="card-footer bg-white border-0 px-4 pb-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="{{ route('admin.akademik.mata-kuliah.index') }}" class="btn btn-light border">Batal</a>
    </div>
</div>
