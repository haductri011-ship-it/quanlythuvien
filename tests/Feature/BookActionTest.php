<?php

namespace Tests\Feature;

use App\Models\BookRental;
use App\Models\Borrowing;
use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_borrow_book_and_decrement_stock(): void
    {
        $category = Category::create([
            'name' => 'Công nghệ thông tin',
            'slug' => 'cong-nghe-thong-tin',
            'order_index' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Clean Code tiếng Việt',
            'price' => 300000,
            'stock' => 5,
            'description' => 'Sách hướng dẫn viết mã sạch',
        ]);

        $response = $this->post(route('products.borrow', $product), [
            'reader_name' => 'Nguyễn Văn A',
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'note' => 'Mượn đọc nghiên cứu',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals(5, $product->fresh()->stock);

        // Độc giả gửi yêu cầu mượn sách -> chuyển sang phần xét duyệt của Quản trị viên
        $this->assertDatabaseHas('borrow_requests', [
            'reader_name' => 'Nguyễn Văn A',
            'book_title' => 'Clean Code tiếng Việt',
            'status' => 'Chờ duyệt',
            'note' => 'Mượn đọc nghiên cứu',
        ]);

        // Khi Quản trị viên duyệt yêu cầu mượn sách -> lúc này mới tạo bản ghi mượn và trừ tồn kho
        $admin = User::factory()->create(['role' => 'admin']);
        $borrowRequest = BorrowRequest::where('book_title', 'Clean Code tiếng Việt')->first();
        $this->actingAs($admin)->patch(route('borrow-requests.approve', $borrowRequest));

        $this->assertEquals(4, $product->fresh()->stock);
        $this->assertDatabaseHas('borrowings', [
            'reader_name' => 'Nguyễn Văn A',
            'book_title' => 'Clean Code tiếng Việt',
            'status' => 'Đang mượn',
        ]);
    }

    public function test_cannot_borrow_when_out_of_stock(): void
    {
        $product = Product::create([
            'name' => 'Sách Hiếm Hết Hàng',
            'price' => 150000,
            'stock' => 0,
        ]);

        $response = $this->post(route('products.borrow', $product), [
            'reader_name' => 'Trần Thị B',
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(0, $product->fresh()->stock);
        $this->assertDatabaseMissing('borrowings', [
            'reader_name' => 'Trần Thị B',
        ]);
    }

    public function test_borrow_validation_due_date_must_be_after_or_equal_borrow_date(): void
    {
        $product = Product::create([
            'name' => 'Sách Kiểm Thử',
            'price' => 200000,
            'stock' => 3,
        ]);

        $response = $this->post(route('products.borrow', $product), [
            'reader_name' => 'Lê Văn C',
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->subDay()->toDateString(),
        ]);

        $response->assertSessionHasErrors(['due_date']);
        $this->assertEquals(3, $product->fresh()->stock);
    }

    public function test_user_can_rent_book_and_decrement_stock_with_calculated_fee(): void
    {
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Design Patterns',
            'price' => 400000,
            'rental_price_per_day' => 10000,
            'stock' => 2,
        ]);

        $response = $this->actingAs($user)->post(route('products.rent', $product), [
            'renter_name' => 'Phạm Văn D',
            'renter_phone' => '0987654321',
            'rental_days' => 7,
            'start_date' => now()->toDateString(),
            'note' => 'Thuê làm dự án đồ án tốt nghiệp',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals(1, $product->fresh()->stock);

        $this->assertDatabaseHas('book_rentals', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'renter_name' => 'Phạm Văn D',
            'renter_phone' => '0987654321',
            'rental_days' => 7,
            'daily_rate' => 12000,
            'total_price' => 84000,
            'status' => 'Chờ duyệt',
        ]);
    }

    public function test_cannot_rent_when_out_of_stock(): void
    {
        $product = Product::create([
            'name' => 'Sách Hết Hàng',
            'price' => 120000,
            'stock' => 0,
        ]);

        $response = $this->post(route('products.rent', $product), [
            'renter_name' => 'Đỗ Văn E',
            'rental_days' => 5,
            'start_date' => now()->toDateString(),
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(0, $product->fresh()->stock);
        $this->assertDatabaseMissing('book_rentals', [
            'renter_name' => 'Đỗ Văn E',
        ]);
    }

    public function test_returning_borrowed_book_restores_stock(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $product = Product::create([
            'name' => 'Refactoring Guru',
            'price' => 350000,
            'stock' => 1,
        ]);

        $borrowing = Borrowing::create([
            'reader_name' => 'Hoàng Văn F',
            'book_title' => $product->name,
            'borrow_date' => now()->subDays(5)->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'Đang mượn',
        ]);

        $response = $this->actingAs($admin)->patch(route('borrowings.return', $borrowing));

        $response->assertRedirect(route('borrowings.index'));
        $this->assertEquals('Đã trả', $borrowing->fresh()->status);
        $this->assertEquals(2, $product->fresh()->stock);
    }

    public function test_user_can_rent_book_via_ajax_and_receive_confirmation_response(): void
    {
        $product = Product::create([
            'name' => 'Lập Trình Hướng Đối Tượng',
            'price' => 200000,
            'rental_price_per_day' => 8000,
            'stock' => 5,
        ]);

        $response = $this->postJson(route('products.rent', $product), [
            'renter_name' => 'Vũ Hoàng G',
            'renter_phone' => '0901234567',
            'rental_days' => 5,
            'start_date' => now()->toDateString(),
            'note' => 'Cần thuê gấp',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'pending_approval' => true,
            'message' => 'Đã gửi yêu cầu thuê sách! Vui lòng chờ Quản trị viên đối soát chuyển khoản và xét duyệt.',
            'stock' => 4,
        ]);
        $response->assertJsonStructure([
            'success',
            'message',
            'rental' => ['id', 'book_title', 'renter_name', 'total_price'],
            'rental_url',
            'stock',
            'formatted_total',
        ]);

        $this->assertEquals(4, $product->fresh()->stock);
    }

    public function test_user_can_view_rental_receipt_page(): void
    {
        $product = Product::create([
            'name' => 'Design Patterns Book',
            'price' => 300000,
            'stock' => 2,
        ]);

        $rental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Nguyễn Thị H',
            'renter_phone' => '0912345678',
            'book_title' => $product->name,
            'rental_days' => 7,
            'daily_rate' => 15000,
            'total_price' => 105000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'status' => 'Đang thuê',
        ]);

        $response = $this->get(route('rentals.show', $rental));

        $response->assertOk();
        $response->assertSee('Phiếu thuê sách');
        $response->assertSee('Nguyễn Thị H');
        $response->assertSee('105.000');
    }

    public function test_guest_cannot_see_rental_history_link_in_navbar_when_unauthenticated(): void
    {
        $response = $this->get(route('products.index'));

        $response->assertOk();
        $response->assertDontSee('Lịch sử thuê - mượn sách');

        $user = User::factory()->create();
        $authResponse = $this->actingAs($user)->get(route('products.index'));
        $authResponse->assertOk();
        $authResponse->assertSee('Lịch sử thuê - mượn sách');
        $authResponse->assertSee(route('rentals.index'));
    }

    public function test_book_detail_has_login_required_modal_with_login_and_register_links(): void
    {
        $product = Product::create([
            'name' => 'Chi tiết sách thử nghiệm',
            'price' => 120000,
            'stock' => 5,
        ]);

        $response = $this->get(route('products.show', $product));

        $response->assertOk();
        $response->assertSee('Yêu cầu đăng nhập');
        $response->assertSee('loginRequiredModalOpen', false);
        $response->assertSee(route('login'));
        $response->assertSee(route('register'));
    }

    public function test_guest_can_view_rental_history_list_and_search_by_phone(): void
    {
        $product = Product::create([
            'name' => 'Kinh tế học cơ bản',
            'price' => 180000,
            'stock' => 5,
        ]);

        $rental1 = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Ngô Văn Khách 1',
            'renter_phone' => '0933111222',
            'book_title' => $product->name,
            'rental_days' => 3,
            'daily_rate' => 10000,
            'total_price' => 30000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'Đang thuê',
        ]);

        $rental2 = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Lý Thị Khách 2',
            'renter_phone' => '0988777666',
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 10000,
            'total_price' => 50000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'status' => 'Đã trả',
        ]);

        // 1. Khách truy cập danh sách lịch sử thuê sách
        $response = $this->get(route('rentals.index'));
        $response->assertOk();
        $response->assertSee('Lịch sử thuê sách');
        $response->assertSee('Ngô Văn Khách 1');
        $response->assertSee('Lý Thị Khách 2');
        $response->assertSee(route('rentals.show', $rental1->id));

        // 2. Khách lọc tra cứu theo số điện thoại
        $searchResponse = $this->get(route('rentals.index', ['keyword' => '0933111222']));
        $searchResponse->assertOk();
        $searchResponse->assertSee('Ngô Văn Khách 1');
        $searchResponse->assertDontSee('Lý Thị Khách 2');
    }

    public function test_user_can_return_rented_book_early_and_increment_stock(): void
    {
        $product = Product::create([
            'name' => 'Lập Trình Web Laravel',
            'price' => 250000,
            'stock' => 2,
        ]);

        $rental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Nguyễn Trả Sớm',
            'renter_phone' => '0911223344',
            'book_title' => $product->name,
            'rental_days' => 7,
            'daily_rate' => 10000,
            'total_price' => 70000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'status' => 'Đang thuê',
        ]);

        $response = $this->patch(route('rentals.return', $rental));

        $response->assertSessionHas('success');
        $this->assertEquals('Trả sớm', $rental->fresh()->status);
        $this->assertNotNull($rental->fresh()->return_date);
        $this->assertEquals(3, $product->fresh()->stock);
    }

    public function test_user_can_return_rented_book_on_or_after_due_date(): void
    {
        $product = Product::create([
            'name' => 'Cơ sở dữ liệu nâng cao',
            'price' => 220000,
            'stock' => 1,
        ]);

        $rental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Trần Trả Đúng Hạn',
            'renter_phone' => '0977889900',
            'book_title' => $product->name,
            'rental_days' => 3,
            'daily_rate' => 8000,
            'total_price' => 24000,
            'start_date' => now()->subDays(3)->toDateString(),
            'end_date' => now()->toDateString(),
            'status' => 'Đang thuê',
        ]);

        $response = $this->patch(route('rentals.return', $rental));

        $response->assertSessionHas('success');
        $this->assertEquals('Đã trả', $rental->fresh()->status);
        $this->assertEquals(2, $product->fresh()->stock);
    }

    public function test_rental_list_displays_badges_for_overdue_soon_and_early_returned(): void
    {
        $product = Product::create([
            'name' => 'Thuật toán nâng cao',
            'price' => 300000,
            'stock' => 5,
        ]);

        // Đơn 1: Quá hạn (end_date là 2 ngày trước, chưa trả)
        $overdueRental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Người Quá Hạn',
            'renter_phone' => '0900000001',
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 10000,
            'total_price' => 50000,
            'start_date' => now()->subDays(7)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
            'status' => 'Đang thuê',
        ]);

        // Đơn 2: Sắp hết hạn (end_date là ngày mai, còn 1 ngày)
        $soonRental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Người Sắp Hết Hạn',
            'renter_phone' => '0900000002',
            'book_title' => $product->name,
            'rental_days' => 3,
            'daily_rate' => 10000,
            'total_price' => 30000,
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'status' => 'Đang thuê',
        ]);

        // Đơn 3: Trả sớm (đã trả trước hạn)
        $earlyRental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Người Đã Trả Sớm',
            'renter_phone' => '0900000003',
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 10000,
            'total_price' => 50000,
            'start_date' => now()->subDays(1)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'return_date' => now()->toDateString(),
            'status' => 'Trả sớm',
        ]);

        $response = $this->get(route('rentals.index'));

        $response->assertOk();
        $response->assertSee('Quá hạn');
        $response->assertSee('Sắp hết hạn');
        $response->assertSee('Trả sớm');
        $response->assertSee('Trả sách');
    }

    public function test_rental_index_has_custom_return_modal_and_ajax_return_works(): void
    {
        $product = Product::create([
            'name' => 'Lập Trình Web Hiện Đại',
            'price' => 350000,
            'stock' => 3,
        ]);

        $rental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Nguyễn Test Modal',
            'renter_phone' => '0933999888',
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 12000,
            'total_price' => 60000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'status' => 'Đang thuê',
        ]);

        // 1. Kiểm tra trang danh sách có chứa Modal xác nhận tùy chỉnh tinh gọn
        $pageResponse = $this->get(route('rentals.index'));
        $pageResponse->assertOk();
        $pageResponse->assertSee('Bạn có chắc chắn muốn trả cuốn sách');
        $pageResponse->assertSee('Xác nhận trả sách thành công!');
        $pageResponse->assertSee('Bạn đã trả thành công cuốn sách');
        $pageResponse->assertSee('Hủy');
        $pageResponse->assertSee('Xác nhận');
        $pageResponse->assertSee('Đóng');
        $pageResponse->assertSee('Mượn thêm sách');
        $pageResponse->assertSee(route('products.index'));
        $pageResponse->assertSee('openReturnModal');
        $pageResponse->assertDontSee('Sau khi xác nhận, đơn thuê sẽ được cập nhật trạng thái');
        $pageResponse->assertDontSee('Đã hoàn lại');

        // 2. Kiểm tra API trả sách bằng AJAX/JSON
        $ajaxResponse = $this->patchJson(route('rentals.return', $rental));
        $ajaxResponse->assertOk();
        $ajaxResponse->assertJson([
            'success' => true,
            'status' => 'Trả sớm',
        ]);

        $this->assertEquals('Trả sớm', $rental->fresh()->status);
        $this->assertEquals(4, $product->fresh()->stock);
    }

    public function test_return_confirmation_modal_shows_calculation_and_updates_status_in_detail_and_index(): void
    {
        $product = Product::create([
            'name' => 'Kỹ Nghệ Phần Mềm Hiện Đại',
            'price' => 200000,
            'stock' => 2,
        ]);

        $rental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Lê Độc Giả Test',
            'renter_phone' => '0912345678',
            'book_title' => $product->name,
            'rental_days' => 3,
            'daily_rate' => 0,
            'total_price' => 0,
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'status' => 'Đang mượn',
        ]);

        // 1. Kiểm tra trang danh sách
        $indexResponse = $this->get(route('rentals.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee("id=\"rental-row-{$rental->id}\"", false);
        $indexResponse->assertSee('btn-return-book');
        $indexResponse->assertSee('Xác nhận trả sách');
        $indexResponse->assertSee('Ngày mượn');
        $indexResponse->assertSee('Hạn hẹn trả');
        $indexResponse->assertSee('Thực tế');
        $indexResponse->assertSee('Phí phạt / phát sinh:');
        $indexResponse->assertSee('Hủy / Quay lại');

        // 2. Kiểm tra trang chi tiết
        $showResponse = $this->get(route('rentals.show', $rental));
        $showResponse->assertOk();
        $showResponse->assertSee('id="btn-detail-return-book"', false);
        $showResponse->assertSee('id="rental-detail-status-badge"', false);
        $showResponse->assertSee('Xác nhận trả sách');
        $showResponse->assertSee('Ngày mượn');
        $showResponse->assertSee('Hạn hẹn trả');
        $showResponse->assertSee('Thực tế');

        // 3. Thực hiện trả sách
        $returnResponse = $this->patch(route('rentals.return', $rental));
        $returnResponse->assertSessionHas('success');

        $refreshed = $rental->fresh();
        $this->assertTrue($refreshed->isReturned());
        $this->assertFalse($refreshed->canReturn());
        $this->assertNotNull($refreshed->return_date);
        $this->assertEquals(3, $product->fresh()->stock);
    }

    public function test_borrow_modal_has_readonly_due_date_and_fixed_two_days_duration(): void
    {
        $product = Product::create([
            'name' => 'Lập Trình Go Toàn Tập',
            'price' => 280000,
            'stock' => 5,
        ]);

        $response = $this->get(route('products.show', $product));
        $response->assertOk();
        $response->assertSee('Cố định 2 ngày');
        $response->assertSee('readonly', false);
        $response->assertSee('name="due_date"', false);

        $borrowDate = now()->toDateString();
        $expectedDueDate = now()->addDays(2)->toDateString();

        $postResponse = $this->post(route('products.borrow', $product), [
            'reader_name' => 'Phan Văn Hai Ngày',
            'borrow_date' => $borrowDate,
            'due_date' => $expectedDueDate,
            'note' => 'Mượn 2 ngày ôn thi',
        ]);

        $postResponse->assertSessionHas('success');
        $this->assertEquals(5, $product->fresh()->stock);

        // Tạo yêu cầu mượn sách gửi đến Quản trị viên
        $this->assertDatabaseHas('borrow_requests', [
            'reader_name' => 'Phan Văn Hai Ngày',
            'book_title' => $product->name,
            'status' => 'Chờ duyệt',
            'note' => 'Mượn 2 ngày ôn thi',
        ]);

        // Quản trị viên duyệt yêu cầu
        $admin = User::factory()->create(['role' => 'admin']);
        $borrowReq = BorrowRequest::where('book_title', $product->name)->first();
        $this->actingAs($admin)->patch(route('borrow-requests.approve', $borrowReq));

        $this->assertEquals(4, $product->fresh()->stock);

        $borrowing = Borrowing::where('reader_name', 'Phan Văn Hai Ngày')->first();
        $this->assertNotNull($borrowing);
        $this->assertEquals($product->name, $borrowing->book_title);
        $this->assertEquals('Đang mượn', $borrowing->status);

        $rental = BookRental::where('renter_name', 'Phan Văn Hai Ngày')->first();
        $this->assertNotNull($rental);
        $this->assertEquals($product->name, $rental->book_title);
        $this->assertEquals('Đang mượn', $rental->status);
    }

    public function test_borrow_now_via_ajax_creates_borrow_request_for_admin_approval(): void
    {
        $product = Product::create([
            'name' => 'Sách Học VueJS Chuyên Sâu',
            'price' => 150000,
            'rental_price_per_day' => 6000,
            'stock' => 3,
        ]);

        $response = $this->postJson(route('products.borrow', $product), [
            'reader_name' => 'Bùi Mượn Nhanh',
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDays(2)->toDateString(),
            'note' => 'Mượn sách ngay',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'is_borrow_request' => true,
            'stock' => 3,
            'formatted_total' => '0',
        ]);
        $response->assertJsonStructure([
            'success',
            'is_borrow_request',
            'message',
            'borrow_request' => ['id', 'book_title', 'reader_name', 'request_date', 'status'],
            'stock',
            'formatted_total',
        ]);

        $this->assertEquals(3, $product->fresh()->stock);

        // Yêu cầu xuất hiện trong danh sách yêu cầu mượn sách của quản trị viên
        $this->assertDatabaseHas('borrow_requests', [
            'book_title' => 'Sách Học VueJS Chuyên Sâu',
            'reader_name' => 'Bùi Mượn Nhanh',
            'status' => 'Chờ duyệt',
        ]);
    }

    public function test_status_badge_displays_dang_muon_for_free_borrow_and_dang_thue_for_paid_rental(): void
    {
        $product = Product::create([
            'name' => 'Sách Thử Nghiệm Phân Loại',
            'price' => 100000,
            'stock' => 5,
        ]);

        // Đơn mượn sách: tổng tiền = 0đ, còn nhiều hơn 1 ngày
        $borrowRental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Người Mượn Miễn Phí',
            'renter_phone' => '0911000111',
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 0,
            'total_price' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'status' => 'Đang thuê',
            'note' => 'Mượn sách đọc tại chỗ',
        ]);

        // Đơn thuê sách: tổng tiền > 0đ, còn nhiều hơn 1 ngày
        $paidRental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Người Thuê Có Phí',
            'renter_phone' => '0922000222',
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 10000,
            'total_price' => 50000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'status' => 'Đang thuê',
        ]);

        $this->assertTrue($borrowRental->isBorrow());
        $this->assertEquals('Đang mượn', $borrowRental->effective_status);
        $this->assertStringContainsString('bg-gray-100', $borrowRental->status_badge_classes);
        $this->assertStringContainsString('border-gray-200', $borrowRental->status_badge_classes);
        $this->assertStringContainsString('text-[#2D3748]', $borrowRental->status_badge_classes);
        $this->assertStringContainsString('dark:bg-slate-800', $borrowRental->status_badge_classes);

        $this->assertFalse($paidRental->isBorrow());
        $this->assertEquals('Đang thuê', $paidRental->effective_status);
        $this->assertStringContainsString('bg-gray-100', $paidRental->status_badge_classes);
        $this->assertStringContainsString('border-gray-200', $paidRental->status_badge_classes);
        $this->assertStringContainsString('text-[#2D3748]', $paidRental->status_badge_classes);
        $this->assertStringContainsString('dark:bg-slate-800', $paidRental->status_badge_classes);

        // Kiểm tra hiển thị trên trang danh sách
        $indexResponse = $this->get(route('rentals.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Đang mượn');
        $indexResponse->assertSee('Đang thuê');

        // Kiểm tra lọc theo trạng thái 'Đang mượn'
        $filterBorrowResponse = $this->get(route('rentals.index', ['status' => 'Đang mượn']));
        $filterBorrowResponse->assertOk();
        $filterBorrowResponse->assertSee('Người Mượn Miễn Phí');
        $filterBorrowResponse->assertDontSee('Người Thuê Có Phí');

        // Kiểm tra lọc theo trạng thái 'Đang thuê'
        $filterPaidResponse = $this->get(route('rentals.index', ['status' => 'Đang thuê']));
        $filterPaidResponse->assertOk();
        $filterPaidResponse->assertSee('Người Thuê Có Phí');
        $filterPaidResponse->assertDontSee('Người Mượn Miễn Phí');

        // Kiểm tra trang chi tiết phiếu mượn (show)
        $borrowShow = $this->get(route('rentals.show', $borrowRental));
        $borrowShow->assertOk();
        $borrowShow->assertSee('Phiếu mượn sách');
        $borrowShow->assertSee('Đang mượn');

        // Kiểm tra trang chi tiết phiếu thuê (show)
        $paidShow = $this->get(route('rentals.show', $paidRental));
        $paidShow->assertOk();
        $paidShow->assertSee('Phiếu thuê sách');
        $paidShow->assertSee('Đang thuê');
    }

    public function test_rental_index_has_custom_styled_filter_dropdown_with_all_required_status_options(): void
    {
        $response = $this->get(route('rentals.index'));

        $response->assertOk();
        // Kiểm tra dropdown tùy chỉnh không dùng thẻ select mặc định của trình duyệt
        $response->assertDontSee('<select name="status"', false);
        $response->assertSee('name="status"', false);
        $response->assertSee('statusFilterInput');
        $response->assertSee('rentalFilterForm');

        // Kiểm tra danh sách đầy đủ 7 tùy chọn trạng thái theo yêu cầu
        $response->assertSee('Tất cả trạng thái');
        $response->assertSee('Đang mượn (bổ sung mới)');
        $response->assertSee('Đang thuê');
        $response->assertSee('Sắp hết hạn (≤ 1 ngày)');
        $response->assertSee('Quá hạn');
        $response->assertSee('Trả sớm');
        $response->assertSee('Đã trả');

        // Kiểm tra lọc hoạt động tốt với option 'Đang mượn (bổ sung mới)'
        $filterResponse = $this->get(route('rentals.index', ['status' => 'Đang mượn (bổ sung mới)']));
        $filterResponse->assertOk();
    }

    public function test_progressive_rental_fee_calculation_formula(): void
    {
        $product = Product::create([
            'name' => 'Clean Architecture',
            'price' => 100000,
            'stock' => 5,
        ]);

        // 1. Kiểm tra hàm calculateRentalPrice trên Model
        // 5 ngày: 100.000 * 3% * 5 = 15.000đ
        $this->assertEquals(15000, $product->calculateRentalPrice(5));

        // 7 ngày: 100.000 * 3% * 7 = 21.000đ
        $this->assertEquals(21000, $product->calculateRentalPrice(7));

        // 8 ngày: 21.000 + (100.000 * 2% * 1) = 23.000đ (Chống bẫy giá: 8 ngày đắt hơn 7 ngày)
        $this->assertEquals(23000, $product->calculateRentalPrice(8));
        $this->assertGreaterThan($product->calculateRentalPrice(7), $product->calculateRentalPrice(8));

        // 10 ngày: 21.000 + (100.000 * 2% * 3) = 27.000đ
        $this->assertEquals(27000, $product->calculateRentalPrice(10));

        // 14 ngày: 21.000 + (100.000 * 2% * 7) = 35.000đ
        $this->assertEquals(35000, $product->calculateRentalPrice(14));

        // 2. Thuê thực tế 10 ngày qua route và kiểm tra lưu vào database
        $user = User::factory()->create();
        $response = $this->actingAs($user)->post(route('products.rent', $product), [
            'renter_name' => 'Nguyễn Thuê Lũy Tiến',
            'renter_phone' => '0933444555',
            'rental_days' => 10,
            'start_date' => now()->toDateString(),
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('book_rentals', [
            'product_id' => $product->id,
            'renter_name' => 'Nguyễn Thuê Lũy Tiến',
            'rental_days' => 10,
            'total_price' => 27000,
        ]);
    }

    public function test_status_badges_dark_mode_classes_and_dot_indicators(): void
    {
        $product = Product::create([
            'name' => 'Sách Test Màu Dark Mode',
            'price' => 150000,
            'stock' => 5,
        ]);

        $borrowRental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc Giả Mượn',
            'book_title' => $product->name,
            'rental_days' => 3,
            'daily_rate' => 0,
            'total_price' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'Đang thuê',
        ]);

        $paidRental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc Giả Thuê',
            'book_title' => $product->name,
            'rental_days' => 3,
            'daily_rate' => 4500,
            'total_price' => 13500,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'Đang thuê',
        ]);

        // Badge màu xám nhạt đồng bộ nút Xem phiếu Light Mode + Dark Mode:
        $expectedClasses = 'bg-gray-100 dark:bg-slate-800 border-gray-200 dark:border-slate-700 text-[#2D3748] dark:text-slate-200';
        $this->assertEquals($expectedClasses, $borrowRental->status_badge_classes);
        $this->assertEquals($expectedClasses, $paidRental->status_badge_classes);

        // Đơn trả sớm:
        $earlyReturnedRental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Người Trả Sớm',
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 4500,
            'total_price' => 22500,
            'start_date' => now()->subDays(3)->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'return_date' => now()->toDateString(),
            'status' => 'Trả sớm',
        ]);
        $this->assertEquals('Trả sớm', $earlyReturnedRental->effective_status);
        $this->assertEquals($expectedClasses, $earlyReturnedRental->status_badge_classes);

        // Kiểm tra trang Lịch sử thuê - mượn sách hiển thị dấu chấm và icon tương ứng
        $response = $this->get(route('rentals.index'));
        $response->assertOk();
        $response->assertSee('bg-emerald-500', false);
        $response->assertSee('bg-blue-500', false);
    }

    public function test_filter_da_tra_returns_all_returned_orders_and_sub_filters_work_individually(): void
    {
        $product = Product::create([
            'name' => 'Lập Trình Web Hiện Đại',
            'price' => 200000,
            'rental_price_per_day' => 6000,
            'stock' => 10,
        ]);

        // Đơn 1: Trả sớm
        $order1 = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc Giả Trả Sớm',
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 6000,
            'total_price' => 30000,
            'start_date' => now()->subDays(4)->toDateString(),
            'end_date' => now()->addDays(1)->toDateString(),
            'return_date' => now()->toDateString(),
            'status' => 'Trả sớm',
        ]);

        // Đơn 2: RETURNED_EARLY
        $order2 = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc Giả Returned Early',
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 6000,
            'total_price' => 30000,
            'start_date' => now()->subDays(4)->toDateString(),
            'end_date' => now()->addDays(1)->toDateString(),
            'return_date' => now()->toDateString(),
            'status' => 'RETURNED_EARLY',
        ]);

        // Đơn 3: Đã trả (đúng hạn)
        $order3 = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc Giả Đã Trả',
            'book_title' => $product->name,
            'rental_days' => 3,
            'daily_rate' => 6000,
            'total_price' => 18000,
            'start_date' => now()->subDays(3)->toDateString(),
            'end_date' => now()->toDateString(),
            'return_date' => now()->toDateString(),
            'status' => 'Đã trả',
        ]);

        // Đơn 4: RETURNED_ON_TIME
        $order4 = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc Giả Returned On Time',
            'book_title' => $product->name,
            'rental_days' => 3,
            'daily_rate' => 6000,
            'total_price' => 18000,
            'start_date' => now()->subDays(3)->toDateString(),
            'end_date' => now()->toDateString(),
            'return_date' => now()->toDateString(),
            'status' => 'RETURNED_ON_TIME',
        ]);

        // Đơn 5: Trả quá hạn
        $order5 = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc Giả Trả Quá Hạn',
            'book_title' => $product->name,
            'rental_days' => 3,
            'daily_rate' => 6000,
            'total_price' => 18000,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
            'return_date' => now()->toDateString(),
            'status' => 'Trả quá hạn',
        ]);

        // Đơn 6: RETURNED_LATE
        $order6 = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc Giả Returned Late',
            'book_title' => $product->name,
            'rental_days' => 3,
            'daily_rate' => 6000,
            'total_price' => 18000,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
            'return_date' => now()->toDateString(),
            'status' => 'RETURNED_LATE',
        ]);

        // Đơn 7: Quá hạn chưa trả
        $order7 = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc Giả Chưa Trả Quá Hạn',
            'book_title' => $product->name,
            'rental_days' => 3,
            'daily_rate' => 6000,
            'total_price' => 18000,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
            'return_date' => null,
            'status' => 'Đang thuê',
        ]);

        // Đơn 8: Đang thuê bình thường (còn hạn)
        $order8 = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc Giả Đang Thuê Bình Thường',
            'book_title' => $product->name,
            'rental_days' => 7,
            'daily_rate' => 6000,
            'total_price' => 42000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'return_date' => null,
            'status' => 'Đang thuê',
        ]);

        // Đơn 9: Đang mượn bình thường (còn hạn, miễn phí)
        $order9 = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc Giả Đang Mượn Bình Thường',
            'book_title' => $product->name,
            'rental_days' => 7,
            'daily_rate' => 0,
            'total_price' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'return_date' => null,
            'status' => 'Đang mượn',
        ]);

        // Kiểm tra isReturned trên từng model
        $this->assertTrue($order1->isReturned());
        $this->assertTrue($order2->isReturned());
        $this->assertTrue($order3->isReturned());
        $this->assertTrue($order4->isReturned());
        $this->assertTrue($order5->isReturned());
        $this->assertTrue($order6->isReturned());
        $this->assertFalse($order7->isReturned());
        $this->assertFalse($order8->isReturned());
        $this->assertFalse($order9->isReturned());

        // 1. Khi chọn lọc 'Đã trả': Trả về TẤT CẢ các đơn đã hoàn tất việc trả (1, 2, 3, 4, 5, 6)
        $responseDaTra = $this->get(route('rentals.index', ['status' => 'Đã trả']));
        $responseDaTra->assertOk();
        $responseDaTra->assertSee('Độc Giả Trả Sớm');
        $responseDaTra->assertSee('Độc Giả Returned Early');
        $responseDaTra->assertSee('Độc Giả Đã Trả');
        $responseDaTra->assertSee('Độc Giả Returned On Time');
        $responseDaTra->assertSee('Độc Giả Trả Quá Hạn');
        $responseDaTra->assertSee('Độc Giả Returned Late');
        $responseDaTra->assertDontSee('Độc Giả Chưa Trả Quá Hạn');
        $responseDaTra->assertDontSee('Độc Giả Đang Thuê Bình Thường');
        $responseDaTra->assertDontSee('Độc Giả Đang Mượn Bình Thường');

        // 2. Khi chọn lọc 'RETURNED': Cũng trả về tất cả các đơn đã hoàn tất
        $responseReturned = $this->get(route('rentals.index', ['status' => 'RETURNED']));
        $responseReturned->assertOk();
        $responseReturned->assertSee('Độc Giả Trả Sớm');
        $responseReturned->assertSee('Độc Giả Returned Early');
        $responseReturned->assertSee('Độc Giả Đã Trả');
        $responseReturned->assertSee('Độc Giả Returned On Time');
        $responseReturned->assertSee('Độc Giả Trả Quá Hạn');
        $responseReturned->assertSee('Độc Giả Returned Late');
        $responseReturned->assertDontSee('Độc Giả Chưa Trả Quá Hạn');
        $responseReturned->assertDontSee('Độc Giả Đang Thuê Bình Thường');
        $responseReturned->assertDontSee('Độc Giả Đang Mượn Bình Thường');

        // 3. Khi chọn đích danh lọc 'Trả sớm': Chỉ trả về các đơn trả sớm (1, 2)
        $responseTraSom = $this->get(route('rentals.index', ['status' => 'Trả sớm']));
        $responseTraSom->assertOk();
        $responseTraSom->assertSee('Độc Giả Trả Sớm');
        $responseTraSom->assertSee('Độc Giả Returned Early');
        $responseTraSom->assertDontSee('Độc Giả Đã Trả');
        $responseTraSom->assertDontSee('Độc Giả Returned On Time');
        $responseTraSom->assertDontSee('Độc Giả Trả Quá Hạn');
        $responseTraSom->assertDontSee('Độc Giả Returned Late');
        $responseTraSom->assertDontSee('Độc Giả Chưa Trả Quá Hạn');
        $responseTraSom->assertDontSee('Độc Giả Đang Thuê Bình Thường');
        $responseTraSom->assertDontSee('Độc Giả Đang Mượn Bình Thường');

        // 4. Khi chọn đích danh lọc 'Quá hạn': Chỉ trả về đơn quá hạn chưa trả (7)
        $responseQuaHan = $this->get(route('rentals.index', ['status' => 'Quá hạn']));
        $responseQuaHan->assertOk();
        $responseQuaHan->assertSee('Độc Giả Chưa Trả Quá Hạn');
        $responseQuaHan->assertDontSee('Độc Giả Trả Sớm');
        $responseQuaHan->assertDontSee('Độc Giả Returned Early');
        $responseQuaHan->assertDontSee('Độc Giả Đã Trả');
        $responseQuaHan->assertDontSee('Độc Giả Returned On Time');
        $responseQuaHan->assertDontSee('Độc Giả Trả Quá Hạn');
        $responseQuaHan->assertDontSee('Độc Giả Returned Late');
        $responseQuaHan->assertDontSee('Độc Giả Đang Thuê Bình Thường');
        $responseQuaHan->assertDontSee('Độc Giả Đang Mượn Bình Thường');
    }

    public function test_rental_history_and_admin_orders_pagination_is_configured_to_20_rows_per_page(): void
    {
        $product = Product::create([
            'name' => 'Sách Kiểm Thử Phân Trang Đơn',
            'price' => 150000,
            'stock' => 50,
        ]);

        for ($i = 1; $i <= 21; $i++) {
            BookRental::create([
                'product_id' => $product->id,
                'renter_name' => "Khách Thuê Phân Trang {$i}",
                'book_title' => $product->name,
                'rental_days' => 5,
                'daily_rate' => 5000,
                'total_price' => 25000,
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(5)->toDateString(),
                'status' => 'Đang thuê',
            ]);
        }

        $responsePage1 = $this->get(route('rentals.index'));
        $responsePage1->assertOk();
        $rentalsPage1 = $responsePage1->viewData('rentals');

        $this->assertEquals(20, $rentalsPage1->perPage());
        $this->assertEquals(21, $rentalsPage1->total());
        $this->assertCount(20, $rentalsPage1->items());
        $this->assertTrue($rentalsPage1->hasPages());

        $responsePage2 = $this->get(route('rentals.index', ['page' => 2]));
        $responsePage2->assertOk();
        $rentalsPage2 = $responsePage2->viewData('rentals');
        $this->assertCount(1, $rentalsPage2->items());

        // Kiểm tra phân trang Quản lý mượn sách (Borrowings)
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        for ($i = 1; $i <= 21; $i++) {
            Borrowing::create([
                'reader_name' => "Độc Giả Mượn {$i}",
                'book_title' => $product->name,
                'borrow_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'status' => 'Đang mượn',
            ]);
        }

        $borrowingResponse = $this->actingAs($admin)->get(route('borrowings.index'));
        $borrowingResponse->assertOk();
        $borrowings = $borrowingResponse->viewData('borrowings');
        $this->assertEquals(20, $borrowings->perPage());
        $this->assertEquals(21, $borrowings->total());
    }

    public function test_admin_and_user_see_appropriate_buttons_on_rentals_index(): void
    {
        $product = Product::create([
            'name' => 'Sách Kiểm Tra Phân Quyền',
            'price' => 120000,
            'stock' => 5,
        ]);

        $rental = BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc Giả Test',
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 3600,
            'total_price' => 18000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'status' => 'Đang thuê',
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $user = User::factory()->create([
            'role' => 'user',
        ]);

        // 1. Đối với Admin: Ẩn nút "Thuê thêm sách" và hiển thị nút "Kiểm tra phiếu"
        $adminResponse = $this->actingAs($admin)->get(route('rentals.index'));
        $adminResponse->assertOk();
        $adminResponse->assertDontSee('Thuê thêm sách');
        $adminResponse->assertSee('Kiểm tra phiếu');
        $adminResponse->assertDontSee('Xem phiếu');

        // 2. Đối với Độc giả / Thành viên: Hiển thị nút "Thuê thêm sách" và nút "Xem phiếu"
        $userResponse = $this->actingAs($user)->get(route('rentals.index'));
        $userResponse->assertOk();
        $userResponse->assertSee('Thuê thêm sách');
        $userResponse->assertSee('Xem phiếu');
        $userResponse->assertDontSee('Kiểm tra phiếu');

        // 3. Đối với Khách (chưa đăng nhập): Hiển thị nút "Thuê thêm sách" và nút "Xem phiếu"
        $guestResponse = $this->get(route('rentals.index'));
        $guestResponse->assertOk();
        $guestResponse->assertSee('Thuê thêm sách');
        $guestResponse->assertSee('Xem phiếu');
        $guestResponse->assertDontSee('Kiểm tra phiếu');
    }

    public function test_admin_can_approve_paid_rental_request(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['name' => 'Nguyễn Thuê Test']);

        $product = Product::create([
            'name' => 'Clean Code Tiếng Việt',
            'price' => 300000,
            'rental_price_per_day' => 10000,
            'stock' => 1,
        ]);

        $rental = BookRental::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'renter_name' => $user->name,
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 9000,
            'total_price' => 45000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'status' => 'Chờ duyệt',
        ]);

        // Người dùng chưa có quyền đọc khi đơn chưa được duyệt
        $readerResponseBefore = $this->actingAs($user)->get(route('products.read', $product));
        $readerResponseBefore->assertOk();
        $this->assertFalse($readerResponseBefore->viewData('hasAccess'));

        // Admin thực hiện duyệt đơn thuê
        $response = $this->actingAs($admin)->patch(route('rentals.approve', $rental));
        $response->assertSessionHas('success');

        $rental->refresh();
        $this->assertEquals('Đang thuê', $rental->status);

        // Sau khi được duyệt, người dùng lập tức có quyền đọc sách trực tuyến
        $readerResponseAfter = $this->actingAs($user)->get(route('products.read', $product));
        $readerResponseAfter->assertOk();
        $this->assertTrue($readerResponseAfter->viewData('hasAccess'));
    }

    public function test_admin_can_reject_paid_rental_request_and_restore_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['name' => 'Lê Khách Gian Lận']);

        $product = Product::create([
            'name' => 'Refactoring Sách Hay',
            'price' => 250000,
            'rental_price_per_day' => 8000,
            'stock' => 0,
        ]);

        $rental = BookRental::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'renter_name' => $user->name,
            'book_title' => $product->name,
            'rental_days' => 3,
            'daily_rate' => 7500,
            'total_price' => 22500,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => 'Chờ duyệt',
        ]);

        $response = $this->actingAs($admin)->patch(route('rentals.reject', $rental));
        $response->assertSessionHas('success');

        $rental->refresh();
        $this->assertEquals('Từ chối', $rental->status);
        // Tồn kho được hoàn lại +1
        $this->assertEquals(1, $product->fresh()->stock);

        // Người dùng vẫn không có quyền đọc
        $readerResponse = $this->actingAs($user)->get(route('products.read', $product));
        $readerResponse->assertOk();
        $this->assertFalse($readerResponse->viewData('hasAccess'));
    }
}
