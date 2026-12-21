<?php

namespace Tests\Feature;

use App\Models\{Angkatan, KelasKuliah, Mahasiswa, MataKuliah, ProgramStudi, TahunAkademik, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiturBaruTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->travelTo('2026-08-20 09:00');
    }

    private function sebagaiAdmin(): void
    {
        $this->flushSession();
        $this->actingAs(User::where('role', 'admin')->first());
    }

    private function mahasiswa(): Mahasiswa
    {
        $mahasiswa = Mahasiswa::orderBy('nim')->first();
        $this->flushSession();
        $this->actingAs($mahasiswa->user);

        return $mahasiswa;
    }

    /** Kelas mata kuliah wajib mahasiswa: semester berjalan, kelas asal, semester aktif. */
    private function kelasWajib(Mahasiswa $mahasiswa): array
    {
        return KelasKuliah::where('nama_kelas', $mahasiswa->kelas_asal)
            ->where('tahun_akademik_id', TahunAkademik::semesterAktif()->id)
            ->whereHas('mataKuliah', fn ($q) => $q
                ->where('semester', $mahasiswa->semester_berjalan)
                ->where('program_studi_id', $mahasiswa->program_studi_id))
            ->pluck('id')->all();
    }

    public function test_beberapa_kelas_dapat_ditambahkan_sekaligus(): void
    {
        $mahasiswa = $this->mahasiswa();
        $ids = $this->kelasWajib($mahasiswa);

        $this->post(route('mahasiswa.krs.tambah'), ['kelas_kuliah_id' => $ids])->assertSessionHasNoErrors();

        $this->assertNotEmpty($ids);
        $this->assertDatabaseCount('detail_krs', count($ids));
    }

    public function test_mahasiswa_tidak_aktif_ditolak(): void
    {
        $this->mahasiswa()->update(['status' => 'Lulus']);

        $this->post(route('mahasiswa.krs.tambah'), ['kelas_kuliah_id' => [KelasKuliah::first()->id]])
            ->assertSessionHasErrors('krs');
    }

    public function test_semester_atas_ditolak_tanpa_ip(): void
    {
        $mahasiswa = $this->mahasiswa();
        $ids = $this->kelasWajib($mahasiswa);
        $this->post(route('mahasiswa.krs.tambah'), ['kelas_kuliah_id' => $ids])->assertSessionHasNoErrors();

        $mataKuliah = MataKuliah::create([
            'kode_mk' => 'ATAS1', 'nama_mk' => 'Semester Atas', 'sks' => 2, 'semester' => 3,
            'program_studi_id' => $mahasiswa->program_studi_id,
        ]);
        $kelas = KelasKuliah::create([
            'mata_kuliah_id' => $mataKuliah->id, 'tahun_akademik_id' => TahunAkademik::semesterAktif()->id,
            'nama_kelas' => 'A', 'kapasitas' => 35,
        ]);

        $this->post(route('mahasiswa.krs.tambah'), ['kelas_kuliah_id' => [$kelas->id]])
            ->assertSessionHasErrors('krs');
    }

    public function test_kenaikan_semester_ditolak_saat_krs_dibuka(): void
    {
        $this->sebagaiAdmin();

        $this->post(route('admin.pengaturan.kenaikan-semester.store'), ['konfirmasi' => 1])
            ->assertSessionHas('warning');
    }

    public function test_ganti_password_wajib_password_lama(): void
    {
        $this->sebagaiAdmin();

        $this->put(route('admin.users.profile.update'), ['username' => 'admin', 'password' => 'barubaru123'])
            ->assertSessionHasErrors('current_password');
    }

    public function test_admin_dapat_menambah_dan_menghapus_mahasiswa(): void
    {
        $this->sebagaiAdmin();

        $this->post(route('admin.mahasiswa.store'), [
            'nim' => '999', 'nama' => 'Uji', 'kelas_asal' => 'A', 'semester_berjalan' => 1, 'status' => 'Aktif',
            'program_studi_id' => ProgramStudi::first()->id, 'angkatan_id' => Angkatan::first()->id,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasNoErrors();

        $mahasiswa = Mahasiswa::where('nim', '999')->firstOrFail();
        $this->delete(route('admin.mahasiswa.destroy', $mahasiswa->id));

        $this->assertDatabaseMissing('users', ['username' => '999']);
    }

    public function test_ip_memakai_semester_terakhir_yang_diikuti(): void
    {
        $mahasiswa = Mahasiswa::orderBy('nim')->first();
        $lama = TahunAkademik::create([
            'tahun_akademik' => '2024/2025', 'semester' => 'Genap',
            'tanggal_mulai' => '2025-02-01', 'tanggal_selesai' => '2025-07-31', 'status_aktif' => false,
        ]);
        $mk = MataKuliah::create([
            'kode_mk' => 'LAMA1', 'nama_mk' => 'Lama', 'sks' => 3, 'semester' => 2,
            'program_studi_id' => $mahasiswa->program_studi_id,
        ]);
        $kelas = KelasKuliah::create(['mata_kuliah_id' => $mk->id, 'tahun_akademik_id' => $lama->id, 'nama_kelas' => 'A', 'kapasitas' => 30]);
        $krs = $mahasiswa->krs()->create(['tahun_akademik_id' => $lama->id, 'status' => 'disimpan', 'total_sks' => 3]);
        $krs->detailKrs()->create(['kelas_kuliah_id' => $kelas->id])
            ->nilai()->create(['nilai_akhir' => 55, 'nilai_huruf' => 'D', 'bobot' => 1]);

        $ip = app(\App\Services\Mahasiswa\KrsService::class)
            ->hitungIpSebelumnya($mahasiswa, TahunAkademik::semesterAktif());

        $this->assertSame(1.0, $ip);
    }

    public function test_admin_melihat_tersimpan_dan_draf_serta_dapat_membuka_koreksi(): void
    {
        $this->sebagaiAdmin();
        $kelas = KelasKuliah::whereHas('jadwalKuliah')->first();

        $this->get(route('admin.akademik.kelas-kuliah.index'))->assertOk()->assertSee('tersimpan')->assertSee('draf');

        $dosen = \App\Models\Dosen::find($kelas->jadwalKuliah()->first()->dosen_id)->user;
        $this->flushSession();
        $this->actingAs($dosen)->post(route('dosen.kelas.nilai.simpan', $kelas->id), [])->assertForbidden();

        $this->flushSession();
        $this->actingAs(User::where('role', 'admin')->first())
            ->post(route('admin.akademik.kelas-kuliah.koreksi-nilai', $kelas), ['buka' => 1]);
        $this->assertTrue($kelas->fresh()->koreksiNilaiDibuka());

        $this->flushSession();
        $this->actingAs($dosen)->post(route('dosen.kelas.nilai.simpan', $kelas->id), [])->assertSessionHasErrors('nilai');
    }

    public function test_mahasiswa_cuti_tidak_dapat_mengubah_krs_dan_melihat_keterangan(): void
    {
        $mahasiswa = $this->mahasiswa();
        $ids = $this->kelasWajib($mahasiswa);

        $this->post(route('mahasiswa.krs.tambah'), ['kelas_kuliah_id' => [$ids[0]]])->assertSessionHasNoErrors();
        $mahasiswa->update(['status' => 'Cuti']);

        $this->post(route('mahasiswa.krs.tambah'), ['kelas_kuliah_id' => [$ids[1]]])->assertSessionHasErrors('krs');
        $this->post(route('mahasiswa.krs.simpan'))->assertSessionHasErrors('krs');
        $this->assertDatabaseCount('detail_krs', 1);
        $this->assertSame('draft', $mahasiswa->krs()->first()->status);

        // Muat ulang user agar status terbaru terbaca, seperti pada permintaan browser baru.
        $this->actingAs($mahasiswa->user()->first());
        $this->get(route('mahasiswa.krs.index'))->assertOk()
            ->assertSee('Status Anda saat ini')
            ->assertDontSee('Tambahkan Kelas yang Dipilih');

        $mahasiswa->update(['status' => 'Aktif']);
        $this->post(route('mahasiswa.krs.tambah'), ['kelas_kuliah_id' => [$ids[1]]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('detail_krs', 2);
    }
}