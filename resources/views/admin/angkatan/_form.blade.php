{{-- Form bersama untuk tambah dan ubah angkatan --}}
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-4">
                <label for="tahun" class="form-label">Tahun Angkatan <span class="text-danger">*</span></label>
                <input type="number" id="tahun" name="tahun" min="2000" max="{{ now()->year + 1 }}"
                       value="{{ old('tahun', $angkatan->tahun) }}"
                       class="form-control @error('tahun') is-invalid @enderror"
                       placeholder="2024" required>
                @error('tahun')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="card-footer bg-white border-0 px-4 pb-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="{{ route('admin.akademik.angkatan.index') }}" class="btn btn-light border">Batal</a>
    </div>
</div>
