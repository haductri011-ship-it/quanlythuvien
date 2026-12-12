<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;

class LibraryAssistantService
{
    public function __construct(
        private readonly BookQueryService $bookQuery
    ) {}

    /**
     * Phản hồi thông minh dựa trên dữ liệu thực tế của Thư viện Gen Z và kiến thức giao tiếp tự nhiên.
     *
     * @param  array<int, array<string, mixed>>  $history
     * @return array{reply: string, books: array<int, array<string, mixed>>}
     */
    public function respond(string $message, array $history = []): array
    {
        $trimmed = trim($message);
        $lower = mb_strtolower($trimmed, 'UTF-8');

        // 1. Giao tiếp xã giao: cảm ơn / tạm biệt / hỏi thăm / giới thiệu bản thân
        if ($social = $this->handleSocialConversation($lower)) {
            return $social;
        }

        // 2. Chào hỏi mở đầu
        if (preg_match('/^(hi|hello|hey|xin chào|chào|chào bạn|alo|good morning|good afternoon|good evening)\b/ui', $lower)) {
            $trending = $this->bookQuery->timSachThinhHanh(2);
            $greetings = [
                'Chào bạn! Mình là Trợ lý ảo của Thư viện Gen Z. Bạn đang muốn tìm cuốn sách nào, hỏi về cách mượn/thuê sách hay cần gợi ý vài tựa sách hay hôm nay?',
                'Rất vui được hỗ trợ bạn tại Thư viện Gen Z! Bạn có thể nhắn tên sách, tác giả, thể loại yêu thích hoặc hỏi mình về phí thuê và quy trình mượn sách nhé.',
            ];

            return [
                'reply' => $greetings[abs(crc32($trimmed)) % count($greetings)],
                'books' => $trending,
            ];
        }

        // 3. Hỏi về quy trình mượn sách miễn phí (tối đa 2 ngày, chờ Admin duyệt, cooldown 5 ngày)
        if ($this->isBorrowProcessQuery($lower)) {
            $matchedBooks = $this->bookQuery->timSachThongMinh($trimmed, 2);
            $reply = 'Với hình thức **mượn sách miễn phí** tại Thư viện Gen Z, mỗi lần mượn có thời hạn **tối đa '.BorrowCooldownService::BORROW_DAYS.' ngày**. '
                .'Sau khi bạn bấm gửi yêu cầu mượn, phiếu sẽ chuyển sang trạng thái **Chờ duyệt** để **Admin kiểm tra và phê duyệt** trước khi mở khóa đọc. '
                .'Lưu ý nhỏ: khi hết '.BorrowCooldownService::BORROW_DAYS.' ngày mượn, bạn cần chờ **'.BorrowCooldownService::COOLDOWN_DAYS.' ngày** mới được mượn lại miễn phí chính cuốn đó (hoặc có thể chọn thuê theo ngày / nâng cấp VIP để đọc ngay).';

            if (! empty($matchedBooks)) {
                $first = $matchedBooks[0];
                $reply .= "\n\nCuốn **{$first['name']}** hiện còn **{$first['stock']}** bản trong kho, bạn có thể bấm vào thẻ bên dưới để gửi yêu cầu mượn ngay nhé.";
            }

            return [
                'reply' => $reply,
                'books' => $matchedBooks,
            ];
        }

        // 4. Hỏi về gói VIP đọc không giới hạn
        if (preg_match('/(gói vip|đăng ký vip|mua vip|nâng cấp vip|hạng kim cương|vip\b|thành viên vip)/ui', $lower)) {
            return [
                'reply' => 'Thư viện Gen Z hiện có 3 gói **VIP đọc sách không giới hạn**: '
                    .'**Gói 1 Tháng** (29.000đ, +29.000 EXP), **Gói 6 Tháng** (139.000đ, +80.000 EXP - tiết kiệm 20%) và **Gói 1 Năm MAX VIP** (239.000đ, +200.000 EXP - tiết kiệm 31%). '
                    .'Khi kích hoạt VIP, bạn được đọc toàn bộ kho sách trực tuyến mà không cần chờ duyệt hay trả phí thuê từng cuốn!',
                'books' => [],
            ];
        }

        // 5. Hỏi về phí thuê / giá thuê theo ngày hoặc tính tiền thuê nhiều ngày
        if ($this->isRentalPricingQuery($lower)) {
            return $this->handleRentalPricing($trimmed, $lower);
        }

        // 6. Hỏi về danh sách các thể loại hiện có
        if (preg_match('/(có những thể loại|danh mục sách|thể loại nào|gồm những loại sách|các thể loại)/ui', $lower)) {
            $categories = Category::withCount('products')
                ->orderByDesc('products_count')
                ->get()
                ->filter(fn (Category $c) => $c->products_count > 0)
                ->map(fn (Category $c) => "{$c->name} ({$c->products_count} cuốn)")
                ->values();

            $catText = $categories->isNotEmpty()
                ? $categories->implode(', ')
                : 'Văn học, Tiểu thuyết, Trinh thám, Khoa học, Tâm lý - Kỹ năng sống, Kinh tế & Khởi nghiệp, Manga - Comic';

            return [
                'reply' => "Kho sách Thư viện Gen Z hiện có nhiều thể loại phong phú như: {$catText}. Bạn thích thể loại nào để mình lọc gợi ý ngay cho bạn?",
                'books' => $this->bookQuery->timSachThinhHanh(2),
            ];
        }

        // 6.5 Câu hỏi kiến thức chung / mẹo đọc sách / chủ đề học tập đời sống
        if ($general = $this->handleGeneralKnowledge($lower)) {
            return $general;
        }

        // 7. Tìm kiếm sách / tác giả / thể loại / sách hot trực tiếp trong kho dữ liệu
        $matchedBooks = $this->bookQuery->timSachThongMinh($trimmed, 4);
        if (! empty($matchedBooks)) {
            return [
                'reply' => $this->buildBookMatchReply($trimmed, $lower, $matchedBooks),
                'books' => $matchedBooks,
            ];
        }

        // 9. Trường hợp người dùng hỏi một tên sách cụ thể nhưng chưa có trong kho
        if (preg_match('/(tìm|có sách|có cuốn|có truyện|muốn đọc|kiếm)\s+/ui', $lower)) {
            return [
                'reply' => 'Hiện mình chưa tìm thấy tựa sách khớp chính xác với yêu cầu trong kho Thư viện Gen Z. Bạn thử gõ tên ngắn gọn hơn hoặc tham khảo vài đầu sách đang được mượn nhiều bên dưới nhé!',
                'books' => $this->bookQuery->timSachThinhHanh(2),
            ];
        }

        // 10. Fallback lịch sự cho câu hỏi ngoài phạm vi hoặc chưa rõ ý
        return [
            'reply' => 'Xin lỗi, yêu cầu này nằm ngoài dữ liệu hoặc khả năng hỗ trợ trực tiếp của mình. Bạn có thể hỏi mình về **tìm tên sách/tác giả**, **gợi ý theo thể loại**, **phí thuê theo ngày**, **quy trình mượn tối đa 2 ngày chờ Admin duyệt** hoặc **gói VIP** để mình hỗ trợ chính xác nhất nhé!',
            'books' => [],
        ];
    }

