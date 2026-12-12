<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Xử lý và kiểm soát request đi qua Middleware
     *
     * @param  \Closure(\Illuminate\Http\Request):

     * @param  string  ...$roles  Danh sách các vai trò được phép truy cập
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Condition 1: User MUST be authenticated
        // Condition 2: The current account's role MUST be in the allowed $roles list
        if (Auth::check() && in_array(Auth::user()->role, $roles, true)) {
            return $next($request); // Valid -> Allow request to continue to Controller
        }

        // Does not meet conditions -> Block and abort with HTTP 403 Forbidden error
        abort(403, 'Bạn không có quyền truy cập vào trang này.');
    }
}
