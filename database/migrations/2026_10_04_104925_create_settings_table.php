<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $defaultSettings = [
            ['key' => 'footer_email', 'value' => 'thuvien@example.com'],
            ['key' => 'footer_phone', 'value' => '(024) 3825 2468'],
            ['key' => 'footer_phone_secondary', 'value' => '0912 345 678'],
            ['key' => 'footer_address', 'value' => 'Số 123 Đường Tri Thức, Phường Bách Khoa, TP. Hà Nội'],
            ['key' => 'footer_opening_hours', 'value' => 'Thứ 2 - Thứ 7: 08:00 - 17:30'],
            ['key' => 'footer_description', 'value' => 'Hệ thống quản lý thư viện hiện đại, hỗ trợ độc giả tra cứu kho sách, quản lý danh mục và thực hiện yêu cầu mượn - trả sách trực tuyến thuận tiện, nhanh chóng.'],
            ['key' => 'footer_copyright', 'value' => 'THƯ VIỆN. Tất cả các quyền được bảo lưu.'],
        ];

        $now = now();
        foreach ($defaultSettings as $setting) {
            DB::table('settings')->insert(array_merge($setting, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
