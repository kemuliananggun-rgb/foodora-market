<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EmailVerificationNotificationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user()->refresh();

        /*
        |--------------------------------------------------------------------------
        | Email Sudah Terverifikasi
        |--------------------------------------------------------------------------
        */

        if ($user->hasVerifiedEmail()) {

            return redirect()->route('dashboard');
        }

        /*
        |--------------------------------------------------------------------------
        | Jeda Pengiriman OTP
        |--------------------------------------------------------------------------
        */

        if (
            $user->email_otp_sent_at &&
            $user->email_otp_address === $user->email &&
            $user->email_otp_sent_at->gt(now()->subSeconds(60))
        ) {

            return back()->with(
                'error',
                'Silakan tunggu 60 detik sebelum mengirim ulang kode OTP.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Pengiriman Ulang OTP
        |--------------------------------------------------------------------------
        */

        try {

            $user->sendEmailVerificationNotification();

            return back()->with(
                'status',
                'verification-otp-sent'
            );

        } catch (\Throwable $exception) {

            Log::error('Pengiriman ulang email OTP gagal.', [
                'user_id' => $user->id,
                'mailer' => 'otp',
                'exception_class' => get_class($exception),
                'exception_code' => $exception->getCode(),
                'exception_message' => $exception->getMessage(),
            ]);

            return back()->with(
                'error',
                'Email OTP gagal dikirim melalui Brevo. Pastikan BREVO_API_KEY valid dan alamat pengirim telah diverifikasi di Brevo, lalu coba lagi.'
            );
        }
    }
}
