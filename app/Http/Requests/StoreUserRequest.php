<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class StoreUserRequest extends FormRequest
{
  public function authorize(): bool
  {
    return $this->user()->hasRole('super admin');
  }

  public function rules(): array
  {
    return [
      'name'             => ['required', 'string', 'max:255'],
      'email'            => ['required', 'email', 'max:255', 'unique:users,email'],
      'password'         => ['required', 'confirmed', Password::defaults()],
      'role'             => ['required', 'string', 'in:' . Role::pluck('name')->implode(',')],
      'tenant_branch_id' => ['required_unless:role,super admin', 'nullable', 'exists:tenant_branches,id'],
    ];
  }
}