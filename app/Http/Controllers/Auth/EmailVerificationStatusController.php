<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailVerificationStatusController extends Controller
{
    /**
     * Report whether the authenticated user's email has been verified.
     *
     * Dipakai halaman verifikasi untuk mendeteksi verifikasi yang terjadi
     * di tab/perangkat lain, sehingga tab lama bisa langsung dialihkan.
     */
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'verified' => $request->user()->hasVerifiedEmail(),
        ]);
    }
}
