<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function manageStatus(User $actor, User $target): Response
    {
        if (! $actor->isSuperAdmin()) {
            return Response::deny('Hanya Super Admin yang dapat mengubah status akun.');
        }

        if ($actor->is($target)) {
            return Response::deny('Anda tidak dapat mengubah status akun Anda sendiri.');
        }

        if ($target->isSuperAdmin()) {
            return Response::deny('Status akun Super Admin tidak dapat diubah dari sini.');
        }

        return Response::allow();
    }
}