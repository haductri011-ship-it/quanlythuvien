<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    /**
     * Danh sách các cột được phép gán giá trị hàng loạt (Mass Assignment)
     */
    protected $fillable = [
        'name',
        'author',
        'description',
        'image',
        'price',
        'rental_price_per_day',
        'stock',
        'category_id',
    ];

    /**
     * Mối quan hệ: Một cuốn sách thuộc về một danh mục
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Mối quan hệ: Một cuốn sách có nhiều đơn thuê
     */
    public function rentals()
    {
        return $this->hasMany(BookRental::class);
    }

    /**
     * Danh sách các lượt yêu thích cuốn sách này
     */
    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    /**
     * Danh sách người dùng đã yêu thích cuốn sách này
     */
    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'favorites');
    }

    /**
     * Danh sách đánh giá và bình luận của cuốn sách
     */
    public function reviews()
    {
        return $this->hasMany(Review::class)->latest();
    }

    /**
     * Lấy điểm đánh giá sao trung bình (1.0 - 5.0)
     */
    public function getAverageRatingAttribute(): float
    {
        return (float) round($this->reviews()->avg('rating') ?: 5.0, 1);
    }

    /**
     * Lấy tổng số lượt đánh giá
     */
    public function getReviewsCountAttribute(): int
    {
        return $this->reviews()->count();
    }

    /**
     * Lấy mức phí thuê chuẩn mỗi ngày (3% đơn giá sách/ngày)
     */
    public function getDailyRentalRateAttribute(): float
    {
        if ($this->price && $this->price > 0) {
            return (float) round($this->price * 0.03);
        }

        if ($this->rental_price_per_day && $this->rental_price_per_day > 0) {
            return (float) $this->rental_price_per_day;
        }

        return 0.0;
    }

    /**
     * Tính tổng phí thuê theo công thức lũy tiến (chống bẫy giá rẻ hơn khi thuê nhiều ngày):
     * - 7 ngày đầu tiên: Áp dụng mức phí chuẩn 3%/ngày -> Phí_7_ngày_đầu = X * 3% * min(Số_ngày, 7)
     * - Từ ngày thứ 8 trở đi: Chỉ những ngày vượt quá 7 ngày mới áp dụng mức ưu đãi 2%/ngày -> Phí_ngày_dư = X * 2% * (Số_ngày - 7)
     *
     * @param  int  $days  Số ngày thuê
     * @return float Tổng phí thuê sách
     */
    public function calculateRentalPrice(int $days): float
    {
        $days = max(1, $days);

        $price = (float) $this->price;
        if ($price <= 0 && $this->rental_price_per_day > 0) {
            $price = $this->rental_price_per_day / 0.03;
        }

        $first7Days = min($days, 7);
        $extraDays = max(0, $days - 7);

        $first7Fee = $price * 0.03 * $first7Days;
        $extraFee = $price * 0.02 * $extraDays;

        return (float) round($first7Fee + $extraFee);
    }

    /**
     * Lấy đường dẫn URL hình ảnh của sách/sản phẩm
     */
    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        return asset('storage/'.$this->image);
    }

    /**
     * Bộ nhớ đệm danh sách nhãn Hot theo chu kỳ request
     *
     * @var array<int, string>|null
     */
    protected static ?array $hotBadgesCache = null;

    /**
     * Xóa cache nhãn Hot (hỗ trợ kiểm thử hoặc làm mới tức thời)
     */
    public static function clearHotBadgesCache(): void
    {
        static::$hotBadgesCache = null;
    }

    /**
     * Lấy bản đồ nhãn Hot theo ID sách: [product_id => 'Hot Tuần' | 'Hot Tháng']
     * Dựa trên số lượt mượn hoặc thuê thực tế trong tuần và trong tháng hiện tại.
     * Tự động reset khi bước sang tuần mới (Thứ 2) hoặc tháng mới (ngày 1 đầu tháng).
     *
     * Chỉ những cuốn sách thực sự có lượt mượn/thuê (> 0) và nằm trong nhóm nhiều nhất mới được hiển thị nhãn.
     *
     * @param  int  $limitPerPeriod  Số lượng sách tối đa được gắn nhãn cho mỗi chu kỳ (Mặc định: 2)
     * @return array<int, string>
     */
    public static function getHotBadgesMap(int $limitPerPeriod = 2): array
    {
        if (static::$hotBadgesCache !== null) {
            return static::$hotBadgesCache;
        }

        $now = Carbon::now();
        $startOfWeek = $now->copy()->startOfWeek();
        $startOfMonth = $now->copy()->startOfMonth();

        // 1. Thống kê số lượt mượn / thuê trong tuần này (từ đầu tuần đến hiện tại)
        $weekRentals = BookRental::whereNotNull('product_id')
            ->where('created_at', '>=', $startOfWeek)
            ->selectRaw('product_id, count(*) as total')
            ->groupBy('product_id')
            ->having('total', '>', 0)
            ->orderByDesc('total')
            ->get();

        // 2. Thống kê số lượt mượn / thuê trong tháng này (từ đầu tháng đến hiện tại)
        $monthRentals = BookRental::whereNotNull('product_id')
            ->where('created_at', '>=', $startOfMonth)
            ->selectRaw('product_id, count(*) as total')
            ->groupBy('product_id')
            ->having('total', '>', 0)
            ->orderByDesc('total')
            ->get();

        $badges = [];

        // Lấy sách mượn/thuê nhiều nhất trong tuần (lượt mượn/thuê >= 1)
        if ($weekRentals->isNotEmpty()) {
            $topWeek = $weekRentals->first();
            $badges[$topWeek->product_id] = 'Hot Tuần';
        }

        // Lấy sách mượn/thuê nhiều nhất trong tháng (lượt mượn/thuê >= 1, loại trừ sách đã nhận Hot Tuần)
        $monthAvailable = $monthRentals->filter(fn ($item) => ! isset($badges[$item->product_id]))->take($limitPerPeriod);
        foreach ($monthAvailable as $item) {
            if ($item->total > 0) {
                $badges[$item->product_id] = 'Hot Tháng';
            }
        }

        // Bổ sung thêm sách Hot Tuần nếu vẫn còn chỗ trong giới hạn
        $weekCount = count(array_filter($badges, fn ($b) => $b === 'Hot Tuần'));
        foreach ($weekRentals as $item) {
            if ($weekCount >= $limitPerPeriod) {
                break;
            }
            if (! isset($badges[$item->product_id])) {
                $badges[$item->product_id] = 'Hot Tuần';
                $weekCount++;
            }
        }

        return static::$hotBadgesCache = $badges;
    }

    /**
     * Lấy nhãn Hot thực tế của sản phẩm: 'Hot Tuần', 'Hot Tháng' hoặc null
     */
    public function getHotBadgeAttribute(): ?string
    {
        $map = static::getHotBadgesMap();

        return $map[$this->id] ?? null;
    }
}
