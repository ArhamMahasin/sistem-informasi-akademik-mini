<?php

namespace Tests\Feature\Admin;

use App\Models\Angkatan;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\RiwayatStatusMahasiswa;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian modul Administrator — Pengaturan Akademik (Anggota 4).
 * Jalankan: php artisan test --filter=PengaturanAkademikTest
 */
class PengaturanAkademikTest extends TestCase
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

    private function buatTahun(array $data = []): TahunAkademik
    {
        return TahunAkademik::create(array_merge([
            'tahun_akademik' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonths(3)->toDateString(),
        ], $data));
    }

    /** Tanggal dalam format input datetime-local, contoh: $this->tanggalInput('+7 days') */
    private function tanggalInput(string $ubah = 'now'): string
    {
        return now()->modify($ubah)->format('Y-m-d\TH:i');
    }

    private function buatMahasiswa(int $semester, string $status = 'Aktif', ?Angkatan $angkatan = null): Mahasiswa
    {
        $prodi = ProgramStudi::firstOrCreate(['kode_prodi' => 'IF'], ['nama_prodi' => 'Teknik Informatika']);
        $angkatan ??= Angkatan::firstOrCreate(['tahun' => 2024]);

        return Mahasiswa::create([
            'user_id' => $this->buatUser('mahasiswa')->id,
            'nim' => (string) random_int(1000000000, 9999999999),
            'nama' => 'Mahasiswa Uji',
            'program_studi_id' => $prodi->id,
            'angkatan_id' => $angkatan->id,
            'kelas_asal' => 'A',
            'semester_berjalan' => $semester,
            'status' => $status,
        ]);
    }

    // ---------- Hak akses ----------

    public function test_selain_admin_tidak_bisa_mengakses(): void
    {
        $this->actingAs($this->buatUser('mahasiswa'))
            ->get(route('admin.pengaturan.tahun-akademik.index'))
            ->assertForbidden();

        $this->get(route('admin.laporan.index'))->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.pengaturan.periode.index'))->assertRedirect(route('login'));
    }

    public function test_semua_halaman_dapat_dibuka_admin(): void
    {
        $tahun = $this->buatTahun(['status_aktif' => true]);
        $this->buatMahasiswa(3);

        $this->actingAs($this->admin);

        foreach ([
            route('admin.pengaturan.tahun-akademik.index'),
            route('admin.pengaturan.tahun-akademik.create'),
            route('admin.pengaturan.tahun-akademik.edit', $tahun),
            route('admin.pengaturan.periode.index'),
            route('admin.pengaturan.kenaikan-semester.index'),
            route('admin.laporan.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_halaman_tetap_tampil_saat_data_kosong(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.pengaturan.tahun-akademik.index'))->assertOk()->assertSee('Belum Ada Tahun Akademik');
        $this->get(route('admin.pengaturan.periode.index'))->assertOk()->assertSee('Belum Ada Semester Aktif');
        $this->get(route('admin.laporan.index'))->assertOk()->assertSee('Belum Ada Tahun Akademik');
    }

    // ---------- Tahun akademik ----------

    public function test_admin_dapat_menambah_tahun_akademik(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.pengaturan.tahun-akademik.store'), [
                'tahun_akademik' => '2026/2027',
                'semester' => 'Genap',
                'tanggal_mulai' => '2027-02-01',
                'tanggal_selesai' => '2027-06-30',
            ])
            ->assertRedirect(route('admin.pengaturan.tahun-akademik.index'));

        $this->assertDatabaseHas('tahun_akademik', ['tahun_akademik' => '2026/2027', 'semester' => 'Genap']);
    }

    public function test_validasi_format_dan_duplikat_tahun_akademik(): void
    {
        $this->buatTahun();
        $this->actingAs($this->admin);

        // Format salah
        $this->post(route('admin.pengaturan.tahun-akademik.store'), [
            'tahun_akademik' => '2026-2027', 'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31',
        ])->assertSessionHasErrors('tahun_akademik');

        // Tahun kedua tidak berurutan
        $this->post(route('admin.pengaturan.tahun-akademik.store'), [
            'tahun_akademik' => '2026/2028', 'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31',
        ])->assertSessionHasErrors('tahun_akademik');

        // Duplikat tahun + semester
        $this->post(route('admin.pengaturan.tahun-akademik.store'), [
            'tahun_akademik' => '2026/2027', 'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31',
        ])->assertSessionHasErrors('tahun_akademik');

        // Tanggal selesai sebelum mulai
        $this->post(route('admin.pengaturan.tahun-akademik.store'), [
            'tahun_akademik' => '2027/2028', 'semester' => 'Ganjil',
            'tanggal_mulai' => '2027-09-01', 'tanggal_selesai' => '2027-08-01',
        ])->assertSessionHasErrors('tanggal_selesai');

        $this->assertSame(1, TahunAkademik::count());
    }

    public function test_ubah_tahun_akademik_tanpa_bentrok_dengan_dirinya_sendiri(): void
    {
        $tahun = $this->buatTahun();

        $this->actingAs($this->admin)
            ->put(route('admin.pengaturan.tahun-akademik.update', $tahun), [
                'tahun_akademik' => '2026/2027', 'semester' => 'Ganjil',
                'tanggal_mulai' => '2026-08-15', 'tanggal_selesai' => '2027-01-31',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-08-15', $tahun->fresh()->tanggal_mulai->format('Y-m-d'));
    }

    public function test_hanya_satu_semester_aktif_dan_periode_lama_ditutup(): void
    {
        $lama = $this->buatTahun(['status_aktif' => true, 'krs_dibuka' => true, 'nilai_dibuka' => true]);
        $baru = $this->buatTahun(['semester' => 'Genap', 'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-30']);

        $this->actingAs($this->admin)
            ->patch(route('admin.pengaturan.tahun-akademik.aktifkan', $baru))
            ->assertSessionHas('success');

        $this->assertTrue($baru->fresh()->status_aktif);
        $this->assertFalse($lama->fresh()->status_aktif);
        $this->assertFalse($lama->fresh()->krs_dibuka);
        $this->assertFalse($lama->fresh()->nilai_dibuka);
        $this->assertSame(1, TahunAkademik::aktif()->count());
    }

    public function test_semester_aktif_tidak_bisa_dihapus(): void
    {
        $aktif = $this->buatTahun(['status_aktif' => true]);
        $lain = $this->buatTahun(['semester' => 'Genap', 'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-30']);

        $this->actingAs($this->admin);

        $this->delete(route('admin.pengaturan.tahun-akademik.destroy', $aktif))->assertSessionHas('danger');
        $this->assertModelExists($aktif);

        $this->delete(route('admin.pengaturan.tahun-akademik.destroy', $lain))->assertSessionHas('success');
        $this->assertModelMissing($lain);
    }

    // ---------- Periode KRS & nilai ----------

    public function test_periode_nilai_mengikuti_rentang_tanggal(): void
    {
        $aktif = $this->buatTahun(['status_aktif' => true]);
        $this->actingAs($this->admin);

        // Dibuka tetapi rentangnya sudah lewat
        $this->put(route('admin.pengaturan.periode.update'), [
            'jenis' => 'nilai', 'dibuka' => '1',
            'tanggal_mulai' => now()->subDays(10)->format('Y-m-d\TH:i'),
            'tanggal_selesai' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $this->assertTrue($aktif->fresh()->nilai_dibuka);
        $this->assertFalse($aktif->fresh()->nilaiSedangDibuka());

        // Rentang mencakup hari ini
        $this->put(route('admin.pengaturan.periode.update'), [
            'jenis' => 'nilai', 'dibuka' => '1',
            'tanggal_mulai' => now()->subDay()->format('Y-m-d\TH:i'),
            'tanggal_selesai' => now()->addDays(7)->format('Y-m-d\TH:i'),
        ]);
        $this->assertTrue($aktif->fresh()->nilaiSedangDibuka());
    }

    public function test_periode_ditolak_jika_tidak_ada_semester_aktif_atau_tanggal_terbalik(): void
    {
        $this->actingAs($this->admin);

        $this->put(route('admin.pengaturan.periode.update'), ['jenis' => 'krs', 'dibuka' => '1'])
            ->assertSessionHas('warning');

        $this->buatTahun(['status_aktif' => true]);

        $this->put(route('admin.pengaturan.periode.update'), [
            'jenis' => 'krs', 'dibuka' => '1',
            'tanggal_mulai' => '2026-09-10T08:00', 'tanggal_selesai' => '2026-09-01T08:00',
        ])->assertSessionHasErrors('tanggal_selesai');

        $this->put(route('admin.pengaturan.periode.update'), ['jenis' => 'lain', 'dibuka' => '1'])
            ->assertSessionHasErrors('jenis');
    }

    // ---------- Kenaikan semester ----------

    public function test_kenaikan_semester_hanya_untuk_mahasiswa_aktif(): void
    {
        $aktif = $this->buatMahasiswa(3);
        $cuti = $this->buatMahasiswa(3, 'Cuti');
        $maks = $this->buatMahasiswa(14);

        $this->actingAs($this->admin)
            ->post(route('admin.pengaturan.kenaikan-semester.store'), ['konfirmasi' => '1'])
            ->assertSessionHas('success');

        $this->assertSame(4, $aktif->fresh()->semester_berjalan);
        $this->assertSame(3, $cuti->fresh()->semester_berjalan);
        $this->assertSame(14, $maks->fresh()->semester_berjalan);
    }

    public function test_kenaikan_semester_per_angkatan_dan_wajib_konfirmasi(): void
    {
        $a2024 = Angkatan::create(['tahun' => 2024]);
        $a2025 = Angkatan::create(['tahun' => 2025]);
        $mhs2024 = $this->buatMahasiswa(5, 'Aktif', $a2024);
        $mhs2025 = $this->buatMahasiswa(3, 'Aktif', $a2025);

        $this->actingAs($this->admin);

        // Tanpa konfirmasi ditolak
        $this->post(route('admin.pengaturan.kenaikan-semester.store'), ['angkatan_id' => $a2025->id])
            ->assertSessionHasErrors('konfirmasi');
        $this->assertSame(3, $mhs2025->fresh()->semester_berjalan);

        $this->post(route('admin.pengaturan.kenaikan-semester.store'), ['angkatan_id' => $a2025->id, 'konfirmasi' => '1']);

        $this->assertSame(4, $mhs2025->fresh()->semester_berjalan);
        $this->assertSame(5, $mhs2024->fresh()->semester_berjalan);
    }

    // ---------- Laporan ----------

    public function test_laporan_menampilkan_ringkasan(): void
    {
        $this->buatTahun(['status_aktif' => true]);
        $this->buatMahasiswa(1);
        $this->buatMahasiswa(1);

        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('2026/2027 Ganjil')
            ->assertSee('Teknik Informatika')
            ->assertViewHas('mahasiswaAktif', 2)
            ->assertViewHas('krsDisimpan', 0);
    }

    // ---------- Revisi: aktivasi tahun akademik ----------

    public function test_aktivasi_kembali_semester_lama_tidak_membuka_periode_otomatis(): void
    {
        $lama = $this->buatTahun(['status_aktif' => true]);
        $baru = $this->buatTahun(['semester' => 'Genap', 'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-30']);

        $this->actingAs($this->admin);

        // Buka periode KRS di semester lama
        $this->put(route('admin.pengaturan.periode.update'), [
            'jenis' => 'krs', 'dibuka' => '1',
            'tanggal_mulai' => $this->tanggalInput('-1 day'),
            'tanggal_selesai' => $this->tanggalInput('+7 days'),
        ])->assertSessionHasNoErrors();
        $this->assertTrue($lama->fresh()->krsSedangDibuka());

        // Aktifkan semester lain: periode semester lama tertutup
        $this->patch(route('admin.pengaturan.tahun-akademik.aktifkan', $baru));
        $this->assertFalse($lama->fresh()->status_aktif);
        $this->assertFalse($lama->fresh()->krs_dibuka);

        // Aktifkan kembali semester lama: tetap tertutup
        $this->patch(route('admin.pengaturan.tahun-akademik.aktifkan', $lama));
        $this->assertTrue($lama->fresh()->status_aktif);
        $this->assertFalse($lama->fresh()->krs_dibuka);
        $this->assertFalse($lama->fresh()->nilai_dibuka);
        $this->assertFalse($lama->fresh()->krsSedangDibuka());
    }

    public function test_database_menolak_dua_semester_aktif(): void
    {
        $this->buatTahun(['status_aktif' => true]);
        $kedua = $this->buatTahun(['semester' => 'Genap', 'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-06-30']);

        $this->expectException(UniqueConstraintViolationException::class);

        TahunAkademik::whereKey($kedua->id)->update(['status_aktif' => true]);
    }

    public function test_tahun_akademik_yang_punya_krs_tidak_bisa_dihapus(): void
    {
        $tahun = $this->buatTahun();
        $mhs = $this->buatMahasiswa(3);
        Krs::create([
            'mahasiswa_id' => $mhs->id,
            'tahun_akademik_id' => $tahun->id,
            'total_sks' => 3,
            'status' => 'disimpan',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.pengaturan.tahun-akademik.destroy', $tahun))
            ->assertSessionHas('danger');

        $this->assertModelExists($tahun);
    }

    // ---------- Revisi: periode KRS & nilai ----------

    public function test_buka_dan_tutup_periode_krs(): void
    {
        $aktif = $this->buatTahun(['status_aktif' => true]);
        $this->actingAs($this->admin);

        $this->put(route('admin.pengaturan.periode.update'), [
            'jenis' => 'krs', 'dibuka' => '1',
            'tanggal_mulai' => $this->tanggalInput('-1 day'),
            'tanggal_selesai' => $this->tanggalInput('+7 days'),
        ])->assertSessionHas('success');
        $this->assertTrue($aktif->fresh()->krsSedangDibuka());

        $this->put(route('admin.pengaturan.periode.update'), ['jenis' => 'krs', 'dibuka' => '0'])
            ->assertSessionHasNoErrors();
        $this->assertFalse($aktif->fresh()->krsSedangDibuka());
    }

    public function test_tanggal_periode_wajib_diisi_saat_dibuka(): void
    {
        $aktif = $this->buatTahun(['status_aktif' => true]);
        $this->actingAs($this->admin);

        $this->put(route('admin.pengaturan.periode.update'), ['jenis' => 'krs', 'dibuka' => '1'])
            ->assertSessionHasErrors(['tanggal_mulai', 'tanggal_selesai']);

        // Format harus cocok dengan input datetime-local
        $this->put(route('admin.pengaturan.periode.update'), [
            'jenis' => 'krs', 'dibuka' => '1',
            'tanggal_mulai' => '01/12/2026', 'tanggal_selesai' => '08/12/2026',
        ])->assertSessionHasErrors(['tanggal_mulai', 'tanggal_selesai']);

        $this->assertFalse($aktif->fresh()->krs_dibuka);
    }

    public function test_tanggal_periode_harus_dalam_rentang_tahun_akademik(): void
    {
        // Rentang semester: 1 bulan lalu sampai 3 bulan lagi
        $aktif = $this->buatTahun(['status_aktif' => true]);
        $this->actingAs($this->admin);

        $this->put(route('admin.pengaturan.periode.update'), [
            'jenis' => 'nilai', 'dibuka' => '1',
            'tanggal_mulai' => $this->tanggalInput('-2 months'),
            'tanggal_selesai' => $this->tanggalInput('+7 days'),
        ])->assertSessionHasErrors('tanggal_mulai');

        $this->put(route('admin.pengaturan.periode.update'), [
            'jenis' => 'nilai', 'dibuka' => '1',
            'tanggal_mulai' => $this->tanggalInput('-1 day'),
            'tanggal_selesai' => $this->tanggalInput('+5 months'),
        ])->assertSessionHasErrors('tanggal_selesai');

        $this->assertFalse($aktif->fresh()->nilai_dibuka);
    }

    public function test_periode_tidak_bisa_dibuka_tanpa_semester_aktif(): void
    {
        $tidakAktif = $this->buatTahun(); // ada, tapi tidak aktif

        $this->actingAs($this->admin)
            ->put(route('admin.pengaturan.periode.update'), [
                'jenis' => 'krs', 'dibuka' => '1',
                'tanggal_mulai' => $this->tanggalInput('-1 day'),
                'tanggal_selesai' => $this->tanggalInput('+7 days'),
            ])
            ->assertSessionHas('warning');

        $this->assertFalse($tidakAktif->fresh()->krs_dibuka);
    }

    // ---------- Revisi: riwayat status mahasiswa ----------

    public function test_riwayat_status_mahasiswa_tercatat(): void
    {
        $mhs = $this->buatMahasiswa(3); // status awal Aktif

        $this->assertDatabaseHas('riwayat_status_mahasiswa', [
            'mahasiswa_id' => $mhs->id, 'status_lama' => null, 'status_baru' => 'Aktif',
        ]);

        $mhs->update(['status' => 'Cuti']);

        $this->assertDatabaseHas('riwayat_status_mahasiswa', [
            'mahasiswa_id' => $mhs->id,
            'status_lama' => 'Aktif',
            'status_baru' => 'Cuti',
            'tanggal_efektif' => now()->toDateString(),
        ]);

        // Mengubah data lain tidak menambah riwayat
        $jumlah = RiwayatStatusMahasiswa::where('mahasiswa_id', $mhs->id)->count();
        $mhs->update(['nama' => 'Nama Baru']);
        $this->assertSame($jumlah, RiwayatStatusMahasiswa::where('mahasiswa_id', $mhs->id)->count());
    }
}