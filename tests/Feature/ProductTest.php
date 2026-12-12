<?php

namespace Tests\Feature;

use App\Models\BookRental;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_product_with_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $file = UploadedFile::fake()->image('book_cover.jpg', 600, 800);

        $response = $this->actingAs($admin)->post(route('products.store'), [
            'name' => 'Sách Lập trình Laravel Pro',
            'price' => 250000,
            'stock' => 10,
            'description' => 'Mô tả sách mẫu',
            'image' => $file,
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Sách Lập trình Laravel Pro')->first();
        $this->assertNotNull($product);
        $this->assertNotNull($product->image);

        Storage::disk('public')->assertExists($product->image);
    }

    public function test_admin_can_update_product_and_replace_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $oldFile = UploadedFile::fake()->image('old_cover.jpg');
        $oldPath = $oldFile->store('products', 'public');

        $product = Product::create([
            'name' => 'Sách Cũ',
            'price' => 100000,
            'stock' => 5,
            'image' => $oldPath,
        ]);

        Storage::disk('public')->assertExists($oldPath);

        $newFile = UploadedFile::fake()->image('new_cover.jpg');

        $response = $this->actingAs($admin)->put(route('products.update', $product->id), [
            'name' => 'Sách Mới Cập Nhật',
            'price' => 120000,
            'stock' => 8,
            'image' => $newFile,
        ]);

        $response->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertNotEquals($oldPath, $product->image);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_admin_can_delete_product_and_its_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $file = UploadedFile::fake()->image('to_delete.jpg');
        $path = $file->store('products', 'public');

        $product = Product::create([
            'name' => 'Sách Sắp Xóa',
            'price' => 50000,
            'stock' => 1,
            'image' => $path,
        ]);

        Storage::disk('public')->assertExists($path);

        $response = $this->actingAs($admin)->delete(route('products.destroy', $product->id));

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_product_image_validation_fails_for_non_image(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $file = UploadedFile::fake()->create('document.pdf', 500, 'application/pdf');

        $response = $this->actingAs($admin)->post(route('products.store'), [
            'name' => 'Sách Lỗi File',
            'price' => 50000,
            'stock' => 1,
            'image' => $file,
        ]);

        $response->assertSessionHasErrors('image');
    }

    public function test_guest_can_see_category_menu_in_navbar(): void
    {
        Category::create([
            'name' => 'Văn học',
            'slug' => 'van-hoc',
            'order_index' => 1,
        ]);
        Category::create([
            'name' => 'Khoa học',
            'slug' => 'khoa-hoc',
            'order_index' => 2,
        ]);

        $response = $this->get(route('products.index'));

        $response->assertStatus(200);
        $response->assertSee('Danh mục');
        $response->assertSee('Văn học');
        $response->assertSee('Khoa học');
    }

    public function test_user_can_filter_products_by_category(): void
    {
        $cat1 = Category::create([
            'name' => 'Văn học',
            'slug' => 'van-hoc',
            'order_index' => 1,
        ]);
        $cat2 = Category::create([
            'name' => 'Khoa học',
            'slug' => 'khoa-hoc',
            'order_index' => 2,
        ]);

        $book1 = Product::create([
            'name' => 'Truyện Kiều Đặc Biệt',
            'price' => 80000,
            'stock' => 10,
            'category_id' => $cat1->id,
        ]);

        $book2 = Product::create([
            'name' => 'Vật Lý Lượng Tử Căn Bản',
            'price' => 120000,
            'stock' => 5,
            'category_id' => $cat2->id,
        ]);

        $response = $this->get(route('products.index', ['category' => 'van-hoc']));

        $response->assertStatus(200);
        $response->assertSee('Truyện Kiều Đặc Biệt');
        $response->assertDontSee('Vật Lý Lượng Tử Căn Bản');
    }

    public function test_admin_can_create_product_with_category(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $cat = Category::create([
            'name' => 'Kinh tế',
            'slug' => 'kinh-te',
            'order_index' => 1,
        ]);

        $response = $this->actingAs($admin)->post(route('products.store'), [
            'name' => 'Kinh Tế Vĩ Mô',
            'category_id' => $cat->id,
            'price' => 150000,
            'stock' => 20,
            'description' => 'Sách kinh tế học đại cương',
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'name' => 'Kinh Tế Vĩ Mô',
            'category_id' => $cat->id,
        ]);
    }

    public function test_guest_cannot_see_warehouse_statistics_and_admin_header(): void
    {
        Product::create([
            'name' => 'Sách Demo',
            'price' => 50000,
            'stock' => 10,
        ]);

        $response = $this->get(route('products.index'));

        $response->assertStatus(200);
        $response->assertDontSee('Quản lý kho Sách');
        $response->assertDontSee('Tổng sản phẩm');
        $response->assertSee('Kho sách thư viện');
    }

    public function test_regular_user_cannot_see_warehouse_statistics_and_admin_header(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        Product::create([
            'name' => 'Sách Demo',
            'price' => 50000,
            'stock' => 10,
        ]);

        $response = $this->actingAs($user)->get(route('products.index'));

        $response->assertStatus(200);
        $response->assertDontSee('Quản lý kho Sách');
        $response->assertDontSee('Tổng sản phẩm');
        $response->assertSee('Kho sách thư viện');
    }

    public function test_admin_can_see_warehouse_statistics_and_admin_header(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Product::create([
            'name' => 'Sách Demo',
            'price' => 50000,
            'stock' => 10,
        ]);

        $response = $this->actingAs($admin)->get(route('products.index'));

        $response->assertStatus(200);
        $response->assertSee('Quản lý kho Sách');
        $response->assertSee('Tổng sản phẩm');
        $response->assertSee('Còn hàng');
        $response->assertSee('Hết hàng');
        $response->assertSee('Thêm sách mới');
    }

    public function test_admin_can_view_create_product_page_with_all_required_inputs_and_buttons(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $category = Category::create([
            'name' => 'Kỹ năng sống',
            'slug' => 'ky-nang-song',
            'order_index' => 1,
        ]);

        $response = $this->actingAs($admin)->get(route('products.create'));

        $response->assertOk();
        $response->assertSee('Thêm sản phẩm mới');
        $response->assertSee('Tên sách');
        $response->assertSee('Tác giả');
        $response->assertSee('Danh mục thể loại');
        $response->assertSee('Kỹ năng sống');
        $response->assertSee('Số lượng tồn kho');
        $response->assertSee('Đơn giá bán lẻ');
        $response->assertSee('Phí thuê theo ngày');
        $response->assertSee('Hình ảnh bìa sách');
        $response->assertSee('Hủy');
        $response->assertSee('Lưu / Thêm mới');
    }

    public function test_admin_can_view_create_product_modal_on_index_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Category::create([
            'name' => 'Công nghệ',
            'slug' => 'cong-nghe',
            'order_index' => 1,
        ]);

        $response = $this->actingAs($admin)->get(route('products.index'));

        $response->assertOk();
        $response->assertSee('createModalOpen');
        $response->assertSee('Thêm sản phẩm mới');
        $response->assertSee('modal_name');
        $response->assertSee('modal_author');
        $response->assertSee('modal_stock');
        $response->assertSee('modal_price');
        $response->assertSee('modal_rental_price');
        $response->assertSee('Lưu / Thêm mới');
    }

    public function test_admin_can_create_product_with_author_and_image_url_and_persists_to_db(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $category = Category::create([
            'name' => 'Tâm lý học',
            'slug' => 'tam-ly-hoc',
            'order_index' => 1,
        ]);

        $postData = [
            'name' => 'Tư Duy Nhanh Và Chậm',
            'author' => 'Daniel Kahneman',
            'category_id' => $category->id,
            'stock' => 15,
            'price' => 189000,
            'rental_price_per_day' => 9500,
            'image_url' => 'https://example.com/books/tu-duy-nhanh-va-cham.jpg',
            'description' => 'Cuốn sách tâm lý học kinh điển',
        ];

        $response = $this->actingAs($admin)->post(route('products.store'), $postData);

        $response->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Tư Duy Nhanh Và Chậm',
            'author' => 'Daniel Kahneman',
            'category_id' => $category->id,
            'stock' => 15,
            'price' => 189000,
            'rental_price_per_day' => 9500,
            'image' => 'https://example.com/books/tu-duy-nhanh-va-cham.jpg',
        ]);

        // Kiểm tra sách mới xuất hiện ngay trên danh sách sản phẩm
        $indexResponse = $this->actingAs($admin)->get(route('products.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Tư Duy Nhanh Và Chậm');
        $indexResponse->assertSee('Daniel Kahneman');
        $indexResponse->assertSee('189.000');
    }

    public function test_catalog_pagination_is_configured_to_24_products_per_page(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            Product::create([
                'name' => "Sách Mẫu Phân Trang Số {$i}",
                'price' => 100000 + ($i * 1000),
                'stock' => 5,
            ]);
        }

        $responsePage1 = $this->get(route('products.index'));
        $responsePage1->assertOk();
        $productsPage1 = $responsePage1->viewData('products');

        $this->assertEquals(24, $productsPage1->perPage());
        $this->assertEquals(25, $productsPage1->total());
        $this->assertCount(24, $productsPage1->items());
        $this->assertTrue($productsPage1->hasPages());

        $responsePage2 = $this->get(route('products.index', ['page' => 2]));
        $responsePage2->assertOk();
        $productsPage2 = $responsePage2->viewData('products');
        $this->assertCount(1, $productsPage2->items());
    }

    public function test_product_cards_display_rating_favorite_button_and_hot_badge(): void
    {
        $product = Product::create([
            'name' => 'Đắc Nhân Tâm',
            'author' => 'Dale Carnegie',
            'price' => 120000,
            'stock' => 10,
        ]);

        BookRental::create([
            'product_id' => $product->id,
            'renter_name' => 'Độc giả 1',
            'book_title' => $product->name,
            'rental_days' => 2,
            'daily_rate' => 0,
            'total_price' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'status' => 'Đang mượn',
        ]);
        Product::clearHotBadgesCache();

        $response = $this->get(route('products.index'));
        $response->assertOk();

        // Kiểm tra hiển thị đánh giá sao (/5) & lượt đánh giá
        $response->assertSee('/5');
        $response->assertSee('đánh giá');

        // Kiểm tra nút Tim yêu thích (Alpine toggle)
        $response->assertSee('$store.favorites.toggle('.$product->id, false);

        // Kiểm tra có badge Hot nổi bật
        $response->assertSee('Hot Tuần');
    }

    public function test_product_detail_has_previous_and_next_navigation_buttons(): void
    {
        $book1 = Product::create([
            'name' => 'Sách Tập 1',
            'price' => 100000,
            'stock' => 5,
        ]);
        $book2 = Product::create([
            'name' => 'Sách Tập 2',
            'price' => 110000,
            'stock' => 5,
        ]);
        $book3 = Product::create([
            'name' => 'Sách Tập 3',
            'price' => 120000,
            'stock' => 5,
        ]);

        // 1. Khi ở cuốn giữa ($book2)
        $response = $this->get(route('products.show', $book2->id));
        $response->assertOk();
        $response->assertSee(route('products.show', $book1->id));
        $response->assertSee(route('products.show', $book3->id));
        $response->assertSee('Sách trước: Sách Tập 1');
        $response->assertSee('Sách tiếp: Sách Tập 3');

        // 2. Khi ở cuốn đầu ($book1), nút Sách trước bị disabled
        $responseFirst = $this->get(route('products.show', $book1->id));
        $responseFirst->assertOk();
        $responseFirst->assertSee('Đã ở cuốn sách đầu tiên');
        $responseFirst->assertSee(route('products.show', $book2->id));

        // 3. Khi ở cuốn cuối ($book3), nút Sách tiếp bị disabled
        $responseLast = $this->get(route('products.show', $book3->id));
        $responseLast->assertOk();
        $responseLast->assertSee('Đã ở cuốn sách cuối cùng');
        $responseLast->assertSee(route('products.show', $book2->id));
    }

    public function test_product_navigation_respects_category_filter(): void
    {
        $cat1 = Category::create([
            'name' => 'Văn học',
            'slug' => 'van-hoc',
            'order_index' => 1,
        ]);
        $cat2 = Category::create([
            'name' => 'Khoa học',
            'slug' => 'khoa-hoc',
            'order_index' => 2,
        ]);

        $book1 = Product::create([
            'name' => 'Văn Học 1',
            'price' => 50000,
            'stock' => 5,
            'category_id' => $cat1->id,
        ]);
        $bookOther = Product::create([
            'name' => 'Khoa Học 1',
            'price' => 60000,
            'stock' => 5,
            'category_id' => $cat2->id,
        ]);
        $book2 = Product::create([
            'name' => 'Văn Học 2',
            'price' => 70000,
            'stock' => 5,
            'category_id' => $cat1->id,
        ]);

        // Điều hướng có tham số category=van-hoc
        $response = $this->get(route('products.show', ['product' => $book1->id, 'category' => 'van-hoc']));
        $response->assertOk();
        $response->assertSee(route('products.show', ['product' => $book2->id, 'category' => 'van-hoc']));
        $response->assertDontSee(route('products.show', ['product' => $bookOther->id, 'category' => 'van-hoc']));
    }

    public function test_reader_sees_lock_notice_when_not_rented_or_borrowed(): void
    {
        $product = Product::create([
            'name' => 'Sách Thử Quyền Đọc',
            'price' => 120000,
            'rental_price_per_day' => 4000,
            'stock' => 5,
        ]);

        $response = $this->get(route('products.show', $product));
        $response->assertOk();
        $response->assertSee('Phải thuê hoặc mượn thì mới được đọc sách');
    }

    public function test_reader_sees_read_online_button_when_active_rental_exists(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'name' => 'Sách Đã Thuê',
            'price' => 120000,
            'rental_price_per_day' => 4000,
            'stock' => 5,
        ]);

        BookRental::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'renter_name' => $user->name,
            'book_title' => $product->name,
            'rental_days' => 5,
            'daily_rate' => 4000,
            'total_price' => 20000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'status' => 'Đang thuê',
        ]);

        $response = $this->actingAs($user)->get(route('products.show', $product));
        $response->assertOk();
        $response->assertSee('Đọc sách trực tuyến');
        $response->assertSee('Đọc ngay');
    }
}
