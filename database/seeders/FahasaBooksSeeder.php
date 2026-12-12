<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class FahasaBooksSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jsonPath = database_path('data/fahasa_books.json');

        if (! File::exists($jsonPath)) {
            $this->command?->error("File không tồn tại: {$jsonPath}");

            return;
        }

        $jsonContent = File::get($jsonPath);
        $books = json_decode($jsonContent, true);

        if (! is_array($books)) {
            $this->command?->error('Dữ liệu JSON không hợp lệ.');

            return;
        }

        // 1. Khởi tạo / Đồng bộ danh mục chuẩn
        $categoryConfigs = [
            'van-hoc' => ['name' => 'Văn học', 'description' => 'Tác phẩm văn học kinh điển, truyện ngắn và tiểu thuyết chọn lọc.'],
            'tieu-thuyet' => ['name' => 'Tiểu thuyết', 'description' => 'Các thiên tiểu thuyết kinh điển trong và ngoài nước.'],
            'trinh-tham' => ['name' => 'Trinh Thám', 'description' => 'Truyện trinh thám, phá án, ly kỳ và giật gân cuốn hút.'],
            'khoa-hoc-vien-tuong' => ['name' => 'Khoa học viễn tưởng', 'description' => 'Tác phẩm viễn tưởng, không gian, kỳ ảo và tương lai.'],
            'tam-ly-ky-nang-song' => ['name' => 'Tâm lý - Kỹ năng sống', 'description' => 'Phát triển bản thân, kỹ năng giao tiếp, tâm lý học và tư duy tích cực.'],
            'kinh-te-khoi-nghiep' => ['name' => 'Kinh tế & Khởi nghiệp', 'description' => 'Quản trị kinh doanh, đầu tư tài chính, chứng khoán và bài học khởi nghiệp.'],
            'manga-comic' => ['name' => 'Manga - Comic', 'description' => 'Truyện tranh Nhật Bản, Comic và Light Novel hấp dẫn.'],
            'khoa-hoc' => ['name' => 'Khoa học', 'description' => 'Khoa học tự nhiên, vũ trụ học, công nghệ thông tin và lập trình.'],
            'bach-khoa-toan-thu' => ['name' => 'Bách khoa toàn thư', 'description' => 'Tri thức bách khoa, lịch sử, văn hóa và triết học nhân loại.'],
            'boy-love' => ['name' => 'Boy love', 'description' => 'Tác phẩm văn học đam mỹ và tình cảm lãng mạn.'],
        ];

        $categoryMap = [];
        $order = 1;
        foreach ($categoryConfigs as $slug => $data) {
            $cat = Category::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'order_index' => $order++,
                ]
            );
            $categoryMap[$slug] = $cat;
            $categoryMap[$data['name']] = $cat;
        }

        $insertedCount = 0;
        $updatedCount = 0;

        foreach ($books as $b) {
            $name = trim($b['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $catName = trim($b['category'] ?? 'Văn học');
            $catSlug = Str::slug($catName);

            // Tìm category phù hợp
            $cat = $categoryMap[$catName] ?? $categoryMap[$catSlug] ?? null;
            if (! $cat) {
                $cat = Category::where('slug', $catSlug)
                    ->orWhere('name', $catName)
                    ->orWhere('name', 'like', '%'.$catName.'%')
                    ->first();

                if (! $cat) {
                    $cat = Category::create([
                        'name' => $catName,
                        'slug' => $catSlug ?: 'danh-muc-'.time(),
                        'order_index' => $order++,
                    ]);
                }
                $categoryMap[$catName] = $cat;
            }

            $price = (float) ($b['price'] ?? 80000);
            $rentalPrice = isset($b['rental_price_per_day']) && (float) $b['rental_price_per_day'] > 0
                ? (float) $b['rental_price_per_day']
                : round($price * 0.03, -2);

            $stock = isset($b['stock']) ? (int) $b['stock'] : 20;
            $author = $b['author'] ?? null;
            $description = $b['description'] ?? null;
            $image = $b['image_url'] ?? null;

            $product = Product::where('name', $name)->first();

            if (! $product) {
                Product::create([
                    'name' => $name,
                    'author' => $author,
                    'category_id' => $cat->id,
                    'price' => $price,
                    'rental_price_per_day' => $rentalPrice,
                    'stock' => $stock,
                    'description' => $description,
                    'image' => $image,
                ]);
                $insertedCount++;
            } else {
                // Cập nhật thông tin và đồng bộ ảnh gốc từ Fahasa
                $product->update([
                    'author' => $author ?: $product->author,
                    'category_id' => $product->category_id ?: $cat->id,
                    'rental_price_per_day' => $rentalPrice,
                    'description' => $description ?: $product->description,
                    'image' => $image ?: $product->image,
                ]);
                $updatedCount++;
            }
        }

        $totalInDb = Product::count();
        $this->command?->info("Hoàn tất nạp sách Fahasa: Đã thêm mới {$insertedCount} cuốn, cập nhật {$updatedCount} cuốn. Tổng số sách hiện tại: {$totalInDb} cuốn.");
    }
}
