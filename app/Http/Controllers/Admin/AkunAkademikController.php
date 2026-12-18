<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Angkatan, Dosen, Mahasiswa, ProgramStudi, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** CRUD mahasiswa dan dosen beserta akun loginnya. Jenis ditentukan oleh rute. */
class AkunAkademikController extends Controller
{
    private const STATUS = ['Aktif', 'Cuti', 'Lulus', 'Nonaktif'];

    public function create(Request $request)
    {
        [, $model] = $this->jenis($request);

        return $this->form($request, new $model);
    }

    public function edit(Request $request, int $id)
    {
        [, $model] = $this->jenis($request);

        return $this->form($request, $model::findOrFail($id));
    }

    public function store(Request $request)
    {
        [$jenis, $model, $nomor] = $this->jenis($request);
        $data = $this->validasi($request, new $model);

        DB::transaction(function () use ($data, $jenis, $model, $nomor) {
            $user = User::create([
                'username' => $data[$nomor],
                'name' => $data['nama'],
                'password' => $data['password'],
                'role' => $jenis,
            ]);
            unset($data['password']);
            $model::create($data + ['user_id' => $user->id]);
        });

        return redirect()->route('admin.users.index')->with('success', 'Data berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        [$jenis, $model, $nomor] = $this->jenis($request);
        $orang = $model::findOrFail($id);
        $data = $this->validasi($request, $orang);

        DB::transaction(function () use ($data, $orang, $nomor) {
            $akun = ['username' => $data[$nomor], 'name' => $data['nama']];
            if (! empty($data['password'])) {
                $akun['password'] = $data['password'];
            }
            unset($data['password']);
            $orang->user->update($akun);
            $orang->update($data);
        });

        return redirect()->route('admin.users.index')->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id)
    {
        [$jenis, $model] = $this->jenis($request);
        $orang = $model::findOrFail($id);

        $dipakai = $jenis === 'mahasiswa' ? $orang->krs()->exists() : $orang->jadwalKuliah()->exists();

        if ($dipakai) {
            return back()->with('warning', 'Tidak dapat dihapus karena sudah memiliki KRS atau jadwal.');
        }

        // Profil ikut terhapus lewat cascade pada user_id.
        $orang->user->delete();

        return back()->with('success', 'Data berhasil dihapus.');
    }

    private function jenis(Request $request): array
    {
        return $request->routeIs('admin.mahasiswa.*')
            ? ['mahasiswa', Mahasiswa::class, 'nim']
            : ['dosen', Dosen::class, 'nidn'];
    }

    private function form(Request $request, $orang)
    {
        [$jenis, , $nomor] = $this->jenis($request);

        return view('admin.akun-akademik.form', [
            'orang' => $orang,
            'jenis' => $jenis,
            'nomor' => $nomor,
            'prodi' => ProgramStudi::orderBy('nama_prodi')->pluck('nama_prodi', 'id'),
            'angkatan' => Angkatan::orderByDesc('tahun')->pluck('tahun', 'id'),
            'status' => self::STATUS,
        ]);
    }

    private function validasi(Request $request, $orang): array
    {
        [$jenis, , $nomor] = $this->jenis($request);

        $aturan = [
            $nomor => [
                'required', 'string', 'max:20', 'alpha_dash',
                Rule::unique($jenis, $nomor)->ignore($orang->id),
                Rule::unique('users', 'username')->ignore($orang->user_id),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'program_studi_id' => ['required', 'exists:program_studi,id'],
            'password' => [$orang->exists ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ];

        if ($jenis === 'mahasiswa') {
            $aturan += [
                'angkatan_id' => ['required', 'exists:angkatan,id'],
                'kelas_asal' => ['required', 'alpha_num', 'max:5'],
                'semester_berjalan' => ['required', 'integer', 'between:1,14'],
                'status' => ['required', Rule::in(self::STATUS)],
            ];
        }

        return $request->validate($aturan);
    }
}