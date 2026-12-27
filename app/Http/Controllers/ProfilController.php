<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function edit(Request $r): View
    {
        return view('profil.edit', ['user' => $r->user()->load('role', 'instansi')]);
    }

    public function update(Request $r): RedirectResponse
    {
        $data = $r->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'current_password' => ['required_with:password', 'current_password'],
        ], [
            'current_password.required_with' => 'Isi kata sandi saat ini untuk mengganti kata sandi.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
        ]);

        $perubahan = ['name' => $data['name']];
        if (! empty($data['password'])) {
            $perubahan['password'] = $data['password'];
        }
        $r->user()->update($perubahan);

        return back()->with('ok', 'Profil diperbarui.');
    }
}
