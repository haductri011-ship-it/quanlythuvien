<?php

namespace App\Services;

use App\Models\BookRental;
use App\Models\Borrowing;
use App\Models\BorrowRequest;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;

class BorrowCooldownService
{
    /** Thời hạn mượn sách miễn phí cố định (ngày) */
    public const BORROW_DAYS = 2;

    /** Thời gian chờ cooldown sau khi hết hạn mượn mới được mượn lại (ngày) */
    public const COOLDOWN_DAYS = 5;

    /**
     * Kiểm tra trạng thái giới hạn mượn sách của độc giả đối với một cuốn sách.
     * Quy tắc:
     * - Mỗi cuốn sách mượn cố định là 2 ngày.
     * - Hết 2 ngày đó thì 5 ngày sau mới được mượn tiếp tính từ lúc hết hạn trả sách.
     * - Trong thời gian mượn (2 ngày) hoặc trong thời gian chờ (5 ngày), độc giả không được mượn lại.
     *
     * @return array{
     *     in_cooldown: bool,
     *     is_pending: bool,
     *     borrowed_at: Carbon,
     *     due_date: Carbon,
     *     cooldown_until: Carbon,
     *     remaining_seconds: int,
     *     remaining_hours: int,
     *     remaining_days: int,
     *     remaining_text: string,
     *     message: string
     * }|null
     */
    public function getCooldown(?User $user, Product $product, ?string $readerName = null): ?array
    {
        $userName = $user?->name;
        $userId = $user?->id;
        $targetReaderName = $readerName ?: $userName;

        if (! $userId && ! $targetReaderName) {
            return null;
        }

        // 1. Kiểm tra xem độc giả có yêu cầu mượn đang 'Chờ duyệt' cho cuốn sách này không
        $pendingRequest = BorrowRequest::query()
            ->where('book_title', $product->name)
            ->where('status', 'Chờ duyệt')
            ->where(function ($q) use ($targetReaderName, $userName) {
                if ($targetReaderName) {
                    $q->where('reader_name', $targetReaderName);
                }
                if ($userName && $userName !== $targetReaderName) {
                    $q->orWhere('reader_name', $userName);
                }
            })
            ->latest('id')
            ->first();

        if ($pendingRequest) {
            $requestedAt = $pendingRequest->created_at ?? Carbon::parse($pendingRequest->request_date);
            $dueAt = $requestedAt->copy()->addDays(self::BORROW_DAYS);
            $cooldownUntil = $dueAt->copy()->addDays(self::COOLDOWN_DAYS);
            $remainingSeconds = max(1, (int) now()->diffInSeconds($cooldownUntil, false));

            return [
                'in_cooldown' => true,
                'is_pending' => true,
                'borrowed_at' => $requestedAt,
                'due_date' => $dueAt,
                'cooldown_until' => $cooldownUntil,
                'remaining_seconds' => $remainingSeconds,
                'remaining_hours' => (int) ceil($remainingSeconds / 3600),
                'remaining_days' => (int) ceil($remainingSeconds / 86400),
                'remaining_text' => 'yêu cầu đang chờ duyệt',
                'message' => "Bạn đã gửi yêu cầu mượn cuốn sách \"{$product->name}\" rồi, vui lòng chờ Quản trị viên xét duyệt.",
            ];
        }

        // 2. Tìm lượt mượn gần nhất trong BookRental (các bản ghi mượn có daily_rate = 0 hoặc status 'Đang mượn')
        $latestRental = BookRental::query()
            ->where(function ($q) use ($product) {
                $q->where('product_id', $product->id)
                    ->orWhere('book_title', $product->name);
            })
            ->where(function ($q) use ($userId, $userName, $targetReaderName) {
                if ($userId) {
                    $q->where('user_id', $userId);
                }
                if ($userName) {
                    $userId ? $q->orWhere('renter_name', $userName) : $q->where('renter_name', $userName);
                }
                if ($targetReaderName && $targetReaderName !== $userName) {
                    $q->orWhere('renter_name', $targetReaderName);
                }
            })
            ->where(function ($q) {
                $q->where('daily_rate', 0)
                    ->orWhere('status', 'Đang mượn')
                    ->orWhere('total_price', 0);
            })
            ->latest('created_at')
            ->latest('id')
            ->first();

        // 3. Tìm lượt mượn gần nhất trong Borrowing
        $latestBorrowing = Borrowing::query()
            ->where('book_title', $product->name)
            ->where(function ($q) use ($userName, $targetReaderName) {
                if ($userName) {
                    $q->where('reader_name', $userName);
                }
                if ($targetReaderName && $targetReaderName !== $userName) {
                    $userName ? $q->orWhere('reader_name', $targetReaderName) : $q->where('reader_name', $targetReaderName);
                }
            })
            ->latest('created_at')
            ->latest('id')
            ->first();

        // 4. Tìm yêu cầu mượn đã duyệt gần nhất trong BorrowRequest
        $latestApprovedRequest = BorrowRequest::query()
            ->where('book_title', $product->name)
            ->where('status', 'Đã duyệt')
            ->where(function ($q) use ($userName, $targetReaderName) {
                if ($userName) {
                    $q->where('reader_name', $userName);
                }
                if ($targetReaderName && $targetReaderName !== $userName) {
                    $userName ? $q->orWhere('reader_name', $targetReaderName) : $q->where('reader_name', $targetReaderName);
                }
            })
            ->latest('created_at')
            ->latest('id')
            ->first();

        $candidates = [];

        if ($latestRental) {
            $candidates[] = $latestRental->created_at ?? Carbon::parse($latestRental->start_date);
        }
        if ($latestBorrowing) {
            $candidates[] = $latestBorrowing->created_at ?? Carbon::parse($latestBorrowing->borrow_date);
        }
        if ($latestApprovedRequest) {
            $candidates[] = $latestApprovedRequest->updated_at ?? $latestApprovedRequest->created_at ?? Carbon::parse($latestApprovedRequest->request_date);
        }

        if (empty($candidates)) {
            return null;
        }

        /** @var Carbon $mostRecentBorrow */
        $mostRecentBorrow = collect($candidates)->max();

        // Hạn trả: mượn cố định là 2 ngày
        $dueAt = $mostRecentBorrow->copy()->addDays(self::BORROW_DAYS);

        // Hết 2 ngày đó thì 5 ngày sau mới được mượn tiếp tính từ lúc hết hạn trả sách
        $cooldownUntil = $dueAt->copy()->addDays(self::COOLDOWN_DAYS);

        $now = now();
        if ($now->greaterThanOrEqualTo($cooldownUntil)) {
            return null; // Đã qua thời gian chờ -> được phép mượn tiếp
        }

        $remainingSeconds = (int) $now->diffInSeconds($cooldownUntil);
        $remainingHours = (int) ceil($remainingSeconds / 3600);
        $remainingDays = (int) ceil($remainingHours / 24);

        $remainingText = $this->formatRemainingText($remainingSeconds, $remainingHours, $remainingDays);

        $message = "Bạn đã mượn rồi, {$remainingText} bạn mới được mượn lại.";

        return [
            'in_cooldown' => true,
            'is_pending' => false,
            'borrowed_at' => $mostRecentBorrow,
            'due_date' => $dueAt,
            'cooldown_until' => $cooldownUntil,
            'remaining_seconds' => $remainingSeconds,
            'remaining_hours' => $remainingHours,
            'remaining_days' => $remainingDays,
            'remaining_text' => $remainingText,
            'message' => $message,
        ];
    }

    /**
     * Định dạng chuỗi thời gian còn lại:
     * - Qua 1 ngày còn 4 ngày, qua 2 ngày còn 3 ngày, sau 2 ngày nữa...
     * - Ngày cuối cùng: sau 24 giờ, sau 23 giờ, sau 22 giờ...
     */
    public function formatRemainingText(int $remainingSeconds, int $remainingHours, int $remainingDays): string
    {
        if ($remainingHours > 24) {
            $days = (int) ceil($remainingHours / 24);

            return "sau {$days} ngày nữa";
        }

        if ($remainingHours >= 1) {
            return "sau {$remainingHours} giờ nữa";
        }

        $minutes = max(1, (int) ceil($remainingSeconds / 60));

        return "sau {$minutes} phút nữa";
    }
}
