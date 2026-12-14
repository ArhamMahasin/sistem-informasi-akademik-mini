<?php

namespace Tests\Feature;

use App\Models\Angkatan;
use App\Models\DetailKrs;
use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\RiwayatNilai;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DosenAksesTest extends TestCase
{
    use RefreshDatabase;

    private User $userDosen;
    private User $userMahasiswa;
    private Dosen $dosen;
    private KelasKuliah $kelas;
    private Mahasiswa $mahasiswa;
    private DetailKrs $detailKrs;

    protected function setUp(): void
    {
        parent::setUp();

        $prodi = ProgramStudi::create([
            'kode_prodi' => 'IF',
            'nama_prodi' => 'Teknik Informatika',
        ]);

        $angkatan = Angkatan::create([
            'tahun' => 2026,
        ]);

        $this->userDosen = User::create([
            'username' => 'dosen.test',
            'name' => null,
            'email' => null,
            'password' => 'password',
            'role' => 'dosen',
        ]);

        $this->dosen = Dosen::create([
            'user_id' => $this->userDosen->id,
            'nidn' => 'TEST0001',
            'nama' => 'Dosen Pengujian',
            'program_studi_id' => $prodi->id,
        ]);

        $this->userMahasiswa = User::create([
            'username' => 'mahasiswa.test',
            'name' => null,
            'email' => null,
            'password' => 'password',
            'role' => 'mahasiswa',
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'user_id' => $this->userMahasiswa->id,
            'nim' => '1200000001',
            'nama' => 'Mahasiswa Pengujian',
            'program_studi_id' => $prodi->id,
            'angkatan_id' => $angkatan->id,
            'kelas_asal' => 'A',
            'semester_berjalan' => 1,
            'status' => 'Aktif',
        ]);

        $tahun = TahunAkademik::create([
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2027-01-31',
            'status_aktif' => true,
            'nilai_dibuka' => true,
            'tanggal_mulai_nilai' => '2026-12-01 00:00:00',
            'tanggal_selesai_nilai' => '2027-01-31 23:59:59',
        ]);

        $mataKuliah = MataKuliah::create([
            'kode_mk' => 'IF101',
            'nama_mk' => 'Algoritma dan Pemrograman',
            'program_studi_id' => $prodi->id,
            'semester' => 1,
            'sks' => 3,
        ]);

        $this->kelas = KelasKuliah::create([
            'mata_kuliah_id' => $mataKuliah->id,
            'tahun_akademik_id' => $tahun->id,
            'nama_kelas' => 'A',
            'kapasitas' => 35,
        ]);

        JadwalKuliah::create([
            'kelas_kuliah_id' => $this->kelas->id,
            'dosen_id' => $this->dosen->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:30:00',
            'ruangan' => 'LAB-TEST',
        ]);

        $krs = Krs::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'tahun_akademik_id' => $tahun->id,
            'total_sks' => 3,
            'status' => 'disimpan',
        ]);

        $this->detailKrs = DetailKrs::create([
            'krs_id' => $krs->id,
            'kelas_kuliah_id' => $this->kelas->id,
        ]);
    }

    private function dataNilai(array $komponen): array
    {
        return [
            'nilai' => [
                $this->detailKrs->id => $komponen,
            ],
        ];
    }

    public function test_dosen_dapat_membuka_halaman_kelas(): void
    {
        $this->actingAs($this->userDosen)
            ->get(route('dosen.kelas.index'))
            ->assertOk()
            ->assertSee('Algoritma dan Pemrograman');
    }

    public function test_mahasiswa_tidak_dapat_membuka_halaman_dosen(): void
    {
        $this->actingAs($this->userMahasiswa)
            ->get(route('dosen.kelas.index'))
            ->assertForbidden();
    }

    public function test_pengguna_tanpa_login_diarahkan_ke_login(): void
    {
        $this->get(route('dosen.kelas.index'))
            ->assertRedirect(route('login'));
    }

    public function test_dosen_dapat_membuka_daftar_mahasiswa_di_kelasnya(): void
    {
        $this->actingAs($this->userDosen)
            ->get(route('dosen.kelas.mahasiswa', $this->kelas->id))
            ->assertOk()
            ->assertSee('Mahasiswa Pengujian')
            ->assertSee('1200000001');
    }

    public function test_dosen_dapat_membuka_halaman_input_nilai(): void
    {
        $this->actingAs($this->userDosen)
            ->get(route('dosen.kelas.nilai', $this->kelas->id))
            ->assertOk()
            ->assertSee('Mahasiswa Pengujian');
    }

    public function test_dosen_dapat_membuka_halaman_rekap_nilai(): void
    {
        $this->actingAs($this->userDosen)
            ->get(route('dosen.rekap.index'))
            ->assertOk()
            ->assertSee('Algoritma dan Pemrograman');
    }

    public function test_dosen_tidak_dapat_membuka_kelas_yang_bukan_diampunya(): void
    {
        $prodi = $this->dosen->program_studi_id;

        $mataKuliahLain = MataKuliah::create([
            'kode_mk' => 'IF102',
            'nama_mk' => 'Struktur Data',
            'program_studi_id' => $prodi,
            'semester' => 1,
            'sks' => 3,
        ]);

        $kelasLain = KelasKuliah::create([
            'mata_kuliah_id' => $mataKuliahLain->id,
            'tahun_akademik_id' => $this->kelas->tahun_akademik_id,
            'nama_kelas' => 'A',
            'kapasitas' => 35,
        ]);

        $this->actingAs($this->userDosen)
            ->get(route('dosen.kelas.mahasiswa', $kelasLain->id))
            ->assertForbidden();
    }

    public function test_dosen_dapat_membuka_halaman_riwayat_nilai(): void
    {
        $this->actingAs($this->userDosen)
            ->get(route('dosen.riwayat.index'))
            ->assertOk();
    }

    public function test_input_nilai_pertama_tidak_membuat_riwayat_perubahan(): void
    {
        $this->actingAs($this->userDosen)
            ->post(
                route('dosen.kelas.nilai.simpan', $this->kelas->id),
                $this->dataNilai([
                    'nilai_kehadiran' => 80,
                    'nilai_tugas' => 70,
                    'nilai_uts' => 90,
                    'nilai_uas' => 100,
                    'nilai_praktikum' => 60,
                ])
            )
            ->assertRedirect(route('dosen.kelas.nilai', $this->kelas->id));

        $this->assertDatabaseHas('nilai', [
            'detail_krs_id' => $this->detailKrs->id,
            'nilai_kehadiran' => 80,
            'nilai_tugas' => 70,
            'nilai_uts' => 90,
            'nilai_uas' => 100,
            'nilai_praktikum' => 60,
            'nilai_akhir' => 83.5,
        ]);

        $this->assertDatabaseCount('riwayat_nilai', 0);
    }

    public function test_perubahan_nilai_membuat_riwayat_dengan_nilai_lama_dan_baru(): void
    {
        $this->actingAs($this->userDosen);

        $this->post(
            route('dosen.kelas.nilai.simpan', $this->kelas->id),
            $this->dataNilai([
                'nilai_kehadiran' => 80,
                'nilai_tugas' => 70,
                'nilai_uts' => 90,
                'nilai_uas' => 100,
                'nilai_praktikum' => 60,
            ])
        )->assertRedirect();

        $this->post(
            route('dosen.kelas.nilai.simpan', $this->kelas->id),
            $this->dataNilai([
                'nilai_kehadiran' => 90,
                'nilai_tugas' => 70,
                'nilai_uts' => 90,
                'nilai_uas' => 100,
                'nilai_praktikum' => 60,
            ])
        )->assertRedirect();

        $this->assertDatabaseHas('nilai', [
            'detail_krs_id' => $this->detailKrs->id,
            'nilai_kehadiran' => 90,
            'nilai_akhir' => 84.5,
        ]);

        $this->assertDatabaseCount('riwayat_nilai', 1);

        $this->assertDatabaseHas('riwayat_nilai', [
            'nilai_id' => 1,
            'dosen_id' => $this->dosen->id,
            'nim' => '1200000001',
            'nama_mahasiswa' => 'Mahasiswa Pengujian',
            'nilai_kehadiran_lama' => 80,
            'nilai_kehadiran_baru' => 90,
            'nilai_akhir_lama' => 83.5,
            'nilai_akhir_baru' => 84.5,
        ]);
    }
}
