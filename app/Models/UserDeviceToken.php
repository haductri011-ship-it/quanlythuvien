<?php

namespace App\Models;

use Database\Factories\UserDeviceTokenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'device_id',
    'device_name',
    'device_type',
    'ip_address',
    'user_agent',
    'access_token',
    'refresh_token',
    'access_token_expires_at',
    'refresh_token_expires_at',
    'last_used_at',
])]
#[Hidden(['access_token', 'refresh_token'])]
class UserDeviceToken extends Model
{
    /** @use HasFactory<UserDeviceTokenFactory> */
    use HasFactory;

    /**
     * Khai báo kiểu ép dữ liệu tự động
     */
    protected function casts(): array
    {
        return [
            'access_token_expires_at' => 'datetime',
            'refresh_token_expires_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * Quan hệ tới tài khoản người dùng sở hữu token
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Kiểm tra Access Token có bị hết hạn hay chưa
     */
    public function isAccessTokenExpired(): bool
    {
        return $this->access_token_expires_at ? $this->access_token_expires_at->isPast() : true;
    }

    /**
     * Kiểm tra Refresh Token có bị hết hạn hay chưa
     */
    public function isRefreshTokenExpired(): bool
    {
        return $this->refresh_token_expires_at ? $this->refresh_token_expires_at->isPast() : true;
    }

    /**
     * Tạo hoặc làm mới bộ token (Access Token & Refresh Token) cho thiết bị cụ thể
     * Thời hạn mặc định: Access Token (30 ngày), Refresh Token (90 ngày)
     */
    public static function createOrUpdateForDevice(User $user, array $deviceData): self
    {
        $deviceId = $deviceData['device_id'] ?? (string) Str::uuid();
        $deviceName = $deviceData['device_name'] ?? 'Thiết bị không xác định';
        $deviceType = $deviceData['device_type'] ?? 'desktop';
        $ipAddress = $deviceData['ip_address'] ?? null;
        $userAgent = $deviceData['user_agent'] ?? null;

        $accessToken = Str::random(64);
        $refreshToken = Str::random(64);

        $accessTokenExpiry = now()->addDays(30);
        $refreshTokenExpiry = now()->addDays(90);

        return static::updateOrCreate(
            [
                'user_id' => $user->id,
                'device_id' => $deviceId,
            ],
            [
                'device_name' => $deviceName,
                'device_type' => $deviceType,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
                'access_token_expires_at' => $accessTokenExpiry,
                'refresh_token_expires_at' => $refreshTokenExpiry,
                'last_used_at' => now(),
            ]
        );
    }

    /**
     * Đổi mới Access Token & Refresh Token khi client gửi Refresh Token hợp lệ
     */
    public function rotateTokens(): self
    {
        $this->update([
            'access_token' => Str::random(64),
            'refresh_token' => Str::random(64),
            'access_token_expires_at' => now()->addDays(30),
            'refresh_token_expires_at' => now()->addDays(90),
            'last_used_at' => now(),
        ]);

        return $this;
    }
}
