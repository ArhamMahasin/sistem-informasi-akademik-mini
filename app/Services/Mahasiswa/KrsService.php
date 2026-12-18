<?php

namespace App\Services\Mahasiswa;

use App\Models\DetailKrs;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\TahunAkademik;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KrsService
{
    private const KAPASITAS_MAKSIMAL = 35;

    /**
     * Mengambil periode akademik aktif.
     */
    public function getTahunAkademikAktif(): ?TahunAkademik
    {
        return TahunAkademik::where('status_aktif', true)->first();
    }

    /**
     * Memastikan periode KRS sedang dibuka.
     */
    public function pastikanPeriodeKrsDibuka(TahunAkademik $tahunAkademik): void
    {
        $dibuka = $tahunAkademik->krs_dibuka
            && $tahunAkademik->tanggal_mulai_krs !== null
            && $tahunAkademik->tanggal_selesai_krs !== null
            && now()->between(
                $tahunAkademik->tanggal_mulai_krs,
                $tahunAkademik->tanggal_selesai_krs
            );

        if (!$dibuka) {
            $this->gagal('Periode pengisian KRS sedang ditutup.');
        }
    }

    /**
     * Mengambil periode akademik sebelumnya.
     */
    public function getPeriodeSebelumnya(TahunAkademik $tahunAktif): ?TahunAkademik
    {
        return TahunAkademik::where(
            'tanggal_mulai',
            '<',
            $tahunAktif->tanggal_mulai
        )
            ->orderByDesc('tanggal_mulai')
            ->first();
    }

    /**
     * Menghitung IP semester sebelumnya.
     */
    public function hitungIpSebelumnya(
        Mahasiswa $mahasiswa,
        TahunAkademik $tahunAktif
    ): ?float {
        // Memakai semester terakhir yang diikuti: mahasiswa yang cuti tidak
        // otomatis dianggap mahasiswa baru.
        $krsSebelumnya = $mahasiswa->krs()
            ->whereHas('tahunAkademik', fn ($q) => $q->where('tanggal_mulai', '<', $tahunAktif->tanggal_mulai))
            ->where('status', 'disimpan')
            ->join('tahun_akademik', 'tahun_akademik.id', '=', 'krs.tahun_akademik_id')
            ->orderByDesc('tahun_akademik.tanggal_mulai')
            ->select('krs.*')
            ->with([
                'detailKrs.kelasKuliah.mataKuliah',
                'detailKrs.nilai',
            ])
            ->first();

        if (!$krsSebelumnya) {
            return null;
        }

        $totalSks = 0;
        $totalMutu = 0;

        foreach ($krsSebelumnya->detailKrs as $detail) {
            $mataKuliah = $detail->kelasKuliah?->mataKuliah;
            $nilai = $detail->nilai;

            if (
                !$mataKuliah
                || $nilai?->nilai_akhir === null
                || $nilai->bobot === null
            ) {
                continue;
            }

            $sks = $mataKuliah->sks;

            $totalSks += $sks;
            $totalMutu += $sks * $nilai->bobot;
        }

        if ($totalSks === 0) {
            return null;
        }

        return round($totalMutu / $totalSks, 2);
    }

    /**
     * Menentukan batas maksimal SKS berdasarkan IP sebelumnya.
     */
    public function hitungBatasSks(?float $ipSebelumnya): int
    {
        return match (true) {
            $ipSebelumnya === null => 24,
            $ipSebelumnya >= 3.00 => 24,
            $ipSebelumnya >= 2.50 => 21,
            $ipSebelumnya >= 2.00 => 18,
            default => 15,
        };
    }

    /**
     * Mengambil kelas untuk mata kuliah semester berjalan.
     *
     * ATURAN KELAS ASAL:
     * Mahasiswa hanya dapat mengambil kelas wajib yang
     * nama kelasnya sama dengan kelas_asal mahasiswa.
     */
    public function getKelasWajib(
        Mahasiswa $mahasiswa,
        TahunAkademik $tahunAktif
    ) {
        return KelasKuliah::with([
            'mataKuliah',
            'jadwalKuliah.dosen',
        ])
            ->where('tahun_akademik_id', $tahunAktif->id)
            ->where('nama_kelas', $mahasiswa->kelas_asal)
            ->whereHas('mataKuliah', function ($query) use ($mahasiswa) {
                $query->where('semester', $mahasiswa->semester_berjalan)
                    ->where('program_studi_id', $mahasiswa->program_studi_id);
            })
            ->orderBy('mata_kuliah_id')
            ->orderBy('nama_kelas')
            ->get();
    }

    /**
     * Mengambil kelas tambahan dengan semester dan program studi yang sesuai.
     *
     * Kelas tambahan tidak dibatasi berdasarkan kelas_asal.
     */
    public function getKelasTambahan(
        Mahasiswa $mahasiswa,
        TahunAkademik $tahunAktif
    ) {
        $paritas = $tahunAktif->semester === 'Ganjil' ? 1 : 0;

        return KelasKuliah::with([
            'mataKuliah',
            'jadwalKuliah.dosen',
        ])
            ->where('tahun_akademik_id', $tahunAktif->id)
            ->whereHas('mataKuliah', function ($query) use ($mahasiswa, $paritas) {
                $query->where('program_studi_id', $mahasiswa->program_studi_id)
                    ->where('semester', '!=', $mahasiswa->semester_berjalan)
                    ->whereRaw('MOD(semester, 2) = ?', [$paritas]);
            })
            ->orderBy('mata_kuliah_id')
            ->orderBy('nama_kelas')
            ->get();
    }

    /**
     * Mengambil atau membuat KRS berstatus draft.
     */
    private function ambilAtauBuatDraft(
        Mahasiswa $mahasiswa,
        TahunAkademik $tahunAktif
    ): Krs {
        return Krs::firstOrCreate(
            [
                'mahasiswa_id' => $mahasiswa->id,
                'tahun_akademik_id' => $tahunAktif->id,
            ],
            [
                'total_sks' => 0,
                'status' => 'draft',
            ]
        );
    }

    /**
     * Menghitung total SKS dari kelas yang sudah dipilih.
     */
    public function hitungTotalSks(Krs $krs): int
    {
        $krs->loadMissing('detailKrs.kelasKuliah.mataKuliah');

        return (int) $krs->detailKrs->sum(
            fn ($detail) => $detail->kelasKuliah?->mataKuliah?->sks ?? 0
        );
    }

    /**
     * Menghitung total SKS mata kuliah semester berjalan.
     * Setiap mata kuliah dihitung satu kali, bukan setiap kelas.
     */
    public function hitungTotalSksWajib(
        Mahasiswa $mahasiswa,
        TahunAkademik $tahunAktif
    ): int {
        return (int) $this->getKelasWajib($mahasiswa, $tahunAktif)
            ->unique('mata_kuliah_id')
            ->sum(fn ($kelas) => $kelas->mataKuliah->sks);
    }

    /**
     * Menambahkan kelas ke KRS.
     */
    public function tambahKelas(Mahasiswa $mahasiswa, int $kelasId): void
    {
        DB::transaction(function () use ($mahasiswa, $kelasId) {
            $mahasiswa = Mahasiswa::whereKey($mahasiswa->id)
                ->lockForUpdate()
                ->firstOrFail();

            $tahunAktif = $this->getTahunAkademikAktif();

            if (!$tahunAktif) {
                $this->gagal('Tidak ada periode akademik yang aktif.');
            }

            $this->pastikanMahasiswaAktif($mahasiswa);
            $this->pastikanPeriodeKrsDibuka($tahunAktif);

            $krs = $this->ambilAtauBuatDraft($mahasiswa, $tahunAktif);

            $krs = Krs::whereKey($krs->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanKrsBisaDiubah($krs);

            $kelas = KelasKuliah::whereKey($kelasId)
                ->lockForUpdate()
                ->with([
                    'mataKuliah',
                    'jadwalKuliah',
                ])
                ->first();

            if (!$kelas || !$kelas->mataKuliah) {
                $this->gagal('Kelas kuliah tidak ditemukan.');
            }

            if ((int) $kelas->tahun_akademik_id !== (int) $tahunAktif->id) {
                $this->gagal('Kelas tersebut bukan bagian dari periode akademik aktif.');
            }

            $mataKuliah = $kelas->mataKuliah;

            if ((int) $mataKuliah->program_studi_id !== (int) $mahasiswa->program_studi_id) {
                $this->gagal('Mata kuliah tersebut bukan bagian dari program studi Anda.');
            }

            $kelasWajib = (int) $mataKuliah->semester
                === (int) $mahasiswa->semester_berjalan;

            /*
             * ATURAN KELAS ASAL:
             * Hanya berlaku untuk mata kuliah wajib.
             * Mata kuliah tambahan tetap boleh mengambil kelas A-D.
             */
            if (
                $kelasWajib
                && $kelas->nama_kelas !== $mahasiswa->kelas_asal
            ) {
                $this->gagal(
                    "Mata kuliah wajib harus diambil pada kelas {$mahasiswa->kelas_asal} sesuai kelas asal Anda."
                );
            }

            $paritas = $tahunAktif->semester === 'Ganjil' ? 1 : 0;

            if (
                !$kelasWajib
                && ((int) $mataKuliah->semester % 2) !== $paritas
            ) {
                $this->gagal('Mata kuliah tambahan harus berasal dari semester dengan paritas yang sama.');
            }

            $ipSebelumnya = $this->hitungIpSebelumnya($mahasiswa, $tahunAktif);
            $batasSks = $this->hitungBatasSks($ipSebelumnya);

            $krs->load('detailKrs.kelasKuliah.mataKuliah');

            $kelasTerpilih = $krs->detailKrs
                ->map(fn ($detail) => $detail->kelasKuliah)
                ->filter();

            if (
                $kelasTerpilih->contains(
                    fn ($item) => (int) $item->mata_kuliah_id === (int) $mataKuliah->id
                )
            ) {
                $this->gagal('Anda sudah memilih kelas untuk mata kuliah tersebut.');
            }

            $totalSksWajib = $this->hitungTotalSksWajib($mahasiswa, $tahunAktif);

            $jumlahMataKuliahWajibDipilih = $kelasTerpilih
                ->filter(fn ($item) =>
                    (int) $item->mataKuliah->semester === (int) $mahasiswa->semester_berjalan
                    && $item->nama_kelas === $mahasiswa->kelas_asal
                )
                ->unique('mata_kuliah_id')
                ->count();

            $jumlahMataKuliahWajib = $this->getKelasWajib($mahasiswa, $tahunAktif)
                ->unique('mata_kuliah_id')
                ->count();

            $semuaWajibSudahDipilih = $jumlahMataKuliahWajibDipilih
                >= $jumlahMataKuliahWajib;

            if (!$kelasWajib) {
                if ($totalSksWajib > $batasSks) {
                    $this->gagal(
                        'Total SKS mata kuliah semester berjalan melebihi batas SKS Anda. Anda tidak dapat mengambil mata kuliah tambahan.'
                    );
                }

                if (!$semuaWajibSudahDipilih) {
                    $this->gagal(
                        'Selesaikan pemilihan seluruh mata kuliah semester berjalan sebelum mengambil mata kuliah tambahan.'
                    );
                }
            }

            // Mata kuliah semester atas mensyaratkan IP semester sebelumnya minimal 3,00.
            if ((int) $mataKuliah->semester > (int) $mahasiswa->semester_berjalan
                && ($ipSebelumnya === null || $ipSebelumnya < 3.00)) {
                $this->gagal('Mata kuliah semester atas hanya dapat diambil jika IP semester sebelumnya minimal 3,00.');
            }

            if ($kelas->jadwalKuliah->isEmpty()) {
                $this->gagal('Kelas ini belum memiliki jadwal sehingga belum dapat dipilih.');
            }

            $totalSksSekarang = $this->hitungTotalSks($krs);
            $totalSksBaru = $totalSksSekarang + (int) $mataKuliah->sks;

            if ($totalSksBaru > $batasSks) {
                $this->gagal(
                    "Penambahan kelas akan melebihi batas maksimal {$batasSks} SKS."
                );
            }

            $jumlahTerdaftar = $this->hitungKursiTerisi($kelas->id, $tahunAktif, $krs->id);

            if ($jumlahTerdaftar >= min(
                (int) $kelas->kapasitas,
                self::KAPASITAS_MAKSIMAL
            )) {
                $this->gagal('Kelas tersebut sudah mencapai kapasitas maksimal.');
            }

            $this->pastikanTidakBentrok($kelas, $kelasTerpilih);

            $krs->detailKrs()->create([
                'kelas_kuliah_id' => $kelas->id,
            ]);

            $krs->update([
                'total_sks' => $totalSksBaru,
            ]);
        });
    }

    /**
     * Menghapus kelas dari KRS.
     */
    public function hapusKelas(Mahasiswa $mahasiswa, int $detailKrsId): void
    {
        DB::transaction(function () use ($mahasiswa, $detailKrsId) {
            $tahunAktif = $this->getTahunAkademikAktif();

            if (!$tahunAktif) {
                $this->gagal('Tidak ada periode akademik yang aktif.');
            }

            $this->pastikanMahasiswaAktif($mahasiswa);
            $this->pastikanPeriodeKrsDibuka($tahunAktif);

            $krs = $mahasiswa->krs()
                ->where('tahun_akademik_id', $tahunAktif->id)
                ->lockForUpdate()
                ->first();

            if (!$krs) {
                $this->gagal('Data KRS tidak ditemukan.');
            }

            $this->pastikanKrsBisaDiubah($krs);

            $detail = $krs->detailKrs()
                ->with('kelasKuliah.mataKuliah')
                ->whereKey($detailKrsId)
                ->first();

            if (!$detail) {
                $this->gagal('Kelas yang ingin dihapus tidak ditemukan dalam KRS Anda.');
            }

            $mataKuliah = $detail->kelasKuliah->mataKuliah;

            $kelasTambahanMasihDipilih = $krs->detailKrs()
                ->whereHas('kelasKuliah.mataKuliah', function ($query) use ($mahasiswa) {
                    $query->where('semester', '!=', $mahasiswa->semester_berjalan);
                })
                ->exists();

            $kelasYangDihapusWajib = (int) $mataKuliah->semester
                === (int) $mahasiswa->semester_berjalan;

            if ($kelasYangDihapusWajib && $kelasTambahanMasihDipilih) {
                $this->gagal(
                    'Hapus terlebih dahulu mata kuliah tambahan sebelum menghapus mata kuliah semester berjalan.'
                );
            }

            $detail->delete();

            $krs->refresh();
            $krs->update([
                'total_sks' => $this->hitungTotalSks($krs),
            ]);
        });
    }

    /**
     * Menyimpan KRS sebagai pilihan final.
     */
    public function simpanKrs(Mahasiswa $mahasiswa): void
    {
        DB::transaction(function () use ($mahasiswa) {
            $tahunAktif = $this->getTahunAkademikAktif();

            if (!$tahunAktif) {
                $this->gagal('Tidak ada periode akademik yang aktif.');
            }

            $this->pastikanMahasiswaAktif($mahasiswa);
            $this->pastikanPeriodeKrsDibuka($tahunAktif);

            $krs = $mahasiswa->krs()
                ->where('tahun_akademik_id', $tahunAktif->id)
                ->lockForUpdate()
                ->with([
                    'detailKrs.kelasKuliah.mataKuliah',
                    'detailKrs.kelasKuliah.jadwalKuliah',
                ])
                ->first();

            if (!$krs) {
                $this->gagal('Belum ada kelas yang dipilih.');
            }

            $this->pastikanKrsBisaDiubah($krs);

            if ($krs->detailKrs->isEmpty()) {
                $this->gagal('Pilih minimal satu kelas sebelum menyimpan KRS.');
            }

            $ipSebelumnya = $this->hitungIpSebelumnya($mahasiswa, $tahunAktif);
            $batasSks = $this->hitungBatasSks($ipSebelumnya);

            $totalSksWajib = $this->hitungTotalSksWajib($mahasiswa, $tahunAktif);

            $kelasWajib = $this->getKelasWajib($mahasiswa, $tahunAktif);

            $jumlahWajib = $kelasWajib->unique('mata_kuliah_id')->count();

            $kelasTerpilih = $krs->detailKrs
                ->map(fn ($detail) => $detail->kelasKuliah)
                ->filter();

            /*
             * ATURAN KELAS ASAL:
             * Pemeriksaan ulang seluruh kelas wajib sebelum KRS disimpan.
             * Ini mencegah kelas wajib dari paralel lain lolos sebagai pilihan final.
             */
            $adaKelasWajibTidakSesuaiAsal = $kelasTerpilih->contains(
                fn ($kelas) =>
                    (int) $kelas->mataKuliah->semester === (int) $mahasiswa->semester_berjalan
                    && $kelas->nama_kelas !== $mahasiswa->kelas_asal
            );

            if ($adaKelasWajibTidakSesuaiAsal) {
                $this->gagal(
                    "KRS tidak dapat disimpan karena mata kuliah wajib harus menggunakan kelas {$mahasiswa->kelas_asal} sesuai kelas asal Anda."
                );
            }

            $kelasWajibTerpilih = $kelasTerpilih
                ->filter(fn ($kelas) =>
                    (int) $kelas->mataKuliah->semester === (int) $mahasiswa->semester_berjalan
                    && $kelas->nama_kelas === $mahasiswa->kelas_asal
                )
                ->unique('mata_kuliah_id');

            $kelasTambahanTerpilih = $kelasTerpilih
                ->filter(fn ($kelas) =>
                    (int) $kelas->mataKuliah->semester !== (int) $mahasiswa->semester_berjalan
                );

            if ($totalSksWajib <= $batasSks && $kelasWajibTerpilih->count() < $jumlahWajib) {
                $this->gagal(
                    'Seluruh mata kuliah semester berjalan harus dipilih sebelum KRS disimpan.'
                );
            }

            if ($totalSksWajib > $batasSks && $kelasTambahanTerpilih->isNotEmpty()) {
                $this->gagal(
                    'Mata kuliah tambahan tidak dapat diambil karena total SKS mata kuliah semester berjalan melebihi batas SKS Anda.'
                );
            }

            $totalSks = $this->hitungTotalSks($krs);

            if ($totalSks > $batasSks) {
                $this->gagal("Total SKS melebihi batas maksimal {$batasSks} SKS.");
            }

            if ($krs->detailKrs->contains(fn ($d) => $d->kelasKuliah->jadwalKuliah->isEmpty())) {
                $this->gagal('KRS berisi kelas yang belum memiliki jadwal.');
            }

            foreach ($krs->detailKrs as $detail) {
                $kelas = KelasKuliah::whereKey($detail->kelas_kuliah_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Kursi milik mahasiswa lain ditambah kursi untuk KRS ini.
                $jumlahTerdaftar = $this->hitungKursiTerisi($kelas->id, $tahunAktif, $krs->id) + 1;

                if ($jumlahTerdaftar > min(
                    (int) $kelas->kapasitas,
                    self::KAPASITAS_MAKSIMAL
                )) {
                    $this->gagal(
                        "Kapasitas kelas {$kelas->nama_kelas} sudah terlampaui."
                    );
                }
            }

            $kelasTerpilihUntukPemeriksaan = collect();

            foreach ($krs->detailKrs as $detail) {
                $kelas = $detail->kelasKuliah;

                $this->pastikanTidakBentrok(
                    $kelas,
                    $kelasTerpilihUntukPemeriksaan
                );

                $kelasTerpilihUntukPemeriksaan->push($kelas);
            }

            $krs->update([
                'total_sks' => $totalSks,
                'status' => 'disimpan',
            ]);
        });
    }

    /**
     * Kursi terisi: KRS tersimpan, ditambah draft yang diubah pada periode KRS berjalan.
     * Draft lama dari periode yang sudah ditutup tidak lagi menahan kursi.
     */
    private function hitungKursiTerisi(int $kelasId, TahunAkademik $tahun, int $kecualiKrsId): int
    {
        return DetailKrs::where('kelas_kuliah_id', $kelasId)
            ->where('krs_id', '!=', $kecualiKrsId)
            ->whereHas('krs', fn ($q) => $q->where(fn ($w) => $w
                ->where('status', 'disimpan')
                ->orWhere('updated_at', '>=', $tahun->tanggal_mulai_krs)))
            ->count();
    }

    private function pastikanMahasiswaAktif(Mahasiswa $mahasiswa): void
    {
        // Baca ulang dari database agar status terbaru yang dipakai.
        if ($mahasiswa->fresh()?->status !== 'Aktif') {
            $this->gagal('Hanya mahasiswa berstatus Aktif yang dapat mengubah KRS.');
        }
    }

    /**
     * Memastikan KRS masih berstatus draft.
     */
    private function pastikanKrsBisaDiubah(Krs $krs): void
    {
        if ($krs->status !== 'draft') {
            $this->gagal('KRS yang sudah disimpan tidak dapat diubah lagi.');
        }
    }

    /**
     * Memastikan tidak ada bentrok jadwal antarkelas yang dipilih.
     */
    private function pastikanTidakBentrok(
        KelasKuliah $kelasBaru,
        $kelasTerpilih
    ): void {
        $jadwalBaru = $kelasBaru->jadwalKuliah;

        foreach ($kelasTerpilih as $kelasLama) {
            foreach ($jadwalBaru as $jadwal) {
                foreach ($kelasLama->jadwalKuliah as $jadwalLama) {
                    if ($jadwal->hari !== $jadwalLama->hari) {
                        continue;
                    }

                    $mulaiBaru = substr((string) $jadwal->jam_mulai, 0, 8);
                    $selesaiBaru = substr((string) $jadwal->jam_selesai, 0, 8);
                    $mulaiLama = substr((string) $jadwalLama->jam_mulai, 0, 8);
                    $selesaiLama = substr((string) $jadwalLama->jam_selesai, 0, 8);

                    if (
                        $mulaiBaru < $selesaiLama
                        && $selesaiBaru > $mulaiLama
                    ) {
                        $this->gagal(
                            "Jadwal kelas {$kelasBaru->nama_kelas} bentrok dengan kelas {$kelasLama->nama_kelas} pada hari {$jadwal->hari}."
                        );
                    }
                }
            }
        }
    }

    /**
     * Melempar pesan validasi.
     */
    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages([
            'krs' => $pesan,
        ]);
    }
}