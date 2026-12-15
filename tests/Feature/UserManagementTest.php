<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Admin dapat membuka daftar akun pengguna.
     */
    public function test_admin_can_open_user_index(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertViewIs('admin.users.index');
    }

    /**
     * Pengguna yang belum login tidak dapat membuka manajemen akun.
     */
    public function test_guest_cannot_access_user_management(): void
    {
        $this->get(route('admin.users.index'))
            ->assertRedirect(route('login'));

        $this->get(route('admin.users.create'))
            ->assertRedirect(route('login'));
    }

    /**
     * Dosen tidak dapat membuka manajemen akun Admin.
     */
    public function test_dosen_cannot_access_user_management(): void
    {
        $dosen = User::factory()->dosen()->create();

        $this->actingAs($dosen)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    /**
     * Mahasiswa tidak dapat membuka manajemen akun Admin.
     */
    public function test_mahasiswa_cannot_access_user_management(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->actingAs($mahasiswa)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    /**
     * Admin dapat membuat akun Admin baru.
     */
    public function test_admin_can_create_another_admin_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'username' => 'admin_baru',
                'email' => 'adminbaru@example.com',
                'password' => 'password123',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'username' => 'admin_baru',
            'email' => 'adminbaru@example.com',
            'role' => 'admin',
        ]);

        $user = User::where('username', 'admin_baru')->firstOrFail();

        $this->assertTrue(
            Hash::check('password123', $user->password)
        );
    }

    /**
     * Akun yang dibuat melalui menu Akun Pengguna selalu memiliki role Admin.
     */
    public function test_new_account_role_is_always_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'username' => 'akun_admin',
                'email' => null,
                'password' => 'password123',
                'role' => 'mahasiswa',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'username' => 'akun_admin',
            'role' => 'admin',
        ]);
    }

    /**
     * Login menggunakan username dan password.
     */
    public function test_user_can_login_using_username(): void
    {
        User::factory()->admin()->create([
            'username' => 'admin_login',
            'password' => 'password123',
        ]);

        $this->post(route('login.process'), [
            'username' => 'admin_login',
            'password' => 'password123',
        ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    /**
     * Login gagal jika password salah.
     */
    public function test_login_fails_with_incorrect_password(): void
    {
        User::factory()->admin()->create([
            'username' => 'admin_login',
            'password' => 'password123',
        ]);

        $this->from(route('login'))
            ->post(route('login.process'), [
                'username' => 'admin_login',
                'password' => 'password_salah',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    /**
     * Pengguna dapat logout.
     */
    public function test_authenticated_user_can_logout(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    /**
     * Admin dapat membuka profil akunnya sendiri.
     */
    public function test_admin_can_open_own_profile(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.users.profile'))
            ->assertOk()
            ->assertViewIs('admin.users.profile');
    }

    /**
     * Perubahan profil hanya memperbarui akun yang sedang login.
     */
    public function test_profile_update_only_updates_authenticated_user(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'admin_lama',
        ]);

        $otherAdmin = User::factory()->admin()->create([
            'username' => 'admin_lain',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.profile.update'), [
                'username' => 'admin_baru',
                'email' => 'adminbaru@example.com',
                'password' => '',
            ])
            ->assertRedirect(route('admin.users.profile'));

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'username' => 'admin_baru',
            'email' => 'adminbaru@example.com',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $otherAdmin->id,
            'username' => 'admin_lain',
        ]);
    }

    /**
     * Admin tidak dapat menghapus akun yang sedang digunakan.
     */
    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
        ]);
    }

    /**
     * Akun yang terhubung dengan data Mahasiswa tidak dapat dihapus.
     */
    public function test_admin_cannot_delete_user_linked_to_mahasiswa(): void
    {
        $admin = User::factory()->admin()->create();

        $programStudi = \App\Models\ProgramStudi::create([
            'kode_prodi' => 'IF',
            'nama_prodi' => 'Teknik Informatika',
        ]);

        $angkatan = \App\Models\Angkatan::create([
            'tahun' => 2026,
        ]);

        $mahasiswaUser = User::factory()->mahasiswa()->create();

        Mahasiswa::create([
            'user_id' => $mahasiswaUser->id,
            'nim' => '1234567890',
            'nama' => 'Mahasiswa Pengujian',
            'program_studi_id' => $programStudi->id,
            'angkatan_id' => $angkatan->id,
            'kelas_asal' => 'A',
            'semester_berjalan' => 1,
            'status' => 'Aktif',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $mahasiswaUser))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $mahasiswaUser->id,
        ]);

        $this->assertDatabaseHas('mahasiswa', [
            'user_id' => $mahasiswaUser->id,
        ]);
    }

    /**
     * Akun yang terhubung dengan data Dosen tidak dapat dihapus.
     */
    public function test_admin_cannot_delete_user_linked_to_dosen(): void
    {
        $admin = User::factory()->admin()->create();

        $programStudi = \App\Models\ProgramStudi::create([
            'kode_prodi' => 'IF',
            'nama_prodi' => 'Teknik Informatika',
        ]);

        $dosenUser = User::factory()->dosen()->create();

        Dosen::create([
            'user_id' => $dosenUser->id,
            'nidn' => '0123456789',
            'nama' => 'Dosen Pengujian',
            'program_studi_id' => $programStudi->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $dosenUser))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $dosenUser->id,
        ]);

        $this->assertDatabaseHas('dosen', [
            'user_id' => $dosenUser->id,
        ]);
    }

    /**
     * Admin dapat menghapus akun yang tidak terhubung dengan data akademik.
     */
    public function test_admin_can_delete_unlinked_user(): void
    {
        $admin = User::factory()->admin()->create();

        $targetUser = User::factory()->mahasiswa()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $targetUser))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', [
            'id' => $targetUser->id,
        ]);
    }
}
