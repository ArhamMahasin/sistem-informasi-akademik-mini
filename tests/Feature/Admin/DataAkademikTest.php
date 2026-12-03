<?php

namespace Tests\Feature\Admin;

use App\Models\Angkatan;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian modul Administrator — Data Akademik (Anggota 3).
 * Jalankan: php artisan test --filter=DataAkademikTest
 */
class DataAkademikTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = $this->buatUser('admin');
    }

    private function buatUser(string $role): User
    {
        return User::factory()->create([
            'username' => $role.'_'.uniqid(),
            'role' => $role,
        ]);
    }

    private function buatProdi(array $data = []): ProgramStudi
    {
        return ProgramStudi::create(array_merge([
            'kode_prodi' => 'IF',
            'nama_prodi' => 'Teknik Informatika',
        ], $data));
    }

    private function buatMataKuliah(ProgramStudi $prodi, array $data = []): MataKuliah
    {
        return MataKuliah::create(array_merge([
            'kode_mk' => 'IF101',
            'nama_mk' => 'Algoritma dan Pemrograman',
            'program_studi_id' => $prodi->id,
            'semester' => 1,
            'sks' => 3,
        ], $data));
    }

    // ---------- Hak akses ----------

    public function test_selain_admin_tidak_bisa_mengakses(): void
    {
        $this->actingAs($this->buatUser('dosen'))
            ->get(route('admin.akademik.program-studi.index'))
            ->assertForbidden();

        $this->get(route('admin.akademik.mata-kuliah.index'))->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.akademik.angkatan.index'))->assertRedirect(route('login'));
    }

    public function test_semua_halaman_dapat_dibuka_admin(): void
    {
        $prodi = $this->buatProdi();
        $angkatan = Angkatan::create(['tahun' => 2024]);
        $mk = $this->buatMataKuliah($prodi);

        $this->actingAs($this->admin);

        foreach ([
            route('admin.akademik.program-studi.index'),
            route('admin.akademik.program-studi.create'),
            route('admin.akademik.program-studi.edit', $prodi),
            route('admin.akademik.angkatan.index'),
            route('admin.akademik.angkatan.create'),
            route('admin.akademik.angkatan.edit', $angkatan),
            route('admin.akademik.mata-kuliah.index'),
            route('admin.akademik.mata-kuliah.create'),
            route('admin.akademik.mata-kuliah.edit', $mk),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    // ---------- Program studi ----------

    public function test_admin_dapat_menambah_program_studi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.akademik.program-studi.store'), [
                'kode_prodi' => ' si ',
                'nama_prodi' => 'Sistem Informasi',
            ])
            ->assertRedirect(route('admin.akademik.program-studi.index'));

        $this->assertDatabaseHas('program_studi', [
            'kode_prodi' => 'SI',
            'nama_prodi' => 'Sistem Informasi',
        ]);
    }

    public function test_kode_program_studi_harus_unik(): void
    {
        $this->buatProdi(['kode_prodi' => 'IF']);

        $this->actingAs($this->admin)
            ->post(route('admin.akademik.program-studi.store'), [
                'kode_prodi' => 'if',
                'nama_prodi' => 'Informatika Lain',
            ])
            ->assertSessionHasErrors('kode_prodi');

        $this->assertDatabaseCount('program_studi', 1);
    }

    public function test_admin_dapat_mengubah_program_studi_dengan_kode_sendiri(): void
    {
        $prodi = $this->buatProdi();

        $this->actingAs($this->admin)
            ->put(route('admin.akademik.program-studi.update', $prodi), [
                'kode_prodi' => 'IF',
                'nama_prodi' => 'Informatika',
            ])
            ->assertRedirect(route('admin.akademik.program-studi.index'));

        $this->assertDatabaseHas('program_studi', ['id' => $prodi->id, 'nama_prodi' => 'Informatika']);
    }

    public function test_program_studi_yang_dipakai_tidak_dapat_dihapus(): void
    {
        $prodi = $this->buatProdi();
        $this->buatMataKuliah($prodi);

        $this->actingAs($this->admin)
            ->delete(route('admin.akademik.program-studi.destroy', $prodi))
            ->assertSessionHas('danger');

        $this->assertDatabaseHas('program_studi', ['id' => $prodi->id]);
    }

    public function test_program_studi_kosong_dapat_dihapus(): void
    {
        $prodi = $this->buatProdi();

        $this->actingAs($this->admin)
            ->delete(route('admin.akademik.program-studi.destroy', $prodi))
            ->assertRedirect(route('admin.akademik.program-studi.index'));

        $this->assertDatabaseMissing('program_studi', ['id' => $prodi->id]);
    }

    // ---------- Angkatan ----------

    public function test_admin_dapat_menambah_angkatan(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.akademik.angkatan.store'), ['tahun' => 2025])
            ->assertRedirect(route('admin.akademik.angkatan.index'));

        $this->assertDatabaseHas('angkatan', ['tahun' => 2025]);
    }

    public function test_tahun_angkatan_harus_unik_dan_valid(): void
    {
        Angkatan::create(['tahun' => 2024]);

        $this->actingAs($this->admin);

        $this->post(route('admin.akademik.angkatan.store'), ['tahun' => 2024])
            ->assertSessionHasErrors('tahun');

        $this->post(route('admin.akademik.angkatan.store'), ['tahun' => 1990])
            ->assertSessionHasErrors('tahun');

        $this->post(route('admin.akademik.angkatan.store'), ['tahun' => 'abcd'])
            ->assertSessionHasErrors('tahun');

        $this->assertDatabaseCount('angkatan', 1);
    }

    public function test_admin_dapat_menghapus_angkatan_kosong(): void
    {
        $angkatan = Angkatan::create(['tahun' => 2023]);

        $this->actingAs($this->admin)
            ->delete(route('admin.akademik.angkatan.destroy', $angkatan))
            ->assertRedirect(route('admin.akademik.angkatan.index'));

        $this->assertDatabaseMissing('angkatan', ['id' => $angkatan->id]);
    }

    // ---------- Mata kuliah ----------

    public function test_admin_dapat_menambah_mata_kuliah(): void
    {
        $prodi = $this->buatProdi();

        $this->actingAs($this->admin)
            ->post(route('admin.akademik.mata-kuliah.store'), [
                'kode_mk' => 'if201',
                'nama_mk' => 'Basis Data',
                'program_studi_id' => $prodi->id,
                'semester' => 3,
                'sks' => 3,
            ])
            ->assertRedirect(route('admin.akademik.mata-kuliah.index'));

        $this->assertDatabaseHas('mata_kuliah', ['kode_mk' => 'IF201', 'nama_mk' => 'Basis Data']);
    }

    public function test_validasi_mata_kuliah(): void
    {
        $prodi = $this->buatProdi();
        $this->buatMataKuliah($prodi);

        $this->actingAs($this->admin)
            ->post(route('admin.akademik.mata-kuliah.store'), [
                'kode_mk' => 'IF101',
                'nama_mk' => '',
                'program_studi_id' => 9999,
                'semester' => 9,
                'sks' => 0,
            ])
            ->assertSessionHasErrors(['kode_mk', 'nama_mk', 'program_studi_id', 'semester', 'sks']);

        $this->assertDatabaseCount('mata_kuliah', 1);
    }

    public function test_admin_dapat_mengubah_dan_menghapus_mata_kuliah(): void
    {
        $prodi = $this->buatProdi();
        $mk = $this->buatMataKuliah($prodi);

        $this->actingAs($this->admin)
            ->put(route('admin.akademik.mata-kuliah.update', $mk), [
                'kode_mk' => 'IF101',
                'nama_mk' => 'Algoritma Lanjut',
                'program_studi_id' => $prodi->id,
                'semester' => 2,
                'sks' => 4,
            ])
            ->assertRedirect(route('admin.akademik.mata-kuliah.index'));

        $this->assertDatabaseHas('mata_kuliah', ['id' => $mk->id, 'nama_mk' => 'Algoritma Lanjut', 'sks' => 4]);

        $this->delete(route('admin.akademik.mata-kuliah.destroy', $mk))
            ->assertRedirect(route('admin.akademik.mata-kuliah.index'));

        $this->assertDatabaseMissing('mata_kuliah', ['id' => $mk->id]);
    }

    public function test_filter_mata_kuliah_berdasarkan_semester(): void
    {
        $prodi = $this->buatProdi();
        $this->buatMataKuliah($prodi, ['kode_mk' => 'IF101', 'nama_mk' => 'Mata Kuliah Satu', 'semester' => 1]);
        $this->buatMataKuliah($prodi, ['kode_mk' => 'IF301', 'nama_mk' => 'Mata Kuliah Lima', 'semester' => 5]);

        $this->actingAs($this->admin)
            ->get(route('admin.akademik.mata-kuliah.index', ['semester' => 5]))
            ->assertOk()
            ->assertSee('Mata Kuliah Lima')
            ->assertDontSee('Mata Kuliah Satu');
    }
}
