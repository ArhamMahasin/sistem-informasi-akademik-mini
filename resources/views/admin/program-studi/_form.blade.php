{{-- Form bersama untuk tambah dan ubah program studi --}}
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-4">
                <label for="kode_prodi" class="form-label">Kode Program Studi <span class="text-danger">*</span></label>
                <input type="text" id="kode_prodi" name="kode_prodi" maxlength="20"
                       value="{{ old('kode_prodi', $programStudi->kode_prodi) }}"
                       class="form-control @error('kode_prodi') is-invalid @enderror"
                       placeholder="IF" required>
                @error('kode_prodi')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-8">
                <label for="nama_prodi" class="form-label">Nama Program Studi <span class="text-danger">*</span></label>
                <input type="text" id="nama_prodi" name="nama_prodi" maxlength="100"
                       value="{{ old('nama_prodi', $programStudi->nama_prodi) }}"
                       class="form-control @error('nama_prodi') is-invalid @enderror"
                       placeholder="Teknik Informatika" required>
                @error('nama_prodi')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="card-footer bg-white border-0 px-4 pb-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="{{ route('admin.akademik.program-studi.index') }}" class="btn btn-light border">Batal</a>
    </div>
</div>
