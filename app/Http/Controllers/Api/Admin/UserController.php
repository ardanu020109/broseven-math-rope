<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListUsersRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(ListUsersRequest $request, UserManagementService $service): AnonymousResourceCollection
    {
        return AdminUserResource::collection($service->paginate($request->validated()));
    }

    public function show(User $user): AdminUserResource
    {
        return new AdminUserResource($user->load('gameStatistic'));
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user, UserManagementService $service): JsonResponse
    {
        Gate::authorize('manageStatus', $user);

        $updated = $service->setStatus($user, $request->boolean('is_active'));

        return (new AdminUserResource($updated->load('gameStatistic')))
            ->additional([
                'message' => $updated->is_active
                    ? 'Akun berhasil diaktifkan.'
                    : 'Akun dinonaktifkan dan sesi aktifnya dihentikan.',
            ])
            ->response();
    }
}