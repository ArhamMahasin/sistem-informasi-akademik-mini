{{-- Form bersama untuk tambah dan ubah tahun akademik --}}
<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="tahun_akademik" class="form-label">Tahun Akademik <span class="text-danger">*</span></label>
                <select id="tahun_akademik" name="tahun_akademik"
                        class="form-select @error('tahun_akademik') is-invalid @enderror" required>
                    <option value="">Pilih tahun akademik</option>
                    @foreach ($opsiTahun as $opsi)
                        <option value="{{ $opsi }}" @selected(old('tahun_akademik', $tahunAkademik->tahun_akademik) === $opsi)>{{ $opsi }}</option>
                    @endforeach
                </select>
                @error('tahun_akademik')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Tanggal semester harus berada di antara 1 Agustus dan 31 Juli tahun akademik ini.</div>
            </div>

            <div class="col-md-6">
                <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                <select id="semester" name="semester" class="form-select @error('semester') is-invalid @enderror" required>
                    <option value="">Pilih semester</option>
                    @foreach (['Ganjil', 'Genap'] as $pilihan)
                        <option value="{{ $pilihan }}" @selected(old('semester', $tahunAkademik->semester) === $pilihan)>{{ $pilihan }}</option>
                    @endforeach
                </select>
                @error('semester')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Semester Genap harus mulai setelah Ganjil selesai, dan tidak boleh tumpang tindih.</div>
            </div>

            <div class="col-md-6">
                <label for="tanggal_mulai" class="form-label">Tanggal Mulai Semester <span class="text-danger">*</span></label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai"
                       value="{{ old('tanggal_mulai', $tahunAkademik->tanggal_mulai?->format('Y-m-d')) }}"
                       class="form-control @error('tanggal_mulai') is-invalid @enderror" required>
                @error('tanggal_mulai')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="tanggal_selesai" class="form-label">Tanggal Selesai Semester <span class="text-danger">*</span></label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai"
                       value="{{ old('tanggal_selesai', $tahunAkademik->tanggal_selesai?->format('Y-m-d')) }}"
                       class="form-control @error('tanggal_selesai') is-invalid @enderror" required>
                @error('tanggal_selesai')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="card-footer bg-white border-0 px-4 pb-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="{{ route('admin.pengaturan.tahun-akademik.index') }}" class="btn btn-light border">Batal</a>
    </div>
</div>

<script>
    // Membatasi pilihan tanggal sesuai tahun akademik yang dipilih (1 Agustus – 31 Juli).
    (function () {
        var tahun = document.getElementById('tahun_akademik');
        var mulai = document.getElementById('tanggal_mulai');
        var selesai = document.getElementById('tanggal_selesai');

        function atur() {
            var cocok = /^(\d{4})\/(\d{4})$/.exec(tahun.value);

            [mulai, selesai].forEach(function (el) {
                if (cocok) {
                    el.min = cocok[1] + '-08-01';
                    el.max = cocok[2] + '-07-31';
                } else {
                    el.removeAttribute('min');
                    el.removeAttribute('max');
                }
            });
        }

        tahun.addEventListener('change', atur);
        atur();
    })();
</script>