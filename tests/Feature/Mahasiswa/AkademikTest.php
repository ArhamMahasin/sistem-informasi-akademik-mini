<?php

namespace Tests\Feature\Mahasiswa;

use App\Models\Angkatan;
use App\Models\DetailKrs;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Nilai;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkademikTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_mendapat_perhitungan_ip_ipk_sks_lulus_dan_seluruh_riwayat_nilai(): void
    {
        $programStudi = ProgramStudi::create([
            'kode_prodi' => 'IF',
            'nama_prodi' => 'Teknik Informatika',
        ]);

        $angkatan = Angkatan::create([
            'tahun' => 2024,
        ]);

        $user = User::factory()->create([
            'username' => 'mahasiswa.test',
            'role' => 'mahasiswa',
        ]);

        Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => '20240001',
            'nama' => 'Mahasiswa Pengujian',
            'program_studi_id' => $programStudi->id,
            'angkatan_id' => $angkatan->id,
            'kelas_asal' => 'A',
            'semester_berjalan' => 5,
            'status' => 'Aktif',
        ]);

        $semesterLama = TahunAkademik::create([
            'tahun_akademik' => '2025/2026',
            'semester' => 'Genap',
            'tanggal_mulai' => '2026-02-01',
            'tanggal_selesai' => '2026-07-31',
            'status_aktif' => false,
        ]);

        $semesterAktif = TahunAkademik::create([
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2027-01-31',
            'status_aktif' => true,
        ]);

        $mataKuliahWeb = MataKuliah::create([
            'kode_mk' => 'IF101',
            'nama_mk' => 'Pemrograman Web',
            'program_studi_id' => $programStudi->id,
            'semester' => 3,
            'sks' => 3,
        ]);

        $mataKuliahDatabase = MataKuliah::create([
            'kode_mk' => 'IF102',
            'nama_mk' => 'Basis Data',
            'program_studi_id' => $programStudi->id,
            'semester' => 3,
            'sks' => 2,
        ]);

        $mataKuliahJaringan = MataKuliah::create([
            'kode_mk' => 'IF103',
            'nama_mk' => 'Jaringan Komputer',
            'program_studi_id' => $programStudi->id,
            'semester' => 3,
            'sks' => 2,
        ]);

        $krsLama = Krs::create([
            'mahasiswa_id' => $user->mahasiswa->id,
            'tahun_akademik_id' => $semesterLama->id,
            'total_sks' => 3,
            'status' => 'disimpan',
        ]);

        $krsAktif = Krs::create([
            'mahasiswa_id' => $user->mahasiswa->id,
            'tahun_akademik_id' => $semesterAktif->id,
            'total_sks' => 7,
            'status' => 'disimpan',
        ]);

        // Percobaan lama Pemrograman Web: A.
        $this->buatNilai(
            $krsLama,
            $mataKuliahWeb,
            $semesterLama,
            'A',
            4.00
        );

        // Percobaan terbaru Pemrograman Web: C.
        $this->buatNilai(
            $krsAktif,
            $mataKuliahWeb,
            $semesterAktif,
            'C',
            2.00
        );

        // Nilai D tetap dihitung lulus.
        $this->buatNilai(
            $krsAktif,
            $mataKuliahDatabase,
            $semesterAktif,
            'D',
            1.00
        );

        // Nilai E tidak dihitung lulus.
        $this->buatNilai(
            $krsAktif,
            $mataKuliahJaringan,
            $semesterAktif,
            'E',
            0.00
        );

        $response = $this
            ->actingAs($user)
            ->get(route('mahasiswa.akademik.index'));

        $response->assertOk();

        // IP semester aktif:
        // (3 x 2 + 2 x 1 + 2 x 0) / 7 = 1,14.
        $response->assertViewHas('ip', 1.14);

        // IPK menggunakan nilai terbaru Pemrograman Web,
        // bukan nilai lama A.
        $response->assertViewHas('ipk', 1.14);

        // C dan D lulus, sedangkan E tidak lulus.
        $response->assertViewHas('totalSksLulus', 5);

        // Seluruh empat percobaan tetap ditampilkan.
        $response->assertViewHas(
            'riwayatNilai',
            fn ($riwayat) => $riwayat->count() === 4
        );

        // Percobaan terbaru harus berada di urutan pertama.
        $response->assertViewHas(
            'riwayatNilai',
            fn ($riwayat) =>
                $riwayat->first()->nilai->nilai_huruf === 'E'
        );
    }

    public function test_pengguna_tanpa_login_diarahkan_ke_halaman_login(): void
    {
        $response = $this->get(route('mahasiswa.akademik.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_pengguna_dengan_role_dosen_tidak_bisa_mengakses_halaman_akademik_mahasiswa(): void
    {
        $user = User::factory()->create([
            'username' => 'dosen.test',
            'role' => 'dosen',
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('mahasiswa.akademik.index'));

        $response->assertForbidden();
    }

    private function buatNilai(
        Krs $krs,
        MataKuliah $mataKuliah,
        TahunAkademik $tahunAkademik,
        string $nilaiHuruf,
        float $bobot
    ): void {
        $kelas = KelasKuliah::create([
            'mata_kuliah_id' => $mataKuliah->id,
            'tahun_akademik_id' => $tahunAkademik->id,
            'nama_kelas' => 'A',
            'kapasitas' => 35,
        ]);

        $detail = DetailKrs::create([
            'krs_id' => $krs->id,
            'kelas_kuliah_id' => $kelas->id,
        ]);

        $nilaiAngka = [
            'A' => 90,
            'B' => 80,
            'C' => 70,
            'D' => 60,
            'E' => 40,
        ];

        Nilai::create([
            'detail_krs_id' => $detail->id,
            'nilai_akhir' => $nilaiAngka[$nilaiHuruf],
            'nilai_huruf' => $nilaiHuruf,
            'bobot' => $bobot,
        ]);
    }
}
