<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductJsonImportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Khách vãng lai và thành viên thường không có quyền truy cập endpoint import JSON.
     */
    public function test_guest_and_regular_user_cannot_import_products_via_json(): void
    {
        $guestResponse = $this->post(route('products.import-json'), [
            'json_data' => json_encode(['name' => 'Book Test', 'price' => 50000]),
        ]);
        $guestResponse->assertRedirect(route('login'));

        $regularUser = User::factory()->create(['role' => 'user']);
        $userResponse = $this->actingAs($regularUser)->post(route('products.import-json'), [
            'json_data' => json_encode(['name' => 'Book Test', 'price' => 50000]),
        ]);
        $userResponse->assertForbidden();
    }

    /**
     * Admin có thể nhập một sản phẩm đơn lẻ thông qua chuỗi JSON trong textarea.
     */
    public function test_admin_can_import_single_product_via_json_text(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $category = Category::create([
            'name' => 'Văn học cổ điển',
            'slug' => 'van-hoc-co-dien',
            'order_index' => 1,
        ]);

        $payload = [
            'name' => 'Dế Mèn Phiêu Lưu Ký',
            'author' => 'Tô Hoài',
            'category' => 'van-hoc-co-dien',
            'price' => 85000,
            'rental_price_per_day' => 2500,
            'stock' => 15,
            'description' => 'Tác phẩm văn học thiếu nhi kinh điển.',
            'image_url' => 'https://example.com/demen.jpg',
        ];

        $response = $this->actingAs($admin)->post(route('products.import-json'), [
            'json_data' => json_encode($payload),
        ]);

        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'name' => 'Dế Mèn Phiêu Lưu Ký',
            'author' => 'Tô Hoài',
            'category_id' => $category->id,
            'price' => 85000,
            'rental_price_per_day' => 2500,
            'stock' => 15,
            'image' => 'https://example.com/demen.jpg',
        ]);
    }

    /**
     * Admin có thể nhập danh sách nhiều sản phẩm từ một mảng JSON.
     */
    public function test_admin_can_import_multiple_products_via_json_array(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $books = [
            [
                'name' => 'Mắt Biếc',
                'author' => 'Nguyễn Nhật Ánh',
                'price' => 110000,
                'rental_price_per_day' => 3300,
                'stock' => 20,
            ],
            [
                'name' => 'Tôi Thấy Hoa Vàng Trên Cỏ Xanh',
                'author' => 'Nguyễn Nhật Ánh',
                'price' => 125000,
                'rental_price_per_day' => 3750,
                'stock' => 12,
            ],
            [
                'name' => 'Cô Gái Đến Từ Hôm Qua',
                'author' => 'Nguyễn Nhật Ánh',
                'price' => 90000,
                'stock' => 8,
            ],
        ];

        $response = $this->actingAs($admin)->post(route('products.import-json'), [
            'json_data' => json_encode($books),
        ]);

        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('products', 3);
        $this->assertDatabaseHas('products', ['name' => 'Mắt Biếc', 'price' => 110000]);
        $this->assertDatabaseHas('products', ['name' => 'Tôi Thấy Hoa Vàng Trên Cỏ Xanh', 'price' => 125000]);
        $this->assertDatabaseHas('products', ['name' => 'Cô Gái Đến Từ Hôm Qua', 'price' => 90000]);
    }

    /**
     * Nhập JSON được bọc trong khóa 'products' hoặc 'data'.
     */
    public function test_admin_can_import_products_wrapped_in_root_key(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $wrapped = [
            'status' => 'ok',
            'products' => [
                [
                    'name' => 'Lược Sử Thời Gian',
                    'author' => 'Stephen Hawking',
                    'price' => 170000,
                ],
            ],
        ];

        $response = $this->actingAs($admin)->post(route('products.import-json'), [
            'json_data' => json_encode($wrapped),
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'name' => 'Lược Sử Thời Gian',
            'author' => 'Stephen Hawking',
            'price' => 170000,
        ]);
    }

    /**
     * Admin có thể tải lên tệp .json để thêm sản phẩm vào kho.
     */
    public function test_admin_can_import_products_via_uploaded_json_file(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $content = json_encode([
            [
                'name' => 'Chiến Binh Cầu Vồng',
                'author' => 'Andrea Hirata',
                'price' => 105000,
                'stock' => 14,
            ],
        ]);

        $file = UploadedFile::fake()->createWithContent('books.json', $content);

        $response = $this->actingAs($admin)->post(route('products.import-json'), [
            'json_file' => $file,
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'name' => 'Chiến Binh Cầu Vồng',
            'price' => 105000,
        ]);
    }

    /**
     * Tự động nhận diện danh mục hoặc tạo mới nếu chưa tồn tại.
     */
    public function test_smart_category_matching_and_auto_creation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $existing = Category::create([
            'name' => 'Khoa học viễn tưởng',
            'slug' => 'khoa-hoc-vien-tuong',
            'order_index' => 1,
        ]);

        $payload = [
            [
                'name' => 'Dune Xứ Cát',
                'price' => 200000,
                'category' => 'Khoa học viễn tưởng',
            ],
            [
                'name' => 'Khởi Nghiệp Tinh Gọn',
                'price' => 150000,
                'category' => 'Kinh tế & Khởi nghiệp',
            ],
        ];

        $response = $this->actingAs($admin)->post(route('products.import-json'), [
            'json_data' => json_encode($payload),
        ]);

        $response->assertRedirect(route('products.index'));

        // Kiểm tra Dune thuộc về category đã có
        $dune = Product::where('name', 'Dune Xứ Cát')->first();
        $this->assertNotNull($dune);
        $this->assertEquals($existing->id, $dune->category_id);

        // Kiểm tra danh mục mới 'Kinh tế & Khởi nghiệp' được tự tạo
        $newCat = Category::where('name', 'Kinh tế & Khởi nghiệp')->first();
        $this->assertNotNull($newCat);
        $startupBook = Product::where('name', 'Khởi Nghiệp Tinh Gọn')->first();
        $this->assertEquals($newCat->id, $startupBook->category_id);
    }

    /**
     * Trả về lỗi khi JSON sai cú pháp.
     */
    public function test_import_fails_when_json_syntax_is_invalid(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('products.import-json'), [
            'json_data' => '{"name": "Lỗi thiếu dấu ngoặc đóng"',
        ]);

        $response->assertSessionHasErrors('json_data');
        $this->assertDatabaseCount('products', 0);
    }

    /**
     * Toàn bộ thao tác bị hủy (Rollback) nếu có một sản phẩm bị thiếu dữ liệu bắt buộc (tên hoặc giá).
     */
    public function test_import_rolls_back_completely_if_any_product_is_invalid(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $payload = [
            [
                'name' => 'Sách Hợp Lệ 1',
                'price' => 100000,
            ],
            [
                // Thiếu 'name'
                'author' => 'Ẩn danh',
                'price' => 50000,
            ],
        ];

        $response = $this->actingAs($admin)->post(route('products.import-json'), [
            'json_data' => json_encode($payload),
        ]);

        $response->assertSessionHasErrors('json_data');
        // Vì rollback nên không có cuốn sách nào được lưu
        $this->assertDatabaseCount('products', 0);
    }

    /**
     * Hỗ trợ API JSON response khi gọi bằng AJAX hoặc Accept: application/json.
     */
    public function test_admin_can_import_via_ajax_or_json_request(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $payload = [
            [
                'name' => 'Sách API 1',
                'price' => 80000,
            ],
            [
                'name' => 'Sách API 2',
                'price' => 90000,
            ],
        ];

        $response = $this->actingAs($admin)->postJson(route('products.import-json'), [
            'json_data' => json_encode($payload),
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'count' => 2,
            ]);

        $this->assertDatabaseCount('products', 2);
    }

    /**
     * Admin có thể dùng AI để chuẩn hóa văn bản thô / dữ liệu copy thành mảng JSON chuẩn.
     */
    public function test_admin_can_use_ai_to_parse_raw_text_into_json(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        [
                                            'name' => 'Đắc Nhân Tâm',
                                            'author' => 'Dale Carnegie',
                                            'category' => 'Kỹ năng sống',
                                            'price' => 120000,
                                            'rental_price_per_day' => 3600,
                                            'stock' => 15,
                                            'description' => 'Tác phẩm nghệ thuật ứng xử nổi tiếng.',
                                            'image_url' => 'https://example.com/dacnhantam.jpg',
                                        ],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($admin)->postJson(route('products.ai-parse-json'), [
            'raw_text' => '1. Đắc Nhân Tâm - Dale Carnegie - 120k',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'count' => 1,
            ]);

        $this->assertStringContainsString('Đắc Nhân Tâm', $response->json('json_string'));
    }

    /**
     * Báo lỗi 422 khi gửi chuỗi rỗng đến endpoint ai-parse-json.
     */
    public function test_ai_parse_json_validates_required_raw_text(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->postJson(route('products.ai-parse-json'), [
            'raw_text' => '   ',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }
}
