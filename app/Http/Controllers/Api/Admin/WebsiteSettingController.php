<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateWebsiteSettingsRequest;
use App\Http\Requests\Admin\UploadSettingImageRequest;
use App\Services\WebsiteSettingService;
use Illuminate\Http\JsonResponse;

class WebsiteSettingController extends Controller
{
    public function show(WebsiteSettingService $service): JsonResponse
    {
        return response()->json(['data' => $service->all()]);
    }

    public function update(UpdateWebsiteSettingsRequest $request, WebsiteSettingService $service): JsonResponse
    {
        return response()->json([
            'data' => $service->update($request->validated()),
            'message' => 'Pengaturan website berhasil disimpan.',
        ]);
    }

    public function uploadImage(UploadSettingImageRequest $request, string $key, WebsiteSettingService $service): JsonResponse
    {
        return response()->json([
            'data' => $service->storeImage($key, $request->file('image')),
            'message' => 'Gambar berhasil diunggah.',
        ]);
    }

    public function deleteImage(string $key, WebsiteSettingService $service): JsonResponse
    {
        return response()->json([
            'data' => $service->removeImage($key),
            'message' => 'Gambar dihapus.',
        ]);
    }
}