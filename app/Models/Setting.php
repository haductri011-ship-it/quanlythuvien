<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Danh sách giá trị mặc định cho toàn bộ cấu hình hệ thống và footer
     */
    public static function defaultSettings(): array
    {
        return [
            'footer_email' => 'thuvien@example.com',
            'footer_phone' => '(024) 3825 2468',
            'footer_phone_secondary' => '0912 345 678',
            'footer_address' => 'Số 123 Đường Tri Thức, Phường Bách Khoa, TP. Hà Nội',
            'footer_opening_hours' => 'Hệ thống trực tuyến: Mở khóa & đọc online 24/7',
            'footer_description' => 'Nền tảng đọc sách số online 100%, hỗ trợ độc giả tra cứu kho sách phong phú, mở khóa & đọc sách online ngay lập tức 24/7 mọi lúc, mọi nơi.',
            'footer_copyright' => 'THƯ VIỆN. Tất cả các quyền được bảo lưu.',
        ];
    }

    /**
     * Lấy giá trị của một cấu hình theo key
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $all = static::getAll();

        return $all[$key] ?? $default ?? (static::defaultSettings()[$key] ?? null);
    }

    /**
     * Lưu hoặc cập nhật một cấu hình
     */
    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );

        Cache::forget('system_settings');
    }

    /**
     * Lấy toàn bộ cấu hình hệ thống (có cache) và gộp cùng giá trị mặc định
     */
    public static function getAll(): array
    {
        $defaults = static::defaultSettings();

        try {
            if (! Schema::hasTable('settings')) {
                return $defaults;
            }

            $dbSettings = Cache::remember('system_settings', 3600, function () {
                return static::query()->pluck('value', 'key')->toArray();
            });

            return array_merge($defaults, $dbSettings);
        } catch (\Throwable) {
            return $defaults;
        }
    }
}
