<?php

namespace Tests\Feature;

use App\Models\BookRental;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookReaderTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create([
            'name' => 'Kỹ năng sống',
            'slug' => 'ky-nang-song',
        ]);

        $this->product = Product::create([
            'name' => 'Đắc Nhân Tâm',
            'author' => 'Dale Carnegie',
            'price' => 120000,
            'stock' => 10,
            'category_id' => $this->category->id,
            'description' => 'Cuốn sách nghệ thuật thu phục lòng người.',
        ]);
    }

    /**
     * Khách vãng lai xem trang đọc sách thì thấy giao diện nhưng bị khóa lớp mờ Blur overlay
     */
    public function test_guest_can_view_reader_page_with_access_restriction_overlay(): void
    {
        $response = $this->get(route('products.read', $this->product->id));

        $response->assertStatus(200);
        $response->assertSee('Đắc Nhân Tâm');
        $response->assertSee('Đăng nhập tài khoản Độc giả');
        $response->assertSee('Mục lục');
    }

    /**
     * Người dùng đăng nhập nhưng chưa thuê sách thì thấy thông báo yêu cầu mượn sách
     */
    public function test_user_without_rental_sees_lock_overlay(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('products.read', $this->product->id));

        $response->assertStatus(200);
        $response->assertSee('Đắc Nhân Tâm');
        $response->assertSee('Thuê / Mượn sách ngay');
    }

    /**
     * Độc giả có đơn thuê hết hạn thì thấy thông báo hết hạn và nút Gia hạn ngay
     */
    public function test_user_with_expired_rental_sees_expired_message_and_renew_button(): void
    {
        $user = User::factory()->create();

        BookRental::create([
            'user_id' => $user->id,
            'product_id' => $this->product->id,
            'book_title' => $this->product->name,
            'renter_name' => $user->name,
            'renter_phone' => '0912345678',
            'rental_days' => 7,
            'daily_rate' => 5000,
            'total_price' => 35000,
            'start_date' => now()->subDays(10),
            'end_date' => now()->subDays(3),
            'returned_at' => null,
            'status' => 'renting',
        ]);

        $response = $this->actingAs($user)->get(route('products.read', $this->product->id));

        $response->assertStatus(200);
        $response->assertSee('Thời hạn thuê sách đã hết');
        $response->assertSee('Gia hạn sách ngay');
    }

    /**
     * Độc giả đang thuê sách hợp lệ được toàn quyền đọc sách trực tuyến
     */
    public function test_user_with_active_rental_has_full_reading_access(): void
    {
        $user = User::factory()->create();

        BookRental::create([
            'user_id' => $user->id,
            'product_id' => $this->product->id,
            'book_title' => $this->product->name,
            'renter_name' => $user->name,
            'renter_phone' => '0912345678',
            'rental_days' => 7,
            'daily_rate' => 5000,
            'total_price' => 35000,
            'start_date' => now(),
            'end_date' => now()->addDays(7),
            'returned_at' => null,
            'status' => 'renting',
        ]);

        $response = $this->actingAs($user)->get(route('products.read', $this->product->id));

        $response->assertStatus(200);
        $response->assertSee('Chương 01');
        $response->assertSee('Khởi nguyên & Lời ngỏ gửi Độc giả', false);
        $response->assertDontSee('Thời hạn thuê sách đã hết');
        $response->assertDontSee('Bạn cần mượn sách');
    }

    /**
     * Lưu tiến trình đọc sách qua API Endpoint
     */
    public function test_reader_can_save_reading_progress(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('products.read.progress', $this->product->id), [
            'chapter_id' => 2,
            'current_page' => 5,
            'progress_percent' => 45,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
    }
}
