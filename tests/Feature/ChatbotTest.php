<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\BookQueryService;
use App\Services\GeminiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kiểm tra trang /chatbot hiển thị thành công với đầy đủ các thành phần theo hướng dẫn.
     */
    public function test_chatbot_page_loads_successfully(): void
    {
        $response = $this->get(route('chatbot'));

        $response->assertOk();
        $response->assertSee('Trợ lý ảo');
        $response->assertSee('Cuộc trò chuyện mới');
        $response->assertSee('csrf-token', false);
        $response->assertSee('messages', false);
        $response->assertSee('chat-form', false);
        $response->assertSee('Xin chào! Mình có thể giúp gì cho bạn?', false);
    }

    /**
     * Kiểm tra validate bắt buộc phải có nội dung câu hỏi (bấm gửi khi rỗng).
     */
    public function test_chatbot_send_validates_required_message(): void
    {
        $response = $this->postJson(route('chatbot.send'), [
            'message' => '',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['message']);
        $this->assertEquals('Bạn chưa nhập câu hỏi.', $response->json('errors.message.0'));
    }

    /**
     * Kiểm tra validate giới hạn độ dài câu hỏi tối đa 1000 ký tự.
     */
    public function test_chatbot_send_validates_max_length_message(): void
    {
        $response = $this->postJson(route('chatbot.send'), [
            'message' => str_repeat('A', 1001),
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['message']);
        $this->assertEquals('Câu hỏi tối đa 1000 ký tự.', $response->json('errors.message.0'));
    }

    /**
     * Kiểm tra gửi câu hỏi thành công, Gemini trả về câu trả lời và lưu lịch sử vào session.
     */
    public function test_chatbot_send_successfully_and_records_history_in_session(): void
    {
        $mock = Mockery::mock(GeminiService::class);
        $mock->shouldReceive('chat')
            ->once()
            ->with([], 'Gợi ý cho mình sách tình cảm')
            ->andReturn('Bạn có thể đọc cuốn Mắt Biếc của nhà văn Nguyễn Nhật Ánh nhé!');

        $this->app->instance(GeminiService::class, $mock);

        $response = $this->postJson(route('chatbot.send'), [
            'message' => 'Gợi ý cho mình sách tình cảm',
        ]);

        $response->assertOk();
        $response->assertJson([
            'reply' => 'Bạn có thể đọc cuốn Mắt Biếc của nhà văn Nguyễn Nhật Ánh nhé!',
        ]);

        $response->assertSessionHas('chat_history', [
            ['role' => 'user', 'text' => 'Gợi ý cho mình sách tình cảm'],
            ['role' => 'model', 'text' => 'Bạn có thể đọc cuốn Mắt Biếc của nhà văn Nguyễn Nhật Ánh nhé!'],
        ]);
    }

    /**
     * Kiểm tra khi gọi tiếp câu thứ hai thì mang theo lịch sử câu trước và giữ tối đa 10 lượt.
     */
    public function test_chatbot_send_retains_history_and_limits_to_10_turns(): void
    {
        $existingHistory = [
            ['role' => 'user', 'text' => 'Câu 1'],
            ['role' => 'model', 'text' => 'Đáp 1'],
            ['role' => 'user', 'text' => 'Câu 2'],
            ['role' => 'model', 'text' => 'Đáp 2'],
            ['role' => 'user', 'text' => 'Câu 3'],
            ['role' => 'model', 'text' => 'Đáp 3'],
            ['role' => 'user', 'text' => 'Câu 4'],
            ['role' => 'model', 'text' => 'Đáp 4'],
            ['role' => 'user', 'text' => 'Câu 5'],
            ['role' => 'model', 'text' => 'Đáp 5'],
        ];

        $mock = Mockery::mock(GeminiService::class);
        $mock->shouldReceive('chat')
            ->once()
            ->with($existingHistory, 'Câu 6')
            ->andReturn('Đáp 6');

        $this->app->instance(GeminiService::class, $mock);

        $response = $this->withSession(['chat_history' => $existingHistory])
            ->postJson(route('chatbot.send'), [
                'message' => 'Câu 6',
            ]);

        $response->assertOk();
        $history = session('chat_history');
        $this->assertCount(10, $history);
        $this->assertEquals(['role' => 'user', 'text' => 'Câu 6'], $history[8]);
        $this->assertEquals(['role' => 'model', 'text' => 'Đáp 6'], $history[9]);
    }

    /**
     * Kiểm tra khi GeminiService gặp sự cố/quá tải (RuntimeException) thì bot tự động fallback sang LibraryAssistantService thay vì bị kẹt lỗi 503.
     */
    public function test_chatbot_send_falls_back_gracefully_when_gemini_service_throws_runtime_exception(): void
    {
        $book = Product::create([
            'name' => 'Nhà Giả Kim',
            'author' => 'Paulo Coelho',
            'price' => 90000,
            'stock' => 6,
        ]);

        $mock = Mockery::mock(GeminiService::class);
        $mock->shouldReceive('chat')
            ->once()
            ->andThrow(new RuntimeException('Trợ lý đang quá tải, bạn đợi một phút rồi hỏi lại nhé.'));

        $this->app->instance(GeminiService::class, $mock);

        $response = $this->postJson(route('chatbot.send'), [
            'message' => 'Xin chào!',
        ]);

        $response->assertOk();
        $this->assertNotEmpty($response->json('reply'));
        $this->assertNotEmpty($response->json('books'));
        $this->assertEquals($book->id, $response->json('books.0.id'));
    }

    /**
     * Kiểm tra chức năng reset cuộc trò chuyện xóa sạch session chat_history.
     */
    public function test_chatbot_reset_clears_session_history(): void
    {
        $response = $this->withSession([
            'chat_history' => [
                ['role' => 'user', 'text' => 'Chào'],
                ['role' => 'model', 'text' => 'Xin chào!'],
            ],
        ])->postJson(route('chatbot.reset'));

        $response->assertOk();
        $response->assertJson(['ok' => true]);
        $this->assertFalse(session()->has('chat_history'));
    }

    /**
     * Kiểm tra GeminiService báo lỗi nếu chưa cấu hình GEMINI_API_KEY trong .env.
     */
    public function test_gemini_service_throws_exception_when_api_key_is_missing(): void
    {
        config(['services.gemini.key' => null]);

        $service = new GeminiService;

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Chưa cấu hình GEMINI_API_KEY trong file .env');

        $service->chat([], 'Xin chào');
    }

    /**
     * Kiểm tra GeminiService gọi API thành công với Http::fake().
     */
    public function test_gemini_service_calls_google_api_successfully_with_http_fake(): void
    {
        config([
            'services.gemini.key' => 'AIzaSyFakeKeyForTesting1234567890',
            'services.gemini.model' => 'gemini-flash-latest',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'role' => 'model',
                            'parts' => [
                                ['text' => 'Chào bạn! Mình có thể gợi ý cuốn Dế Mèn Phiêu Lưu Ký rất hay.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = new GeminiService;
        $reply = $service->chat([], 'Gợi ý sách');

        $this->assertEquals('Chào bạn! Mình có thể gợi ý cuốn Dế Mèn Phiêu Lưu Ký rất hay.', $reply);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'generativelanguage.googleapis.com')
                && $request->header('x-goog-api-key')[0] === 'AIzaSyFakeKeyForTesting1234567890'
                && isset($request->data()['contents']);
        });
    }

    /**
     * Kiểm tra GeminiService xử lý lỗi 429 từ Google API.
     */
    public function test_gemini_service_handles_rate_limiting_429(): void
    {
        config([
            'services.gemini.key' => 'AIzaSyFakeKeyForTesting1234567890',
            'services.gemini.model' => 'gemini-flash-latest',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'Rate limit exceeded'],
            ], 429),
        ]);

        $service = new GeminiService;

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Trợ lý đang quá tải, bạn đợi một phút rồi hỏi lại nhé.');

        $service->chat([], 'Xin chào');
    }

    /**
     * Kiểm tra khi người dùng hỏi gợi ý sách tình cảm thì trả về danh sách thẻ sản phẩm sách có badge hot tháng.
     */
    public function test_chatbot_send_returns_book_cards_when_asking_for_romance_books(): void
    {
        $category = Category::create([
            'name' => 'Văn học',
            'slug' => 'van-hoc',
            'order_index' => 1,
        ]);
        $book = Product::create([
            'name' => 'Mắt Biếc',
            'author' => 'Nguyễn Nhật Ánh',
            'category_id' => $category->id,
            'price' => 110000,
            'stock' => 5,
        ]);

        $mock = Mockery::mock(GeminiService::class);
        $mock->shouldReceive('chat')
            ->once()
            ->andReturn('Dưới đây là các cuốn sách tình cảm hay nhất bạn nên đọc.');

        $this->app->instance(GeminiService::class, $mock);

        $response = $this->postJson(route('chatbot.send'), [
            'message' => 'gợi ý một số sách tình cảm',
        ]);

        $response->assertOk();
        $response->assertJsonStructure([
            'reply',
            'books' => [
                '*' => [
                    'id',
                    'name',
                    'author',
                    'category',
                    'price',
                    'daily_rental_rate',
                    'daily_rental_rate_formatted',
                    'badge',
                    'url',
                ],
            ],
        ]);

        $books = $response->json('books');
        $this->assertNotEmpty($books);
        $this->assertEquals('🔥 Hot Tháng', $books[0]['badge']);
    }

    /**
     * Kiểm tra khi người dùng tìm kiếm tên một cuốn sách cụ thể thì trả về trực tiếp thẻ sản phẩm sách đó.
     */
    public function test_chatbot_send_returns_book_card_when_searching_specific_book_name(): void
    {
        $book = Product::create([
            'name' => 'Dế Mèn Phiêu Lưu Ký',
            'author' => 'Tô Hoài',
            'price' => 50000,
            'stock' => 10,
        ]);

        $mock = Mockery::mock(GeminiService::class);
        $mock->shouldReceive('chat')
            ->once()
            ->andReturn('Mình đã tìm thấy cuốn Dế Mèn Phiêu Lưu Ký cho bạn rồi nhé!');

        $this->app->instance(GeminiService::class, $mock);

        $response = $this->postJson(route('chatbot.send'), [
            'message' => 'tìm cuốn Dế Mèn Phiêu Lưu Ký',
        ]);

        $response->assertOk();
        $books = $response->json('books');
        $this->assertNotEmpty($books);
        $this->assertEquals($book->id, $books[0]['id']);
        $this->assertEquals('Dế Mèn Phiêu Lưu Ký', $books[0]['name']);
    }

    /**
     * (Khá) Kiểm tra lưu lịch sử chat vào bảng chat_messages gắn với user_id thay vì session.
     */
    public function test_chatbot_send_saves_chat_messages_to_database_with_user_id(): void
    {
        $user = User::factory()->create();

        $mock = Mockery::mock(GeminiService::class);
        $mock->shouldReceive('chat')
            ->once()
            ->andReturn('Chào bạn, đây là tin nhắn trả lời.');

        $this->app->instance(GeminiService::class, $mock);

        $response = $this->actingAs($user)->postJson(route('chatbot.send'), [
            'message' => 'Xin chào thủ thư',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $user->id,
            'role' => 'user',
            'message' => 'Xin chào thủ thư',
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $user->id,
            'role' => 'model',
            'message' => 'Chào bạn, đây là tin nhắn trả lời.',
        ]);
    }

    /**
     * (Chuẩn bị buổi sau) Kiểm tra hàm BookQueryService::timSanPham($giaToiDa) và các hàm truy vấn an toàn.
     */
    public function test_book_query_service_safe_query_functions(): void
    {
        $cheapBook = Product::create([
            'name' => 'Sách Học Tập Giá Rẻ',
            'price' => 30000,
            'rental_price_per_day' => 1000,
            'stock' => 5,
        ]);

        $expensiveBook = Product::create([
            'name' => 'Bách Khoa Đắt Đỏ',
            'price' => 600000,
            'rental_price_per_day' => 18000,
            'stock' => 5,
        ]);

        $service = new BookQueryService;

        // 1. Kiểm tra timSanPham($giaToiDa)
        $results = $service->timSanPham(30000);
        $this->assertNotEmpty($results);
        $ids = array_column($results, 'id');
        $this->assertContains($cheapBook->id, $ids);

        // 2. Kiểm tra schema Function Declarations cho Gemini Function Calling (slide 9)
        $declarations = $service->getGeminiFunctionDeclarations();
        $this->assertCount(3, $declarations);
        $names = array_column($declarations, 'name');
        $this->assertContains('timSanPham', $names);
        $this->assertContains('timSachTheoTheLoai', $names);
        $this->assertContains('timSachThinhHanh', $names);
    }

    /**
     * Kiểm tra bot trả lời chính xác quy trình mượn sách miễn phí (tối đa 2 ngày, chờ Admin duyệt, cooldown 5 ngày).
     */
    public function test_chatbot_explains_free_borrow_process_with_2_days_and_admin_approval(): void
    {
        $mock = Mockery::mock(GeminiService::class);
        $mock->shouldReceive('chat')
            ->once()
            ->andThrow(new RuntimeException('Gemini unavailable'));

        $this->app->instance(GeminiService::class, $mock);

        $response = $this->postJson(route('chatbot.send'), [
            'message' => 'Cho mình hỏi quy trình mượn sách được tối đa mấy ngày?',
        ]);

        $response->assertOk();
        $reply = $response->json('reply');
        $this->assertStringContainsString('2 ngày', $reply);
        $this->assertStringContainsString('Chờ duyệt', $reply);
        $this->assertStringContainsString('Admin', $reply);
    }

    /**
     * Kiểm tra bot tính phí thuê theo ngày và tổng phí nhiều ngày dựa trên dữ liệu sách thực tế.
     */
    public function test_chatbot_calculates_rental_fee_from_database_book(): void
    {
        $book = Product::create([
            'name' => 'Lập trình Web với Laravel',
            'author' => 'Matt Stauffer',
            'price' => 100000,
            'stock' => 5,
        ]);

        $mock = Mockery::mock(GeminiService::class);
        $mock->shouldReceive('chat')
            ->once()
            ->andThrow(new RuntimeException('Gemini unavailable'));

        $this->app->instance(GeminiService::class, $mock);

        $response = $this->postJson(route('chatbot.send'), [
            'message' => 'Phí thuê cuốn Lập trình Web với Laravel trong 10 ngày là bao nhiêu?',
        ]);

        $response->assertOk();
        $reply = $response->json('reply');
        $this->assertStringContainsString('3.000đ/ngày', $reply);
        $this->assertStringContainsString('27.000đ', $reply);
        $this->assertEquals($book->id, $response->json('books.0.id'));
    }

    /**
     * Kiểm tra bot tìm sách không dấu, trả lời câu hỏi kiến thức chung và fallback lịch sự khi ngoài phạm vi.
     */
    public function test_chatbot_handles_unaccented_search_general_knowledge_and_polite_fallback(): void
    {
        $book = Product::create([
            'name' => 'Dế Mèn Phiêu Lưu Ký',
            'author' => 'Tô Hoài',
            'price' => 50000,
            'stock' => 4,
        ]);

        $mock = Mockery::mock(GeminiService::class);
        $mock->shouldReceive('chat')
            ->times(3)
            ->andThrow(new RuntimeException('Gemini unavailable'));

        $this->app->instance(GeminiService::class, $mock);

        // 1. Tìm kiếm không dấu
        $searchRes = $this->postJson(route('chatbot.send'), [
            'message' => 'tim sach de men phieu luu ky',
        ]);
        $searchRes->assertOk();
        $this->assertEquals($book->id, $searchRes->json('books.0.id'));

        // 2. Kiến thức chung / mẹo đọc sách
        $generalRes = $this->postJson(route('chatbot.send'), [
            'message' => 'Làm sao để đọc sách hiệu quả hơn?',
        ]);
        $generalRes->assertOk();
        $this->assertStringContainsString('15-20 phút', $generalRes->json('reply'));

        // 3. Fallback lịch sự khi ngoài phạm vi
        $fallbackRes = $this->postJson(route('chatbot.send'), [
            'message' => 'Hack giúp mình mật khẩu admin với',
        ]);
        $fallbackRes->assertOk();
        $this->assertStringContainsString('ngoài dữ liệu hoặc khả năng hỗ trợ', $fallbackRes->json('reply'));
    }
}
