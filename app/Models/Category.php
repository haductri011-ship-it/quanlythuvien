<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'order_index',
    ];

    /**
     * Mối quan hệ: Một danh mục có nhiều cuốn sách
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Kiểm tra xem danh mục có thuộc thể loại văn học, tiểu thuyết, truyện chữ hay không.
     */
    public function isLiterature(): bool
    {
        $keywords = [
            'văn học', 'van hoc', 'van-hoc',
            'tiểu thuyết', 'tieu thuyet', 'tieu-thuyet',
            'truyện', 'truyen',
            'truyện chữ', 'truyen chu', 'truyen-chu',
            'truyện ngắn', 'truyen ngan', 'truyen-ngan',
            'boy love', 'boy-love', 'bl',
            'ngôn tình', 'ngon tinh', 'ngon-tinh',
            'light novel', 'light-novel',
            'thơ', 'tho',
            'tản văn', 'tan van', 'tan-van',
            'ký', 'bút ký',
        ];

        $target = mb_strtolower(($this->name ?? '').' '.($this->slug ?? ''), 'UTF-8');

        foreach ($keywords as $keyword) {
            if (str_contains($target, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Kiểm tra xem danh mục có thuộc thể loại trinh thám, vụ án, phá án hay không.
     */
    public function isDetective(): bool
    {
        $keywords = [
            'trinh thám', 'trinh-tham', 'trinh tham',
            'detective', 'mystery',
            'phá án', 'pha an',
            'vụ án', 'vu an',
            'hình sự', 'hinh su',
        ];

        $target = mb_strtolower(($this->name ?? '').' '.($this->slug ?? ''), 'UTF-8');

        foreach ($keywords as $keyword) {
            if (str_contains($target, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Kiểm tra xem danh mục có thuộc thể loại khoa học, công nghệ, viễn tưởng hay không.
     */
    public function isScience(): bool
    {
        $keywords = [
            'khoa học', 'khoa-hoc', 'khoa hoc',
            'science', 'sci-fi',
            'viễn tưởng', 'vien tuong', 'vien-tuong',
            'vật lý', 'vat ly',
            'hóa học', 'hoa hoc',
            'sinh học', 'sinh hoc',
            'thiên văn', 'thien van',
            'toán học', 'toan hoc',
            'công nghệ', 'cong nghe', 'stem',
        ];

        $target = mb_strtolower(($this->name ?? '').' '.($this->slug ?? ''), 'UTF-8');

        foreach ($keywords as $keyword) {
            if (str_contains($target, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Kiểm tra xem danh mục có thuộc thể loại bách khoa toàn thư, từ điển hay không.
     */
    public function isEncyclopedia(): bool
    {
        $keywords = [
            'bách khoa toàn thư', 'bach khoa toan thu', 'bach-khoa-toan-thu',
            'bách khoa', 'bach khoa', 'bach-khoa',
            'từ điển', 'tu dien', 'tu-dien',
            'encyclopedia', 'dictionary',
        ];

        $target = mb_strtolower(($this->name ?? '').' '.($this->slug ?? ''), 'UTF-8');

        foreach ($keywords as $keyword) {
            if (str_contains($target, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
