<?php

namespace App\Services\HumanResources;

use App\Models\Employee;
use App\Models\Factory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use Spatie\Permission\Models\Role;
use STS\FilamentImpersonate\Facades\Impersonation;

class CreateEmployee
{
    public static function authorized(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'hr' && Filament::getTenant() instanceof Factory
            && (Filament::auth()->user()?->hasWorkspacePermission('manage_hr') ?? false)
            && ! Impersonation::isImpersonating();
    }

    public function handle(#[SensitiveParameter] array $input): Employee
    {
        abort_unless(self::authorized(), 403);
        $factory = Filament::getTenant();
        foreach (['personnel_number', 'name'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = trim($input[$field]);
            }
        }
        $input['is_active'] ??= true;
        $input['create_account'] ??= false;

        $profile = Validator::make($input, [
            'personnel_number' => ['required', 'string', 'max:60', Rule::unique('employees')->where('factory_id', $factory->id)],
            'name' => ['required', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('factory_id', $factory->id)],
            'hired_on' => ['nullable', 'date_format:Y-m-d'],
            'is_active' => ['required', 'boolean'],
            'create_account' => ['required', 'boolean'],
            'user_id' => [
                'nullable', 'integer', Rule::prohibitedIf((bool) $input['create_account']),
                Rule::exists('factory_panel_accesses', 'user_id')->where('factory_id', $factory->id),
                Rule::unique('employees', 'user_id')->where('factory_id', $factory->id),
            ],
        ])->validate();

        $privateProfile = EmployeePrivateProfile::validated($input);
        $createAccount = (bool) $profile['create_account'];
        unset($profile['create_account']);
        $credentials = null;
        if ($createAccount) {
            if (! $profile['is_active']) {
                throw ValidationException::withMessages(['create_account' => __('employee-account.active_required')]);
            }
            foreach (['account_username', 'account_email'] as $field) {
                if (is_string($input[$field] ?? null)) {
                    $input[$field] = strtolower(trim($input[$field]));
                }
            }
            $credentials = Validator::make($input, [
                'account_username' => ['required', 'string', 'min:3', 'max:80', 'regex:/\A[a-z][a-z0-9._-]*\z/', Rule::unique('users', 'username')],
                'account_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
                'account_password' => [
                    'required', 'string', 'confirmed', Password::min(14)->letters()->numbers(),
                    static function (string $attribute, mixed $value, \Closure $fail): void {
                        if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                            $fail(__('employee-account.password_length'));
                        }
                    },
                ],
                'account_password_confirmation' => ['required', 'string'],
            ], [], [
                'account_username' => __('employee-account.username'),
                'account_email' => __('employee-account.email'),
                'account_password' => __('employee-account.password'),
                'account_password_confirmation' => __('employee-account.password_confirmation'),
            ])->validate();
        }

        try {
            return DB::transaction(function () use ($profile, $credentials, $factory, $privateProfile): Employee {
                $data = $profile;
                if ($credentials !== null) {
                    $role = Role::findOrCreate('hr_employee', 'web');
                    // A misconfigured self-service role must not create privileged accounts.
                    if ($role->permissions()->exists()) {
                        throw ValidationException::withMessages(['create_account' => __('employee-account.role_misconfigured')]);
                    }
                    $user = (new User)->forceFill([
                        'name' => $data['name'],
                        'username' => $credentials['account_username'],
                        'email' => $credentials['account_email'],
                        'password' => $credentials['account_password'],
                        'login_enabled' => true,
                        'uses_temporary_password' => true,
                    ]);
                    $user->save();
                    $user->factoryPanelAccesses()->create([
                        'factory_id' => $factory->id, 'panel_id' => 'hr', 'role_id' => $role->id,
                    ]);
                    $data['user_id'] = $user->id;
                }

                $employee = new Employee([...$data, 'factory_id' => $factory->id]);
                $employee->forceFill(['private_profile' => $privateProfile])->save();

                return $employee;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            // Recover from concurrent submissions without exposing SQL or credentials.
            throw ValidationException::withMessages(['create_account' => __('employee-account.duplicate')]);
        }
    }
}
