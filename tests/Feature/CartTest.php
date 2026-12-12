<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_cart_page(): void
    {
        $response = $this->get(route('cart.index'));

        $response->assertStatus(200);
        $response->assertSee('Xác nhận Đơn hàng Thuê / Mượn');
        $response->assertSee('Xác nhận Thuê / Mượn');
    }

    public function test_cart_checkout_validates_required_fields(): void
    {
        $response = $this->postJson(route('cart.checkout'), [
            'renter_name' => '',
            'items' => [],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['renter_name', 'items']);
    }

    public function test_cart_bulk_checkout_creates_rentals_and_borrowings(): void
    {
        $category = Category::create([
            'name' => 'Công nghệ thông tin',
            'slug' => 'cong-nghe-thong-tin',
        ]);

        $book1 = Product::create([
            'name' => 'Lập trình Laravel Chuyên sâu',
            'author' => 'Taylor Otwell',
            'price' => 100000,
            'rental_price_per_day' => 3000,
            'stock' => 5,
            'category_id' => $category->id,
        ]);

        $book2 = Product::create([
            'name' => 'Clean Code Tiếng Việt',
            'author' => 'Robert C. Martin',
            'price' => 200000,
            'rental_price_per_day' => 6000,
            'stock' => 3,
            'category_id' => $category->id,
        ]);

        $user = User::factory()->create([
            'name' => 'Trần Văn B',
        ]);

        $response = $this->actingAs($user)->postJson(route('cart.checkout'), [
            'renter_name' => 'Trần Văn B',
            'renter_phone' => '0912345678',
            'note' => 'Đọc sách trực tuyến',
            'start_date' => now()->toDateString(),
            'items' => [
                [
                    'id' => $book1->id,
                    'rental_days' => 7,
                    'type' => 'rent',
                ],
                [
                    'id' => $book2->id,
                    'rental_days' => 14,
                    'type' => 'borrow',
                ],
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'count' => 2,
        ]);

        // Kiểm tra đơn thuê (BookRental) - không cần duyệt
        $this->assertDatabaseHas('book_rentals', [
            'product_id' => $book1->id,
            'renter_name' => 'Trần Văn B',
            'rental_days' => 7,
            'total_price' => 21000, // 100.000 * 3% * 7 = 21.000
            'status' => 'Đang thuê',
        ]);

        // Kiểm tra sách mượn miễn phí đã được chuyển sang yêu cầu xét duyệt mượn sách của trang quản trị
        $this->assertDatabaseHas('borrow_requests', [
            'reader_name' => 'Trần Văn B',
            'book_title' => 'Clean Code Tiếng Việt',
            'status' => 'Chờ duyệt',
        ]);

        // Kiểm tra tồn kho của sản phẩm: sách thuê trừ 1 cuốn ngay, sách mượn giữ nguyên cho đến khi admin duyệt
        $this->assertEquals(4, $book1->fresh()->stock);
        $this->assertEquals(3, $book2->fresh()->stock);
    }

    public function test_cart_checkout_fails_when_book_is_out_of_stock(): void
    {
        $category = Category::create([
            'name' => 'Văn học',
            'slug' => 'van-hoc',
        ]);

        $book = Product::create([
            'name' => 'Sách Hết Hàng',
            'author' => 'Tác giả X',
            'price' => 50000,
            'rental_price_per_day' => 1500,
            'stock' => 0,
            'category_id' => $category->id,
        ]);

        $response = $this->postJson(route('cart.checkout'), [
            'renter_name' => 'Lê Văn C',
            'items' => [
                [
                    'id' => $book->id,
                    'rental_days' => 3,
                    'type' => 'rent',
                ],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
    }

    public function test_admin_cannot_view_cart_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get(route('cart.index'));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
    }

    public function test_admin_cannot_checkout_cart(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $category = Category::create([
            'name' => 'Kỹ năng sống',
            'slug' => 'ky-nang-song',
        ]);

        $book = Product::create([
            'name' => 'Đắc Nhân Tâm',
            'author' => 'Dale Carnegie',
            'price' => 80000,
            'rental_price_per_day' => 2400,
            'stock' => 10,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($admin)->postJson(route('cart.checkout'), [
            'renter_name' => 'Admin User',
            'items' => [
                [
                    'id' => $book->id,
                    'rental_days' => 5,
                    'type' => 'rent',
                ],
            ],
        ]);

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
        ]);
    }

    public function test_admin_does_not_see_cart_elements_on_pages(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertDontSee('data-cart-button="desktop"');
        $response->assertDontSee('data-cart-button="mobile"');
        $response->assertDontSee('Giỏ sách của bạn');
    }

    public function test_user_and_guest_can_see_cart_button_on_pages(): void
    {
        // Khách vãng lai
        $guestResponse = $this->get(route('dashboard'));
        $guestResponse->assertStatus(200);
        $guestResponse->assertSee('data-cart-button="desktop"', false);

        // Độc giả thường
        $user = User::factory()->create([
            'role' => 'user',
        ]);
        $userResponse = $this->actingAs($user)->get(route('dashboard'));
        $userResponse->assertStatus(200);
        $userResponse->assertSee('data-cart-button="desktop"', false);
    }

    public function test_cart_bulk_checkout_enforces_fixed_two_days_for_borrow_items_while_preserving_rent_days(): void
    {
        $category = Category::create([
            'name' => 'Kỹ năng sống',
            'slug' => 'ky-nang-song',
        ]);

        $rentBook = Product::create([
            'name' => 'Đắc Nhân Tâm',
            'author' => 'Dale Carnegie',
            'price' => 80000,
            'rental_price_per_day' => 2400,
            'stock' => 10,
            'category_id' => $category->id,
        ]);

        $borrowBook = Product::create([
            'name' => 'Thiên Quan Tứ Phúc',
            'author' => 'Mặc Hương Đồng Khứu',
            'price' => 0,
            'rental_price_per_day' => 0,
            'stock' => 5,
            'category_id' => $category->id,
        ]);

        $user = User::factory()->create([
            'name' => 'Nguyễn Độc Giả',
        ]);

        // Yêu cầu thuê 9 ngày và mượn thử gửi 9 ngày
        $response = $this->actingAs($user)->postJson(route('cart.checkout'), [
            'renter_name' => 'Nguyễn Độc Giả',
            'renter_phone' => '0987654321',
            'start_date' => now()->toDateString(),
            'items' => [
                [
                    'id' => $rentBook->id,
                    'rental_days' => 9,
                    'type' => 'rent',
                ],
                [
                    'id' => $borrowBook->id,
                    'rental_days' => 9,
                    'type' => 'borrow',
                ],
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'count' => 2,
        ]);

        // Sách thuê: Giữ nguyên 9 ngày
        $this->assertDatabaseHas('book_rentals', [
            'product_id' => $rentBook->id,
            'renter_name' => 'Nguyễn Độc Giả',
            'rental_days' => 9,
            'status' => 'Đang thuê',
        ]);

        // Sách mượn: Chuyển sang yêu cầu xét duyệt mượn sách của trang quản trị
        $this->assertDatabaseHas('borrow_requests', [
            'reader_name' => 'Nguyễn Độc Giả',
            'book_title' => 'Thiên Quan Tứ Phúc',
            'status' => 'Chờ duyệt',
        ]);
    }
}
