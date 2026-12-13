<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublicRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isApi = $this->is('api/register');
        $rules = [
            'name' => ['required', 'string', 'max:'.($isApi ? 100 : 255)],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'referrer' => $isApi ? ['nullable', 'string'] : ['nullable', 'string', 'max:50'],
        ];
        if ($isApi) {
            $rules['message'] = ['nullable', 'string'];
        }
        if ($this->has('password_confirmation')) {
            $rules['password'][] = 'confirmed';
            $rules['password_confirmation'] = ['required', 'string'];
        }

        // Reject privilege/identity/verification attributes, even when supplied as null or arrays.
        // All other unlisted fields are excluded from validated() and never passed to the model.
        foreach ([
            'role', 'roles', 'role_id', 'role_ids', 'is_admin', 'is_superadmin',
            'isAdmin', 'isSuperAdmin', 'admin', 'superadmin', 'permissions',
            'permission_ids', 'privileges', 'abilities', 'email_verified_at',
            'verified_at', 'verified', 'is_verified', 'is_active', 'status',
            'id', 'user_id', 'remember_token',
        ] as $field) {
            $rules[$field] = ['missing'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['*.missing' => __('registration.protected_field')];
    }
}
