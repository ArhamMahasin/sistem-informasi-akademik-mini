<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Menampilkan daftar akun pengguna.
     */
    public function index(Request $request)
    {
        $query = User::with(['mahasiswa', 'dosen']);

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        $users = $query->latest()->paginate(10)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    /**
     * Menampilkan formulir tambah akun Admin.
     */
    public function create()
    {
        return view('admin.users.create');
    }

    /**
     * Membuat akun Admin baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:255',
                'unique:users,username',
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
            ],
        ]);

        // Akun dari menu ini hanya boleh menjadi Admin.
        $validated['role'] = 'admin';

        User::create($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun Admin berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir edit akun.
     */
    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Memperbarui username, email, dan password akun.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => [
                'nullable',
                'string',
                'min:8',
            ],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    /**
     * Mereset password akun pengguna.
     */
    public function resetPassword(Request $request, User $user)
    {
        $validated = $request->validateWithBag('resetPassword', [
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        $user->update([
            'password' => $validated['password'],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Password untuk {$user->username} berhasil direset.");
    }

    /**
     * Menampilkan profil akun yang sedang login.
     */
    public function profile(Request $request)
    {
        $user = $request->user();

        abort_if(!$user, 404, 'Data pengguna tidak ditemukan.');

        return view('admin.users.profile', compact('user'));
    }

    /**
     * Memperbarui profil akun yang sedang login.
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        abort_if(!$user, 404, 'Data pengguna tidak ditemukan.');

        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'current_password' => ['exclude_without:password', 'required', 'current_password'],
            'password' => [
                'nullable',
                'string',
                'min:8',
            ],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        unset($validated['current_password']);

        $user->update($validated);

        return redirect()
            ->route('admin.users.profile')
            ->with('success', 'Profil pengguna berhasil diperbarui.');
    }

    /**
     * Menghapus akun pengguna dengan perlindungan data akademik.
     */
    public function destroy(Request $request, User $user)
    {
        // Akun yang sedang digunakan tidak boleh dihapus.
        if ($request->user()?->id === $user->id) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }

        // Akun yang masih terhubung dengan data akademik tidak boleh dihapus.
        if ($user->mahasiswa()->exists() || $user->dosen()->exists()) {
            return redirect()
                ->route('admin.users.index')
                ->with(
                    'error',
                    'Akun ini masih terhubung dengan data akademik. Hapus atau kelola data akademiknya melalui menu terkait.'
                );
        }

        // Admin terakhir tidak boleh dihapus.
        if (
            $user->role === 'admin'
            && User::where('role', 'admin')->count() <= 1
        ) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Akun Admin terakhir tidak dapat dihapus.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }
}