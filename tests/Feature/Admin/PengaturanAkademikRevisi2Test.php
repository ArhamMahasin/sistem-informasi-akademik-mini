<?php

namespace Tests\Feature\Admin;

use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian perbaikan hasil tes manual: rentang periode, pesan periode,
 * validasi tanggal semester, dan dropdown tahun akademik.
 */
class PengaturanAkademikRevisi2Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = User::factory()->create([
            'username' => 'admin_' . uniqid(),
            'role' => 'admin',
        ]);
    }

    /** Semester dengan tanggal tetap: 2026/2027 Ganjil. */
    private function tahunTetap(array $data = []): TahunAkademik
    {
        return TahunAkademik::create(array_merge([
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2027-01-31',
        ], $data));
    }

    /** Semester yang mencakup waktu sekarang (untuk tes yang bergantung waktu). */
    private function tahunSekarang(array $data = []): TahunAkademik
    {
        return TahunAkademik::create(array_merge([
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonths(3)->toDateString(),
        ], $data));
    }

    private function tanggalInput(string $ubah = 'now'): string
    {
        return now()->modify($ubah)->format('Y-m-d\TH:i');
    }

    // ---------- Nomor 1: periode keluar rentang setelah semester diubah ----------

    public function test_ubah_tanggal_semester_menutup_periode_yang_keluar_rentang(): void
    {
        $tahun = $this->tahunTetap([
            'status_aktif' => true,
            'krs_dibuka' => true,
            'tanggal_mulai_krs' => '2026-10-01 08:00:00',
            'tanggal_selesai_krs' => '2026-10-10 08:00:00',
            'nilai_dibuka' => true,
            'tanggal_mulai_nilai' => '2027-01-05 08:00:00',
            'tanggal_selesai_nilai' => '2027-01-25 08:00:00',
        ]);

        // Semester dipersingkat sampai 15 Januari: periode nilai jadi keluar rentang
        $this->actingAs($this->admin)
            ->put(route('admin.pengaturan.tahun-akademik.update', $tahun), [
                'tahun_akademik' => '2026/2027',
                'semester' => 'Ganjil',
                'tanggal_mulai' => '2026-09-01',
                'tanggal_selesai' => '2027-01-15',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $baru = $tahun->fresh();

        $this->assertFalse($baru->nilai_dibuka);
        $this->assertNull($baru->tanggal_mulai_nilai);
        $this->assertNull($baru->tanggal_selesai_nilai);

        // Periode KRS masih di dalam rentang: tidak disentuh
        $this->assertTrue($baru->krs_dibuka);
        $this->assertNotNull($baru->tanggal_mulai_krs);
    }

    public function test_model_menganggap_periode_di_luar_semester_tertutup(): void
    {
        // Semester: 1 bulan lalu sampai 3 bulan lagi. Periode mulai 2 bulan lalu (di luar semester).
        $tahun = $this->tahunSekarang([
            'status_aktif' => true,
            'krs_dibuka' => true,
            'tanggal_mulai_krs' => now()->subMonths(2),
            'tanggal_selesai_krs' => now()->addMonth(),
        ]);

        $this->assertFalse($tahun->fresh()->krsSedangDibuka());
    }

    // ---------- Nomor 3: pesan sesuai keadaan sebenarnya ----------

    public function test_pesan_periode_terjadwal_lewat_dan_sedang_berjalan(): void
    {
        $aktif = $this->tahunSekarang(['status_aktif' => true]);
        $this->actingAs($this->admin);

        // Belum mulai: bukan "berhasil dibuka"
        $this->put(route('admin.pengaturan.periode.update'), [
            'jenis' => 'krs', 'dibuka' => '1',
            'tanggal_mulai' => $this->tanggalInput('+1 day'),
            'tanggal_selesai' => $this->tanggalInput('+7 days'),
        ])->assertSessionHas('info')->assertSessionMissing('success');
        $this->assertFalse($aktif->fresh()->krsSedangDibuka());

        // Sudah lewat
        $this->put(route('admin.pengaturan.periode.update'), [
            'jenis' => 'krs', 'dibuka' => '1',
            'tanggal_mulai' => $this->tanggalInput('-10 days'),
            'tanggal_selesai' => $this->tanggalInput('-1 day'),
        ])->assertSessionHas('warning')->assertSessionMissing('success');

        // Sedang berjalan
        $this->put(route('admin.pengaturan.periode.update'), [
            'jenis' => 'krs', 'dibuka' => '1',
            'tanggal_mulai' => $this->tanggalInput('-1 day'),
            'tanggal_selesai' => $this->tanggalInput('+7 days'),
        ])->assertSessionHas('success');
        $this->assertTrue($aktif->fresh()->krsSedangDibuka());
    }

    // ---------- Nomor 4: tanggal harus sesuai tahun akademik ----------

    public function test_tanggal_semester_harus_sesuai_tahun_akademik(): void
    {
        $this->actingAs($this->admin);

        // 2027/2028 tetapi diisi tanggal 2026
        $this->post(route('admin.pengaturan.tahun-akademik.store'), [
            'tahun_akademik' => '2027/2028', 'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31',
        ])->assertSessionHasErrors('tanggal_mulai');

        $this->assertDatabaseCount('tahun_akademik', 0);

        // Tanggal yang sesuai diterima
        $this->post(route('admin.pengaturan.tahun-akademik.store'), [
            'tahun_akademik' => '2027/2028', 'semester' => 'Ganjil',
            'tanggal_mulai' => '2027-09-01', 'tanggal_selesai' => '2028-01-31',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tahun_akademik', 1);
    }

    // ---------- Nomor 5: Genap setelah Ganjil, tanpa tumpang tindih ----------

    public function test_genap_harus_mulai_setelah_ganjil_dan_tidak_tumpang_tindih(): void
    {
        $this->tahunTetap(); // Ganjil 01/09/2026 – 31/01/2027
        $this->actingAs($this->admin);

        // Tumpang tindih
        $this->post(route('admin.pengaturan.tahun-akademik.store'), [
            'tahun_akademik' => '2026/2027', 'semester' => 'Genap',
            'tanggal_mulai' => '2027-01-15', 'tanggal_selesai' => '2027-06-30',
        ])->assertSessionHasErrors('tanggal_mulai');

        // Mulai di hari yang sama dengan selesainya Ganjil juga ditolak
        $this->post(route('admin.pengaturan.tahun-akademik.store'), [
            'tahun_akademik' => '2026/2027', 'semester' => 'Genap',
            'tanggal_mulai' => '2027-01-31', 'tanggal_selesai' => '2027-06-30',
        ])->assertSessionHasErrors('tanggal_mulai');

        // Genap yang dimulai sebelum Ganjil (tidak tumpang tindih) ditolak
        $this->post(route('admin.pengaturan.tahun-akademik.store'), [
            'tahun_akademik' => '2026/2027', 'semester' => 'Genap',
            'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2026-08-20',
        ])->assertSessionHasErrors('tanggal_mulai');

        $this->assertDatabaseCount('tahun_akademik', 1);

        // Mulai setelah Ganjil selesai: diterima
        $this->post(route('admin.pengaturan.tahun-akademik.store'), [
            'tahun_akademik' => '2026/2027', 'semester' => 'Genap',
            'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-30',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tahun_akademik', 2);
    }

    // ---------- Nomor 6: dropdown tahun akademik ----------

    public function test_tahun_akademik_memakai_dropdown_dan_menolak_nilai_di_luar_daftar(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.pengaturan.tahun-akademik.create'))
            ->assertOk()
            ->assertSee('<select id="tahun_akademik"', false)
            ->assertSee('2026/2027')
            ->assertSee('2027/2028');

        $this->post(route('admin.pengaturan.tahun-akademik.store'), [
            'tahun_akademik' => '2099/2100', 'semester' => 'Ganjil',
            'tanggal_mulai' => '2099-09-01', 'tanggal_selesai' => '2100-01-31',
        ])->assertSessionHasErrors('tahun_akademik');
    }
}