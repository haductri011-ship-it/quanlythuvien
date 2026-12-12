<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookReaderThemeTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create([
            'name' => 'Kỹ năng sống',
            'slug' => 'ky-nang-song',
        ]);

        $this->product = Product::create([
            'name' => 'Nhà Giả Kim',
            'author' => 'Paulo Coelho',
            'price' => 99000,
            'stock' => 10,
            'category_id' => $category->id,
            'description' => 'Một cuốn sách tuyệt vời về ước mơ và định mệnh.',
        ]);
    }

    /**
     * Kiểm tra cấu trúc theme buttons trong popup Cỡ chữ & Giao diện
     */
    public function test_reader_page_has_theme_selection_buttons_with_action_bindings(): void
    {
        $response = $this->get(route('products.read', $this->product->id));

        $response->assertStatus(200);

        // Kiểm tra sự kiện đổi theme trên 3 nút
        $response->assertSee('setTheme(\'light\')', false);
        $response->assertSee('setTheme(\'sepia\')', false);
        $response->assertSee('setTheme(\'dark\')', false);

        // Kiểm tra nhãn hiển thị 3 theme
        $response->assertSee('Trắng');
        $response->assertSee('Màu be');
        $response->assertSee('Dark Gray');
    }

    /**
     * Kiểm tra lớp phủ Ombre chéo từ góc trên và cơ chế chống chớp hình khi F5
     */
    public function test_reader_page_has_diagonal_ombre_overlay_and_hydration_scripts(): void
    {
        $response = $this->get(route('products.read', $this->product->id));

        $response->assertStatus(200);

        // Kiểm tra ambient overlay
        $response->assertSee('id="reader-ambient-overlay"', false);
        $response->assertSee('bg-gradient-to-br', false);

        // Kiểm tra script chống chớp hình F5 từ localStorage
        $response->assertSee('localStorage.getItem(\'genz_reader_theme\')', false);
        $response->assertSee('__GENZ_INITIAL_THEME__', false);
        $response->assertSee('@reader-theme-changed.window="theme = $event.detail.theme"', false);
    }
}
