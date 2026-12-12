<?php

namespace Tests\Feature;

use App\Models\BookRental;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewModulesTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user'): User
    {
        return User::factory()->create([
            'role' => $role,
        ]);
    }

    private function createProduct(array $attributes = []): Product
    {
        $category = Category::firstOrCreate(
            ['slug' => 'van-hoc'],
            ['name' => 'Văn học']
        );

        $price = $attributes['price'] ?? 150000;
        $rentalRate = $attributes['rental_price_per_day'] ?? (int) round($price * 0.03);

        return Product::create(array_merge([
            'name' => 'Cuốn sách mẫu '.uniqid(),
            'author' => 'Tác giả mẫu',
            'description' => 'Mô tả sách mẫu',
            'price' => $price,
            'rental_price_per_day' => $rentalRate,
            'stock' => 10,
            'category_id' => $category->id,
        ], $attributes));
    }

    // 1. Hệ thống Thông báo (Notification Bell)
    public function test_user_can_view_notifications_and_read_them(): void
    {
        $user = $this->createUser();

        $notification = Notification::create([
            'user_id' => $user->id,
            'title' => 'Đơn thuê đã duyệt',
            'message' => 'Sách của bạn đã sẵn sàng được giao.',
            'type' => 'rental',
            'is_read' => false,
        ]);

        // Kiểm tra trả về JSON cho chuông thông báo Header
        $jsonResponse = $this->actingAs($user)->getJson(route('notifications.index'));
        $jsonResponse->assertStatus(200);
        $jsonResponse->assertJsonStructure(['unread_count', 'notifications']);
        $this->assertEquals(1, $jsonResponse->json('unread_count'));

        // Đánh dấu 1 thông báo đã đọc
        $patchResponse = $this->actingAs($user)->patch(route('notifications.read', $notification->id));
        $patchResponse->assertRedirect();
        $this->assertTrue($notification->fresh()->is_read);

        // Tạo thêm thông báo và test đánh dấu tất cả đã đọc
        Notification::create([
            'user_id' => $user->id,
            'title' => 'Thông báo hệ thống',
            'message' => 'Nâng cấp bảo trì định kỳ.',
            'type' => 'system',
            'is_read' => false,
        ]);

        $readAllResponse = $this->actingAs($user)->post(route('notifications.read-all'));
        $readAllResponse->assertRedirect();
        $this->assertEquals(0, Notification::where('user_id', $user->id)->unread()->count());
    }

    // 2. Khu vực Đánh giá & Bình luận sách (Reviews & Ratings)
    public function test_user_can_submit_and_delete_product_review(): void
    {
        $user = $this->createUser();
        $product = $this->createProduct(['price' => 120000]);

        $response = $this->actingAs($user)->post(route('reviews.store'), [
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => 'Cuốn sách cực kỳ bổ ích và bìa sách rất đẹp!',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => 'Cuốn sách cực kỳ bổ ích và bìa sách rất đẹp!',
        ]);

        $review = Review::where('user_id', $user->id)->where('product_id', $product->id)->first();
        $this->assertNotNull($review);

        // Xóa đánh giá
        $deleteResponse = $this->actingAs($user)->delete(route('reviews.destroy', $review->id));
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    // 3. Gia hạn thời gian thuê/mượn trực tuyến
    public function test_user_can_extend_rental_period(): void
    {
        $user = $this->createUser();
        $product = $this->createProduct(['price' => 100000, 'rental_price_per_day' => 3000]);

        $initialEnd = Carbon::today()->addDays(7);
        $rental = BookRental::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'renter_name' => $user->name,
            'renter_phone' => '0987654321',
            'book_title' => $product->name,
            'rental_days' => 7,
            'daily_rate' => 3000,
            'total_price' => 21000,
            'start_date' => Carbon::today()->toDateString(),
            'end_date' => $initialEnd->toDateString(),
            'status' => 'Đang thuê',
        ]);

        $extendResponse = $this->actingAs($user)->patch(route('rentals.extend', $rental->id), [
            'days' => 7,
        ]);

        $extendResponse->assertRedirect();
        $rental->refresh();

        $this->assertEquals(14, $rental->rental_days);
        $this->assertEquals(42000, $rental->total_price);
        $this->assertTrue(Carbon::parse($rental->end_date)->greaterThan($initialEnd));

        // Kiểm tra thông báo tự động được tạo cho người dùng
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $user->id,
        ]);
    }

    // 4. Trang tĩnh Giới thiệu & FAQs
    public function test_about_and_faqs_pages_are_accessible(): void
    {
        $aboutResponse = $this->get(route('about'));
        $aboutResponse->assertStatus(200);
        $aboutResponse->assertSee('Thư viện GenZ');

        $faqsResponse = $this->get(route('faqs'));
        $faqsResponse->assertStatus(200);
        $faqsResponse->assertSee('Câu hỏi thường gặp');
    }

    // 5. Biểu đồ Thống kê doanh thu cho Admin Dashboard
    public function test_admin_dashboard_renders_analytics_and_revenue_data(): void
    {
        $admin = $this->createUser('admin');
        $product = $this->createProduct(['price' => 200000]);

        BookRental::create([
            'user_id' => $admin->id,
            'product_id' => $product->id,
            'renter_name' => $admin->name,
            'renter_phone' => '0987654321',
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 6000,
            'total_price' => 30000,
            'start_date' => Carbon::today()->subDays(5)->toDateString(),
            'end_date' => Carbon::today()->toDateString(),
            'return_date' => Carbon::today()->toDateString(),
            'status' => 'Đã trả',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('adminRevenueChart');
        $response->assertSee('Phân tích Doanh thu');
    }

    // 6. Bộ lọc & Sắp xếp nâng cao ở Kho sách (products.index)
    public function test_products_can_be_filtered_by_price_and_rental_type_and_sorted(): void
    {
        $cheapBook = $this->createProduct([
            'name' => 'Sách Giá Rẻ',
            'price' => 50000,
            'stock' => 5,
        ]);

        $expensiveBook = $this->createProduct([
            'name' => 'Sách Đắt Tiền',
            'price' => 600000,
            'stock' => 5,
        ]);

        // Lọc mức phí thuê dưới 3k
        $responseUnder3k = $this->get(route('products.index', ['price_range' => 'under_3k']));
        $responseUnder3k->assertStatus(200);
        $responseUnder3k->assertSee('Sách Giá Rẻ');
        $responseUnder3k->assertDontSee('Sách Đắt Tiền');

        // Lọc mức phí thuê trên 5k
        $responseOver5k = $this->get(route('products.index', ['price_range' => 'over_5k']));
        $responseOver5k->assertStatus(200);
        $responseOver5k->assertSee('Sách Đắt Tiền');
        $responseOver5k->assertDontSee('Sách Giá Rẻ');

        // Lọc khoảng giá dưới 100k (tương thích ngược)
        $responseUnder100k = $this->get(route('products.index', ['price_range' => 'under_100k']));
        $responseUnder100k->assertStatus(200);
        $responseUnder100k->assertSee('Sách Giá Rẻ');
        $responseUnder100k->assertDontSee('Sách Đắt Tiền');

        // Lọc khoảng giá trên 500k (tương thích ngược)
        $responseOver500k = $this->get(route('products.index', ['price_range' => 'over_500k']));
        $responseOver500k->assertStatus(200);
        $responseOver500k->assertSee('Sách Đắt Tiền');
        $responseOver500k->assertDontSee('Sách Giá Rẻ');

        // Lọc trạng thái sẵn sàng cho thuê
        $outOfStockBook = $this->createProduct([
            'name' => 'Sách Đã Hết',
            'price' => 90000,
            'stock' => 0,
        ]);
        $responseAvailable = $this->get(route('products.index', ['status' => 'available']));
        $responseAvailable->assertStatus(200);
        $responseAvailable->assertDontSee('Sách Đã Hết');

        $responseInStock = $this->get(route('products.index', ['rental_type' => 'in_stock']));
        $responseInStock->assertStatus(200);
        $responseInStock->assertDontSee('Sách Đã Hết');

        // Sắp xếp theo giá tăng dần
        $responseSortPriceAsc = $this->get(route('products.index', ['sort' => 'price_asc']));
        $responseSortPriceAsc->assertStatus(200);
    }
}
