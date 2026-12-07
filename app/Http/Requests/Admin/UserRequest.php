<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;
use Spatie\Permission\Models\Role;

/** Create / update staff accounts, including role and direct permission assignment. */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target ? $this->user()->can('update', $target) : $this->user()->can('create', User::class);
    }

    public function rules(): array
    {
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($target?->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'password' => $target ? ['nullable'] : ['required', 'confirmed', Password::defaults()],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(Permissions::all())],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $actor = $this->user();
            if ($actor->isSuperAdmin()) {
                return;
            }
            // Only a Super Administrator may grant the Super Administrator role or privileged permissions.
            if ($this->input('role') === User::SUPER_ADMIN) {
                $validator->errors()->add('role', 'Only a Super Administrator can assign this role.');
            }
            $role = Role::query()->where('name', (string) $this->input('role'))->where('guard_name', 'web')->first();
            $requested = array_merge($this->input('permissions', []), $role?->permissions->pluck('name')->all() ?? []);
            if (array_intersect($requested, Permissions::PRIVILEGED)) {
                $validator->errors()->add('permissions', 'You cannot grant privileged permissions (roles, settings, user management or self-approval).');
            }
        }];
    }
}
