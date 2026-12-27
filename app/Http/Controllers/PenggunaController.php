<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Instansi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(): View
    {
        return view('pengguna.index', ['users' => User::with('role', 'instansi')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('pengguna.form', $this->data(new User(['is_active' => true])));
    }

    public function store(Request $r): RedirectResponse
    {
        $data = $this->validasi($r);
        $data['is_active'] = $r->boolean('is_active');
        $data['instansi_id'] = $this->instansiUntukPeran($data);

        $user = User::create($data);   // kata sandi di-hash otomatis oleh cast 'hashed'

        return redirect()->route('pengguna.index')->with('ok', "Akun {$user->name} dibuat.");
    }

    public function edit(User $user): View
    {
        return view('pengguna.form', $this->data($user));
    }

    public function update(Request $r, User $user): RedirectResponse
    {
        $data = $this->validasi($r, $user);
        $data['is_active'] = $r->boolean('is_active');
        $data['instansi_id'] = $this->instansiUntukPeran($data);

        if ($user->is($r->user())) {
            $peranBaru = Role::find($data['role_id']);
            if ($peranBaru?->kode !== 'super_admin') {
                return back()->withInput()->with('galat', 'Anda tidak dapat mengubah peran akun Anda sendiri dari Super Admin.');
            }
            $data['is_active'] = true;
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('pengguna.index')->with('ok', "Akun {$user->name} diperbarui.");
    }

    public function aktif(Request $r, User $user): RedirectResponse
    {
        if ($user->is($r->user())) {
            return back()->with('galat', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('ok', "Akun {$user->name} sekarang ".($user->is_active ? 'aktif' : 'nonaktif').'.');
    }

    /** Membuat kata sandi sementara baru. Ditampilkan sekali di layar dan tidak disimpan dalam bentuk asli. */
    public function reset(User $user): RedirectResponse
    {
        $sementara = Str::password(12, symbols: false);
        $user->update(['password' => $sementara]);
        AuditLog::catat('kata_sandi_direset', $user);

        return back()->with('ok', "Kata sandi sementara untuk {$user->name}: {$sementara} (catat sekarang, tidak akan ditampilkan lagi).");
    }

    private function data(User $user): array
    {
        return [
            'user' => $user,
            'roles' => Role::orderBy('id')->get(),
            'instansis' => Instansi::orderBy('nama')->get(),
        ];
    }

    private function validasi(Request $r, ?User $user = null): array
    {
        $kodePeran = Role::find($r->input('role_id'))?->kode;
        $perluInstansi = ! in_array($kodePeran, ['super_admin', 'admin_pusat'], true);

        return $r->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role_id' => ['required', 'exists:roles,id'],
            'instansi_id' => [$perluInstansi ? 'required' : 'nullable', 'exists:instansis,id'],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'instansi_id.required' => 'Peran ini harus dihubungkan ke sebuah instansi.',
            'password.required' => 'Kata sandi wajib diisi untuk akun baru.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);
    }

    /** Super Admin dan Admin Pusat tidak terikat instansi. */
    private function instansiUntukPeran(array $data): ?int
    {
        $kode = Role::find($data['role_id'])?->kode;

        return in_array($kode, ['super_admin', 'admin_pusat'], true) ? null : ($data['instansi_id'] ?? null);
    }
}
