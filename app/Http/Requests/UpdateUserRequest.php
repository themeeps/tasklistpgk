<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** A superadmin editing an account in "Kelola user". */
class UpdateUserRequest extends FormRequest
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
        return StoreUserRequest::accountRules($this->route('user')) + [
            // The form leaves role out when a superadmin edits themselves; the controller ignores it then.
            'role' => ['sometimes', 'required', Rule::enum(UserRole::class)],
            // Blank keeps the current password.
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return StoreUserRequest::accountMessages();
    }
}
