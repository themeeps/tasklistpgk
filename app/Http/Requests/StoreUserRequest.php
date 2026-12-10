<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** A superadmin creating an account in "Kelola user". */
class StoreUserRequest extends FormRequest
{
    /** Access is checked by the route's "can:manage-users" middleware. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['username' => mb_strtolower(trim((string) $this->input('username')))]);
    }

    public function rules(): array
    {
        return self::accountRules() + [
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    /**
     * Shared with UpdateUserRequest and the user:create command so every path validates the same way.
     * Pass the edited user to let them keep their own username/email.
     */
    public static function accountRules(?User $ignore = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_.]+$/', Rule::unique('users', 'username')->ignore($ignore)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignore)],
        ];
    }

    public static function accountMessages(): array
    {
        return [
            'username.regex' => 'Username hanya boleh huruf kecil, angka, titik, dan garis bawah (_).',
            'username.unique' => 'Username ini sudah dipakai.',
            'email.unique' => 'Email ini sudah dipakai.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Ulangi password tidak cocok.',
        ];
    }

    public function messages(): array
    {
        return self::accountMessages();
    }
}
