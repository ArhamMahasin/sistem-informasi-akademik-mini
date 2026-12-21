<?php

namespace Tests\Feature\Admin;

use App\Models\Angkatan;
use App\Models\DetailKrs;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Nilai;
use App\Models\ProgramStudi;
use App\Models\RiwayatStatusMahasiswa;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Pengujian modul Administrator — Pengaturan Akademik (Anggota 4).
 * Jalankan: php artisan test --filter=PengaturanAkademikTest
 */
class PengaturanAkademikTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $urutMk = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = $this->buatUser('admin');
    }

    // ---------- Pembantu ----------

    private function buatUser(string $role): User
    {
        return User::factory()->create([
            'username' => $role . '_' . uniqid(),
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

    private function buatProdi(string $kode = 'IF', string $nama = 'Teknik Informatika'): ProgramStudi
    {
        return ProgramStudi::firstOrCreate(['kode_prodi' => $kode], ['nama_prodi' => $nama]);
    }

    private function buatMahasiswa(int $semester, string $status = 'Aktif', ?Angkatan $angkatan = null, ?ProgramStudi $prodi = null): Mahasiswa
    {
        $prodi ??= $this->buatProdi();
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

    /**
     * Membuat mahasiswa TANPA riwayat otomatis dari observer, supaya pengujian
     * dapat menulis riwayat status secara eksplisit sesuai tanggal skenario.
     */
    private function buatMahasiswaTanpaRiwayat(string $status = 'Aktif', ?ProgramStudi $prodi = null): Mahasiswa
    {
        $prodi ??= $this->buatProdi();
        $angkatan = Angkatan::firstOrCreate(['tahun' => 2024]);
        $userId = $this->buatUser('mahasiswa')->id;

        return Mahasiswa::withoutEvents(fn () => Mahasiswa::create([
            'user_id' => $userId,
            'nim' => (string) random_int(1000000000, 9999999999),
            'nama' => 'Mahasiswa Uji',
            'program_studi_id' => $prodi->id,
            'angkatan_id' => $angkatan->id,
            'kelas_asal' => 'A',
            'semester_berjalan' => 3,
            'status' => $status,
        ]));
    }

    /** Menulis satu baris riwayat status secara eksplisit. */
    private function catatRiwayat(Mahasiswa $mhs, ?string $lama, string $baru, string $tanggalEfektif): void
    {
        RiwayatStatusMahasiswa::create([
            'mahasiswa_id' => $mhs->id,
            'status_lama' => $lama,
            'status_baru' => $baru,
            'tanggal_efektif' => $tanggalEfektif,
        ]);
    }

    private function buatKelas(TahunAkademik $tahun, ?ProgramStudi $prodi = null): KelasKuliah
    {
        $prodi ??= $this->buatProdi();

        $mk = MataKuliah::create([
            'kode_mk' => 'MK' . ++$this->urutMk,
            'nama_mk' => 'Mata Kuliah Uji',
            'program_studi_id' => $prodi->id,
            'semester' => 5,
            'sks' => 3,
        ]);

        return KelasKuliah::create([
            'mata_kuliah_id' => $mk->id,
            'tahun_akademik_id' => $tahun->id,
            'nama_kelas' => 'A',
            'kapasitas' => 35,
        ]);
    }

    private function buatKrs(Mahasiswa $mhs, TahunAkademik $tahun, string $status = 'disimpan'): Krs
    {
        return Krs::create([
            'mahasiswa_id' => $mhs->id,
            'tahun_akademik_id' => $tahun->id,
            'total_sks' => 3,
            'status' => $status,
        ]);
    }

    private function buatNilai(Krs $krs, KelasKuliah $kelas, float $nilaiAkhir, string $huruf): void
    {
        $detail = DetailKrs::create(['krs_id' => $krs->id, 'kelas_kuliah_id' => $kelas->id]);
        $kolomBobot = Schema::hasColumn('nilai', 'bobot_ip') ? 'bobot_ip' : 'bobot';

        Nilai::create([
            'detail_krs_id' => $detail->id,
            'nilai_akhir' => $nilaiAkhir,
            'nilai_huruf' => $huruf,
            $kolomBobot => 3,
        ]);
    }

    // ---------- Hak akses ----------

    public function test_selain_admin_tidak_bisa_mengakses(): void
    {
        $this->actingAs($this->buatUser('mahasiswa'))
            ->get(route('admin.pengaturan.tahun-akademik.index'))
            ->assertForbidden();

        $this->get(route('admin.laporan.index'))->assertForbidden();
        $this->get(route('admin.pengaturan.kenaikan-semester.index'))->assertForbidden();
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
        $this->get(route('admin.pengaturan.kenaikan-semester.index'))->assertOk()->assertSee('Belum ada semester aktif');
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

    public function test_tahun_akademik_yang_punya_krs_tidak_bisa_dihapus(): void
    {
        $tahun = $this->buatTahun();
        $this->buatKrs($this->buatMahasiswa(3), $tahun);

        $this->actingAs($this->admin)
            ->delete(route('admin.pengaturan.tahun-akademik.destroy', $tahun))
            ->assertSessionHas('danger');

        $this->assertModelExists($tahun);
    }

    public function test_tahun_akademik_yang_punya_kelas_tidak_bisa_dihapus(): void
    {
        $tahun = $this->buatTahun();
        $this->buatKelas($tahun);

        $this->actingAs($this->admin)
            ->delete(route('admin.pengaturan.tahun-akademik.destroy', $tahun))
            ->assertSessionHas('danger');

        $this->assertModelExists($tahun);
    }

    // ---------- Periode KRS & nilai ----------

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

    // ---------- Riwayat status mahasiswa ----------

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

    public function test_backfill_mahasiswa_lama_memakai_tanggal_penerapan_fitur(): void
    {
        // Mahasiswa yang sudah ada SEBELUM fitur riwayat diterapkan
        Carbon::setTestNow('2025-03-10 09:00:00');
        $aktif = $this->buatMahasiswaTanpaRiwayat('Aktif');
        $cuti = $this->buatMahasiswaTanpaRiwayat('Cuti');

        // Fitur riwayat diterapkan (migration dijalankan) pada 08/12/2026
        Carbon::setTestNow('2026-12-08 10:30:00');
        $migration = require collect(glob(database_path('migrations/*_create_riwayat_status_mahasiswa_table.php')))->first();
        $migration->down();
        $migration->up();
        Carbon::setTestNow();

        $this->assertDatabaseCount('riwayat_status_mahasiswa', 2);
        $this->assertDatabaseHas('riwayat_status_mahasiswa', [
            'mahasiswa_id' => $aktif->id, 'status_lama' => null, 'status_baru' => 'Aktif', 'tanggal_efektif' => '2026-12-08',
        ]);
        $this->assertDatabaseHas('riwayat_status_mahasiswa', [
            'mahasiswa_id' => $cuti->id, 'status_lama' => null, 'status_baru' => 'Cuti', 'tanggal_efektif' => '2026-12-08',
        ]);

        // Bukan 1 Agustus tahun angkatan
        $this->assertDatabaseMissing('riwayat_status_mahasiswa', ['tanggal_efektif' => '2024-08-01']);
    }

    public function test_status_awal_mahasiswa_baru_memakai_created_at(): void
    {
        Carbon::setTestNow('2025-03-10 09:00:00');
        $mhs = $this->buatMahasiswa(1, 'Aktif', Angkatan::firstOrCreate(['tahun' => 2023]));
        Carbon::setTestNow();

        $this->assertSame('2025-03-10', $mhs->created_at->toDateString());
        $this->assertDatabaseHas('riwayat_status_mahasiswa', [
            'mahasiswa_id' => $mhs->id,
            'status_lama' => null,
            'status_baru' => 'Aktif',
            'tanggal_efektif' => '2025-03-10',
        ]);
        $this->assertDatabaseMissing('riwayat_status_mahasiswa', ['tanggal_efektif' => '2023-08-01']);
    }

    public function test_beberapa_perubahan_status_pada_tanggal_yang_sama(): void
    {
        Carbon::setTestNow('2026-01-05 08:00:00');
        $kembaliAktif = $this->buatMahasiswa(3);
        $akhirnyaCuti = $this->buatMahasiswa(3);

        // Semua perubahan terjadi pada 20/01/2026
        Carbon::setTestNow('2026-01-20 09:00:00');
        $kembaliAktif->update(['status' => 'Cuti']);
        $kembaliAktif->update(['status' => 'Aktif']);

        $akhirnyaCuti->update(['status' => 'Nonaktif']);
        $akhirnyaCuti->update(['status' => 'Aktif']);
        $akhirnyaCuti->update(['status' => 'Cuti']);
        Carbon::setTestNow();

        // Setiap perubahan tercatat berurutan dengan status lama yang benar
        $this->assertSame(
            [[null, 'Aktif', '2026-01-05'], ['Aktif', 'Cuti', '2026-01-20'], ['Cuti', 'Aktif', '2026-01-20']],
            RiwayatStatusMahasiswa::where('mahasiswa_id', $kembaliAktif->id)->orderBy('id')->get()
                ->map(fn ($r) => [$r->status_lama, $r->status_baru, Carbon::parse($r->tanggal_efektif)->toDateString()])->all()
        );
        $this->assertSame(4, RiwayatStatusMahasiswa::where('mahasiswa_id', $akhirnyaCuti->id)->count());

        // Pada tanggal yang sama, yang dipakai adalah perubahan terakhir
        $idAktif = RiwayatStatusMahasiswa::mahasiswaAktifPada(Carbon::parse('2026-01-20'))->pluck('mahasiswa_id')->all();
        $this->assertContains($kembaliAktif->id, $idAktif);
        $this->assertNotContains($akhirnyaCuti->id, $idAktif);

        // Sebelum perubahan, keduanya masih Aktif
        $idSebelum = RiwayatStatusMahasiswa::mahasiswaAktifPada(Carbon::parse('2026-01-19'))->pluck('mahasiswa_id')->all();
        $this->assertEqualsCanonicalizing([$kembaliAktif->id, $akhirnyaCuti->id], $idSebelum);
    }

    // ---------- Kenaikan semester ----------

    public function test_kenaikan_semester_untuk_aktif_dan_cuti_serta_melewati_semester_14(): void
    {
        $this->buatTahun(['status_aktif' => true]);

        $aktif = $this->buatMahasiswa(3);
        $hampirMaks = $this->buatMahasiswa(13);
        $maks = $this->buatMahasiswa(14);
        $cuti = $this->buatMahasiswa(3, 'Cuti');
        $lulus = $this->buatMahasiswa(8, 'Lulus');
        $nonaktif = $this->buatMahasiswa(5, 'Nonaktif');

        $this->actingAs($this->admin)
            ->post(route('admin.pengaturan.kenaikan-semester.store'), ['konfirmasi' => '1'])
            ->assertSessionHas('success');

        $this->assertSame(4, $aktif->fresh()->semester_berjalan);
        $this->assertSame(14, $hampirMaks->fresh()->semester_berjalan);
        $this->assertSame(14, $maks->fresh()->semester_berjalan); // dilewati, yang lain tetap diproses
        $this->assertSame(4, $cuti->fresh()->semester_berjalan); // semester cuti tetap dihitung
        $this->assertSame(8, $lulus->fresh()->semester_berjalan);
        $this->assertSame(5, $nonaktif->fresh()->semester_berjalan);

        $this->assertDatabaseHas('kenaikan_semester', ['jumlah_naik' => 3, 'jumlah_dilewati' => 1]);
    }

    public function test_kenaikan_semester_wajib_konfirmasi_dan_semester_aktif(): void
    {
        $mhs = $this->buatMahasiswa(3);
        $this->actingAs($this->admin);

        // Tanpa semester aktif ditolak
        $this->post(route('admin.pengaturan.kenaikan-semester.store'), ['konfirmasi' => '1'])
            ->assertSessionHas('warning');

        $this->buatTahun(['status_aktif' => true]);

        // Tanpa konfirmasi ditolak
        $this->post(route('admin.pengaturan.kenaikan-semester.store'), [])
            ->assertSessionHasErrors('konfirmasi');

        $this->assertSame(3, $mhs->fresh()->semester_berjalan);
        $this->assertDatabaseCount('kenaikan_semester', 0);
    }

    public function test_kenaikan_semester_hanya_sekali_untuk_setiap_tahun_akademik(): void
    {
        $this->buatTahun(['status_aktif' => true]);
        $berikutnya = $this->buatTahun([
            'semester' => 'Genap',
            'tanggal_mulai' => now()->addMonths(4)->toDateString(),
            'tanggal_selesai' => now()->addMonths(8)->toDateString(),
        ]);
        $mhs = $this->buatMahasiswa(3);

        $this->actingAs($this->admin);

        $this->post(route('admin.pengaturan.kenaikan-semester.store'), ['konfirmasi' => '1'])
            ->assertSessionHas('success');
        $this->assertSame(4, $mhs->fresh()->semester_berjalan);

        // Kedua kali untuk tahun akademik yang sama: ditolak, tidak ada perubahan
        $this->post(route('admin.pengaturan.kenaikan-semester.store'), ['konfirmasi' => '1'])
            ->assertSessionHas('danger');
        $this->assertSame(4, $mhs->fresh()->semester_berjalan);
        $this->assertDatabaseCount('kenaikan_semester', 1);

        $this->get(route('admin.pengaturan.kenaikan-semester.index'))->assertSee('sudah dijalankan');

        // Tahun akademik berikutnya boleh menjalankan lagi satu kali
        $this->patch(route('admin.pengaturan.tahun-akademik.aktifkan', $berikutnya));
        $this->post(route('admin.pengaturan.kenaikan-semester.store'), ['konfirmasi' => '1'])
            ->assertSessionHas('success');
        $this->assertSame(5, $mhs->fresh()->semester_berjalan);
        $this->assertDatabaseCount('kenaikan_semester', 2);
    }

    public function test_database_menolak_kenaikan_semester_ganda_untuk_tahun_yang_sama(): void
    {
        $tahun = $this->buatTahun();
        $baris = [
            'tahun_akademik_id' => $tahun->id,
            'jumlah_naik' => 1,
            'jumlah_dilewati' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('kenaikan_semester')->insert($baris);

        $this->expectException(UniqueConstraintViolationException::class);

        DB::table('kenaikan_semester')->insert($baris);
    }

    public function test_filter_angkatan_tidak_membatasi_proses_kenaikan(): void
    {
        $this->buatTahun(['status_aktif' => true]);
        $a2024 = Angkatan::create(['tahun' => 2024]);
        $a2025 = Angkatan::create(['tahun' => 2025]);
        $mhs2024 = $this->buatMahasiswa(5, 'Aktif', $a2024);
        $mhs2025 = $this->buatMahasiswa(3, 'Aktif', $a2025);

        $this->actingAs($this->admin)
            ->post(route('admin.pengaturan.kenaikan-semester.store'), [
                'konfirmasi' => '1',
                'angkatan_id' => $a2025->id, // diabaikan
            ]);

        $this->assertSame(6, $mhs2024->fresh()->semester_berjalan);
        $this->assertSame(4, $mhs2025->fresh()->semester_berjalan);
    }

    public function test_kenaikan_semester_dibatalkan_total_jika_terjadi_kegagalan(): void
    {
        $this->buatTahun(['status_aktif' => true]);
        $mhs = $this->buatMahasiswa(3);

        // Simulasi kegagalan SETELAH semester mahasiswa dinaikkan
        DB::listen(function ($query) {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'update') && str_contains($query->sql, 'mahasiswa')) {
                throw new \RuntimeException('Kegagalan buatan untuk pengujian');
            }
        });

        $this->actingAs($this->admin);
        $this->withoutExceptionHandling();

        try {
            $this->post(route('admin.pengaturan.kenaikan-semester.store'), ['konfirmasi' => '1']);
            $this->fail('Proses seharusnya gagal.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Kegagalan buatan untuk pengujian', $e->getMessage());
        }

        // Transaksi dibatalkan: tidak ada perubahan setengah jalan
        $this->assertSame(3, $mhs->fresh()->semester_berjalan);
        $this->assertDatabaseCount('kenaikan_semester', 0);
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
            ->assertSee('Jumlah Kelas')
            ->assertDontSee('Kelas Dibuka')
            ->assertViewHas('mahasiswaAktif', 2)
            ->assertViewHas('sudahKrs', 0);
    }

    public function test_laporan_historis_memakai_riwayat_status_bukan_status_terkini(): void
    {
        $lama = $this->buatTahun([
            'tahun_akademik' => '2024/2025', 'semester' => 'Ganjil',
            'tanggal_mulai' => '2024-09-01', 'tanggal_selesai' => '2025-01-31',
        ]);
        $aktif = $this->buatTahun(['status_aktif' => true]);

        // Riwayat ditulis eksplisit sesuai tanggal skenario (bukan dari observer).
        $selaluAktif = $this->buatMahasiswaTanpaRiwayat('Aktif');
        $this->catatRiwayat($selaluAktif, null, 'Aktif', '2024-08-01');

        $cutiSetelahnya = $this->buatMahasiswaTanpaRiwayat('Cuti');      // status terkini Cuti
        $this->catatRiwayat($cutiSetelahnya, null, 'Aktif', '2024-08-01');
        $this->catatRiwayat($cutiSetelahnya, 'Aktif', 'Cuti', '2025-03-01');

        $masukBelakangan = $this->buatMahasiswaTanpaRiwayat('Aktif');
        $this->catatRiwayat($masukBelakangan, null, 'Aktif', '2025-08-01');

        $cutiSaatItu = $this->buatMahasiswaTanpaRiwayat('Aktif');        // status terkini Aktif
        $this->catatRiwayat($cutiSaatItu, null, 'Aktif', '2024-08-01');
        $this->catatRiwayat($cutiSaatItu, 'Aktif', 'Cuti', '2024-10-01');
        $this->catatRiwayat($cutiSaatItu, 'Cuti', 'Aktif', '2025-02-15');

        $this->actingAs($this->admin);

        // Per 31/01/2025: selaluAktif dan cutiSetelahnya Aktif; cutiSaatItu sedang Cuti;
        // masukBelakangan belum ada. Status terkini tidak dipakai.
        $this->get(route('admin.laporan.index', ['tahun_akademik_id' => $lama->id]))
            ->assertOk()
            ->assertViewHas('mahasiswaAktif', 2);

        // Semester aktif (acuan hari ini): selaluAktif, masukBelakangan, cutiSaatItu.
        $this->get(route('admin.laporan.index', ['tahun_akademik_id' => $aktif->id]))
            ->assertOk()
            ->assertViewHas('mahasiswaAktif', 3);
    }

    public function test_laporan_historis_tidak_menghitung_mahasiswa_tanpa_riwayat_pada_tanggal_itu(): void
    {
        $lama = $this->buatTahun([
            'tahun_akademik' => '2024/2025', 'semester' => 'Ganjil',
            'tanggal_mulai' => '2024-09-01', 'tanggal_selesai' => '2025-01-31',
        ]);

        // Status Aktif sekarang, tetapi riwayatnya baru tercatat sejak 2026.
        $mhs = $this->buatMahasiswaTanpaRiwayat('Aktif');
        $this->catatRiwayat($mhs, null, 'Aktif', '2026-12-08');

        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index', ['tahun_akademik_id' => $lama->id]))
            ->assertOk()
            ->assertViewHas('mahasiswaAktif', 0);
    }

    public function test_persentase_krs_dihitung_dari_mahasiswa_aktif_pada_tahun_yang_sama(): void
    {
        $tahun = $this->buatTahun(['status_aktif' => true]);
        $lain = $this->buatTahun([
            'tahun_akademik' => '2025/2026', 'semester' => 'Genap',
            'tanggal_mulai' => '2025-02-01', 'tanggal_selesai' => '2025-06-30',
        ]);

        $a = $this->buatMahasiswa(3);
        $b = $this->buatMahasiswa(3);
        $c = $this->buatMahasiswa(3);
        $d = $this->buatMahasiswa(3);
        $d->update(['status' => 'Cuti']);

        $this->buatKrs($a, $tahun);
        $this->buatKrs($b, $tahun);
        $this->buatKrs($d, $tahun); // Cuti: tidak ikut dihitung
        $this->buatKrs($c, $lain);  // KRS di tahun akademik lain: tidak dihitung

        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index', ['tahun_akademik_id' => $tahun->id]))
            ->assertOk()
            ->assertViewHas('mahasiswaAktif', 3)
            ->assertViewHas('sudahKrs', 2)
            ->assertViewHas('persenKrs', 67);
    }

    public function test_rata_rata_dan_sebaran_nilai_sesuai_filter_laporan(): void
    {
        $tahun = $this->buatTahun(['status_aktif' => true]);
        $lain = $this->buatTahun([
            'tahun_akademik' => '2025/2026', 'semester' => 'Genap',
            'tanggal_mulai' => '2025-02-01', 'tanggal_selesai' => '2025-06-30',
        ]);
        $if = $this->buatProdi();
        $si = $this->buatProdi('SI', 'Sistem Informasi');

        $mhsIf = $this->buatMahasiswa(3, 'Aktif', null, $if);
        $mhsSi = $this->buatMahasiswa(3, 'Aktif', null, $si);

        $kelas = $this->buatKelas($tahun, $if);
        $kelasLain = $this->buatKelas($lain, $if);

        $this->buatNilai($this->buatKrs($mhsIf, $tahun), $kelas, 90, 'A');
        $this->buatNilai($this->buatKrs($mhsSi, $tahun), $kelas, 65, 'C');
        // Nilai di tahun akademik lain tidak boleh ikut terhitung
        $this->buatNilai($this->buatKrs($mhsIf, $lain), $kelasLain, 30, 'E');

        $this->actingAs($this->admin);

        // Semua prodi, tahun terpilih
        $this->get(route('admin.laporan.index', ['tahun_akademik_id' => $tahun->id]))
            ->assertOk()
            ->assertViewHas('totalNilai', 2)
            ->assertViewHas('rataRataNilai', fn ($v) => abs($v - 77.5) < 0.01)
            ->assertViewHas('sebaranNilai', fn ($s) => $s['A'] === 1 && $s['C'] === 1 && $s['E'] === 0);

        // Prodi IF saja
        $this->get(route('admin.laporan.index', ['tahun_akademik_id' => $tahun->id, 'program_studi_id' => $if->id]))
            ->assertViewHas('totalNilai', 1)
            ->assertViewHas('rataRataNilai', fn ($v) => abs($v - 90) < 0.01)
            ->assertViewHas('sebaranNilai', fn ($s) => $s['A'] === 1 && $s['C'] === 0);

        // Prodi SI saja
        $this->get(route('admin.laporan.index', ['tahun_akademik_id' => $tahun->id, 'program_studi_id' => $si->id]))
            ->assertViewHas('totalNilai', 1)
            ->assertViewHas('rataRataNilai', fn ($v) => abs($v - 65) < 0.01)
            ->assertViewHas('sebaranNilai', fn ($s) => $s['C'] === 1 && $s['A'] === 0);
    }

    public function test_parameter_laporan_tidak_valid_ditolak(): void
    {
        $this->buatTahun(['status_aktif' => true]);
        $this->actingAs($this->admin);

        $this->get(route('admin.laporan.index', ['tahun_akademik_id' => 9999]))
            ->assertStatus(422)
            ->assertSee('Tahun akademik yang dipilih tidak ditemukan')
            ->assertViewHas('terpilih', fn ($v) => $v === null);

        $this->get(route('admin.laporan.index', ['program_studi_id' => 9999]))
            ->assertStatus(422)
            ->assertSee('Program studi yang dipilih tidak ditemukan');

        $this->get(route('admin.laporan.index', ['tahun_akademik_id' => 'abc']))
            ->assertStatus(422)
            ->assertSee('Tahun akademik tidak valid');
    }
}