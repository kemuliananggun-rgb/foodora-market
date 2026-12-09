<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, HasRoles;

    /*
    |--------------------------------------------------------------------------
    | Data Pengguna
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_blocked',
        'blocked_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | Data Pengguna yang Disembunyikan
    |--------------------------------------------------------------------------
    */

    protected $hidden = [
        'password',
        'remember_token',
        'email_otp',
        'email_otp_address',
        'email_otp_expires_at',
        'email_otp_sent_at',
        'email_otp_attempts',
    ];

    /*
    |--------------------------------------------------------------------------
    | Tipe Data
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'email_otp_expires_at' => 'datetime',
            'email_otp_sent_at' => 'datetime',
            'email_otp_attempts' => 'integer',
            'is_blocked' => 'boolean',
            'blocked_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Pengiriman Kode OTP Email
    |--------------------------------------------------------------------------
    */

    public function sendEmailVerificationNotification()
    {
        $payload = DB::transaction(function () {

            $user = static::query()
                ->lockForUpdate()
                ->findOrFail($this->id);

            if ($user->hasVerifiedEmail()) {
                return null;
            }

            if (
                $user->email_otp_sent_at &&
                $user->email_otp_address === $user->email &&
                $user->email_otp_sent_at->gt(now()->subSeconds(60))
            ) {
                return null;
            }

            $otp = (string) random_int(100000, 999999);

            $user->forceFill([
                'email_otp' => Hash::make($otp),
                'email_otp_address' => $user->email,
                'email_otp_expires_at' => now()->addMinutes(5),
                'email_otp_sent_at' => now(),
                'email_otp_attempts' => 0,
            ])->save();

            return [
                'otp' => $otp,
                'email' => $user->email,
                'name' => $user->name,
                'hash' => $user->email_otp,
            ];
        });

        if (!$payload) {
            return;
        }

        try {

            Mail::mailer('smtp')->send(
                'emails.verification-otp',
                [
                    'name' => $payload['name'],
                    'otp' => $payload['otp'],
                ],
                function ($message) use ($payload) {

                    $message
                        ->to($payload['email'])
                        ->subject('Kode Verifikasi Email - Foodora Market');
                }
            );

        } catch (\Throwable $exception) {

            static::query()
                ->whereKey($this->id)
                ->where('email_otp', $payload['hash'])
                ->update([
                    'email_otp' => null,
                    'email_otp_address' => null,
                    'email_otp_expires_at' => null,
                    'email_otp_sent_at' => null,
                    'email_otp_attempts' => 0,
                ]);

            throw $exception;
        }

        $this->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Toko Seller
    |--------------------------------------------------------------------------
    */

    public function shop()
    {
        return $this->hasOne(
            Shop::class,
            'user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Keranjang Belanja
    |--------------------------------------------------------------------------
    */

    public function carts()
    {
        return $this->hasMany(
            Cart::class,
            'user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Pesanan Pelanggan
    |--------------------------------------------------------------------------
    */

    public function orders()
    {
        return $this->hasMany(
            Order::class,
            'user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Alamat Pelanggan
    |--------------------------------------------------------------------------
    */

    public function addresses()
    {
        return $this->hasMany(
            UserAddress::class,
            'user_id'
        )
            ->orderByDesc('is_primary')
            ->latest();
    }

    public function complaints()
    {
        return $this->hasMany(
            OrderComplaint::class,
            'user_id'
        );
    }
}
