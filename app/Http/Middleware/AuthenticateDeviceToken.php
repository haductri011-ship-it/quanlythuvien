<?php

namespace App\Http\Middleware;

use App\Models\UserDeviceToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDeviceToken
{
    /**
     * Xác thực request API qua Bearer Access Token của từng thiết bị
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Yêu cầu Bearer Access Token để truy cập.',
                'code' => 'UNAUTHORIZED',
            ], 401);
        }

        $deviceToken = UserDeviceToken::with('user')->where('access_token', $token)->first();

        if (! $deviceToken) {
            return response()->json([
                'success' => false,
                'message' => 'Token xác thực không hợp lệ hoặc đã bị hủy.',
                'code' => 'INVALID_TOKEN',
            ], 401);
        }

        if ($deviceToken->isAccessTokenExpired()) {
            return response()->json([
                'success' => false,
                'message' => 'Access Token đã hết hạn. Vui lòng sử dụng Refresh Token để cấp lại token mới.',
                'code' => 'TOKEN_EXPIRED',
            ], 401);
        }

        // Cập nhật thông tin truy cập gần nhất của thiết bị
        $deviceToken->update([
            'last_used_at' => now(),
            'ip_address' => $request->ip(),
        ]);

        // Đặt người dùng hiện tại vào Auth guard
        Auth::setUser($deviceToken->user);
        $request->setUserResolver(fn () => $deviceToken->user);
        $request->attributes->set('current_device_token', $deviceToken);

        return $next($request);
    }
}
