<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    use HasFactory;

    /**
     * Các trường được phép gán giá trị hàng loạt (Mass Assignment)
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'session_id',
        'role',
        'message',
        'books',
    ];

    /**
     * Chuyển đổi kiểu dữ liệu cho các trường
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'books' => 'array',
        ];
    }

    /**
     * Mối quan hệ: Tin nhắn chat thuộc về một Người dùng (nếu đã đăng nhập)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope lấy tin nhắn của người dùng hiện tại (nếu đăng nhập theo user_id, nếu khách vãng lai theo session_id)
     */
    public function scopeForCurrentUser(Builder $query): Builder
    {
        if (auth()->check()) {
            return $query->where('user_id', auth()->id());
        }

        return $query->whereNull('user_id')
            ->where('session_id', session()->getId());
    }
}
