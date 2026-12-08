<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSellerEmailVerified
{
    /*
    |--------------------------------------------------------------------------
    | Pemeriksaan Verifikasi Email Seller
    |--------------------------------------------------------------------------
    */

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $user = $request->user();

        if (!$user) {

            return redirect()->route('login');
        }

        /*
        |--------------------------------------------------------------------------
        | Pemeriksaan Role
        |--------------------------------------------------------------------------
        */

        abort_unless(
            $user->hasRole('vendor'),
            403
        );

        /*
        |--------------------------------------------------------------------------
        | Email Belum Diverifikasi
        |--------------------------------------------------------------------------
        */

        if (!$user->hasVerifiedEmail()) {

            return redirect()
                ->route('verification.notice');
        }

        /*
        |--------------------------------------------------------------------------
        | Lanjutkan ke Seller Center
        |--------------------------------------------------------------------------
        */

        return $next($request);
    }
}