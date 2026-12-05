<?php

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class InitialPasswordController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        return $request->user()->uses_temporary_password
            ? view('auth.initial-password', ['continueUrl' => $request->session()->get('initial_password_continue', route('panel-switch'))])
            : redirect()->route('panel-switch');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->uses_temporary_password) {
            return redirect()->route('panel-switch');
        }

        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:72'],
            'password' => [
                'required', 'string', 'confirmed', 'different:current_password', Password::min(12),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && str_contains($value, chr(0))) {
                        $fail(__('initial-password.invalid'));
                    }
                    if (is_string($value) && strlen($value) > 72) {
                        $fail(__('initial-password.too_long'));
                    }
                },
            ],
        ], [], [
            'current_password' => __('initial-password.current'),
            'password' => __('initial-password.new'),
        ]);

        DB::transaction(function () use ($user, $data): void {
            $account = User::query()->lockForUpdate()->findOrFail($user->getKey());
            if (! $account->login_enabled || ! $account->uses_temporary_password
                || ! Hash::check($data['current_password'], $account->password)
                || Hash::check($data['password'], $account->password)) {
                throw ValidationException::withMessages([
                    'current_password' => __('initial-password.incorrect'),
                ]);
            }

            $account->forceFill(['password' => $data['password'], 'uses_temporary_password' => false]);
            $account->setRememberToken(null);
            $account->save();
        }, attempts: 3);

        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('filament.admin.auth.login')->with('initial_password_changed', true);
    }
}
