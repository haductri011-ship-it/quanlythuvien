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
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('description')->constrained('categories')->nullOnDelete();
        });

        // Tự động gán category_id cho các sách mẫu hiện có
        $categories = DB::table('categories')->get()->keyBy('slug');
        if ($categories->isNotEmpty()) {
            $mapping = [
                'Dế Mèn' => $categories->get('van-hoc')?->id ?? $categories->first()->id,
                'PHP' => $categories->get('khoa-hoc')?->id ?? $categories->first()->id,
                'Laravel' => $categories->get('khoa-hoc')?->id ?? $categories->first()->id,
                'Lược Sử Loài Người' => $categories->get('bach-khoa-toan-thu')?->id ?? $categories->get('khoa-hoc')?->id ?? $categories->first()->id,
                'Tư Duy Nhanh' => $categories->get('bach-khoa-toan-thu')?->id ?? $categories->get('khoa-hoc')?->id ?? $categories->first()->id,
            ];

            foreach ($mapping as $keyword => $catId) {
                if ($catId) {
                    DB::table('products')
                        ->where('name', 'like', "%{$keyword}%")
                        ->whereNull('category_id')
                        ->update(['category_id' => $catId]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropColumn('category_id');
        });
    }
};
