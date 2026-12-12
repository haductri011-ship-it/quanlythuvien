<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnlineServiceContentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kiểm tra trang Giới thiệu (About) hiển thị nội dung 24/7 online và không còn giao sách hỏa tốc
     */
    public function test_about_page_displays_online_service_metrics_and_no_physical_delivery(): void
    {
        $response = $this->get(route('about'));

        $response->assertStatus(200);
        $response->assertSee('24/7');
        $response->assertSee('Mở khóa & đọc online ngay lập tức', false);
        $response->assertDontSee('2 Giờ');
        $response->assertDontSee('Giao sách hoả tốc');
        $response->assertDontSee('Giao sách hỏa tốc');
        $response->assertDontSee('Giao nhận tận nơi');
    }

    /**
     * Kiểm tra trang FAQs không còn danh mục giao nhận & ship hàng vật lý, thay bằng đọc online 24/7
     */
    public function test_faqs_page_displays_online_reading_content_and_no_shipping_category(): void
    {
        $response = $this->get(route('faqs'));

        $response->assertStatus(200);
        $response->assertSee('Đọc sách trực tuyến 24/7');
        $response->assertSee('Mở khóa & đọc sách online ngay lập tức 24/7', false);
        $response->assertDontSee('Giao nhận & Ship hàng');
        $response->assertDontSee('giao sách hoả tốc 2h');
        $response->assertDontSee('giao sách hỏa tốc');
        $response->assertDontSee('Giao nhận tận nơi');
    }

    /**
     * Kiểm tra trang Chi tiết sách hiển thị cam kết dịch vụ số Tức thì 24/7
     */
    public function test_product_detail_page_displays_online_service_commitments(): void
    {
        $category = Category::create([
            'name' => 'Công nghệ',
            'slug' => 'cong-nghe',
        ]);

        $product = Product::create([
            'name' => 'Lập trình Laravel 12',
            'price' => 150000,
            'stock' => 5,
            'category_id' => $category->id,
            'description' => 'Mô tả sách công nghệ',
        ]);

        $response = $this->get(route('products.show', $product->id));

        $response->assertStatus(200);
        $response->assertSee('Tức thì 24/7:');
        $response->assertSee('Mở khóa & đọc sách online ngay lập tức', false);
        $response->assertSee('Nền tảng đọc sách số online 100%');
        $response->assertDontSee('Giao sách hoả tốc');
        $response->assertDontSee('Giao sách hỏa tốc');
        $response->assertDontSee('Giao nhận tận nơi');
    }

    /**
     * Kiểm tra Footer trên toàn hệ thống hiển thị thông điệp nền tảng đọc sách online tức thì 24/7
     */
    public function test_footer_displays_24_7_instant_reading_commitments(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Tức thì 24/7: Đọc online ngay lập tức');
        $response->assertSee('Đọc sách trực tuyến mọi lúc, mọi nơi');
        $response->assertSee('Nền tảng Đọc sách số Online 100%');
        $response->assertDontSee('Giao sách hoả tốc');
        $response->assertDontSee('Giao sách hỏa tốc');
        $response->assertDontSee('Giao nhận tận nơi');
    }
}
