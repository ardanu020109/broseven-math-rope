<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class UtilityController extends Controller
{
    /** Token CSRF segar untuk otorisasi channel WebSocket oleh Echo. */
    public function csrfToken(): JsonResponse
    {
        return response()->json(['token' => csrf_token()]);
    }

    public function ping(): JsonResponse
    {
        return response()->json(['message' => 'pong']);
    }
}