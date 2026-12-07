<?php

namespace App\Http\Middleware\Admin;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->isAdmin()) {
            return ApiResponse::error('Bạn không có quyền truy cập chức năng này.', 403);
        }

        return $next($request);
    }
}
