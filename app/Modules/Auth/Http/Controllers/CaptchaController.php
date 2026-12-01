<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Modules\Auth\Support\SazehAuthBridge;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class CaptchaController extends Controller
{
    public function refresh(): JsonResponse
    {
        $issued = SazehAuthBridge::issueCaptcha();

        return response()
            ->json([
                'ok' => true,
                'svg' => $issued['svg'],
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function csrfToken(): JsonResponse
    {
        return response()
            ->json([
                'ok' => true,
                'token' => csrf_token(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