    /**
     * Tạo đoạn ngữ cảnh động từ dữ liệu thư viện để bổ sung cho GeminiService.
     */
    public function buildContextSnippet(string $message): string
    {
        $lines = [];

        $totalProducts = Product::count();
        $categories = Category::withCount('products')
            ->get()
            ->filter(fn (Category $c) => $c->products_count > 0)
            ->map(fn (Category $c) => "{$c->name} ({$c->products_count})")
            ->implode(', ');

        $lines[] = "Thống kê kho hiện tại: {$totalProducts} đầu sách. Danh mục có sách: {$categories}.";
        $lines[] = 'Quy định thuê sách: Phí thuê chuẩn 3% đơn giá sách/ngày cho 7 ngày đầu tiên; từ ngày thứ 8 trở đi chỉ tính 2%/ngày cho các ngày dư.';
        $lines[] = 'Quy định mượn miễn phí: Thời hạn cố định tối đa '.BorrowCooldownService::BORROW_DAYS.' ngày; yêu cầu gửi lên có trạng thái "Chờ duyệt" để Admin kiểm tra và duyệt; hết hạn mượn cần chờ '.BorrowCooldownService::COOLDOWN_DAYS.' ngày (cooldown) mới mượn lại chính cuốn đó.';
        $lines[] = 'Gói VIP đọc không giới hạn: 1 Tháng (29.000đ), 6 Tháng (139.000đ - tiết kiệm 20%), 1 Năm MAX VIP (239.000đ - tiết kiệm 31%).';

        $matched = $this->bookQuery->timSachThongMinh($message, 6);
        if (! empty($matched)) {
            $lines[] = 'Các sách trong kho khớp nhất với câu hỏi hiện tại:';
            foreach ($matched as $b) {
                $lines[] = "- [Mã #{$b['id']}] \"{$b['name']}\" | Tác giả: {$b['author']} | Thể loại: {$b['category']} | Giá bán: {$b['price_formatted']} | Thuê: {$b['daily_rental_rate_formatted']} | Tồn kho: {$b['stock']} | Đánh giá: {$b['rating']}/5";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Xử lý giao tiếp xã giao tự nhiên
     *
     * @return array{reply: string, books: array<int, array<string, mixed>>}|null
     */
    private function handleSocialConversation(string $lower): ?array
    {
        if (preg_match('/(cảm ơn|cam on|thank|thanks|tks|đa tạ|cám ơn)/ui', $lower)) {
            return [
                'reply' => 'Không có chi ạ! Rất vui được giúp bạn. Nếu cần tìm thêm sách hay hoặc hỏi về quy trình mượn/thuê cứ nhắn mình bất cứ lúc nào nhé.',
                'books' => [],
            ];
        }

        if (preg_match('/^(tạm biệt|bye|goodbye|hẹn gặp lại|chào nhé)\b/ui', $lower)) {
            return [
                'reply' => 'Tạm biệt bạn nhé! Chúc bạn có những giờ phút đọc sách thật thư giãn tại Thư viện Gen Z.',
                'books' => [],
            ];
        }

        if (preg_match('/(bạn là ai|tên gì|làm được gì|hỗ trợ gì|chức năng|giúp được gì)/ui', $lower)) {
            return [
                'reply' => 'Mình là Trợ lý ảo của Thư viện Gen Z. Mình có thể giúp bạn **tìm sách theo tên/tác giả**, **gợi ý theo thể loại**, **tính phí thuê theo ngày**, **hướng dẫn quy trình mượn tối đa 2 ngày chờ Admin duyệt**, tư vấn **gói VIP** và trò chuyện giải đáp thắc mắc chung!',
                'books' => [],
            ];
        }

        if (preg_match('/(khỏe không|dạo này sao|có buồn không|chán quá|buồn quá|mệt quá|stress)/ui', $lower)) {
            $books = $this->bookQuery->timSachTheoTheLoai('tam-ly-ky-nang-song', 2);
            if (empty($books)) {
                $books = $this->bookQuery->timSachThinhHanh(2);
            }

            return [
                'reply' => 'Mình luôn sẵn sàng lắng nghe và đồng hành cùng bạn đây! Khi thấy mệt mỏi hay căng thẳng, đọc vài trang sách nhẹ nhàng hoặc sách tâm lý chữa lành cũng giúp tâm trạng dịu lại rất nhiều. Bạn thử nghía qua vài cuốn gợi ý bên dưới xem sao nhé.',
                'books' => $books,
            ];
        }

        return null;
    }

    private function isBorrowProcessQuery(string $lower): bool
    {
        return (bool) preg_match(
            '/(quy trình mượn|cách mượn|mượn sách|mượn được mấy ngày|mượn tối đa|mượn bao lâu|chờ duyệt|admin duyệt|bao lâu.*duyệt|thủ tục mượn|cooldown|mượn lại|miễn phí)/ui',
            $lower
        );
    }

    private function isRentalPricingQuery(string $lower): bool
    {
        return (bool) preg_match(
            '/(phí thuê|giá thuê|tiền thuê|thuê.*ngày|thuê.*bao nhiêu|cách tính.*thuê|thuê sách|giá rẻ|dưới\s*\d+)/ui',
            $lower
        );
    }

    /**
     * Xử lý câu hỏi về phí thuê theo ngày & tính toán theo số ngày thực tế
     *
     * @return array{reply: string, books: array<int, array<string, mixed>>}
     */
    private function handleRentalPricing(string $trimmed, string $lower): array
    {
        $matchedBooks = $this->bookQuery->timSachThongMinh($trimmed, 3);

        // Kiểm tra xem người dùng có hỏi thuê trong N ngày cụ thể không (ví dụ: "thuê 10 ngày", "thuê 5 ngày")
        $requestedDays = null;
        if (preg_match('/(\d+)\s*ngày/u', $lower, $dayMatch)) {
            $requestedDays = max(1, (int) $dayMatch[1]);
        }

        if (! empty($matchedBooks) && ! preg_match('/(dưới\s*\d+|giá rẻ|rẻ nhất|cách tính|quy định)/u', $lower)) {
            $first = $matchedBooks[0];
            $product = Product::find($first['id']);
            $reply = "Cuốn **{$first['name']}** có giá bán **{$first['price_formatted']}**, phí thuê chuẩn mỗi ngày là **{$first['daily_rental_rate_formatted']}** (tính theo 3% giá sách/ngày cho 7 ngày đầu, và giảm còn 2%/ngày từ ngày thứ 8).";

            if ($product && $requestedDays !== null) {
                $total = number_format($product->calculateRentalPrice($requestedDays), 0, ',', '.').'đ';
                $reply .= " Nếu bạn thuê **{$requestedDays} ngày**, tổng phí thuê ước tính là **{$total}**.";
            }

            return [
                'reply' => $reply,
                'books' => $matchedBooks,
            ];
        }

        if (! empty($matchedBooks) && preg_match('/(dưới\s*\d+|giá rẻ|rẻ nhất)/u', $lower)) {
            return [
                'reply' => 'Dưới đây là những đầu sách có mức giá và phí thuê rất tiết kiệm đang có sẵn trong kho Thư viện Gen Z (phí thuê chuẩn 3%/ngày cho 7 ngày đầu và 2%/ngày từ ngày thứ 8):',
                'books' => $matchedBooks,
            ];
        }

        $exampleProduct = Product::where('price', '>', 0)->first();
        $exampleText = '';
        if ($exampleProduct) {
            $exDaily = number_format($exampleProduct->daily_rental_rate, 0, ',', '.').'đ/ngày';
            $exampleText = " Ví dụ với cuốn **{$exampleProduct->name}** giá ".number_format((float) $exampleProduct->price, 0, ',', '.')."đ thì phí thuê là **{$exDaily}**.";
        }

        return [
            'reply' => 'Phí thuê sách tại Thư viện Gen Z được tính tự động theo công thức lũy tiến: **3% đơn giá sách/ngày** cho **7 ngày đầu tiên**, và ưu đãi còn **2%/ngày** cho các ngày từ **ngày thứ 8 trở đi**.'.$exampleText.' Bạn muốn kiểm tra phí thuê cụ thể của cuốn nào cứ nhắn tên sách cho mình nhé!',
            'books' => $matchedBooks,
        ];
    }

    /**
     * Tạo câu trả lời tự nhiên khi tìm thấy sách trong DB
     *
     * @param  array<int, array<string, mixed>>  $books
     */
    private function buildBookMatchReply(string $trimmed, string $lower, array $books): string
    {
        $first = $books[0];
        $count = count($books);

        if ($count === 1 || mb_stripos($lower, mb_strtolower($first['name'], 'UTF-8')) !== false) {
            $stockNote = $first['stock'] > 0
                ? "hiện còn **{$first['stock']}** bản sẵn sàng"
                : 'hiện đang tạm hết bản cứng nhưng bạn có thể kiểm tra đọc online';

            return "Mình đã tìm thấy cuốn **{$first['name']}** ({$first['author']}) thuộc thể loại **{$first['category']}**. Sách {$stockNote}, phí thuê **{$first['daily_rental_rate_formatted']}** (hoặc mượn miễn phí tối đa 2 ngày chờ Admin duyệt). Bạn xem chi tiết ở thẻ bên dưới nhé!";
        }

        if (preg_match('/(hot|thịnh hành|mượn nhiều|thuê nhiều|nổi bật|hay nhất)/ui', $lower)) {
            return "Đây là {$count} đầu sách đang thịnh hành và được bạn đọc quan tâm nhiều nhất tại Thư viện Gen Z. Bạn bấm vào từng thẻ bên dưới để xem chi tiết hoặc thuê đọc ngay nhé!";
        }

        return "Mình đã lọc được {$count} tựa sách phù hợp nhất với yêu cầu của bạn (nổi bật là **{$first['name']}** - phí thuê **{$first['daily_rental_rate_formatted']}**). Bạn tham khảo các thẻ sách bên dưới nhé!";
    }

    /**
     * Xử lý câu hỏi kiến thức chung hoặc lời khuyên đọc sách tự nhiên
     *
     * @return array{reply: string, books: array<int, array<string, mixed>>}|null
     */
    private function handleGeneralKnowledge(string $lower): ?array
    {
        if (preg_match('/(cách đọc sách|đọc sách hiệu quả|bí quyết đọc|tạo thói quen đọc|nên đọc sách gì|mới bắt đầu)/ui', $lower)) {
            return [
                'reply' => 'Để đọc sách hiệu quả, bạn có thể bắt đầu với 15-20 phút mỗi ngày vào một khung giờ cố định, chọn những cuốn mỏng hoặc đúng chủ đề bạn đang tò mò, và ghi chú lại 1-2 ý tâm đắc sau mỗi chương. Dưới đây là một vài tựa sách rất dễ tiếp cận cho bạn bắt đầu:',
                'books' => $this->bookQuery->timSachThinhHanh(2),
            ];
        }

        if (preg_match('/(tác dụng của.*đọc sách|lợi ích.*đọc sách|tại sao.*đọc sách)/ui', $lower)) {
            return [
                'reply' => 'Đọc sách giúp mở rộng vốn từ, rèn luyện khả năng tập trung, giảm căng thẳng và tiếp thu kinh nghiệm sống lẫn kiến thức chuyên môn một cách hệ thống. Bạn có thể chọn bất kỳ cuốn nào tại Thư viện Gen Z để mượn thử miễn phí tối đa 2 ngày hoặc thuê theo ngày với chi phí rất nhỏ.',
                'books' => [],
            ];
        }

        if (preg_match('/(laravel là gì|php là gì|lập trình web)/ui', $lower)) {
            $techBooks = $this->bookQuery->timSachThongMinh('laravel php lập trình', 2);

            return [
                'reply' => '**PHP** là ngôn ngữ lập trình phía server rất phổ biến để xây dựng web, còn **Laravel** là một PHP framework hiện đại giúp phát triển ứng dụng web nhanh, sạch và bảo mật theo mô hình MVC. Trong thư viện cũng có giáo trình lập trình liên quan để bạn tham khảo bên dưới đấy!',
                'books' => $techBooks,
            ];
        }

        if (preg_match('/(mấy giờ|hôm nay ngày mấy|thời gian hiện tại)/ui', $lower)) {
            return [
                'reply' => 'Hiện tại hệ thống Thư viện Gen Z ghi nhận là **'.now()->format('H:i \n\g\à\y d/m/Y').'**. Thư viện mở cửa trực tuyến 24/7 để bạn tra cứu, đặt thuê và đọc sách mọi lúc nhé!',
                'books' => [],
            ];
        }

        return null;
    }
}
