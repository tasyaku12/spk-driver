<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $loginInput = trim((string) $this->input('email'));
        $password = (string) $this->input('password');

        $user = null;

        // 1. Cari berdasarkan No. HP di tabel users
        $user = \App\Models\User::where('no_hp', $loginInput)->first();

        // 2. Jika belum ketemu, cari berdasarkan No. HP di tabel drivers
        if (! $user) {
            $driver = \App\Models\Driver::where('no_hp', $loginInput)->first();
            if ($driver && $driver->user) {
                $user = $driver->user;
            }
        }

        // 3. Jika format email, cari berdasarkan email
        if (! $user && filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
            $user = \App\Models\User::where('email', $loginInput)->first();
            if (! $user && $loginInput === 'admin@gmail.com') {
                $user = \App\Models\User::where('email', 'admin.blitz@gmail.com')->first();
            }
        }

        // 4. Fallback: ID kode driver (D001, dst)
        if (! $user) {
            $driver = \App\Models\Driver::where('kode', $loginInput)->first();
            if ($driver && $driver->user) {
                $user = $driver->user;
            }
        }

        // 5. Fallback langsung email username
        if (! $user) {
            $user = \App\Models\User::where('email', $loginInput)->first();
        }

        if (! $user || ! \Illuminate\Support\Facades\Hash::check($password, $user->password)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        Auth::login($user, $this->boolean('remember'));
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->input('email')).'|'.$this->ip());
    }
}
