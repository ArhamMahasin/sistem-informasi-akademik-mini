<?php

namespace Tests\Feature\Mahasiswa;

use App\Models\Angkatan;
use App\Models\DetailKrs;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KrsTest extends TestCase
{
    use RefreshDatabase;

    private ProgramStudi $programStudi;
    private Angkatan $angkatan;
    private User $user;
    private Mahasiswa $mahasiswa;
    private TahunAkademik $tahunAktif;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-16 10:00:00');

        $this->programStudi = ProgramStudi::create([
            'kode_prodi' => 'IF',
            'nama_prodi' => 'Teknik Informatika',
        ]);

        $this->angkatan = Angkatan::create([
            'tahun' => 2026,
        ]);

        $this->user = User::factory()->mahasiswa()->create([
            'username' => 'mahasiswa.test',
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'user_id' => $this->user->id,
            'nim' => '20260001',
            'nama' => 'Mahasiswa Pengujian',
            'program_studi_id' => $this->programStudi->id,
            'angkatan_id' => $this->angkatan->id,
            'kelas_asal' => 'A',
            'semester_berjalan' => 1,
            'status' => 'Aktif',
        ]);

        $this->tahunAktif = TahunAkademik::create([
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2027-01-31',
            'status_aktif' => true,
            'krs_dibuka' => true,
            'tanggal_mulai_krs' => '2026-12-01 00:00:00',
            'tanggal_selesai_krs' => '2026-12-31 23:59:59',
        ]);

        // Kelas hanya bisa dipilih jika berjadwal: beri tiap kelas uji slot sendiri.
        $dosenSlot = \App\Models\Dosen::create([
            'user_id' => User::factory()->dosen()->create(['username' => 'dosen.slot'])->id,
            'nidn' => '999999', 'nama' => 'Dosen Slot', 'program_studi_id' => $this->programStudi->id,
        ]);
        $jam = 0;
        KelasKuliah::created(function (KelasKuliah $kelas) use ($dosenSlot, &$jam) {
            \App\Models\JadwalKuliah::create([
                'kelas_kuliah_id' => $kelas->id, 'dosen_id' => $dosenSlot->id, 'hari' => 'Sabtu',
                'jam_mulai' => sprintf('%02d:00:00', $jam), 'jam_selesai' => sprintf('%02d:00:00', ++$jam), 'ruangan' => 'R-Uji',
            ]);
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_mahasiswa_dapat_membuka_halaman_krs(): void
    {
        $response = $this
            ->actingAs($this->user)
            ->get(route('mahasiswa.krs.index'));

        $response->assertOk();
        $response->assertViewIs('mahasiswa.krs.index');
        $response->assertViewHas('tahunAktif');
        $response->assertViewHas('batasSks', 24);
    }

    public function test_mahasiswa_dapat_membuka_halaman_krs_ketika_tidak_ada_periode_aktif(): void
    {
        $this->tahunAktif->update([
            'status_aktif' => false,
        ]);

        $response = $this
            ->actingAs($this->user)
            ->get(route('mahasiswa.krs.index'));

        $response->assertOk();
        $response->assertViewHas('tahunAktif', null);
        $response->assertViewHas('krs', null);
    }

    public function test_pengguna_tanpa_login_tidak_dapat_mengakses_krs(): void
    {
        $response = $this->get(route('mahasiswa.krs.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_pengguna_dengan_role_dosen_tidak_dapat_mengakses_krs_mahasiswa(): void
    {
        $user = User::factory()->dosen()->create([
            'username' => 'dosen.test',
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('mahasiswa.krs.index'));

        $response->assertForbidden();
    }

    public function test_mahasiswa_dapat_menambahkan_kelas_wajib_ke_krs(): void
    {
        $kelas = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3
        );

        $response = $this
            ->actingAs($this->user)
            ->post(route('mahasiswa.krs.tambah'), [
                'kelas_kuliah_id' => $kelas->id,
            ]);

        $response->assertRedirect(route('mahasiswa.krs.index'));
        $response->assertSessionHas('success');

        $krs = Krs::where('mahasiswa_id', $this->mahasiswa->id)
            ->where('tahun_akademik_id', $this->tahunAktif->id)
            ->firstOrFail();

        $this->assertSame('draft', $krs->status);
        $this->assertSame(3, $krs->total_sks);

        $this->assertDatabaseHas('detail_krs', [
            'krs_id' => $krs->id,
            'kelas_kuliah_id' => $kelas->id,
        ]);
    }

    public function test_mahasiswa_tidak_dapat_memilih_dua_kelas_untuk_mata_kuliah_yang_sama(): void
    {
        $mataKuliah = MataKuliah::create([
            'kode_mk' => 'IF101',
            'nama_mk' => 'Algoritma dan Pemrograman',
            'program_studi_id' => $this->programStudi->id,
            'semester' => 1,
            'sks' => 3,
        ]);

        $kelasA = KelasKuliah::create([
            'mata_kuliah_id' => $mataKuliah->id,
            'tahun_akademik_id' => $this->tahunAktif->id,
            'nama_kelas' => 'A',
            'kapasitas' => 35,
        ]);

        $kelasB = KelasKuliah::create([
            'mata_kuliah_id' => $mataKuliah->id,
            'tahun_akademik_id' => $this->tahunAktif->id,
            'nama_kelas' => 'B',
            'kapasitas' => 35,
        ]);

        $this->actingAs($this->user)
            ->post(route('mahasiswa.krs.tambah'), [
                'kelas_kuliah_id' => $kelasA->id,
            ])
            ->assertRedirect(route('mahasiswa.krs.index'));

        $response = $this->post(route('mahasiswa.krs.tambah'), [
            'kelas_kuliah_id' => $kelasB->id,
        ]);

        $response->assertSessionHasErrors('krs');

        $krs = Krs::where('mahasiswa_id', $this->mahasiswa->id)
            ->firstOrFail();

        $this->assertSame(1, $krs->detailKrs()->count());
        $this->assertSame(3, $krs->total_sks);
    }

    public function test_mahasiswa_tidak_dapat_mengambil_mata_kuliah_tambahan_sebelum_menyelesaikan_mata_kuliah_wajib(): void
    {
        $kelasWajib1 = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3
        );

        $kelasWajib2 = $this->buatKelas(
            'IF102',
            'Matematika Dasar',
            1,
            3
        );

        $kelasTambahan = $this->buatKelas(
            'IF301',
            'Pemrograman Web',
            3,
            3
        );

        $this->actingAs($this->user)
            ->post(route('mahasiswa.krs.tambah'), [
                'kelas_kuliah_id' => $kelasWajib1->id,
            ])
            ->assertRedirect(route('mahasiswa.krs.index'));

        $response = $this->post(route('mahasiswa.krs.tambah'), [
            'kelas_kuliah_id' => $kelasTambahan->id,
        ]);

        $response->assertSessionHasErrors('krs');

        $krs = Krs::where('mahasiswa_id', $this->mahasiswa->id)
            ->firstOrFail();

        $this->assertSame(1, $krs->detailKrs()->count());
        $this->assertSame(3, $krs->total_sks);

        $this->assertDatabaseMissing('detail_krs', [
            'krs_id' => $krs->id,
            'kelas_kuliah_id' => $kelasTambahan->id,
        ]);
    }

    public function test_mahasiswa_dapat_mengambil_mata_kuliah_tambahan_setelah_seluruh_mata_kuliah_wajib_dipilih(): void
    {
        $this->beriIpBagus();

        $kelasWajib = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3
        );

        $kelasTambahan = $this->buatKelas(
            'IF301',
            'Pemrograman Web',
            3,
            3
        );

        $this->actingAs($this->user)
            ->post(route('mahasiswa.krs.tambah'), [
                'kelas_kuliah_id' => $kelasWajib->id,
            ])
            ->assertRedirect(route('mahasiswa.krs.index'));

        $response = $this->post(route('mahasiswa.krs.tambah'), [
            'kelas_kuliah_id' => $kelasTambahan->id,
        ]);

        $response->assertRedirect(route('mahasiswa.krs.index'));
        $response->assertSessionHas('success');

        $krs = Krs::where('mahasiswa_id', $this->mahasiswa->id)
            ->firstOrFail();

        $this->assertSame(6, $krs->total_sks);
        $this->assertSame(2, $krs->detailKrs()->count());
    }

    public function test_mahasiswa_dapat_menghapus_kelas_dan_total_sks_dihitung_ulang(): void
    {
        $kelas1 = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3
        );

        $kelas2 = $this->buatKelas(
            'IF102',
            'Matematika Dasar',
            1,
            2
        );

        $this->actingAs($this->user);

        $this->post(route('mahasiswa.krs.tambah'), [
            'kelas_kuliah_id' => $kelas1->id,
        ]);

        $this->post(route('mahasiswa.krs.tambah'), [
            'kelas_kuliah_id' => $kelas2->id,
        ]);

        $krs = Krs::where('mahasiswa_id', $this->mahasiswa->id)
            ->firstOrFail();

        $detail = $krs->detailKrs()
            ->where('kelas_kuliah_id', $kelas1->id)
            ->firstOrFail();

        $response = $this->delete(
            route('mahasiswa.krs.hapus', $detail->id)
        );

        $response->assertRedirect(route('mahasiswa.krs.index'));
        $response->assertSessionHas('success');

        $this->assertSame(2, $krs->fresh()->total_sks);

        $this->assertDatabaseMissing('detail_krs', [
            'id' => $detail->id,
        ]);
    }

    public function test_mahasiswa_harus_memilih_seluruh_mata_kuliah_wajib_sebelum_menyimpan_krs(): void
    {
        $kelas1 = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3
        );

        $this->buatKelas(
            'IF102',
            'Matematika Dasar',
            1,
            3
        );

        $this->actingAs($this->user)
            ->post(route('mahasiswa.krs.tambah'), [
                'kelas_kuliah_id' => $kelas1->id,
            ]);

        $response = $this->post(route('mahasiswa.krs.simpan'));

        $response->assertSessionHasErrors('krs');

        $krs = Krs::where('mahasiswa_id', $this->mahasiswa->id)
            ->firstOrFail();

        $this->assertSame('draft', $krs->status);
    }

    public function test_mahasiswa_dapat_menyimpan_krs_setelah_seluruh_mata_kuliah_wajib_dipilih(): void
    {
        $kelas1 = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3
        );

        $kelas2 = $this->buatKelas(
            'IF102',
            'Matematika Dasar',
            1,
            3
        );

        $this->actingAs($this->user);

        $this->post(route('mahasiswa.krs.tambah'), [
            'kelas_kuliah_id' => $kelas1->id,
        ]);

        $this->post(route('mahasiswa.krs.tambah'), [
            'kelas_kuliah_id' => $kelas2->id,
        ]);

        $response = $this->post(route('mahasiswa.krs.simpan'));

        $response->assertRedirect(route('mahasiswa.krs.index'));
        $response->assertSessionHas('success');

        $krs = Krs::where('mahasiswa_id', $this->mahasiswa->id)
            ->firstOrFail();

        $this->assertSame('disimpan', $krs->status);
        $this->assertSame(6, $krs->total_sks);
    }

    public function test_krs_yang_sudah_disimpan_tidak_dapat_diubah(): void
    {
        $kelas1 = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3
        );

        $kelas2 = $this->buatKelas(
            'IF102',
            'Matematika Dasar',
            1,
            3
        );

        $krs = Krs::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'tahun_akademik_id' => $this->tahunAktif->id,
            'total_sks' => 3,
            'status' => 'disimpan',
        ]);

        DetailKrs::create([
            'krs_id' => $krs->id,
            'kelas_kuliah_id' => $kelas1->id,
        ]);

        $this->actingAs($this->user);

        $response = $this->post(route('mahasiswa.krs.tambah'), [
            'kelas_kuliah_id' => $kelas2->id,
        ]);

        $response->assertSessionHasErrors('krs');

        $this->assertSame(1, $krs->fresh()->detailKrs()->count());
        $this->assertSame(3, $krs->fresh()->total_sks);
    }

    public function test_mahasiswa_tidak_dapat_mengubah_krs_ketika_periode_pengisian_ditutup(): void
    {
        $kelas = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3
        );

        $this->tahunAktif->update([
            'krs_dibuka' => false,
        ]);

        $response = $this
            ->actingAs($this->user)
            ->post(route('mahasiswa.krs.tambah'), [
                'kelas_kuliah_id' => $kelas->id,
            ]);

        $response->assertSessionHasErrors('krs');

        $this->assertDatabaseMissing('krs', [
            'mahasiswa_id' => $this->mahasiswa->id,
            'tahun_akademik_id' => $this->tahunAktif->id,
        ]);
    }

    public function test_mahasiswa_tidak_dapat_mengambil_mata_kuliah_dari_program_studi_lain(): void
    {
        $prodiLain = ProgramStudi::create([
            'kode_prodi' => 'SI',
            'nama_prodi' => 'Sistem Informasi',
        ]);

        $mataKuliah = MataKuliah::create([
            'kode_mk' => 'SI101',
            'nama_mk' => 'Pengantar Sistem Informasi',
            'program_studi_id' => $prodiLain->id,
            'semester' => 1,
            'sks' => 3,
        ]);

        $kelas = KelasKuliah::create([
            'mata_kuliah_id' => $mataKuliah->id,
            'tahun_akademik_id' => $this->tahunAktif->id,
            'nama_kelas' => 'A',
            'kapasitas' => 35,
        ]);

        $response = $this
            ->actingAs($this->user)
            ->post(route('mahasiswa.krs.tambah'), [
                'kelas_kuliah_id' => $kelas->id,
            ]);

        $response->assertSessionHasErrors('krs');

        $this->assertDatabaseMissing('krs', [
            'mahasiswa_id' => $this->mahasiswa->id,
            'tahun_akademik_id' => $this->tahunAktif->id,
        ]);
    }

    public function test_mahasiswa_tidak_dapat_mengambil_mata_kuliah_tambahan_dengan_paritas_semester_berbeda(): void
    {
        $kelasWajib = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3
        );

        $kelasGenap = $this->buatKelas(
            'IF202',
            'Mata Kuliah Semester Genap',
            2,
            3
        );

        $this->actingAs($this->user)
            ->post(route('mahasiswa.krs.tambah'), [
                'kelas_kuliah_id' => $kelasWajib->id,
            ]);

        $response = $this->post(route('mahasiswa.krs.tambah'), [
            'kelas_kuliah_id' => $kelasGenap->id,
        ]);

        $response->assertSessionHasErrors('krs');
    }

    public function test_mahasiswa_tidak_dapat_mengambil_kelas_dengan_jadwal_bentrok(): void
    {
        $dosenUser = User::factory()->dosen()->create([
            'username' => 'dosen.test',
        ]);

        $dosen = \App\Models\Dosen::create([
            'user_id' => $dosenUser->id,
            'nidn' => '1234567890',
            'nama' => 'Dosen Pengujian',
            'program_studi_id' => $this->programStudi->id,
        ]);

        $kelas1 = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3
        );

        $kelas2 = $this->buatKelas(
            'IF102',
            'Matematika Dasar',
            1,
            3
        );

        \App\Models\JadwalKuliah::create([
            'kelas_kuliah_id' => $kelas1->id,
            'dosen_id' => $dosen->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'ruangan' => 'R101',
        ]);

        \App\Models\JadwalKuliah::create([
            'kelas_kuliah_id' => $kelas2->id,
            'dosen_id' => $dosen->id,
            'hari' => 'Senin',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'ruangan' => 'R102',
        ]);

        $this->actingAs($this->user)
            ->post(route('mahasiswa.krs.tambah'), [
                'kelas_kuliah_id' => $kelas1->id,
            ]);

        $response = $this->post(route('mahasiswa.krs.tambah'), [
            'kelas_kuliah_id' => $kelas2->id,
        ]);

        $response->assertSessionHasErrors('krs');

        $krs = Krs::where('mahasiswa_id', $this->mahasiswa->id)
            ->firstOrFail();

        $this->assertSame(1, $krs->detailKrs()->count());
        $this->assertSame(3, $krs->total_sks);
    }

    public function test_mahasiswa_hanya_mendapatkan_kelas_asal_untuk_mata_kuliah_wajib(): void
    {
        $mataKuliah = MataKuliah::create([
            'kode_mk' => 'IF101',
            'nama_mk' => 'Algoritma dan Pemrograman',
            'program_studi_id' => $this->programStudi->id,
            'semester' => 1,
            'sks' => 3,
        ]);

        $kelasA = KelasKuliah::create([
            'mata_kuliah_id' => $mataKuliah->id,
            'tahun_akademik_id' => $this->tahunAktif->id,
            'nama_kelas' => 'A',
            'kapasitas' => 35,
        ]);

        KelasKuliah::create([
            'mata_kuliah_id' => $mataKuliah->id,
            'tahun_akademik_id' => $this->tahunAktif->id,
            'nama_kelas' => 'B',
            'kapasitas' => 35,
        ]);

        $response = $this
            ->actingAs($this->user)
            ->get(route('mahasiswa.krs.index'));

        $response->assertOk();

        $response->assertViewHas('kelasWajib', function ($kelasWajib) use ($kelasA) {
            return $kelasWajib->count() === 1
                && $kelasWajib->first()->id === $kelasA->id;
        });
    }


    public function test_mahasiswa_tidak_dapat_memilih_kelas_lain_untuk_mata_kuliah_wajib(): void
    {
        $kelasB = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3,
            'B'
        );

        $response = $this
            ->actingAs($this->user)
            ->post(route('mahasiswa.krs.tambah'), [
                'kelas_kuliah_id' => $kelasB->id,
            ]);

        $response->assertSessionHasErrors('krs');

        $this->assertDatabaseMissing('krs', [
            'mahasiswa_id' => $this->mahasiswa->id,
            'tahun_akademik_id' => $this->tahunAktif->id,
        ]);
    }

    public function test_mahasiswa_dapat_memilih_kelas_lain_untuk_mata_kuliah_tambahan(): void
    {
        $this->beriIpBagus();

        $kelasWajib = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3,
            'A'
        );

        $kelasTambahanB = $this->buatKelas(
            'IF301',
            'Pemrograman Web',
            3,
            3,
            'B'
        );

        $this->actingAs($this->user)
            ->post(route('mahasiswa.krs.tambah'), [
                'kelas_kuliah_id' => $kelasWajib->id,
            ])
            ->assertRedirect(route('mahasiswa.krs.index'));

        $response = $this->post(route('mahasiswa.krs.tambah'), [
            'kelas_kuliah_id' => $kelasTambahanB->id,
        ]);

        $response->assertRedirect(route('mahasiswa.krs.index'));
        $response->assertSessionHas('success');

        $krs = Krs::where('mahasiswa_id', $this->mahasiswa->id)
            ->where('tahun_akademik_id', $this->tahunAktif->id)
            ->firstOrFail();

        $this->assertSame(6, $krs->total_sks);
        $this->assertSame(2, $krs->detailKrs()->count());

        $this->assertDatabaseHas('detail_krs', [
            'krs_id' => $krs->id,
            'kelas_kuliah_id' => $kelasTambahanB->id,
        ]);
    }

    public function test_mahasiswa_tidak_dapat_menyimpan_krs_jika_mata_kuliah_wajib_diambil_dari_kelas_lain(): void
    {
        $kelasB = $this->buatKelas(
            'IF101',
            'Algoritma dan Pemrograman',
            1,
            3,
            'B'
        );

        $krs = Krs::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'tahun_akademik_id' => $this->tahunAktif->id,
            'total_sks' => 3,
            'status' => 'draft',
        ]);

        DetailKrs::create([
            'krs_id' => $krs->id,
            'kelas_kuliah_id' => $kelasB->id,
        ]);

        $response = $this
            ->actingAs($this->user)
            ->post(route('mahasiswa.krs.simpan'));

        $response->assertSessionHasErrors('krs');

        $this->assertSame('draft', $krs->fresh()->status);
    }

    /** Memberi IP 4,00 pada semester sebelumnya agar boleh mengambil semester atas. */
    private function beriIpBagus(): void
    {
        $lalu = TahunAkademik::create([
            'tahun_akademik' => '2025/2026', 'semester' => 'Genap',
            'tanggal_mulai' => '2026-02-01', 'tanggal_selesai' => '2026-07-31', 'status_aktif' => false,
        ]);
        $mk = MataKuliah::create([
            'kode_mk' => 'LALU1', 'nama_mk' => 'Semester Lalu',
            'program_studi_id' => $this->programStudi->id, 'semester' => 2, 'sks' => 3,
        ]);
        $kelas = KelasKuliah::create([
            'mata_kuliah_id' => $mk->id, 'tahun_akademik_id' => $lalu->id, 'nama_kelas' => 'A', 'kapasitas' => 35,
        ]);
        $mahasiswa = \App\Models\Mahasiswa::where('user_id', $this->user->id)->firstOrFail();
        $krs = $mahasiswa->krs()->create(['tahun_akademik_id' => $lalu->id, 'status' => 'disimpan', 'total_sks' => 3]);
        $krs->detailKrs()->create(['kelas_kuliah_id' => $kelas->id])
            ->nilai()->create(['nilai_akhir' => 90, 'nilai_huruf' => 'A', 'bobot' => 4]);
    }

    private function buatKelas(
        string $kodeMk,
        string $namaMk,
        int $semester,
        int $sks,
        string $namaKelas = 'A',
        int $kapasitas = 35
    ): KelasKuliah {
        $mataKuliah = MataKuliah::create([
            'kode_mk' => $kodeMk,
            'nama_mk' => $namaMk,
            'program_studi_id' => $this->programStudi->id,
            'semester' => $semester,
            'sks' => $sks,
        ]);

        return KelasKuliah::create([
            'mata_kuliah_id' => $mataKuliah->id,
            'tahun_akademik_id' => $this->tahunAktif->id,
            'nama_kelas' => $namaKelas,
            'kapasitas' => $kapasitas,
        ]);
    }
}