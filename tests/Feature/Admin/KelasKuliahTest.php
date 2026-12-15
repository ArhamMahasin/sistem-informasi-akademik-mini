<?php

namespace Tests\Feature\Admin;

use App\Models\Angkatan;
use App\Models\DetailKrs;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian CRUD Kelas Kuliah (Anggota 3).
 * Jalankan: php artisan test --filter=KelasKuliahTest
 */
class KelasKuliahTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ProgramStudi $prodi;

    private TahunAkademik $ganjil;

    private TahunAkademik $genap;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = $this->buatUser('admin');
        $this->prodi = ProgramStudi::create([
            'kode_prodi' => 'IF',
            'nama_prodi' => 'Teknik Informatika',
        ]);

        $this->ganjil = $this->buatTahunAkademik('Ganjil');
        $this->genap = $this->buatTahunAkademik('Genap');
    }

    private function buatUser(string $role): User
    {
        return User::factory()->create([
            'username' => $role.'_'.uniqid(),
            'role' => $role,
        ]);
    }

    private function buatTahunAkademik(string $semester): TahunAkademik
    {
        return TahunAkademik::create([
            'tahun_akademik' => '2026/2027',
            'semester' => $semester,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2027-01-31',
        ]);
    }

    private function buatMataKuliah(array $data = []): MataKuliah
    {
        return MataKuliah::create(array_merge([
            'kode_mk' => 'IF101',
            'nama_mk' => 'Algoritma dan Pemrograman',
            'program_studi_id' => $this->prodi->id,
            'semester' => 1,
            'sks' => 3,
        ], $data));
    }

    private function buatKelas(
        MataKuliah $mk,
        ?TahunAkademik $tahun = null,
        string $nama = 'A',
        int $kapasitas = 35
    ): KelasKuliah {
        return KelasKuliah::create([
            'mata_kuliah_id' => $mk->id,
            'tahun_akademik_id' => ($tahun ?? $this->ganjil)->id,
            'nama_kelas' => $nama,
            'kapasitas' => $kapasitas,
        ]);
    }

    /** Membuat satu mahasiswa yang memilih kelas tertentu pada KRS-nya. */
    private function daftarkanMahasiswa(
        KelasKuliah $kelas,
        string $nim = '2400001'
    ): void {
        $angkatan = Angkatan::firstOrCreate(['tahun' => 2024]);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $this->buatUser('mahasiswa')->id,
            'nim' => $nim,
            'nama' => 'Mahasiswa '.$nim,
            'program_studi_id' => $this->prodi->id,
            'angkatan_id' => $angkatan->id,
            'kelas_asal' => 'A',
            'semester_berjalan' => 1,
            'status' => 'Aktif',
        ]);

        $krs = Krs::create([
            'mahasiswa_id' => $mahasiswa->id,
            'tahun_akademik_id' => $kelas->tahun_akademik_id,
            'total_sks' => 3,
            'status' => 'disimpan',
        ]);

        DetailKrs::create([
            'krs_id' => $krs->id,
            'kelas_kuliah_id' => $kelas->id,
        ]);
    }

    private function dataValid(MataKuliah $mk, array $ganti = []): array
    {
        return array_merge([
            'mata_kuliah_id' => $mk->id,
            'tahun_akademik_id' => $this->ganjil->id,
            'nama_kelas' => 'A',
            'kapasitas' => 35,
        ], $ganti);
    }

    // ---------- Hak akses dan halaman ----------

    public function test_selain_admin_tidak_bisa_mengakses(): void
    {
        $this->actingAs($this->buatUser('mahasiswa'))
            ->get(route('admin.akademik.kelas-kuliah.index'))
            ->assertForbidden();
    }

    public function test_semua_halaman_dapat_dibuka_admin(): void
    {
        $kelas = $this->buatKelas($this->buatMataKuliah());

        $this->actingAs($this->admin);

        foreach ([
            route('admin.akademik.kelas-kuliah.index'),
            route('admin.akademik.kelas-kuliah.create'),
            route('admin.akademik.kelas-kuliah.edit', $kelas),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    // ---------- Tambah ----------

    public function test_admin_dapat_menambah_kelas(): void
    {
        $mk = $this->buatMataKuliah();

        $this->actingAs($this->admin)
            ->post(route('admin.akademik.kelas-kuliah.store'), $this->dataValid($mk))
            ->assertRedirect(route('admin.akademik.kelas-kuliah.index'));

        $this->assertDatabaseHas('kelas_kuliah', [
            'mata_kuliah_id' => $mk->id,
            'tahun_akademik_id' => $this->ganjil->id,
            'nama_kelas' => 'A',
            'kapasitas' => 35,
        ]);
    }

    public function test_kelas_yang_sama_tidak_boleh_ganda(): void
    {
        $mk = $this->buatMataKuliah();
        $this->buatKelas($mk, $this->ganjil, 'A');

        $this->actingAs($this->admin)
            ->post(route('admin.akademik.kelas-kuliah.store'), $this->dataValid($mk))
            ->assertSessionHasErrors('nama_kelas');

        $this->assertDatabaseCount('kelas_kuliah', 1);
    }

    public function test_nama_kelas_sama_boleh_untuk_mata_kuliah_berbeda(): void
    {
        $this->buatKelas($this->buatMataKuliah(), $this->ganjil, 'A');

        $mk2 = $this->buatMataKuliah([
            'kode_mk' => 'IF103',
            'nama_mk' => 'Matematika Diskrit',
            'semester' => 3,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.akademik.kelas-kuliah.store'), $this->dataValid($mk2))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('kelas_kuliah', 2);
    }

    public function test_kapasitas_dan_nama_kelas_divalidasi(): void
    {
        $mk = $this->buatMataKuliah();

        $this->actingAs($this->admin);

        $this->post(
            route('admin.akademik.kelas-kuliah.store'),
            $this->dataValid($mk, ['kapasitas' => 36])
        )->assertSessionHasErrors('kapasitas');

        $this->post(
            route('admin.akademik.kelas-kuliah.store'),
            $this->dataValid($mk, ['kapasitas' => 0])
        )->assertSessionHasErrors('kapasitas');

        $this->post(
            route('admin.akademik.kelas-kuliah.store'),
            $this->dataValid($mk, ['nama_kelas' => 'E'])
        )->assertSessionHasErrors('nama_kelas');

        $this->assertDatabaseCount('kelas_kuliah', 0);
    }

    public function test_mata_kuliah_ganjil_tidak_dapat_dibuka_di_semester_genap(): void
    {
        $mk = $this->buatMataKuliah(['semester' => 1]);

        $this->actingAs($this->admin)
            ->post(
                route('admin.akademik.kelas-kuliah.store'),
                $this->dataValid($mk, [
                    'tahun_akademik_id' => $this->genap->id,
                ])
            )
            ->assertSessionHasErrors('mata_kuliah_id');

        $this->assertDatabaseCount('kelas_kuliah', 0);
    }

    public function test_mata_kuliah_genap_dapat_dibuka_di_semester_genap(): void
    {
        $mk = $this->buatMataKuliah([
            'kode_mk' => 'IF102',
            'nama_mk' => 'Struktur Data',
            'semester' => 2,
        ]);

        $this->actingAs($this->admin)
            ->post(
                route('admin.akademik.kelas-kuliah.store'),
                $this->dataValid($mk, [
                    'tahun_akademik_id' => $this->genap->id,
                ])
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('kelas_kuliah', 1);
    }

    // ---------- Ubah ----------

    public function test_admin_dapat_mengubah_kelas(): void
    {
        $mk = $this->buatMataKuliah();
        $kelas = $this->buatKelas($mk);

        $this->actingAs($this->admin)
            ->put(
                route('admin.akademik.kelas-kuliah.update', $kelas),
                $this->dataValid($mk, [
                    'nama_kelas' => 'B',
                    'kapasitas' => 30,
                ])
            )
            ->assertRedirect(route('admin.akademik.kelas-kuliah.index'));

        $this->assertDatabaseHas('kelas_kuliah', [
            'id' => $kelas->id,
            'nama_kelas' => 'B',
            'kapasitas' => 30,
        ]);
    }

    public function test_kapasitas_tidak_boleh_di_bawah_jumlah_mahasiswa_terdaftar(): void
    {
        $mk = $this->buatMataKuliah();
        $kelas = $this->buatKelas($mk);

        $this->daftarkanMahasiswa($kelas, '2400001');
        $this->daftarkanMahasiswa($kelas, '2400002');

        $this->actingAs($this->admin)
            ->put(
                route('admin.akademik.kelas-kuliah.update', $kelas),
                $this->dataValid($mk, ['kapasitas' => 1])
            )
            ->assertSessionHasErrors('kapasitas');

        $this->assertDatabaseHas('kelas_kuliah', [
            'id' => $kelas->id,
            'kapasitas' => 35,
        ]);
    }

    public function test_mata_kuliah_kelas_yang_sudah_dipilih_mahasiswa_tidak_dapat_diganti(): void
    {
        $mk = $this->buatMataKuliah();

        $lain = $this->buatMataKuliah([
            'kode_mk' => 'IF103',
            'nama_mk' => 'Matematika Diskrit',
            'semester' => 3,
        ]);

        $kelas = $this->buatKelas($mk);
        $this->daftarkanMahasiswa($kelas);

        $this->actingAs($this->admin)
            ->put(
                route('admin.akademik.kelas-kuliah.update', $kelas),
                $this->dataValid($lain)
            )
            ->assertSessionHasErrors('mata_kuliah_id');

        $this->assertDatabaseHas('kelas_kuliah', [
            'id' => $kelas->id,
            'mata_kuliah_id' => $mk->id,
        ]);
    }

    public function test_nama_kelas_yang_sudah_dipilih_mahasiswa_tidak_dapat_diubah(): void
    {
        $mk = $this->buatMataKuliah();
        $kelas = $this->buatKelas($mk);

        $this->daftarkanMahasiswa($kelas);

        $this->actingAs($this->admin)
            ->put(
                route('admin.akademik.kelas-kuliah.update', $kelas),
                $this->dataValid($mk, [
                    'nama_kelas' => 'B',
                ])
            )
            ->assertSessionHasErrors('mata_kuliah_id');

        $this->assertDatabaseHas('kelas_kuliah', [
            'id' => $kelas->id,
            'nama_kelas' => 'A',
        ]);
    }

    public function test_tahun_akademik_kelas_yang_sudah_dipilih_mahasiswa_tidak_dapat_diganti(): void
    {
        $mk = $this->buatMataKuliah();
        $kelas = $this->buatKelas($mk);

        $tahunLain = TahunAkademik::create([
            'tahun_akademik' => '2027/2028',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2027-09-01',
            'tanggal_selesai' => '2028-01-31',
        ]);

        $this->daftarkanMahasiswa($kelas);

        $this->actingAs($this->admin)
            ->put(
                route('admin.akademik.kelas-kuliah.update', $kelas),
                $this->dataValid($mk, [
                    'tahun_akademik_id' => $tahunLain->id,
                ])
            )
            ->assertSessionHasErrors('mata_kuliah_id');

        $this->assertDatabaseHas('kelas_kuliah', [
            'id' => $kelas->id,
            'tahun_akademik_id' => $this->ganjil->id,
        ]);
    }

    // ---------- Hapus ----------

    public function test_kelas_kosong_dapat_dihapus(): void
    {
        $kelas = $this->buatKelas($this->buatMataKuliah());

        $this->actingAs($this->admin)
            ->delete(route('admin.akademik.kelas-kuliah.destroy', $kelas))
            ->assertRedirect(route('admin.akademik.kelas-kuliah.index'));

        $this->assertDatabaseMissing('kelas_kuliah', [
            'id' => $kelas->id,
        ]);
    }

    public function test_kelas_yang_sudah_dipilih_mahasiswa_tidak_dapat_dihapus(): void
    {
        $kelas = $this->buatKelas($this->buatMataKuliah());
        $this->daftarkanMahasiswa($kelas);

        $this->actingAs($this->admin)
            ->delete(route('admin.akademik.kelas-kuliah.destroy', $kelas))
            ->assertSessionHas('danger');

        $this->assertDatabaseHas('kelas_kuliah', [
            'id' => $kelas->id,
        ]);
    }

    // ---------- Pencarian dan filter ----------

    public function test_pencarian_dan_filter_kelas(): void
    {
        $this->buatKelas(
            $this->buatMataKuliah([
                'kode_mk' => 'IF101',
                'nama_mk' => 'Mata Kuliah Satu',
            ]),
            $this->ganjil,
            'A'
        );

        $this->buatKelas(
            $this->buatMataKuliah([
                'kode_mk' => 'IF103',
                'nama_mk' => 'Mata Kuliah Tiga',
                'semester' => 3,
            ]),
            $this->ganjil,
            'B'
        );

        $this->actingAs($this->admin);

        $this->get(route('admin.akademik.kelas-kuliah.index', [
            'cari' => 'Tiga',
        ]))
            ->assertOk()
            ->assertSee('Mata Kuliah Tiga')
            ->assertDontSee('Mata Kuliah Satu');

        $this->get(route('admin.akademik.kelas-kuliah.index', [
            'nama_kelas' => 'A',
        ]))
            ->assertOk()
            ->assertSee('Mata Kuliah Satu')
            ->assertDontSee('Mata Kuliah Tiga');
    }

    public function test_form_menampilkan_petunjuk_saat_belum_ada_mata_kuliah(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.akademik.kelas-kuliah.create'))
            ->assertOk()
            ->assertSee('Belum ada mata kuliah');
    }
}
