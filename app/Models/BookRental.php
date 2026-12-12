<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookRental extends Model
{
    protected $fillable = [
        'product_id',
        'user_id',
        'renter_name',
        'renter_phone',
        'book_title',
        'rental_days',
        'daily_rate',
        'total_price',
        'start_date',
        'end_date',
        'return_date',
        'status',
        'note',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'return_date' => 'date',
        'daily_rate' => 'decimal:2',
        'total_price' => 'decimal:2',
        'rental_days' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Kiểm tra đơn đã hoàn tất việc trả sách hay chưa:
     * - return_date IS NOT NULL
     * - status bắt đầu bằng RETURNED (RETURNED_EARLY, RETURNED_ON_TIME, RETURNED_LATE, v.v.)
     * - status là 'Đã trả', 'Trả sớm', 'Trả đúng hạn', 'Trả quá hạn'
     */
    public function isReturned(): bool
    {
        return ! is_null($this->return_date)
            || in_array($this->status, ['Đã trả', 'Trả sớm', 'Trả đúng hạn', 'Trả quá hạn'])
            || str_starts_with(strtoupper($this->status ?? ''), 'RETURNED');
    }

    /**
     * Scope lọc các đơn đã hoàn thành việc trả sách (Đã trả / Returned):
     * Bao gồm: Trả sớm (RETURNED_EARLY), Trả đúng hạn (RETURNED_ON_TIME), Trả quá hạn (RETURNED_LATE), Đã trả, v.v.
     */
    public function scopeReturned($query)
    {
        return $query->where(function ($q) {
            $q->whereNotNull('return_date')
                ->orWhere('status', 'like', 'RETURNED%')
                ->orWhereIn('status', ['Đã trả', 'Trả sớm', 'Trả đúng hạn', 'Trả quá hạn']);
        });
    }

    /**
     * Scope lọc các đơn chưa hoàn thành việc trả sách
     */
    public function scopeUnreturned($query)
    {
        return $query->whereNull('return_date')
            ->whereNotIn('status', ['Đã trả', 'Trả sớm', 'Trả đúng hạn', 'Trả quá hạn', 'Chờ duyệt', 'Từ chối'])
            ->where(function ($q) {
                $q->whereNull('status')
                    ->orWhere('status', 'not like', 'RETURNED%');
            });
    }

    /**
     * Cho phép bấm nút 'Trả sách' khi đơn chưa hoàn tất trả và đã được duyệt
     */
    public function canReturn(): bool
    {
        return ! $this->isReturned() && ! in_array($this->status, ['Chờ duyệt', 'Từ chối']);
    }

    /**
     * Kiểm tra đơn có đang chờ Quản trị viên duyệt thanh toán hay không
     */
    public function isPendingApproval(): bool
    {
        return $this->status === 'Chờ duyệt';
    }

    /**
     * Kiểm tra đơn thuộc loại Mượn sách (Tổng tiền = 0đ hoặc loại đơn mượn)
     */
    public function isBorrow(): bool
    {
        return (float) $this->total_price <= 0
            || $this->status === 'Đang mượn'
            || str_contains(mb_strtolower($this->note ?? ''), 'mượn');
    }

    /**
     * Xác định trạng thái thời gian hiển thị động:
     * - 'Chờ duyệt': Đang chờ Quản trị viên đối soát chuyển khoản
     * - 'Từ chối': Đã bị Quản trị viên từ chối
     * - 'Trả sớm': Người dùng bấm trả trước hạn >= 1 ngày (hoặc sớm hơn hạn) / RETURNED_EARLY
     * - 'Đã trả': Đã hoàn tất trả đúng hạn hoặc sau hạn / RETURNED_ON_TIME / RETURNED
     * - 'Quá hạn': Chưa trả và đã qua ngày hẹn trả
     * - 'Sắp hết hạn': Chưa trả và còn <= 1 ngày nữa đến hạn trả
     * - 'Đang mượn': Đơn mượn sách (Tổng tiền = 0đ / miễn phí) đang trong hạn
     * - 'Đang thuê': Đơn thuê sách (Tổng tiền > 0đ) đang trong hạn
     */
    public function getEffectiveStatusAttribute(): string
    {
        if ($this->status === 'Chờ duyệt') {
            return 'Chờ duyệt';
        }

        if ($this->status === 'Từ chối') {
            return 'Từ chối';
        }

        if ($this->isReturned()) {
            return match ($this->status) {
                'RETURNED_EARLY' => 'Trả sớm',
                'RETURNED_ON_TIME', 'RETURNED' => 'Đã trả',
                'RETURNED_LATE' => 'Trả quá hạn',
                default => $this->status ?: 'Đã trả',
            };
        }

        if (! $this->end_date) {
            return $this->isBorrow() ? 'Đang mượn' : 'Đang thuê';
        }

        $today = now()->startOfDay();
        $endDate = $this->end_date->copy()->startOfDay();

        if ($today->gt($endDate)) {
            return 'Quá hạn';
        }

        $diffDays = (int) $today->diffInDays($endDate, false);
        if ($diffDays <= 1) {
            return 'Sắp hết hạn';
        }

        return $this->isBorrow() ? 'Đang mượn' : 'Đang thuê';
    }

    /**
     * Lấy class màu sắc Tailwind CSS cho Badge trạng thái:
     * - Background: Màu xám nhạt đồng bộ nút Xem phiếu (bg-gray-100), Dark mode (dark:bg-slate-800)
     * - Viền (Border): Viền mỏng (border-gray-200), Dark mode (dark:border-slate-700)
     * - Màu chữ: Màu xám đen/than chì (text-[#2D3748]), Dark mode (dark:text-slate-200)
     * - Phân biệt bằng Dấu chấm tròn / Icon (Status Indicator): Đang mượn (Xanh lá), Đang thuê (Xanh dương), Trả sớm (Xanh lá)
     */
    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->effective_status) {
            'Chờ duyệt' => 'bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-300',
            'Từ chối' => 'bg-rose-50 dark:bg-rose-950/50 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300',
            'Trả sớm' => 'bg-gray-100 dark:bg-slate-800 border-gray-200 dark:border-slate-700 text-[#2D3748] dark:text-slate-200',
            'Sắp hết hạn' => 'bg-gray-100 dark:bg-slate-800 border-gray-200 dark:border-slate-700 text-[#2D3748] dark:text-slate-200',
            'Quá hạn' => 'bg-gray-100 dark:bg-slate-800 border-gray-200 dark:border-slate-700 text-[#2D3748] dark:text-slate-200',
            'Đã trả' => 'bg-gray-100 dark:bg-slate-800 border-gray-200 dark:border-slate-700 text-[#2D3748] dark:text-slate-200',
            'Đang mượn' => 'bg-gray-100 dark:bg-slate-800 border-gray-200 dark:border-slate-700 text-[#2D3748] dark:text-slate-200',
            default => 'bg-gray-100 dark:bg-slate-800 border-gray-200 dark:border-slate-700 text-[#2D3748] dark:text-slate-200',
        };
    }

    /**
     * Chi tiết mô tả hạn trả / ngày trả đi kèm
     */
    public function getTimeDescriptionAttribute(): ?string
    {
        if ($this->status === 'Chờ duyệt') {
            return 'Chờ đối soát chuyển khoản';
        }

        if ($this->status === 'Từ chối') {
            return 'Yêu cầu thuê bị từ chối';
        }

        if ($this->isReturned()) {
            if ($this->return_date) {
                return 'Đã trả: '.$this->return_date->format('d/m/Y');
            }

            return null;
        }

        if (! $this->end_date) {
            return null;
        }

        $today = now()->startOfDay();
        $endDate = $this->end_date->copy()->startOfDay();

        if ($today->gt($endDate)) {
            $overdueDays = (int) $endDate->diffInDays($today);

            return $overdueDays > 0 ? 'Quá hạn '.$overdueDays.' ngày' : 'Đã quá hạn';
        }

        $diffDays = (int) $today->diffInDays($endDate, false);
        if ($diffDays === 0) {
            return 'Hạn trả hôm nay';
        }
        if ($diffDays === 1) {
            return 'Hạn trả ngày mai (còn 1 ngày)';
        }

        return 'Còn '.$diffDays.' ngày';
    }
}
