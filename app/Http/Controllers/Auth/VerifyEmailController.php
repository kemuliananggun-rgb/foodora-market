<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class VerifyEmailController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        /*
        |--------------------------------------------------------------------------
        | Validasi Input OTP
        |--------------------------------------------------------------------------
        */

        $request->validate([
            'otp' => [
                'required',
                'string',
                'digits:6',
            ],
        ], [
            'otp.required' =>
                'Silakan masukkan kode OTP.',

            'otp.digits' =>
                'Kode OTP harus terdiri dari 6 digit angka.',
        ]);

        $otp = trim((string) $request->input('otp'));

        /*
        |--------------------------------------------------------------------------
        | Pemeriksaan Kode OTP
        |--------------------------------------------------------------------------
        */

        $result = DB::transaction(function () use ($request, $otp) {

            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($request->user()->id);

            if ($user->hasVerifiedEmail()) {
                return 'already-verified';
            }

            if (
                !$user->email_otp ||
                !$user->email_otp_expires_at ||
                $user->email_otp_address !== $user->email
            ) {
                return 'missing';
            }

            if ($user->email_otp_expires_at->lte(now())) {
                return 'expired';
            }

            if ($user->email_otp_attempts >= 5) {
                return 'blocked';
            }

            if (!Hash::check(
                $otp,
                $user->email_otp
            )) {

                $user->increment('email_otp_attempts');

                return $user->email_otp_attempts >= 5
                    ? 'blocked'
                    : 'incorrect';
            }

            /*
            |--------------------------------------------------------------------------
            | Menandai Email Terverifikasi
            |--------------------------------------------------------------------------
            */

            $user->forceFill([
                'email_verified_at' => now(),
                'email_otp' => null,
                'email_otp_address' => null,
                'email_otp_expires_at' => null,
                'email_otp_sent_at' => null,
                'email_otp_attempts' => 0,
            ])->save();

            return 'verified';
        });

        /*
        |--------------------------------------------------------------------------
        | Pesan Kesalahan OTP
        |--------------------------------------------------------------------------
        */

        $messages = [
            'missing' =>
                'Kode OTP belum tersedia. Silakan kirim ulang kode OTP.',

            'expired' =>
                'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode OTP.',

            'blocked' =>
                'Batas percobaan OTP telah tercapai. Silakan minta kode OTP baru.',

            'incorrect' =>
                'Kode OTP yang kamu masukkan salah. Silakan coba kembali.',
        ];

        if (isset($messages[$result])) {

            return back()->withErrors([
                'otp' => $messages[$result],
            ]);
        }

        $user = $request->user()->refresh();

        if ($result === 'verified') {

            event(new Verified($user));
        }

        /*
        |--------------------------------------------------------------------------
        | Status Persetujuan Toko Seller
        |--------------------------------------------------------------------------
        */

        if ($user->hasRole('vendor')) {

            $shop = $user->shop;

            if ($shop) {

                if ($shop->is_suspended) {

                    return redirect()
                        ->route('dashboard')
                        ->with(
                            'error',
                            'Email berhasil diverifikasi, tetapi toko sedang dinonaktifkan oleh administrator.'
                        );
                }

                if ($shop->is_active) {

                    return redirect()
                        ->route('vendor.products.index')
                        ->with(
                            'success',
                            'Email berhasil diverifikasi! Toko kamu sudah aktif dan siap berjualan di Foodora Market.'
                        );
                }
            }

            return redirect()
                ->route('dashboard')
                ->with(
                    'status',
                    $shop
                        ? 'Email berhasil diverifikasi. Pengajuan toko kamu menunggu persetujuan Admin.'
                        : 'Email berhasil diverifikasi. Silakan lengkapi informasi toko kamu.'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Pelanggan dan Administrator
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('dashboard')
            ->with(
                'status',
                'Email berhasil diverifikasi.'
            );
    }
}
