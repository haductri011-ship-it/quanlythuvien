<?php

namespace Tests\Feature;

use App\Models\BookRental;
use App\Models\Category;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotBookBadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Product::clearHotBadgesCache();
    }

    public function test_books_have_no_hot_badge_when_no_rentals_exist(): void
    {
        $category = Category::create([
            'name' => 'Văn học',
            'slug' => 'van-hoc',
            'order_index' => 1,
        ]);

        $book = Product::create([
            'category_id' => $category->id,
            'name' => 'Sách Chưa Ai Mượn',
            'price' => 100000,
            'stock' => 10,
        ]);

        $this->assertNull($book->hot_badge);
        $this->assertEmpty(Product::getHotBadgesMap());
    }

    public function test_most_rented_book_this_week_gets_hot_tuan_badge(): void
    {
        $category = Category::create([
            'name' => 'Văn học',
            'slug' => 'van-hoc',
            'order_index' => 1,
        ]);

        $bookA = Product::create([
            'category_id' => $category->id,
            'name' => 'Sách Hot Tuần A',
            'price' => 100000,
            'stock' => 10,
        ]);

        $bookB = Product::create([
            'category_id' => $category->id,
            'name' => 'Sách Ít Mượn B',
            'price' => 100000,
            'stock' => 10,
        ]);

        // Tạo 3 đơn thuê trong tuần cho bookA và 1 đơn cho bookB
        for ($i = 0; $i < 3; $i++) {
            BookRental::create([
                'product_id' => $bookA->id,
                'renter_name' => 'Độc giả '.$i,
                'book_title' => $bookA->name,
                'rental_days' => 2,
                'daily_rate' => 0,
                'total_price' => 0,
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
                'status' => 'Đang mượn',
                'created_at' => now()->startOfWeek()->addHours(2),
            ]);
        }

        BookRental::create([
            'product_id' => $bookB->id,
            'renter_name' => 'Độc giả B',
            'book_title' => $bookB->name,
            'rental_days' => 2,
            'daily_rate' => 0,
            'total_price' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'status' => 'Đang mượn',
            'created_at' => now()->startOfWeek()->addHours(3),
        ]);

        Product::clearHotBadgesCache();

        $this->assertEquals('Hot Tuần', $bookA->fresh()->hot_badge);
    }

    public function test_most_rented_book_this_month_gets_hot_thang_badge(): void
    {
        // Cố định thời điểm hôm nay là giữa tháng (Thứ Năm, 15/10/2026)
        $testDate = Carbon::create(2026, 10, 15, 10, 0, 0);
        Carbon::setTestNow($testDate);

        $category = Category::create([
            'name' => 'Khoa học',
            'slug' => 'khoa-hoc',
            'order_index' => 1,
        ]);

        $bookMonth = Product::create([
            'category_id' => $category->id,
            'name' => 'Sách Quán Quân Tháng',
            'price' => 120000,
            'stock' => 15,
        ]);

        $bookWeek = Product::create([
            'category_id' => $category->id,
            'name' => 'Sách Xu Hướng Tuần',
            'price' => 90000,
            'stock' => 15,
        ]);

        // bookMonth có 10 lượt thuê từ tuần đầu tiên của tháng (trước tuần hiện tại)
        $earlyMonthDate = Carbon::create(2026, 10, 3, 10, 0, 0);
        for ($i = 0; $i < 10; $i++) {
            BookRental::forceCreate([
                'product_id' => $bookMonth->id,
                'renter_name' => 'Độc giả tháng '.$i,
                'book_title' => $bookMonth->name,
                'rental_days' => 3,
                'daily_rate' => 3000,
                'total_price' => 9000,
                'start_date' => $earlyMonthDate->toDateString(),
                'end_date' => $earlyMonthDate->copy()->addDays(3)->toDateString(),
                'status' => 'Đang thuê',
                'created_at' => $earlyMonthDate,
                'updated_at' => $earlyMonthDate,
            ]);
        }

        // bookWeek có 4 lượt thuê trong tuần hiện tại (bắt đầu từ 12/10/2026)
        $currentWeekDate = Carbon::create(2026, 10, 13, 10, 0, 0);
        for ($i = 0; $i < 4; $i++) {
            BookRental::forceCreate([
                'product_id' => $bookWeek->id,
                'renter_name' => 'Độc giả tuần '.$i,
                'book_title' => $bookWeek->name,
                'rental_days' => 2,
                'daily_rate' => 0,
                'total_price' => 0,
                'start_date' => $currentWeekDate->toDateString(),
                'end_date' => $currentWeekDate->copy()->addDays(2)->toDateString(),
                'status' => 'Đang mượn',
                'created_at' => $currentWeekDate->copy()->addHours($i),
                'updated_at' => $currentWeekDate->copy()->addHours($i),
            ]);
        }

        Product::clearHotBadgesCache();

        $this->assertEquals('Hot Tuần', $bookWeek->fresh()->hot_badge);
        $this->assertEquals('Hot Tháng', $bookMonth->fresh()->hot_badge);

        Carbon::setTestNow();
    }

    public function test_badges_reset_after_a_week_and_after_a_month(): void
    {
        $category = Category::create([
            'name' => 'Tiểu thuyết',
            'slug' => 'tieu-thuyet',
            'order_index' => 1,
        ]);

        $book = Product::create([
            'category_id' => $category->id,
            'name' => 'Cuốn Sách Từng Rất Hot',
            'price' => 80000,
            'stock' => 10,
        ]);

        // Cố định thời điểm hiện tại vào giữa tháng
        $baseDate = Carbon::create(2026, 10, 15, 10, 0, 0);
        Carbon::setTestNow($baseDate);

        // Tạo đơn thuê tại tuần này
        BookRental::create([
            'product_id' => $book->id,
            'renter_name' => 'Người đọc',
            'book_title' => $book->name,
            'rental_days' => 2,
            'daily_rate' => 0,
            'total_price' => 0,
            'start_date' => $baseDate->toDateString(),
            'end_date' => $baseDate->copy()->addDays(2)->toDateString(),
            'status' => 'Đang mượn',
            'created_at' => $baseDate,
        ]);

        Product::clearHotBadgesCache();
        $this->assertNotNull($book->fresh()->hot_badge);

        // 1. Sau 1 tuần (chuyển sang tuần kế tiếp) -> Lượt của tuần trước tự động bị loại khỏi tuần này
        Carbon::setTestNow($baseDate->copy()->addWeeks(1)->startOfWeek()->addHours(5));
        Product::clearHotBadgesCache();
        $this->assertNotEquals('Hot Tuần', $book->fresh()->hot_badge);

        // 2. Sau 1 tháng (chuyển sang tháng kế tiếp) -> Lượt của tháng trước tự động bị loại khỏi tháng này
        Carbon::setTestNow($baseDate->copy()->addMonths(1)->startOfMonth()->addDays(2));
        Product::clearHotBadgesCache();
        $this->assertNull($book->fresh()->hot_badge);

        Carbon::setTestNow();
    }

    public function test_dashboard_and_products_index_render_hot_badges_properly(): void
    {
        $category = Category::create([
            'name' => 'Văn học',
            'slug' => 'van-hoc',
            'order_index' => 1,
        ]);

        $bookHot = Product::create([
            'category_id' => $category->id,
            'name' => 'Sách Đang Hot Nhất Tuần Này',
            'price' => 150000,
            'stock' => 10,
        ]);

        BookRental::create([
            'product_id' => $bookHot->id,
            'renter_name' => 'Độc giả VIP',
            'book_title' => $bookHot->name,
            'rental_days' => 3,
            'daily_rate' => 0,
            'total_price' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'Đang mượn',
            'created_at' => now(),
        ]);

        Product::clearHotBadgesCache();

        $responseDashboard = $this->get(route('dashboard'));
        $responseDashboard->assertStatus(200);
        $responseDashboard->assertSee('Hot Tuần');

        $responseCatalog = $this->get(route('products.index'));
        $responseCatalog->assertStatus(200);
        $responseCatalog->assertSee('Hot Tuần');

        $responseDetail = $this->get(route('products.show', $bookHot));
        $responseDetail->assertStatus(200);
        $responseDetail->assertSee('Hot Tuần');
    }
}
