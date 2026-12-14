<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Every user changes their own password here (superadmins can also reset anyone's under Kelola user). */
class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ], [
            'current_password.current_password' => 'Password saat ini salah.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Ulangi password baru tidak cocok.',
        ], [
            'current_password' => 'password saat ini',
            'password' => 'password baru',
        ]);

        $user = $request->user();
        $user->password = $data['password'];   // hashed by the model cast
        $user->setRememberToken(null);          // "Ingat saya" on other browsers stops working
        $user->save();

        $request->session()->regenerate();

        return redirect()->route('password.edit')->with('success', 'Password berhasil diubah.');
    }
}
