<?php

namespace Database\Seeders;

use App\Models\Angkatan;
use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\KelasKuliah;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    // Jangan gunakan WithoutModelEvents.
    // Observer MahasiswaStatusObserver harus berjalan agar
    // riwayat status mahasiswa otomatis tercatat.

    private const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private const RUANGAN = [
        'R101', 'R102', 'R103', 'R104',
        'R105', 'R106', 'R107', 'R108',
    ];

    private const NAMA_KELAS = ['A', 'B', 'C', 'D'];

    private const MENIT_PER_SKS = 50;

    // Jumlah dosen yang dibuat. Satu dosen mengampu beberapa mata kuliah.
    private const JUMLAH_DOSEN = 10;

    public function run(): void
    {
        // Data contoh hanya untuk pengembangan lokal dan testing.
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn(
                'DatabaseSeeder dilewati: hanya berjalan di environment local/testing.'
            );

            return;
        }

        // Semua-atau-tidak-sama-sekali: jika penjadwalan gagal,
        // tidak ada data setengah jadi yang tertinggal.
        DB::transaction(function () {
            $prodi = $this->seedProgramStudi();
            $angkatan = $this->seedAngkatan();

            $this->seedAdmin();

            $dataMataKuliah = $this->dataMataKuliah();

            $dosensByKode = $this->seedDosen($dataMataKuliah, $prodi);
            $this->seedMahasiswa($prodi, $angkatan);

            $tahunAkademikBySemester = $this->seedTahunAkademik();

            $mataKuliahBySemester = $this->seedMataKuliah(
                $dataMataKuliah,
                $dosensByKode,
                $prodi
            );

            $this->seedKelasDanJadwal(
                $mataKuliahBySemester,
                $tahunAkademikBySemester
            );

            // KRS, detail KRS, nilai, dan riwayat nilai sengaja tidak dibuat.
            // Data tersebut dibuat melalui proses aplikasi.
        });
    }

    /*
    |--------------------------------------------------------------------------
    | 1-3. PROGRAM STUDI, ANGKATAN, ADMIN
    |--------------------------------------------------------------------------
    */

    private function seedProgramStudi(): ProgramStudi
    {
        return ProgramStudi::updateOrCreate(
            ['kode_prodi' => 'TI'],
            ['nama_prodi' => 'Teknik Informatika']
        );
    }

    private function seedAngkatan(): Angkatan
    {
        return Angkatan::updateOrCreate(['tahun' => 2026], []);
    }

    private function seedAdmin(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => 'admin@sia.test',
                'password' => 'password123',
                'role' => 'admin',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 4. DATA MATA KULIAH SEMESTER 1-4
    |--------------------------------------------------------------------------
    |
    | Format kode_mk seragam: XXXXXX-XXX-XX-XXX
    | Mata kuliah dengan SKS 0 atau kosong tidak dimasukkan.
    |
    */

    private function dataMataKuliah(): array
    {
        return [
            // ---------------------------- SEMESTER 1 ----------------------------
            ['kode_mk' => '201004-705-02-010', 'nama_mk' => 'Bahasa Arab', 'semester' => 1, 'sks' => 2],
            ['kode_mk' => '201004-705-02-011', 'nama_mk' => 'Bahasa Inggris I', 'semester' => 1, 'sks' => 2],
            ['kode_mk' => '201004-705-01-002', 'nama_mk' => 'Dasar Pemrograman', 'semester' => 1, 'sks' => 2],
            ['kode_mk' => '201004-705-02-013', 'nama_mk' => 'Fisika Dasar', 'semester' => 1, 'sks' => 2],
            ['kode_mk' => '201004-705-02-007', 'nama_mk' => 'Ilmu Fiqih', 'semester' => 1, 'sks' => 2],
            ['kode_mk' => '201004-705-01-004', 'nama_mk' => 'Kalkulus I', 'semester' => 1, 'sks' => 3],
            ['kode_mk' => '201004-705-02-002', 'nama_mk' => 'Kewarganegaraan', 'semester' => 1, 'sks' => 1],
            ['kode_mk' => '201004-705-03-001', 'nama_mk' => 'Olah Raga', 'semester' => 1, 'sks' => 2],
            ['kode_mk' => '201004-705-01-001', 'nama_mk' => 'Pengenalan Informatika', 'semester' => 1, 'sks' => 2],
            ['kode_mk' => '201004-705-01-003', 'nama_mk' => 'Praktikum Dasar Pemrograman', 'semester' => 1, 'sks' => 1],
            ['kode_mk' => '201004-705-02-014', 'nama_mk' => 'Praktikum Fisika Dasar', 'semester' => 1, 'sks' => 1],

            // ---------------------------- SEMESTER 2 ----------------------------
            ['kode_mk' => '201004-705-01-005', 'nama_mk' => 'Algoritma dan Pemrograman', 'semester' => 2, 'sks' => 3],
            ['kode_mk' => '201004-705-02-003', 'nama_mk' => 'Bahasa Indonesia', 'semester' => 2, 'sks' => 2],
            ['kode_mk' => '201004-705-02-012', 'nama_mk' => 'Bahasa Inggris II', 'semester' => 2, 'sks' => 2],
            ['kode_mk' => '201004-705-01-007', 'nama_mk' => 'Kalkulus II', 'semester' => 2, 'sks' => 3],
            ['kode_mk' => '201004-705-01-008', 'nama_mk' => 'Matematika Diskrit', 'semester' => 2, 'sks' => 3],
            ['kode_mk' => '201004-705-02-001', 'nama_mk' => 'Pancasila', 'semester' => 2, 'sks' => 2],
            ['kode_mk' => '201004-705-03-002', 'nama_mk' => 'Pengetahuan Lingkungan', 'semester' => 2, 'sks' => 2],
            ['kode_mk' => '201004-705-01-006', 'nama_mk' => 'Praktikum Algoritma dan Pemrograman', 'semester' => 2, 'sks' => 1],
            ['kode_mk' => '201004-705-02-005', 'nama_mk' => 'Ulumul Quran', 'semester' => 2, 'sks' => 2],

            // ---------------------------- SEMESTER 3 ----------------------------
            ['kode_mk' => '201004-705-01-009', 'nama_mk' => 'Algoritma dan Struktur Data', 'semester' => 3, 'sks' => 4],
            ['kode_mk' => '201004-705-01-012', 'nama_mk' => 'Aljabar Linier', 'semester' => 3, 'sks' => 3],
            ['kode_mk' => '201004-705-02-004', 'nama_mk' => 'Ilmu Tauhid', 'semester' => 3, 'sks' => 2],
            ['kode_mk' => '201004-705-01-013', 'nama_mk' => 'Logika Komputasional', 'semester' => 3, 'sks' => 2],
            ['kode_mk' => '201004-705-01-011', 'nama_mk' => 'Organisasi dan Arsitektur Komputer', 'semester' => 3, 'sks' => 3],
            ['kode_mk' => '201004-705-02-009', 'nama_mk' => 'Sejarah Peradaban Islam', 'semester' => 3, 'sks' => 2],
            ['kode_mk' => '201004-705-03-007', 'nama_mk' => 'Sosio-Informatika dan Profesionalisme', 'semester' => 3, 'sks' => 2],
            ['kode_mk' => '201004-705-01-014', 'nama_mk' => 'Teori Bahasa dan Otomata', 'semester' => 3, 'sks' => 3],
            ['kode_mk' => '201004-705-02-006', 'nama_mk' => 'Ulumul Hadits', 'semester' => 3, 'sks' => 2],

            // ---------------------------- SEMESTER 4 ----------------------------
            ['kode_mk' => '201004-705-01-015', 'nama_mk' => 'Basis Data', 'semester' => 4, 'sks' => 3],
            ['kode_mk' => '201004-705-01-038', 'nama_mk' => 'Grafika Komputer', 'semester' => 4, 'sks' => 3],
            ['kode_mk' => '201004-705-02-008', 'nama_mk' => 'Ilmu Akhlak', 'semester' => 4, 'sks' => 2],
            ['kode_mk' => '201004-705-01-018', 'nama_mk' => 'Pemrograman Berorientasi Objek', 'semester' => 4, 'sks' => 3],
            ['kode_mk' => '201004-705-01-020', 'nama_mk' => 'Probabilitas dan Statistika', 'semester' => 4, 'sks' => 3],
            ['kode_mk' => '201004-705-01-017', 'nama_mk' => 'Rekayasa Perangkat Lunak', 'semester' => 4, 'sks' => 3],
            ['kode_mk' => '201004-705-01-022', 'nama_mk' => 'Sistem Operasi', 'semester' => 4, 'sks' => 3],
            ['kode_mk' => '201004-705-01-021', 'nama_mk' => 'Strategi Algoritma', 'semester' => 4, 'sks' => 3],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | 5. AKUN DOSEN
    |--------------------------------------------------------------------------
    |
    | Ada JUMLAH_DOSEN dosen. Satu dosen mengampu beberapa mata kuliah,
    | dan tiap mata kuliah diajar satu dosen di kelas A, B, C, dan D.
    |
    | Pembagian dilakukan terpisah untuk semester Ganjil dan Genap
    | (rotasi), sehingga setiap dosen pasti mengajar di kedua semester,
    | termasuk semester Ganjil yang sedang aktif.
    |
    */

    private function seedDosen(array $dataMataKuliah, ProgramStudi $prodi): array
    {
        $nomorByKode = $this->petakanDosen($dataMataKuliah);

        $dosensByNomor = [];

        for ($nomor = 1; $nomor <= self::JUMLAH_DOSEN; $nomor++) {
            $username = 'dosen'.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT);
            $nidn = str_pad((string) $nomor, 10, '0', STR_PAD_LEFT);
            $namaDosen = 'Dosen Pengampu '.$nomor;

            $user = User::updateOrCreate(
                ['username' => $username],
                [
                    'name' => $namaDosen,
                    'email' => $username.'@sia.test',
                    'password' => 'password123',
                    'role' => 'dosen',
                ]
            );

            $dosensByNomor[$nomor] = Dosen::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nidn' => $nidn,
                    'nama' => $namaDosen,
                    'program_studi_id' => $prodi->id,
                ]
            );
        }

        $dosensByKode = [];

        foreach ($nomorByKode as $kodeMk => $nomor) {
            $dosensByKode[$kodeMk] = $dosensByNomor[$nomor];
        }

        return $dosensByKode;
    }

    /**
     * Petakan kode_mk => nomor dosen (1..JUMLAH_DOSEN).
     *
     * Mata kuliah dikelompokkan per semester akademik (Ganjil/Genap),
     * lalu dosen dibagi secara rotasi di tiap kelompok.
     */
    private function petakanDosen(array $dataMataKuliah): array
    {
        $peta = [];
        $urutanPerKelompok = ['Ganjil' => 0, 'Genap' => 0];

        foreach ($dataMataKuliah as $data) {
            $kelompok = $data['semester'] % 2 === 1 ? 'Ganjil' : 'Genap';

            $peta[$data['kode_mk']] = ($urutanPerKelompok[$kelompok] % self::JUMLAH_DOSEN) + 1;

            $urutanPerKelompok[$kelompok]++;
        }

        return $peta;
    }

    /*
    |--------------------------------------------------------------------------
    | 6. AKUN MAHASISWA
    |--------------------------------------------------------------------------
    */

    private function seedMahasiswa(ProgramStudi $prodi, Angkatan $angkatan): void
    {
        $dataMahasiswa = [
            ['nim' => '2026000001', 'nama' => 'Mahasiswa Simulasi 1', 'kelas_asal' => 'A'],
            ['nim' => '2026000002', 'nama' => 'Mahasiswa Simulasi 2', 'kelas_asal' => 'B'],
            ['nim' => '2026000003', 'nama' => 'Mahasiswa Simulasi 3', 'kelas_asal' => 'C'],
            ['nim' => '2026000004', 'nama' => 'Mahasiswa Simulasi 4', 'kelas_asal' => 'D'],
            ['nim' => '2026000005', 'nama' => 'Mahasiswa Simulasi 5', 'kelas_asal' => 'A'],
            ['nim' => '2026000006', 'nama' => 'Mahasiswa Simulasi 6', 'kelas_asal' => 'B'],
        ];

        foreach ($dataMahasiswa as $data) {
            $user = User::updateOrCreate(
                ['username' => $data['nim']],
                [
                    'name' => $data['nama'],
                    'email' => $data['nim'].'@sia.test',
                    'password' => 'password123',
                    'role' => 'mahasiswa',
                ]
            );

            Mahasiswa::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nim' => $data['nim'],
                    'nama' => $data['nama'],
                    'program_studi_id' => $prodi->id,
                    'angkatan_id' => $angkatan->id,
                    'kelas_asal' => $data['kelas_asal'],
                    'semester_berjalan' => 1,
                    'status' => 'Aktif',
                ]
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 7. TAHUN AKADEMIK 2026/2027
    |--------------------------------------------------------------------------
    |
    | Ganjil: 17 Agustus 2026 - 31 Desember 2026 (aktif)
    | Genap : 1 Februari 2027 - 31 Juli 2027 (nonaktif)
    |
    | Pembukaan KRS dan nilai selanjutnya diatur admin dari aplikasi.
    |
    */

    private function seedTahunAkademik(): array
    {
        return [
            'Ganjil' => TahunAkademik::updateOrCreate(
                ['tahun_akademik' => '2026/2027', 'semester' => 'Ganjil'],
                [
                    'tanggal_mulai' => '2026-08-17',
                    'tanggal_selesai' => '2026-12-31',
                    'status_aktif' => true,

                    'krs_dibuka' => true,
                    'tanggal_mulai_krs' => '2026-08-17',
                    'tanggal_selesai_krs' => '2026-08-31',

                    'nilai_dibuka' => false,
                    'tanggal_mulai_nilai' => null,
                    'tanggal_selesai_nilai' => null,
                ]
            ),
            'Genap' => TahunAkademik::updateOrCreate(
                ['tahun_akademik' => '2026/2027', 'semester' => 'Genap'],
                [
                    'tanggal_mulai' => '2027-02-01',
                    'tanggal_selesai' => '2027-07-31',
                    'status_aktif' => false,

                    'krs_dibuka' => false,
                    'tanggal_mulai_krs' => null,
                    'tanggal_selesai_krs' => null,

                    'nilai_dibuka' => false,
                    'tanggal_mulai_nilai' => null,
                    'tanggal_selesai_nilai' => null,
                ]
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | 8. SIMPAN DATA MATA KULIAH
    |--------------------------------------------------------------------------
    */

    private function seedMataKuliah(
        array $dataMataKuliah,
        array $dosensByKode,
        ProgramStudi $prodi
    ): array {
        $mataKuliahBySemester = [1 => [], 2 => [], 3 => [], 4 => []];

        foreach ($dataMataKuliah as $data) {
            $mataKuliah = MataKuliah::updateOrCreate(
                ['kode_mk' => $data['kode_mk']],
                [
                    'nama_mk' => $data['nama_mk'],
                    'program_studi_id' => $prodi->id,
                    'semester' => $data['semester'],
                    'sks' => $data['sks'],
                ]
            );

            $mataKuliahBySemester[$data['semester']][] = [
                'mata_kuliah' => $mataKuliah,
                'dosen' => $dosensByKode[$data['kode_mk']],
            ];
        }

        return $mataKuliahBySemester;
    }

    /*
    |--------------------------------------------------------------------------
    | 9-10. KELAS PARALEL DAN JADWAL
    |--------------------------------------------------------------------------
    |
    | Setiap mata kuliah memiliki kelas A-D (kapasitas 35).
    | Semua hari (Senin-Sabtu) memakai blok waktu yang sama:
    |
    |   07:00 - 12:00
    |   12:40 - 15:10
    |   15:30 - 18:00
    |
    | Satu SKS = 50 menit. Slot dimulai setiap 50 menit.
    |
    | Pemilihan slot:
    | - Hari diurutkan dari yang paling sedikit bebannya untuk kelompok
    |   mahasiswa tersebut (semester + kelas), lalu dari yang paling
    |   sedikit bebannya secara keseluruhan. Hasilnya jadwal tersebar
    |   merata Senin-Sabtu, tidak menumpuk di awal pekan.
    | - Ruangan dirotasi agar pemakaian merata.
    | - Tidak boleh bentrok dosen, ruangan, maupun kelompok mahasiswa.
    |
    */

    private function seedKelasDanJadwal(
        array $mataKuliahBySemester,
        array $tahunAkademikBySemester
    ): void {
        $blokWaktu = [
            ['mulai' => 7 * 60, 'selesai' => 12 * 60],
            ['mulai' => (12 * 60) + 40, 'selesai' => (15 * 60) + 10],
            ['mulai' => (15 * 60) + 30, 'selesai' => 18 * 60],
        ];

        $kelompokSemester = [
            'Ganjil' => [1, 3],
            'Genap' => [2, 4],
        ];

        foreach ($kelompokSemester as $namaSemester => $daftarSemester) {
            $tahunAkademik = $tahunAkademikBySemester[$namaSemester];

            // Setiap kelompok semester punya pembukuan sendiri,
            // sehingga Ganjil dan Genap tidak saling berbenturan.
            $reservasi = [];
            $bebanKelompok = [];
            $bebanTotal = array_fill_keys(self::HARI, 0);
            $urutan = 0;

            foreach ($daftarSemester as $semester) {
                foreach ($mataKuliahBySemester[$semester] as $data) {
                    $mataKuliah = $data['mata_kuliah'];
                    $dosen = $data['dosen'];
                    $durasi = (int) $mataKuliah->sks * self::MENIT_PER_SKS;

                    foreach (self::NAMA_KELAS as $namaKelas) {
                        $kelompok = $semester.':'.$namaKelas;

                        $kelasKuliah = KelasKuliah::updateOrCreate(
                            [
                                'mata_kuliah_id' => $mataKuliah->id,
                                'tahun_akademik_id' => $tahunAkademik->id,
                                'nama_kelas' => $namaKelas,
                            ],
                            ['kapasitas' => 35]
                        );

                        $bebanKelompok[$kelompok] ??= array_fill_keys(self::HARI, 0);

                        $slot = $this->cariSlot(
                            $this->urutkanHari($bebanKelompok[$kelompok], $bebanTotal),
                            $this->rotasiRuangan($urutan),
                            $blokWaktu,
                            $durasi,
                            $dosen->id,
                            $kelompok,
                            $reservasi
                        );

                        if ($slot === null) {
                            throw new RuntimeException(
                                'Tidak ditemukan jadwal untuk mata kuliah '
                                .$mataKuliah->nama_mk
                                .' kelas '.$namaKelas
                                .' pada semester '.$namaSemester.'.'
                            );
                        }

                        $reservasi[] = $slot + [
                            'dosen_id' => $dosen->id,
                            'kelompok_mahasiswa' => $kelompok,
                        ];

                        $bebanKelompok[$kelompok][$slot['hari']]++;
                        $bebanTotal[$slot['hari']]++;
                        $urutan++;

                        JadwalKuliah::updateOrCreate(
                            ['kelas_kuliah_id' => $kelasKuliah->id],
                            [
                                'dosen_id' => $dosen->id,
                                'hari' => $slot['hari'],
                                'jam_mulai' => $this->formatJam($slot['mulai_menit']),
                                'jam_selesai' => $this->formatJam($slot['selesai_menit']),
                                'ruangan' => $slot['ruangan'],
                            ]
                        );
                    }
                }
            }
        }
    }

    /**
     * Urutkan hari dari yang paling lengang: beban kelompok dulu,
     * lalu beban total, lalu urutan hari biasa (Senin lebih dulu).
     */
    private function urutkanHari(array $bebanKelompok, array $bebanTotal): array
    {
        $hari = self::HARI;

        usort($hari, static function (string $a, string $b) use ($bebanKelompok, $bebanTotal): int {
            return [
                $bebanKelompok[$a],
                $bebanTotal[$a],
                array_search($a, self::HARI, true),
            ] <=> [
                $bebanKelompok[$b],
                $bebanTotal[$b],
                array_search($b, self::HARI, true),
            ];
        });

        return $hari;
    }

    /**
     * Rotasi urutan ruangan supaya R101 tidak selalu dipakai lebih dulu.
     */
    private function rotasiRuangan(int $urutan): array
    {
        $offset = $urutan % count(self::RUANGAN);

        return array_merge(
            array_slice(self::RUANGAN, $offset),
            array_slice(self::RUANGAN, 0, $offset)
        );
    }

    /**
     * Cari slot pertama yang bebas bentrok, mengikuti urutan hari
     * dan ruangan yang diberikan. Mengembalikan null jika tidak ada.
     */
    private function cariSlot(
        array $hariUrut,
        array $ruanganUrut,
        array $blokWaktu,
        int $durasi,
        int $dosenId,
        string $kelompok,
        array $reservasi
    ): ?array {
        foreach ($hariUrut as $hari) {
            foreach ($blokWaktu as $blok) {
                for (
                    $mulai = $blok['mulai'];
                    $mulai + $durasi <= $blok['selesai'];
                    $mulai += self::MENIT_PER_SKS
                ) {
                    $selesai = $mulai + $durasi;

                    foreach ($ruanganUrut as $ruangan) {
                        if (! $this->bentrok(
                            $reservasi,
                            $hari,
                            $mulai,
                            $selesai,
                            $ruangan,
                            $dosenId,
                            $kelompok
                        )) {
                            return [
                                'hari' => $hari,
                                'mulai_menit' => $mulai,
                                'selesai_menit' => $selesai,
                                'ruangan' => $ruangan,
                            ];
                        }
                    }
                }
            }
        }

        return null;
    }

    private function bentrok(
        array $reservasi,
        string $hari,
        int $mulai,
        int $selesai,
        string $ruangan,
        int $dosenId,
        string $kelompok
    ): bool {
        foreach ($reservasi as $r) {
            if ($r['hari'] !== $hari) {
                continue;
            }

            $waktuBentrok = $mulai < $r['selesai_menit'] && $selesai > $r['mulai_menit'];

            if (! $waktuBentrok) {
                continue;
            }

            if (
                $r['ruangan'] === $ruangan
                || $r['dosen_id'] === $dosenId
                || $r['kelompok_mahasiswa'] === $kelompok
            ) {
                return true;
            }
        }

        return false;
    }

    private function formatJam(int $menit): string
    {
        return sprintf('%02d:%02d:00', intdiv($menit, 60), $menit % 60);
    }
}