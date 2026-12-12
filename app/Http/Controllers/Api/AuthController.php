<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserDeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Đăng nhập người dùng trên thiết bị cụ thể (Multi-device login)
     * Mỗi thiết bị được cấp riêng một cặp Access Token & Refresh Token mà không bị đè phiên khác.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_id' => ['nullable', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:255'],
            'device_type' => ['nullable', 'string', 'in:desktop,mobile,tablet,api,unknown'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($validated['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'success' => false,
                'message' => "Bạn đã thử đăng nhập quá nhiều lần. Vui lòng thử lại sau {$seconds} giây.",
                'code' => 'RATE_LIMITED',
            ], 429);
        }

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey);

            return response()->json([
                'success' => false,
                'message' => 'Email hoặc mật khẩu không chính xác.',
                'code' => 'INVALID_CREDENTIALS',
            ], 401);
        }

        RateLimiter::clear($throttleKey);

        $userAgent = (string) $request->userAgent();
        $deviceName = $validated['device_name'] ?? $this->detectDeviceName($userAgent);
        $deviceType = $validated['device_type'] ?? $this->detectDeviceType($userAgent);
        $deviceId = $validated['device_id'] ?? (string) Str::uuid();

        // Tạo hoặc cập nhật phiên riêng cho thiết bị này mà không xóa hoặc đè token của thiết bị khác
        $deviceToken = UserDeviceToken::createOrUpdateForDevice($user, [
            'device_id' => $deviceId,
            'device_name' => $deviceName,
            'device_type' => $deviceType,
            'ip_address' => $request->ip(),
            'user_agent' => $userAgent,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Đăng nhập thành công trên {$deviceName} (Đa thiết bị hoạt động song song).",
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'subscription_plan' => $user->subscription_plan,
                'subscription_plan_label' => $user->subscription_plan_label,
                'subscription_expires_at' => $user->subscription_expires_at?->format('Y-m-d H:i:s'),
                'subscription_exp' => $user->subscription_exp,
            ],
            'device' => [
                'id' => $deviceToken->id,
                'device_id' => $deviceToken->device_id,
                'device_name' => $deviceToken->device_name,
                'device_type' => $deviceToken->device_type,
                'ip_address' => $deviceToken->ip_address,
                'last_used_at' => $deviceToken->last_used_at?->toIso8601String(),
            ],
            'tokens' => [
                'token_type' => 'Bearer',
                'access_token' => $deviceToken->access_token,
                'access_token_expires_at' => $deviceToken->access_token_expires_at->toIso8601String(),
                'refresh_token' => $deviceToken->refresh_token,
                'refresh_token_expires_at' => $deviceToken->refresh_token_expires_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Cấp mới Access Token & Refresh Token bằng Refresh Token của thiết bị
     */
    public function refresh(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'refresh_token' => ['required', 'string'],
            'device_id' => ['nullable', 'string'],
        ]);

        $query = UserDeviceToken::where('refresh_token', $validated['refresh_token']);

        if (! empty($validated['device_id'])) {
            $query->where('device_id', $validated['device_id']);
        }

        $deviceToken = $query->first();

        if (! $deviceToken) {
            return response()->json([
                'success' => false,
                'message' => 'Refresh Token không hợp lệ.',
                'code' => 'INVALID_REFRESH_TOKEN',
            ], 401);
        }

        if ($deviceToken->isRefreshTokenExpired()) {
            // Hủy token đã hết hạn
            $deviceToken->delete();

            return response()->json([
                'success' => false,
                'message' => 'Refresh Token đã hết hạn. Vui lòng đăng nhập lại trên thiết bị này.',
                'code' => 'REFRESH_TOKEN_EXPIRED',
            ], 401);
        }

        // Tạo cặp token mới cho phiên thiết bị này
        $deviceToken->rotateTokens();

        return response()->json([
            'success' => true,
            'message' => 'Làm mới phiên đăng nhập thiết bị thành công.',
            'device' => [
                'device_id' => $deviceToken->device_id,
                'device_name' => $deviceToken->device_name,
                'device_type' => $deviceToken->device_type,
            ],
            'tokens' => [
                'token_type' => 'Bearer',
                'access_token' => $deviceToken->access_token,
                'access_token_expires_at' => $deviceToken->access_token_expires_at->toIso8601String(),
                'refresh_token' => $deviceToken->refresh_token,
                'refresh_token_expires_at' => $deviceToken->refresh_token_expires_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Lấy thông tin tài khoản và thiết bị đang gọi API
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        /** @var UserDeviceToken|null $currentDevice */
        $currentDevice = $request->attributes->get('current_device_token');

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'subscription_plan' => $user->subscription_plan,
                'subscription_plan_label' => $user->subscription_plan_label,
                'subscription_expires_at' => $user->subscription_expires_at?->format('Y-m-d H:i:s'),
                'subscription_exp' => $user->subscription_exp,
            ],
            'current_device' => $currentDevice ? [
                'id' => $currentDevice->id,
                'device_id' => $currentDevice->device_id,
                'device_name' => $currentDevice->device_name,
                'device_type' => $currentDevice->device_type,
                'ip_address' => $currentDevice->ip_address,
                'last_used_at' => $currentDevice->last_used_at?->toIso8601String(),
            ] : null,
        ]);
    }

    /**
     * Danh sách tất cả các thiết bị và phiên đang đăng nhập của người dùng
     */
    public function devices(Request $request): JsonResponse
    {
        $user = $request->user();
        /** @var UserDeviceToken|null $currentDevice */
        $currentDevice = $request->attributes->get('current_device_token');

        $devices = $user->deviceTokens()
            ->orderByDesc('last_used_at')
            ->get()
            ->map(function (UserDeviceToken $token) use ($currentDevice) {
                return [
                    'id' => $token->id,
                    'device_id' => $token->device_id,
                    'device_name' => $token->device_name,
                    'device_type' => $token->device_type,
                    'ip_address' => $token->ip_address,
                    'user_agent' => $token->user_agent,
                    'last_used_at' => $token->last_used_at?->toIso8601String(),
                    'created_at' => $token->created_at?->toIso8601String(),
                    'is_current' => $currentDevice && $currentDevice->id === $token->id,
                ];
            });

        return response()->json([
            'success' => true,
            'total_active_devices' => $devices->count(),
            'devices' => $devices,
        ]);
    }

    /**
     * Đăng xuất duy nhất thiết bị hiện tại (Các thiết bị khác vẫn duy trì phiên bình thường)
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var UserDeviceToken|null $currentDevice */
        $currentDevice = $request->attributes->get('current_device_token');

        if ($currentDevice) {
            $currentDevice->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã đăng xuất khỏi thiết bị hiện tại thành công. Các thiết bị khác vẫn được duy trì.',
        ]);
    }

    /**
     * Đăng xuất khỏi tất cả các thiết bị khác (Giữ lại thiết bị hiện tại)
     */
    public function logoutOtherDevices(Request $request): JsonResponse
    {
        $user = $request->user();
        /** @var UserDeviceToken|null $currentDevice */
        $currentDevice = $request->attributes->get('current_device_token');

        $query = $user->deviceTokens();

        if ($currentDevice) {
            $query->where('id', '!=', $currentDevice->id);
        }

        $revokedCount = $query->delete();

        return response()->json([
            'success' => true,
            'message' => "Đã đăng xuất khỏi {$revokedCount} thiết bị khác thành công.",
            'revoked_count' => $revokedCount,
        ]);
    }

    /**
     * Thu hồi quyền truy cập của một thiết bị cụ thể theo ID hoặc Device ID
     */
    public function revokeDevice(Request $request, string $deviceId): JsonResponse
    {
        $user = $request->user();

        $token = $user->deviceTokens()
            ->where(function ($query) use ($deviceId) {
                $query->where('device_id', $deviceId)
                    ->orWhere('id', $deviceId);
            })
            ->first();

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy thiết bị yêu cầu hoặc bạn không có quyền thu hồi.',
            ], 404);
        }

        $deviceName = $token->device_name;
        $token->delete();

        return response()->json([
            'success' => true,
            'message' => "Đã thu hồi phiên đăng nhập của thiết bị \"{$deviceName}\" thành công.",
        ]);
    }

    /**
     * Nhận diện tên thiết bị / trình duyệt thân thiện từ User-Agent
     */
    private function detectDeviceName(string $userAgent): string
    {
        if (empty($userAgent)) {
            return 'API Client';
        }

        if (str_contains($userAgent, 'Postman')) {
            return 'Postman API Client';
        }

        $platform = 'Máy tính';
        if (str_contains($userAgent, 'Windows')) {
            $platform = 'Windows';
        } elseif (str_contains($userAgent, 'Macintosh') || str_contains($userAgent, 'Mac OS')) {
            $platform = 'macOS';
        } elseif (str_contains($userAgent, 'iPhone')) {
            $platform = 'iPhone';
        } elseif (str_contains($userAgent, 'iPad')) {
            $platform = 'iPad';
        } elseif (str_contains($userAgent, 'Android')) {
            $platform = 'Android';
        } elseif (str_contains($userAgent, 'Linux')) {
            $platform = 'Linux';
        }

        $browser = 'Trình duyệt';
        if (str_contains($userAgent, 'Edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($userAgent, 'Chrome/')) {
            $browser = 'Chrome';
        } elseif (str_contains($userAgent, 'Safari/') && ! str_contains($userAgent, 'Chrome/')) {
            $browser = 'Safari';
        } elseif (str_contains($userAgent, 'Firefox/')) {
            $browser = 'Firefox';
        }

        return "{$browser} trên {$platform}";
    }

    /**
     * Nhận diện loại thiết bị từ User-Agent
     */
    private function detectDeviceType(string $userAgent): string
    {
        if (empty($userAgent) || str_contains($userAgent, 'Postman')) {
            return 'api';
        }

        if (str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'Android') && str_contains($userAgent, 'Mobile')) {
            return 'mobile';
        }

        if (str_contains($userAgent, 'iPad') || str_contains($userAgent, 'Tablet')) {
            return 'tablet';
        }

        return 'desktop';
    }
}
