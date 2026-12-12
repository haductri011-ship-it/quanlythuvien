<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();                                // Khóa chính tự tăng (BIGINT UNSIGNED)
            $table->string('name');                      // Tên sản phẩm (VARCHAR 255)
            $table->text('description')->nullable();    // Mô tả chi tiết (TEXT, cho phép NULL)
            $table->decimal('price', 15, 2);            // Đơn giá bán (DECIMAL, tối đa 15 chữ số, 2 số thập phân)
            $table->integer('stock')->default(0);       // Số lượng tồn kho (INT, mặc định = 0)
            $table->timestamps();                       // Tự động quản lý created_at & updated_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
