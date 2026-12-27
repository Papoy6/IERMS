<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function lupa(): View
    {
        return view('auth.lupa');
    }

    /** Selalu menjawab sama agar tidak membocorkan email mana yang terdaftar. */
    public function kirim(Request $r): RedirectResponse
    {
        $r->validate(['email' => ['required', 'email']], ['email.required' => 'Email wajib diisi.', 'email.email' => 'Format email tidak valid.']);
        Password::sendResetLink($r->only('email'));

        return back()->with('ok', 'Jika email terdaftar, tautan untuk mengatur ulang kata sandi sudah dikirim.');
    }

    public function formReset(Request $r, string $token): View
    {
        return view('auth.reset', ['token' => $token, 'email' => $r->query('email')]);
    }

    public function reset(Request $r): RedirectResponse
    {
        $data = $r->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $status = Password::reset($data, function ($user, $password) {
            $user->forceFill(['password' => $password])->setRememberToken(Str::random(60));
            $user->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('ok', 'Kata sandi diperbarui. Silakan masuk.')
            : back()->withErrors(['email' => 'Tautan tidak valid atau sudah kedaluwarsa.']);
    }
}
