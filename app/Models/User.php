<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'subscription_plan', 'subscription_expires_at', 'subscription_exp'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Khai báo kiểu ép dữ liệu tự động
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'subscription_expires_at' => 'datetime',
            'subscription_exp' => 'integer',
            'password' => 'hashed',
        ];
    }

    /**
     * Hàm kiểm tra nhanh: Người dùng có phải là Quản trị viên (Admin) không?
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Hàm kiểm tra linh hoạt: Người dùng có thuộc một trong các vai trò được
truyền vào hay không?
     * Sử dụng kỹ thuật variadic arguments (...$roles) của PHP
     */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Kiểm tra người dùng có gói đọc sách đang còn hạn hay không
     */
    public function hasActiveSubscription(): bool
    {
        return ! empty($this->subscription_plan) && $this->subscription_expires_at && $this->subscription_expires_at->isFuture();
    }

    /**
     * Kiểm tra người dùng có đang sử dụng gói 1 năm (Kim Cương / MAX VIP) còn hạn hay không
     */
    public function hasActiveYearlySubscription(): bool
    {
        return $this->hasActiveSubscription() && $this->subscription_plan === 'yearly';
    }

    /**
     * Kiểm tra người dùng có đang sử dụng gói 1 tháng còn hạn hay không
     */
    public function hasActiveMonthlySubscription(): bool
    {
        return $this->hasActiveSubscription() && $this->subscription_plan === 'monthly';
    }

    /**
     * Kiểm tra người dùng có đang sử dụng gói 6 tháng còn hạn hay không
     */
    public function hasActiveSixMonthsSubscription(): bool
    {
        return $this->hasActiveSubscription() && $this->subscription_plan === 'six_months';
    }

    /**
     * Tên gói thành viên hiển thị thân thiện
     */
    public function getSubscriptionPlanLabelAttribute(): string
    {
        return match ($this->subscription_plan) {
            'monthly' => 'Gói 1 Tháng',
            'six_months' => 'Gói 6 Tháng',
            'yearly' => 'Gói 1 Năm (Best Value)',
            default => 'Thành viên Miễn Phí',
        };
    }

    /**
     * Danh sách token thiết bị hoạt động của người dùng (Multi-device API tokens)
     */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(UserDeviceToken::class);
    }

    /**
     * Danh sách các mục yêu thích của người dùng
     *
     * @return HasMany<Favorite, User>
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    /**
     * Danh sách các cuốn sách người dùng đã yêu thích
     *
     * @return BelongsToMany<Product, User>
     */
    public function favoriteProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'favorites')->withTimestamps();
    }

    /**
     * Danh sách thông báo của người dùng
     *
     * @return HasMany<Notification, User>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class)->latest();
    }

    /**
     * Danh sách đánh giá sách của người dùng
     *
     * @return HasMany<Review, User>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    /**
     * Danh sách các đơn thuê sách của người dùng
     *
     * @return HasMany<BookRental, User>
     */
    public function rentals(): HasMany
    {
        return $this->hasMany(BookRental::class)->latest();
    }
}
