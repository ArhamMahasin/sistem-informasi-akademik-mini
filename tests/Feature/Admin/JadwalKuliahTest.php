<?php

namespace Tests\Feature\Admin;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\KelasKuliah;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian CRUD Jadwal Kuliah dan aturan jadwal bentrok (Anggota 3).
 * Jalankan: php artisan test --filter=JadwalKuliahTest
 */
class JadwalKuliahTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ProgramStudi $prodi;

    private TahunAkademik $ganjil;

    private TahunAkademik $genap;

    private KelasKuliah $kelasA;

    private KelasKuliah $kelasB;

    private Dosen $dosen1;

    private Dosen $dosen2;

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

        $mk1 = $this->buatMataKuliah('IF101', 'Algoritma dan Pemrograman', 1);
        $mk2 = $this->buatMataKuliah('IF103', 'Matematika Diskrit', 3);

        $this->kelasA = $this->buatKelas($mk1, $this->ganjil);
        $this->kelasB = $this->buatKelas($mk2, $this->ganjil);

        $this->dosen1 = $this->buatDosen('1000000001', 'Dosen Satu');
        $this->dosen2 = $this->buatDosen('1000000002', 'Dosen Dua');
    }

    private function buatUser(string $role): User
    {
        return User::factory()->create([
            'username' => $role.'_'.uniqid(),
            'role' => $role,
        ]);
    }

    private function buatTahunAkademik(
        string $semester,
        string $tahunAkademik = '2026/2027'
    ): TahunAkademik {
        return TahunAkademik::create([
            'tahun_akademik' => $tahunAkademik,
            'semester' => $semester,
            'tanggal_mulai' => $semester === 'Ganjil'
                ? substr($tahunAkademik, 0, 4).'-09-01'
                : substr($tahunAkademik, 0, 4).'-02-01',
            'tanggal_selesai' => $semester === 'Ganjil'
                ? ((int) substr($tahunAkademik, 0, 4) + 1).'-01-31'
                : substr($tahunAkademik, 5, 4).'-07-31',
        ]);
    }

    private function buatMataKuliah(string $kode, string $nama, int $semester): MataKuliah
    {
        return MataKuliah::create([
            'kode_mk' => $kode,
            'nama_mk' => $nama,
            'program_studi_id' => $this->prodi->id,
            'semester' => $semester,
            'sks' => 3,
        ]);
    }

    private function buatKelas(MataKuliah $mk, TahunAkademik $tahun, string $nama = 'A'): KelasKuliah
    {
        return KelasKuliah::create([
            'mata_kuliah_id' => $mk->id,
            'tahun_akademik_id' => $tahun->id,
            'nama_kelas' => $nama,
            'kapasitas' => 35,
        ]);
    }

    private function buatDosen(string $nidn, string $nama): Dosen
    {
        return Dosen::create([
            'user_id' => $this->buatUser('dosen')->id,
            'nidn' => $nidn,
            'nama' => $nama,
            'program_studi_id' => $this->prodi->id,
        ]);
    }

    /** Jadwal acuan: Senin 08:00–10:00, Lab 1, Dosen Satu, kelas A. */
    private function buatJadwalAcuan(array $ganti = []): JadwalKuliah
    {
        return JadwalKuliah::create(array_merge([
            'kelas_kuliah_id' => $this->kelasA->id,
            'dosen_id' => $this->dosen1->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab 1',
        ], $ganti));
    }

    /** Data form untuk kelas B yang secara bawaan tidak bentrok dengan jadwal acuan. */
    private function dataBaru(array $ganti = []): array
    {
        return array_merge([
            'kelas_kuliah_id' => $this->kelasB->id,
            'dosen_id' => $this->dosen2->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'ruangan' => 'Lab 2',
        ], $ganti);
    }

    private function kirim(array $data)
    {
        return $this->actingAs($this->admin)
            ->post(route('admin.akademik.jadwal-kuliah.store'), $data);
    }

    // ---------- Hak akses dan halaman ----------

    public function test_selain_admin_tidak_bisa_mengakses(): void
    {
        $this->actingAs($this->buatUser('dosen'))
            ->get(route('admin.akademik.jadwal-kuliah.index'))
            ->assertForbidden();
    }

    public function test_semua_halaman_dapat_dibuka_admin(): void
    {
        $jadwal = $this->buatJadwalAcuan();

        $this->actingAs($this->admin);

        foreach ([
            route('admin.akademik.jadwal-kuliah.index'),
            route('admin.akademik.jadwal-kuliah.create'),
            route('admin.akademik.jadwal-kuliah.create', ['kelas_kuliah_id' => $this->kelasA->id]),
            route('admin.akademik.jadwal-kuliah.edit', $jadwal),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    // ---------- Tambah ----------

    public function test_admin_dapat_menambah_jadwal(): void
    {
        $this->kirim($this->dataBaru())
            ->assertRedirect(route('admin.akademik.jadwal-kuliah.index'));

        $this->assertDatabaseHas('jadwal_kuliah', [
            'kelas_kuliah_id' => $this->kelasB->id,
            'dosen_id' => $this->dosen2->id,
            'hari' => 'Senin',
            'ruangan' => 'Lab 2',
        ]);
    }

    public function test_validasi_isian_jadwal(): void
    {
        $this->kirim($this->dataBaru(['hari' => 'Minggu']))->assertSessionHasErrors('hari');
        $this->kirim($this->dataBaru(['jam_mulai' => '25:99']))->assertSessionHasErrors('jam_mulai');
        $this->kirim($this->dataBaru(['ruangan' => '']))->assertSessionHasErrors('ruangan');
        $this->kirim($this->dataBaru(['dosen_id' => 9999]))->assertSessionHasErrors('dosen_id');
        $this->kirim($this->dataBaru(['kelas_kuliah_id' => 9999]))->assertSessionHasErrors('kelas_kuliah_id');

        $this->assertDatabaseCount('jadwal_kuliah', 0);
    }

    public function test_jam_selesai_harus_setelah_jam_mulai(): void
    {
        $this->kirim($this->dataBaru(['jam_mulai' => '10:00', 'jam_selesai' => '09:00']))
            ->assertSessionHasErrors('jam_selesai');

        $this->kirim($this->dataBaru(['jam_mulai' => '10:00', 'jam_selesai' => '10:00']))
            ->assertSessionHasErrors('jam_selesai');

        $this->assertDatabaseCount('jadwal_kuliah', 0);
    }

    // ---------- Jadwal bentrok ----------

    public function test_ruangan_yang_sama_pada_jam_beririsan_ditolak(): void
    {
        $this->buatJadwalAcuan();

        $this->kirim($this->dataBaru([
            'ruangan' => 'lab 1',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ]))->assertSessionHasErrors('ruangan');

        $this->assertDatabaseCount('jadwal_kuliah', 1);
    }

    public function test_dosen_yang_sama_pada_jam_beririsan_ditolak(): void
    {
        $this->buatJadwalAcuan();

        $this->kirim($this->dataBaru([
            'dosen_id' => $this->dosen1->id,
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:30',
        ]))->assertSessionHasErrors('dosen_id');

        $this->assertDatabaseCount('jadwal_kuliah', 1);
    }

    public function test_kelas_yang_sama_tidak_boleh_punya_dua_jadwal_beririsan(): void
    {
        $this->buatJadwalAcuan();

        $this->kirim($this->dataBaru([
            'kelas_kuliah_id' => $this->kelasA->id,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ]))->assertSessionHasErrors('jam_mulai');

        $this->assertDatabaseCount('jadwal_kuliah', 1);
    }

    public function test_jadwal_yang_beririsan_penuh_di_dalam_jadwal_lain_ditolak(): void
    {
        $this->buatJadwalAcuan();

        $this->kirim($this->dataBaru([
            'ruangan' => 'Lab 1',
            'jam_mulai' => '08:30',
            'jam_selesai' => '09:30',
        ]))->assertSessionHasErrors('ruangan');
    }

    public function test_jadwal_berurutan_tidak_dianggap_bentrok(): void
    {
        $this->buatJadwalAcuan();

        // Mulai tepat saat jadwal acuan selesai, dengan ruangan dan dosen yang sama.
        $this->kirim($this->dataBaru([
            'dosen_id' => $this->dosen1->id,
            'ruangan' => 'Lab 1',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
        ]))->assertSessionHasNoErrors();

        // Selesai tepat saat jadwal acuan mulai.
        $this->kirim($this->dataBaru([
            'kelas_kuliah_id' => $this->kelasA->id,
            'dosen_id' => $this->dosen1->id,
            'ruangan' => 'Lab 1',
            'jam_mulai' => '06:00',
            'jam_selesai' => '08:00',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('jadwal_kuliah', 3);
    }

    public function test_hari_berbeda_tidak_dianggap_bentrok(): void
    {
        $this->buatJadwalAcuan();

        $this->kirim($this->dataBaru([
            'dosen_id' => $this->dosen1->id,
            'ruangan' => 'Lab 1',
            'hari' => 'Selasa',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('jadwal_kuliah', 2);
    }

    public function test_dosen_dan_ruangan_berbeda_boleh_pada_jam_yang_sama(): void
    {
        $this->buatJadwalAcuan();

        $this->kirim($this->dataBaru())->assertSessionHasNoErrors();

        $this->assertDatabaseCount('jadwal_kuliah', 2);
    }

    public function test_tahun_akademik_berbeda_tidak_dianggap_bentrok(): void
    {
        $this->buatJadwalAcuan();

        $tahunBerikutnya = $this->buatTahunAkademik(
            'Ganjil',
            '2027/2028'
        );

        $mkBerikutnya = $this->buatMataKuliah(
            'IF104',
            'Pemrograman Lanjut',
            1
        );

        $kelasBerikutnya = $this->buatKelas(
            $mkBerikutnya,
            $tahunBerikutnya
        );

        $this->kirim($this->dataBaru([
            'kelas_kuliah_id' => $kelasBerikutnya->id,
            'dosen_id' => $this->dosen1->id,
            'ruangan' => 'Lab 1',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('jadwal_kuliah', 2);
    }

    // ---------- Ubah ----------

    public function test_jadwal_dapat_diubah_tanpa_bentrok_dengan_dirinya_sendiri(): void
    {
        $jadwal = $this->buatJadwalAcuan();

        $this->actingAs($this->admin)
            ->put(route('admin.akademik.jadwal-kuliah.update', $jadwal), [
                'kelas_kuliah_id' => $this->kelasA->id,
                'dosen_id' => $this->dosen1->id,
                'hari' => 'Senin',
                'jam_mulai' => '08:30',
                'jam_selesai' => '10:30',
                'ruangan' => 'Lab 1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.akademik.jadwal-kuliah.index'));

        $this->assertDatabaseHas('jadwal_kuliah', [
            'id' => $jadwal->id,
            'jam_mulai' => '08:30:00',
        ]);
    }

    public function test_perubahan_yang_menimbulkan_bentrok_ditolak(): void
    {
        $this->buatJadwalAcuan();

        $lain = JadwalKuliah::create([
            'kelas_kuliah_id' => $this->kelasB->id,
            'dosen_id' => $this->dosen2->id,
            'hari' => 'Selasa',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'Lab 2',
        ]);

        // Dipindah ke Senin 09:00–11:00 dengan ruangan Lab 1 yang sudah terpakai.
        $this->actingAs($this->admin)
            ->put(route('admin.akademik.jadwal-kuliah.update', $lain), $this->dataBaru([
                'ruangan' => 'Lab 1',
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
            ]))
            ->assertSessionHasErrors('ruangan');

        $this->assertDatabaseHas('jadwal_kuliah', [
            'id' => $lain->id,
            'hari' => 'Selasa',
        ]);
    }

    // ---------- Hapus ----------

    public function test_admin_dapat_menghapus_jadwal(): void
    {
        $jadwal = $this->buatJadwalAcuan();

        $this->actingAs($this->admin)
            ->delete(route('admin.akademik.jadwal-kuliah.destroy', $jadwal))
            ->assertRedirect(route('admin.akademik.jadwal-kuliah.index'));

        $this->assertDatabaseMissing('jadwal_kuliah', [
            'id' => $jadwal->id,
        ]);
    }

    public function test_menghapus_kelas_ikut_menghapus_jadwalnya(): void
    {
        $jadwal = $this->buatJadwalAcuan();

        $this->actingAs($this->admin)
            ->delete(route('admin.akademik.kelas-kuliah.destroy', $this->kelasA))
            ->assertRedirect(route('admin.akademik.kelas-kuliah.index'));

        $this->assertDatabaseMissing('jadwal_kuliah', [
            'id' => $jadwal->id,
        ]);
    }

    // ---------- Pencarian dan filter ----------

    public function test_pencarian_dan_filter_jadwal(): void
    {
        $this->buatJadwalAcuan();

        JadwalKuliah::create([
            'kelas_kuliah_id' => $this->kelasB->id,
            'dosen_id' => $this->dosen2->id,
            'hari' => 'Rabu',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
            'ruangan' => 'Ruang Teori 5',
        ]);

        $this->actingAs($this->admin);

        $this->get(route('admin.akademik.jadwal-kuliah.index', [
            'hari' => 'Rabu',
        ]))
            ->assertOk()
            ->assertSee('Matematika Diskrit')
            ->assertDontSee('Algoritma dan Pemrograman');

        $this->get(route('admin.akademik.jadwal-kuliah.index', [
            'cari' => 'Dosen Satu',
        ]))
            ->assertOk()
            ->assertSee('Algoritma dan Pemrograman')
            ->assertDontSee('Matematika Diskrit');
    }

    public function test_jadwal_diurutkan_berdasarkan_hari_lalu_jam(): void
    {
        JadwalKuliah::create([
            'kelas_kuliah_id' => $this->kelasB->id,
            'dosen_id' => $this->dosen2->id,
            'hari' => 'Rabu',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:00:00',
            'ruangan' => 'R Rabu',
        ]);

        $this->buatJadwalAcuan(['ruangan' => 'R Senin']);

        $this->actingAs($this->admin)
            ->get(route('admin.akademik.jadwal-kuliah.index'))
            ->assertOk()
            ->assertSeeInOrder(['R Senin', 'R Rabu']);
    }

    public function test_form_menampilkan_petunjuk_saat_belum_ada_kelas_atau_dosen(): void
    {
        KelasKuliah::query()->delete();
        Dosen::query()->delete();

        $this->actingAs($this->admin)
            ->get(route('admin.akademik.jadwal-kuliah.create'))
            ->assertOk()
            ->assertSee('Belum ada kelas kuliah')
            ->assertSee('Belum ada data dosen');
    }
}
