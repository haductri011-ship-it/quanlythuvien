<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Product;
use App\Services\BookQueryService;
use App\Services\GeminiService;
use App\Services\LibraryAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

class ChatbotController extends Controller
{
    /**
     * Hiển thị trang chat với Trợ lý ảo
     */
    public function index(): View
    {
        return view('chatbot');
    }

    /**
     * Lấy lịch sử chat đã lưu trong bảng chat_messages (gắn với user_id hoặc session_id)
     */
    public function history(): JsonResponse
    {
        $messages = ChatMessage::forCurrentUser()
            ->latest()
            ->take(30)
            ->get()
            ->reverse()
            ->map(function (ChatMessage $m) {
                return [
                    'id' => $m->id,
                    'role' => $m->role,
                    'message' => $m->message,
                    'books' => $m->books ?? [],
                    'time' => $m->created_at->format('H:i'),
                ];
            })
            ->values();

        return response()->json(['messages' => $messages]);
    }

    /**
     * Nhận câu hỏi, gọi GeminiService, tự động tìm kiếm thẻ sản phẩm sách liên quan,
     * lưu lịch sử chat vào bảng chat_messages gắn với user_id thay vì session.
     */
    public function send(
        Request $request,
        GeminiService $gemini,
        BookQueryService $bookQuery,
        LibraryAssistantService $assistant
    ): JsonResponse {
        $data = $request->validate([
            'message' => 'required|string|max:1000',
        ], [
            'message.required' => 'Bạn chưa nhập câu hỏi.',
            'message.max' => 'Câu hỏi tối đa 1000 ký tự.',
        ]);

        // 1. Lấy lịch sử hội thoại: Ưu tiên bảng chat_messages theo user_id, fallback session
        $history = session('chat_history', []);
        if (empty($history)) {
            $dbMessages = ChatMessage::forCurrentUser()
                ->latest()
                ->take(10)
                ->get()
                ->reverse();

            if ($dbMessages->isNotEmpty()) {
                $history = $dbMessages->map(function (ChatMessage $m) {
                    return ['role' => $m->role, 'text' => $m->message];
                })->values()->toArray();
            }
        }

        // 2. Gửi câu hỏi lên Gemini; nếu Gemini quá tải/lỗi thì fallback sang LibraryAssistantService để bot không bị kẹt
        $books = [];
        try {
            $reply = $gemini->chat($history, $data['message']);
            $books = $this->findRelatedBooks($data['message'], $reply, $bookQuery);
        } catch (RuntimeException $e) {
            Log::warning('Chatbot fallback sang LibraryAssistantService', ['reason' => $e->getMessage()]);
            $fallback = $assistant->respond($data['message'], $history);
            $reply = $fallback['reply'];
            $books = $fallback['books'];
        }

        // 4. (Khá) Lưu lịch sử chat vào bảng chat_messages gắn với user_id thay vì session
        $userId = auth()->id();
        $sessionId = session()->getId();

        ChatMessage::create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'role' => 'user',
            'message' => $data['message'],
        ]);

        ChatMessage::create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'role' => 'model',
            'message' => $reply,
            'books' => ! empty($books) ? $books : null,
        ]);

        // Cập nhật song song session để tương thích 100% với các bài test
        $history[] = ['role' => 'user', 'text' => $data['message']];
        $history[] = ['role' => 'model', 'text' => $reply];
        session(['chat_history' => array_slice($history, -10)]);

        return response()->json([
            'reply' => $reply,
            'books' => $books,
        ]);
    }

    /**
     * Tìm kiếm danh sách sản phẩm sách phù hợp dựa vào câu hỏi người dùng và câu trả lời của AI
     *
     * @return array<int, array<string, mixed>>
     */
    private function findRelatedBooks(string $query, string $reply, BookQueryService $bookQuery): array
    {
        $queryLower = mb_strtolower(trim($query), 'UTF-8');

        // 0. Giao tiếp kết thúc / cảm ơn -> không ép hiển thị thẻ sách
        if (preg_match('/^(cảm ơn|cam on|thank|thanks|tạm biệt|bye)\b/ui', $queryLower)) {
            return [];
        }

        // 1. Khi người dùng chào hỏi (hi, hello, xin chào) -> gợi ý ngay 2 cuốn sách hot nổi bật
        if (preg_match('/^(hi|hello|hey|xin chào|chào|chào bạn|alo)\b/ui', $queryLower)) {
            return $bookQuery->timSachThinhHanh(2);
        }

        // 2. Sử dụng bộ tìm kiếm thông minh theo tên sách, tác giả, giá, thể loại, từ khóa không dấu
        $smartResults = $bookQuery->timSachThongMinh($query, 3);
        if (! empty($smartResults)) {
            return $smartResults;
        }

        // 3. Trích xuất mã sách xuất hiện trong câu trả lời của AI nếu có
        if (preg_match_all('/Mã\s*#(\d+)/i', $reply, $matches)) {
            $ids = array_unique(array_map('intval', $matches[1]));
            $found = Product::with('category')->withCount('rentals')->whereIn('id', $ids)->get();
            if ($found->isNotEmpty()) {
                return $bookQuery->formatResults($found->take(3));
            }
        }

        return [];
    }

    /**
     * Xóa lịch sử trong bảng chat_messages và session, bắt đầu hội thoại mới
     */
    public function reset(): JsonResponse
    {
        ChatMessage::forCurrentUser()->delete();
        session()->forget('chat_history');

        return response()->json(['ok' => true]);
    }
}
