<?php

namespace Tests\Feature;

use App\Models\BookRental;
use App\Models\Borrowing;
use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\BorrowCooldownService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BorrowCooldownTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create([
            'name' => 'Văn học cổ điển',
            'slug' => 'van-hoc-co-dien',
            'order_index' => 1,
        ]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'Chiến tranh và Hòa bình',
            'price' => 250000,
            'rental_price_per_day' => 5000,
            'stock' => 10,
            'description' => 'Tác phẩm kinh điển thế giới',
        ]);

        $this->user = User::factory()->create([
            'name' => 'Nguyễn Độc Giả',
            'email' => 'docgia@example.com',
            'role' => 'user',
        ]);
    }

    public function test_borrowing_duration_is_fixed_to_two_days_upon_approval(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-01 10:00:00'));

        $admin = User::factory()->create(['role' => 'admin']);

        $borrowRequest = BorrowRequest::create([
            'reader_name' => $this->user->name,
            'book_title' => $this->product->name,
            'request_date' => now()->toDateString(),
            'status' => 'Chờ duyệt',
        ]);

        $response = $this->actingAs($admin)->patch(route('borrow-requests.approve', $borrowRequest));
        $response->assertRedirect(route('borrow-requests.index'));

        // Kiểm tra Borrowing có due_date = 2 ngày sau
        $borrowing = Borrowing::where('book_title', $this->product->name)->first();
        $this->assertNotNull($borrowing);
        $this->assertEquals('Nguyễn Độc Giả', $borrowing->reader_name);
        $this->assertEquals('Đang mượn', $borrowing->status);
        $this->assertEquals('2026-10-01', Carbon::parse($borrowing->borrow_date)->toDateString());
        $this->assertEquals('2026-10-03', Carbon::parse($borrowing->due_date)->toDateString());

        // Kiểm tra BookRental có rental_days = 2 và end_date = 2 ngày sau
        $rental = BookRental::where('book_title', $this->product->name)->first();
        $this->assertNotNull($rental);
        $this->assertEquals($this->user->id, $rental->user_id);
        $this->assertEquals(2, $rental->rental_days);
        $this->assertEquals('Đang mượn', $rental->status);
        $this->assertEquals('2026-10-01', Carbon::parse($rental->start_date)->toDateString());
        $this->assertEquals('2026-10-03', Carbon::parse($rental->end_date)->toDateString());

        Carbon::setTestNow();
    }

    public function test_reader_cannot_submit_duplicate_borrow_request_while_pending(): void
    {
        BorrowRequest::create([
            'reader_name' => $this->user->name,
            'book_title' => $this->product->name,
            'request_date' => now()->toDateString(),
            'status' => 'Chờ duyệt',
        ]);

        $response = $this->actingAs($this->user)->postJson(route('products.borrow', $this->product), [
            'reader_name' => $this->user->name,
            'borrow_date' => now()->toDateString(),
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'in_cooldown' => true,
        ]);
        $this->assertStringContainsString('Bạn đã gửi yêu cầu mượn cuốn sách', $response->json('message'));
    }

    public function test_cooldown_countdown_messages_across_days_and_hours(): void
    {
        $startTime = Carbon::parse('2026-10-01 08:00:00');
        Carbon::setTestNow($startTime);

        // Tạo bản ghi mượn sách (mượn 2 ngày, hạn trả là 2026-10-03 08:00:00)
        // Hạn làm nguội (5 ngày sau khi hết hạn 2 ngày) sẽ là 2026-10-08 08:00:00
        Borrowing::create([
            'reader_name' => $this->user->name,
            'book_title' => $this->product->name,
            'borrow_date' => $startTime->toDateString(),
            'due_date' => $startTime->copy()->addDays(2)->toDateString(),
            'created_at' => $startTime,
            'status' => 'Đang mượn',
        ]);

        BookRental::create([
            'product_id' => $this->product->id,
            'user_id' => $this->user->id,
            'renter_name' => $this->user->name,
            'book_title' => $this->product->name,
            'rental_days' => 2,
            'daily_rate' => 0,
            'total_price' => 0,
            'start_date' => $startTime->toDateString(),
            'end_date' => $startTime->copy()->addDays(2)->toDateString(),
            'created_at' => $startTime,
            'status' => 'Đang mượn',
        ]);

        $service = app(BorrowCooldownService::class);

        // 1. Khi đang mượn ngày 1 (sau 1 ngày kể từ lúc mượn): còn 6 ngày nữa
        Carbon::setTestNow($startTime->copy()->addDays(1));
        $cd = $service->getCooldown($this->user, $this->product);
        $this->assertTrue($cd['in_cooldown']);
        $this->assertEquals('sau 6 ngày nữa', $cd['remaining_text']);
        $this->assertEquals('Bạn đã mượn rồi, sau 6 ngày nữa bạn mới được mượn lại.', $cd['message']);

        // 2. Khi hết 2 ngày mượn (bắt đầu 5 ngày làm nguội): còn đúng 5 ngày
        Carbon::setTestNow($startTime->copy()->addDays(2));
        $cd = $service->getCooldown($this->user, $this->product);
        $this->assertTrue($cd['in_cooldown']);
        $this->assertEquals('sau 5 ngày nữa', $cd['remaining_text']);
        $this->assertEquals('Bạn đã mượn rồi, sau 5 ngày nữa bạn mới được mượn lại.', $cd['message']);

        // 3. Qua 1 ngày làm nguội (tổng 3 ngày kể từ lúc mượn): còn 4 ngày
        // User: "Ví dụ như là độc giả quên mất lượt đã đọc rồi thì khi bấm vào mượn tiết thì sẽ hiện lên một thông báo là bạn đã mượn rồi, thì còn bao nhiêu ngày nữa. Tính số ngày ví dụ như là qua 1 ngày còn 4 ngày"
        Carbon::setTestNow($startTime->copy()->addDays(3));
        $cd = $service->getCooldown($this->user, $this->product);
        $this->assertTrue($cd['in_cooldown']);
        $this->assertEquals('sau 4 ngày nữa', $cd['remaining_text']);
        $this->assertEquals('Bạn đã mượn rồi, sau 4 ngày nữa bạn mới được mượn lại.', $cd['message']);

        // 4. Qua 2 ngày làm nguội (tổng 4 ngày kể từ lúc mượn): còn 3 ngày
        // User: "qua 2 ngày thì còn 3 ngày. Kiểu kiểu vậy hiện lên là sau 2 ngày nữa"
        Carbon::setTestNow($startTime->copy()->addDays(4));
        $cd = $service->getCooldown($this->user, $this->product);
        $this->assertTrue($cd['in_cooldown']);
        $this->assertEquals('sau 3 ngày nữa', $cd['remaining_text']);
        $this->assertEquals('Bạn đã mượn rồi, sau 3 ngày nữa bạn mới được mượn lại.', $cd['message']);

        // 5. Qua 3 ngày làm nguội (tổng 5 ngày kể từ lúc mượn): còn 2 ngày
        Carbon::setTestNow($startTime->copy()->addDays(5));
        $cd = $service->getCooldown($this->user, $this->product);
        $this->assertTrue($cd['in_cooldown']);
        $this->assertEquals('sau 2 ngày nữa', $cd['remaining_text']);
        $this->assertEquals('Bạn đã mượn rồi, sau 2 ngày nữa bạn mới được mượn lại.', $cd['message']);

        // 6. Ngày cuối cùng của cooldown: còn 23 giờ
        // User: "hoặc là ngày cuối cùng rồi thì sau 24 giờ, 23 giờ, 22 giờ gì đó thì bạn mới được mượn lại."
        // Cooldown hết lúc 2026-10-08 08:00:00 -> tại 2026-10-07 09:00:00 còn đúng 23 giờ
        Carbon::setTestNow($startTime->copy()->addDays(6)->addHour(1));
        $cd = $service->getCooldown($this->user, $this->product);
        $this->assertTrue($cd['in_cooldown']);
        $this->assertEquals('sau 23 giờ nữa', $cd['remaining_text']);
        $this->assertEquals('Bạn đã mượn rồi, sau 23 giờ nữa bạn mới được mượn lại.', $cd['message']);

        // 7. Ngày cuối cùng: còn 5 giờ
        Carbon::setTestNow($startTime->copy()->addDays(6)->addHours(19));
        $cd = $service->getCooldown($this->user, $this->product);
        $this->assertTrue($cd['in_cooldown']);
        $this->assertEquals('sau 5 giờ nữa', $cd['remaining_text']);
        $this->assertEquals('Bạn đã mượn rồi, sau 5 giờ nữa bạn mới được mượn lại.', $cd['message']);

        // 8. Đã qua thời hạn 7 ngày (2 ngày mượn + 5 ngày cooldown): độc giả được mượn lại
        Carbon::setTestNow($startTime->copy()->addDays(7)->addMinute(1));
        $cd = $service->getCooldown($this->user, $this->product);
        $this->assertNull($cd);

        Carbon::setTestNow();
    }

    public function test_product_borrow_endpoint_returns_422_during_cooldown(): void
    {
        $startTime = Carbon::parse('2026-10-01 08:00:00');
        Carbon::setTestNow($startTime);

        Borrowing::create([
            'reader_name' => $this->user->name,
            'book_title' => $this->product->name,
            'borrow_date' => $startTime->toDateString(),
            'due_date' => $startTime->copy()->addDays(2)->toDateString(),
            'created_at' => $startTime,
            'status' => 'Đang mượn',
        ]);

        // Người dùng cố bấm "Mượn sách ngay"
        $response = $this->actingAs($this->user)->postJson(route('products.borrow', $this->product), [
            'reader_name' => $this->user->name,
            'borrow_date' => $startTime->toDateString(),
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'in_cooldown' => true,
            'remaining_text' => 'sau 7 ngày nữa',
        ]);

        Carbon::setTestNow();
    }

    public function test_cart_checkout_rejects_borrow_item_during_cooldown(): void
    {
        $startTime = Carbon::parse('2026-10-01 08:00:00');
        Carbon::setTestNow($startTime);

        Borrowing::create([
            'reader_name' => $this->user->name,
            'book_title' => $this->product->name,
            'borrow_date' => $startTime->toDateString(),
            'due_date' => $startTime->copy()->addDays(2)->toDateString(),
            'created_at' => $startTime,
            'status' => 'Đang mượn',
        ]);

        // Thử checkout giỏ sách với item loại borrow
        $response = $this->actingAs($this->user)->postJson(route('cart.checkout'), [
            'renter_name' => $this->user->name,
            'items' => [
                [
                    'id' => $this->product->id,
                    'rental_days' => 2,
                    'type' => 'borrow',
                ],
            ],
        ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('Bạn đã mượn rồi', $response->json('message'));

        Carbon::setTestNow();
    }

    public function test_paid_rental_is_allowed_even_when_free_borrow_cooldown_is_active(): void
    {
        $startTime = Carbon::parse('2026-10-01 08:00:00');
        Carbon::setTestNow($startTime);

        Borrowing::create([
            'reader_name' => $this->user->name,
            'book_title' => $this->product->name,
            'borrow_date' => $startTime->toDateString(),
            'due_date' => $startTime->copy()->addDays(2)->toDateString(),
            'created_at' => $startTime,
            'status' => 'Đang mượn',
        ]);

        // Thuê sách trả phí không bị ảnh hưởng bởi cooldown của mượn sách miễn phí
        $response = $this->actingAs($this->user)->post(route('products.rent', $this->product), [
            'renter_name' => $this->user->name,
            'renter_phone' => '0901234567',
            'start_date' => $startTime->toDateString(),
            'rental_days' => 7,
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals(9, $this->product->fresh()->stock);

        $this->assertDatabaseHas('book_rentals', [
            'product_id' => $this->product->id,
            'user_id' => $this->user->id,
            'status' => 'Chờ duyệt',
        ]);

        Carbon::setTestNow();
    }
}
