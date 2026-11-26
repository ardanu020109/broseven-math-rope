<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WebsiteSettingService;
use Illuminate\Http\JsonResponse;

class PublicSiteController extends Controller
{
    public function __invoke(WebsiteSettingService $settings): JsonResponse
    {
        return response()->json(['data' => $settings->publicPayload()]);
    }
}