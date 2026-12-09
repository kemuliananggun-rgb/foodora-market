<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        /*
        |--------------------------------------------------------------------------
        | Normalisasi Email
        |--------------------------------------------------------------------------
        */

        if (is_string($request->input('email'))) {

            $request->merge([
                'email' => Str::lower(
                    trim($request->input('email'))
                ),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validasi Registrasi
        |--------------------------------------------------------------------------
        */

        $rules = [
            'account_type' => [
                'required',
                'in:customer,vendor',
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:' . User::class,
            ],

            'password' => [
                'required',
                'confirmed',
                Rules\Password::defaults(),
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | Validasi Vendor
        |--------------------------------------------------------------------------
        */

        if ($request->input('account_type') === 'vendor') {

            $rules['shop_name'] = [
                'required',
                'string',
                'max:100',
                'unique:shops,name',
            ];

            $rules['city'] = [
                'required',
                'string',
                'max:100',
            ];

            $rules['phone'] = [
                'required',
                'string',
                'max:20',
            ];

            $rules['description'] = [
                'required',
                'string',
                'max:1000',
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Pesan Validasi Bahasa Indonesia
        |--------------------------------------------------------------------------
        */

        $messages = [

            'account_type.required' =>
                'Silakan pilih jenis akun terlebih dahulu.',

            'account_type.in' =>
                'Jenis akun yang dipilih tidak valid.',

            'name.required' =>
                'Nama lengkap wajib diisi.',

            'name.string' =>
                'Nama lengkap harus berupa teks.',

            'name.max' =>
                'Nama lengkap maksimal 255 karakter.',

            'email.required' =>
                'Alamat email wajib diisi.',

            'email.email' =>
                'Format alamat email tidak valid.',

            'email.max' =>
                'Alamat email maksimal 255 karakter.',

            'email.unique' =>
                'Alamat email ini sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.',

            'email.lowercase' =>
                'Alamat email harus menggunakan huruf kecil.',

            'password.required' =>
                'Kata sandi wajib diisi.',

            'password.confirmed' =>
                'Konfirmasi kata sandi tidak sesuai.',

            'password.min' =>
                'Kata sandi minimal :min karakter.',

            'shop_name.required' =>
                'Nama toko wajib diisi.',

            'shop_name.string' =>
                'Nama toko harus berupa teks.',

            'shop_name.max' =>
                'Nama toko maksimal 100 karakter.',

            'shop_name.unique' =>
                'Nama toko sudah digunakan. Silakan gunakan nama toko yang berbeda.',

            'city.required' =>
                'Kota asal toko wajib diisi.',

            'city.string' =>
                'Kota asal toko harus berupa teks.',

            'city.max' =>
                'Nama kota maksimal 100 karakter.',

            'phone.required' =>
                'Nomor WhatsApp toko wajib diisi.',

            'phone.string' =>
                'Nomor WhatsApp tidak valid.',

            'phone.max' =>
                'Nomor WhatsApp maksimal 20 karakter.',

            'description.required' =>
                'Deskripsi toko wajib diisi.',

            'description.string' =>
                'Deskripsi toko harus berupa teks.',

            'description.max' =>
                'Deskripsi toko maksimal 1.000 karakter.',
        ];

        $validated = $request->validate(
            $rules,
            $messages
        );

        /*
        |--------------------------------------------------------------------------
        | Membuat Akun dan Toko
        |--------------------------------------------------------------------------
        */

        $user = DB::transaction(function () use ($validated) {
            $guard = config('auth.defaults.guard');
            $roles = [
                Role::findOrCreate('customer', $guard),
            ];

            if ($validated['account_type'] === 'vendor') {
                $roles[] = Role::findOrCreate('vendor', $guard);
            }

            $newUser = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make(
                    $validated['password']
                ),
            ]);

            if ($validated['account_type'] === 'vendor') {

                $newUser->assignRole($roles);

                $shopSlug = Str::slug(
                    $validated['shop_name']
                );

                if ($shopSlug === '') {
                    $shopSlug = 'toko-kuliner';
                }

                $shopSlug = $shopSlug
                    . '-'
                    . Str::lower(Str::random(8));

                Shop::create([
                    'user_id' => $newUser->id,
                    'name' => $validated['shop_name'],
                    'slug' => $shopSlug,
                    'city' => $validated['city'],
                    'phone' => $validated['phone'],
                    'description' => $validated['description'],
                    'status' => 'pending',
                ]);

            } else {

                $newUser->assignRole($roles);
            }

            return $newUser;
        });

        /*
        |--------------------------------------------------------------------------
        | Login Otomatis
        |--------------------------------------------------------------------------
        */

        Auth::login($user);

        $request->session()->regenerate();

        /*
        |--------------------------------------------------------------------------
        | Mengirim Kode OTP
        |--------------------------------------------------------------------------
        */

        try {

            event(new Registered($user));

        } catch (\Throwable $exception) {

            Log::error('Pengiriman email OTP setelah registrasi gagal.', [
                'user_id' => $user->id,
                'mailer' => config('mail.default'),
                'smtp_host' => config('mail.mailers.smtp.host'),
                'smtp_port' => config('mail.mailers.smtp.port'),
                'exception_class' => get_class($exception),
                'exception_code' => $exception->getCode(),
                'exception_message' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('verification.notice')
                ->with(
                    'error',
                    'Akun berhasil dibuat, tetapi email OTP gagal dikirim melalui SMTP Gmail. Pastikan konfigurasi SMTP dan Gmail App Password benar, lalu kirim ulang kode OTP.'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Redirect Verifikasi OTP
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('verification.notice')
            ->with('status', 'verification-otp-sent');
    }
}
