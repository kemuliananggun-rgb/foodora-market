<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'password' => ['required', 'string'],
            'login_intent' => ['nullable', 'string', 'in:customer,vendor'],
        ];
    }

    /**
     * Get the validation messages for the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Alamat email wajib diisi.',
            'email.string' => 'Alamat email tidak valid.',
            'email.email' => 'Masukkan alamat email dengan format yang valid.',
            'email.max' => 'Alamat email maksimal 255 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Kata sandi tidak valid.',
            'login_intent.in' => 'Pilihan jenis akun tidak valid.',
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());
            RateLimiter::hit($this->ipThrottleKey());

            Log::warning('Login gagal.', [
                'email' => Str::lower($this->string('email')->toString()),
                'ip' => $this->ip(),
            ]);

            throw ValidationException::withMessages([
                'email' => 'Alamat email atau kata sandi tidak sesuai.',
            ]);
        }

        if (Auth::user()?->is_blocked) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Akun Anda tidak aktif karena diblokir oleh administrator.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear($this->ipThrottleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $limitedKey = null;

        if (RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            $limitedKey = $this->throttleKey();
        } elseif (RateLimiter::tooManyAttempts($this->ipThrottleKey(), 10)) {
            $limitedKey = $this->ipThrottleKey();
        }

        if ($limitedKey === null) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($limitedKey);

        throw ValidationException::withMessages([
            'email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate('login:email|'.Str::lower($this->string('email')).'|'.$this->ip());
    }

    /**
     * Get the per-IP rate limiting throttle key.
     */
    public function ipThrottleKey(): string
    {
        return 'login:ip|'.$this->ip();
    }
}
