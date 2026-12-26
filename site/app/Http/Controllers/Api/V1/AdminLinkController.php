<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdminLoginLink;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The dashboard app's "لوحة الإدارة": a single-use, 60-second link that signs the owner in to the web admin.
 * The app sends the secret in a POST body to /admin/app-login, never in a URL.
 */
class AdminLinkController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isOwner(), 403, __('ops.owner_only'));

        return response()->json([
            'url' => route('admin.app-login'),
            'token' => AdminLoginLink::issue($user),
            'expires_in' => AdminLoginLink::LIFETIME_SECONDS,
        ], 201);
    }
}
