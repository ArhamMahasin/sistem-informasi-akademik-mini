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

class DatabaseSeeder extends Seeder
{
    // Jangan gunakan WithoutModelEvents.
    // Observer MahasiswaStatusObserver harus berjalan agar
    // riwayat status mahasiswa otomatis tercatat.

    public function run(): void
    {
        // Data contoh hanya untuk pengembangan lokal dan testing.
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | 1. PROGRAM STUDI
        |--------------------------------------------------------------------------
        */

        $prodi = ProgramStudi::updateOrCreate(
            ['kode_prodi' => 'TI'],
            [
                'nama_prodi' => 'Teknik Informatika',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | 2. ANGKATAN
        |--------------------------------------------------------------------------
        */

        $angkatan = Angkatan::updateOrCreate(
            ['tahun' => 2026],
            []
        );

        /*
        |--------------------------------------------------------------------------
        | 3. AKUN ADMIN
        |--------------------------------------------------------------------------
        */

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => 'admin@sia.test',
                'password' => 'password123',
                'role' => 'admin',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | 4. AKUN DOSEN
        |--------------------------------------------------------------------------
        */

        $dataDosen = [
            [
                'username' => 'dosen01',
                'email' => 'dosen01@sia.test',
                'nidn' => '0000000001',
                'nama' => 'Dosen Simulasi 1',
            ],
            [
                'username' => 'dosen02',
                'email' => 'dosen02@sia.test',
                'nidn' => '0000000002',
                'nama' => 'Dosen Simulasi 2',
            ],
        ];

        $dosens = [];

        foreach ($dataDosen as $data) {
            $user = User::updateOrCreate(
                ['username' => $data['username']],
                [
                    'name' => $data['nama'],
                    'email' => $data['email'],
                    'password' => 'password123',
                    'role' => 'dosen',
                ]
            );

            $dosen = Dosen::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nidn' => $data['nidn'],
                    'nama' => $data['nama'],
                    'program_studi_id' => $prodi->id,
                ]
            );

            $dosens[] = $dosen;
        }

        /*
        |--------------------------------------------------------------------------
        | 5. AKUN MAHASISWA
        |--------------------------------------------------------------------------
        */

        $dataMahasiswa = [
            [
                'nim' => '2026000001',
                'nama' => 'Mahasiswa Simulasi 1',
                'kelas_asal' => 'A',
            ],
            [
                'nim' => '2026000002',
                'nama' => 'Mahasiswa Simulasi 2',
                'kelas_asal' => 'B',
            ],
            [
                'nim' => '2026000003',
                'nama' => 'Mahasiswa Simulasi 3',
                'kelas_asal' => 'C',
            ],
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

        /*
        |--------------------------------------------------------------------------
        | 6. TAHUN AKADEMIK
        |--------------------------------------------------------------------------
        */

        $tahunAkademik = TahunAkademik::updateOrCreate(
            [
                'tahun_akademik' => '2026/2027',
                'semester' => 'Ganjil',
            ],
            [
                'tanggal_mulai' => '2026-08-17',
                'tanggal_selesai' => '2027-02-07',
                'status_aktif' => true,

                'krs_dibuka' => true,
                'tanggal_mulai_krs' => '2026-08-17',
                'tanggal_selesai_krs' => '2026-08-31',

                'nilai_dibuka' => true,
                'tanggal_mulai_nilai' => '2027-02-01',
                'tanggal_selesai_nilai' => '2027-02-07',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | 7. MATA KULIAH SEMESTER 1
        |--------------------------------------------------------------------------
        |
        | Praktek Tilawah tidak dimasukkan karena memiliki 0 SKS.
        | Bobot dan nilai hasil studi juga tidak dimasukkan.
        |
        */

        $dataMataKuliah = [
            [
                'kode_mk' => '201004-705-02-010',
                'nama_mk' => 'Bahasa Arab',
                'sks' => 2,
            ],
            [
                'kode_mk' => '201004-705-02-011',
                'nama_mk' => 'Bahasa Inggris I',
                'sks' => 2,
            ],
            [
                'kode_mk' => '201004-705-01-002',
                'nama_mk' => 'Dasar Pemrograman',
                'sks' => 2,
            ],
            [
                'kode_mk' => '201004-705-02-013',
                'nama_mk' => 'Fisika Dasar',
                'sks' => 2,
            ],
            [
                'kode_mk' => '201004-705-02-007',
                'nama_mk' => 'Ilmu Fiqih',
                'sks' => 2,
            ],
            [
                'kode_mk' => '201004-705-01-004',
                'nama_mk' => 'Kalkulus I',
                'sks' => 3,
            ],
            [
                'kode_mk' => '201004-705-02-002',
                'nama_mk' => 'Kewarganegaraan',
                'sks' => 1,
            ],
            [
                'kode_mk' => '201004-705-03-001',
                'nama_mk' => 'Olah Raga',
                'sks' => 2,
            ],
            [
                'kode_mk' => '201004-705-01-001',
                'nama_mk' => 'Pengenalan Informatika',
                'sks' => 2,
            ],
            [
                'kode_mk' => '201004-705-01-003',
                'nama_mk' => 'Praktikum Dasar Pemrograman',
                'sks' => 1,
            ],
            [
                'kode_mk' => '201004-705-02-014',
                'nama_mk' => 'Praktikum Fisika Dasar',
                'sks' => 1,
            ],
        ];

        $mataKuliahs = [];

        foreach ($dataMataKuliah as $data) {
            $mataKuliahs[] = MataKuliah::updateOrCreate(
                ['kode_mk' => $data['kode_mk']],
                [
                    'nama_mk' => $data['nama_mk'],
                    'program_studi_id' => $prodi->id,
                    'semester' => 1,
                    'sks' => $data['sks'],
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 8. KELAS PARALEL DAN JADWAL KULIAH
        |--------------------------------------------------------------------------
        |
        | Setiap mata kuliah memiliki kelas A, B, dan C.
        | Setiap mahasiswa mengambil kelas sesuai kelas asalnya.
        |
        | Jadwal disebar ke Senin-Sabtu.
        | Dua dosen tidak dijadwalkan mengajar pada waktu yang sama.
        |
        */

        $namaKelas = ['A', 'B', 'C'];

        $hari = [
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu',
        ];

        $jam = [
            ['08:00:00', '10:00:00'],
            ['10:00:00', '12:00:00'],
            ['13:00:00', '15:00:00'],
        ];

        $ruangan = [
            'A' => 'Ruang A',
            'B' => 'Ruang B',
            'C' => 'Ruang C',
        ];

        $nomorJadwal = 0;

        foreach ($mataKuliahs as $indexMK => $mataKuliah) {
            foreach ($namaKelas as $indexKelas => $kelas) {
                $kelasKuliah = KelasKuliah::updateOrCreate(
                    [
                        'mata_kuliah_id' => $mataKuliah->id,
                        'tahun_akademik_id' => $tahunAkademik->id,
                        'nama_kelas' => $kelas,
                    ],
                    [
                        'kapasitas' => 35,
                    ]
                );

                // Setiap kombinasi kelas mendapat slot jadwal berbeda.
                $slot = ($indexMK * 3) + $indexKelas;

                $hariIndex = intdiv($slot, 6);
                $slotHarian = $slot % 6;

                $jamIndex = intdiv($slotHarian, 2);
                $dosenIndex = $slot % 2;

                $dosen = $dosens[$dosenIndex];

                JadwalKuliah::updateOrCreate(
                    [
                        'kelas_kuliah_id' => $kelasKuliah->id,
                    ],
                    [
                        'dosen_id' => $dosen->id,
                        'hari' => $hari[$hariIndex],
                        'jam_mulai' => $jam[$jamIndex][0],
                        'jam_selesai' => $jam[$jamIndex][1],
                        'ruangan' => $ruangan[$kelas],
                    ]
                );

                $nomorJadwal++;
            }
        }

        // Sengaja tidak membuat KRS maupun nilai.
    }
}
