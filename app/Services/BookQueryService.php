<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Service chứa các hàm truy vấn an toàn phục vụ đề tài Thư viện Gen Z
 * Sẵn sàng kết nối Gemini Function Calling (Tools API theo slide 9)
 */
class BookQueryService
{
    /**
     * 1. Tìm sách có giá bán hoặc phí thuê mỗi ngày tối đa (Theo đúng mẫu timSanPham($giaToiDa) của thầy)
     *
     * @param  float  $giaToiDa  Mức giá tối đa (VNĐ)
     * @param  int  $limit  Số lượng kết quả tối đa
     * @return array<int, array<string, mixed>>
     */
    public function timSanPham(float $giaToiDa, int $limit = 5): array
    {
        $giaToiDa = max(0, $giaToiDa);
        $limit = max(1, min(20, $limit));

        $products = Product::with('category')
            ->withCount('rentals')
            ->where(function ($q) use ($giaToiDa) {
                // Kiểm tra phí thuê ngày hoặc giá bán <= mức tối đa
                $q->where(function ($sub) use ($giaToiDa) {
                    $sub->whereNotNull('rental_price_per_day')
                        ->where('rental_price_per_day', '<=', $giaToiDa);
                })->orWhere(function ($sub) use ($giaToiDa) {
                    $sub->where('price', '<=', $giaToiDa);
                })->orWhere(function ($sub) use ($giaToiDa) {
                    // Phí thuê tính theo 3% giá bìa <= $giaToiDa
                    $sub->whereRaw('(price * 0.03) <= ?', [$giaToiDa]);
                });
            })
            ->where('stock', '>', 0)
            ->orderBy('price')
            ->take($limit)
            ->get();

        return $this->formatResults($products);
    }

    /**
     * 2. Tìm sách theo thể loại / chủ đề (Ví dụ: Tình cảm, Văn học, Kỹ năng sống, Boy love, Trinh thám...)
     *
     * @param  string  $theLoai  Tên hoặc từ khóa thể loại
     * @param  int  $limit  Số lượng kết quả tối đa
     * @return array<int, array<string, mixed>>
     */
    public function timSachTheoTheLoai(string $theLoai, int $limit = 5): array
    {
        $theLoai = trim($theLoai);
        $limit = max(1, min(20, $limit));

        $query = Product::with('category')
            ->withCount('rentals');

        $theLoaiLower = mb_strtolower($theLoai, 'UTF-8');

        if (preg_match('/(tình cảm|tình yêu|lãng mạn|romance)/u', $theLoaiLower)) {
            $romanceKeywords = ['Hoa hồng xứ khác', 'Mắt Biếc', 'Cây Cam Ngọt Của Tôi', 'Thiên Quan Tứ Phúc', 'Ma đạo tổ sư'];
            $query->where(function ($q) use ($romanceKeywords) {
                foreach ($romanceKeywords as $kw) {
                    $q->orWhere('name', 'like', "%{$kw}%");
                }
                $q->orWhereHas('category', function ($catQ) {
                    $catQ->where('slug', 'boy-love');
                });
            });
        } elseif (preg_match('/(boy love|boylove|đam mỹ|bl|boy-love)/u', $theLoaiLower)) {
            $query->where(function ($q) {
                $q->whereHas('category', function ($catQ) {
                    $catQ->where('slug', 'boy-love');
                })->orWhere('name', 'like', '%Ma đạo tổ sư%')
                    ->orWhere('name', 'like', '%Thiên Quan Tứ Phúc%');
            });
        } elseif (preg_match('/(hành động|trinh thám|phiêu lưu|phá án|vụ án|kinh dị|bí ẩn|gay cấn|trinh-tham)/u', $theLoaiLower)) {
            $query->where(function ($q) {
                $q->whereHas('category', function ($catQ) {
                    $catQ->whereIn('slug', ['trinh-tham', 'tieu-thuyet']);
                })->orWhere('name', 'like', '%Án Mạng%')
                    ->orWhere('name', 'like', '%Bố Già%')
                    ->orWhere('name', 'like', '%1984%')
                    ->orWhere('name', 'like', '%Dế Mèn%');
            });
        } elseif (preg_match('/(bách khoa|toàn thư|sapiens|loài người|bach-khoa-toan-thu)/u', $theLoaiLower)) {
            $query->where(function ($q) {
                $q->whereHas('category', function ($catQ) {
                    $catQ->where('slug', 'like', '%bach-khoa%')
                        ->orWhere('name', 'like', '%Bách khoa%');
                })->orWhere('name', 'like', '%Lược Sử%')
                    ->orWhere('name', 'like', '%Sinh Học%');
            });
        } elseif (preg_match('/(khoa học|viễn tưởng|sinh học|vũ trụ|khoa-hoc|khoa-hoc-vien-tuong)/u', $theLoaiLower)) {
            $query->where(function ($q) {
                $q->whereHas('category', function ($catQ) {
                    $catQ->whereIn('slug', ['khoa-hoc', 'khoa-hoc-vien-tuong', 'bach-khoa-toan-thu']);
                })->orWhere('name', 'like', '%Sinh Học%')
                    ->orWhere('name', 'like', '%Lược Sử%')
                    ->orWhere('name', 'like', '%1984%');
            });
        } else {
            $query->where(function ($q) use ($theLoai) {
                $q->whereHas('category', function ($catQ) use ($theLoai) {
                    $catQ->where('name', 'like', "%{$theLoai}%")
                        ->orWhere('slug', 'like', "%{$theLoai}%");
                })->orWhere('description', 'like', "%{$theLoai}%")
                    ->orWhere('name', 'like', "%{$theLoai}%");
            });
        }

        $products = $query->orderByDesc('rentals_count')
            ->take($limit)
            ->get();

        if (preg_match('/(tình cảm|tình yêu|lãng mạn|romance)/u', $theLoaiLower)) {
            return $products->map(function (Product $p, int $idx) {
                $badge = match ($idx) {
                    0 => '🔥 Hot Tháng',
                    1 => '🔥 Hot Tuần',
                    default => '⭐ Được Yêu Thích',
                };

                return $this->formatProduct($p, $badge);
            })->values()->toArray();
        }

        if (preg_match('/(boy love|boylove|đam mỹ|bl|boy-love)/u', $theLoaiLower)) {
            return $products->map(function (Product $p, int $idx) {
                $badge = match ($idx) {
                    0 => '🔥 Boy Love Hot',
                    default => '⭐ Boy Love Được Thích',
                };

                return $this->formatProduct($p, $badge);
            })->values()->toArray();
        }

        if (preg_match('/(hành động|trinh thám|phiêu lưu|trinh-tham)/u', $theLoaiLower)) {
            return $products->map(function (Product $p, int $idx) {
                $badge = match ($idx) {
                    0 => '🔥 Hành Động Hot',
                    1 => '🔥 Trinh Thám Gay Cấn',
                    default => '⭐ Phiêu Lưu Hay',
                };

                return $this->formatProduct($p, $badge);
            })->values()->toArray();
        }

        if (preg_match('/(bách khoa|toàn thư|bach-khoa-toan-thu)/u', $theLoaiLower)) {
            return $products->map(function (Product $p, int $idx) {
                $badge = match ($idx) {
                    0 => '🔥 Bách Khoa Hot',
                    default => '📚 Tri Thức Bách Khoa',
                };

                return $this->formatProduct($p, $badge);
            })->values()->toArray();
        }

        return $this->formatResults($products, '🔥 Gợi Ý Thể Loại');
    }

    /**
     * 3. Lấy danh sách các cuốn sách thịnh hành / mượn nhiều nhất thư viện (Hot tháng / Hot tuần)
     *
     * @param  int  $limit  Số lượng sách hot
     * @return array<int, array<string, mixed>>
     */
    public function timSachThinhHanh(int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));

        $products = Product::with('category')
            ->withCount('rentals')
            ->orderByDesc('rentals_count')
            ->take($limit)
            ->get();

        return $this->formatResults($products, '🔥 Hot Thịnh Hành');
    }

    /**
     * 4. Tìm kiếm sách an toàn theo tên tác phẩm hoặc tác giả
     *
     * @param  string  $tuKhoa  Từ khóa tên sách hoặc tên tác giả
     * @param  int  $limit  Số lượng kết quả tối đa
     * @return array<int, array<string, mixed>>
     */
    public function timSachTheoTen(string $tuKhoa, int $limit = 5): array
    {
        $tuKhoa = trim($tuKhoa);
        $limit = max(1, min(20, $limit));

        $products = Product::with('category')
            ->withCount('rentals')
            ->where(function ($q) use ($tuKhoa) {
                $q->where('name', 'like', "%{$tuKhoa}%")
                    ->orWhere('author', 'like', "%{$tuKhoa}%");
            })
            ->take($limit)
            ->get();

        return $this->formatResults($products, '🔍 Tìm Thấy');
    }

    /**
     * 5. Tìm kiếm sách thông minh theo câu hỏi tự nhiên (tên sách, tác giả, thể loại, từ khóa không dấu/tự do)
     *
     * @param  string  $query  Câu hỏi hoặc từ khóa người dùng
     * @param  int  $limit  Số lượng kết quả tối đa
     * @return array<int, array<string, mixed>>
     */
    public function timSachThongMinh(string $query, int $limit = 4): array
    {
        $query = trim($query);
        $limit = max(1, min(10, $limit));

        if ($query === '') {
            return [];
        }

        $queryLower = mb_strtolower($query, 'UTF-8');

        // 1. Kiểm tra theo mức giá / phí thuê (ví dụ: "dưới 5k", "dưới 100k", "giá rẻ")
        if (preg_match('/(?:dưới|tối đa|tầm|khoảng|<)\s*(\d+)\s*(k|nghìn|ngàn|đ)?/u', $queryLower, $priceMatch)) {
            $val = (float) $priceMatch[1];
            $unit = $priceMatch[2] ?? '';
            $giaToiDa = ($unit === 'k' || $unit === 'nghìn' || $unit === 'ngàn' || $val < 1000) ? $val * 1000 : $val;
            $byPrice = $this->timSanPham($giaToiDa, $limit);
            if (! empty($byPrice)) {
                return $byPrice;
            }
        }

        if (preg_match('/(giá rẻ|rẻ nhất|phí thuê thấp|tiết kiệm)/u', $queryLower)) {
            $cheap = Product::with('category')
                ->withCount('rentals')
                ->where('stock', '>', 0)
                ->orderBy('price')
                ->take($limit)
                ->get();

            if ($cheap->isNotEmpty()) {
                return $this->formatResults($cheap, 'Giá Tiết Kiệm');
            }
        }

        // 2. Kiểm tra các thể loại & chủ đề phổ biến
        $topicMap = [
            '/(boy love|boylove|đam mỹ|\bbl\b)/u' => 'boy-love',
            '/(tình cảm|tình yêu|lãng mạn|romance|yêu đương|tình duyên)/u' => 'tình cảm',
            '/(hành động|trinh thám|phiêu lưu|phá án|vụ án|kinh dị|bí ẩn|gay cấn)/u' => 'trinh-tham',
            '/(bách khoa|toàn thư|sapiens|loài người|lịch sử|sử ký|sử lược)/u' => 'bach-khoa-toan-thu',
            '/(manga|comic|truyện tranh|anime|conan|doraemon|one piece|dragon ball|naruto|kimetsu)/u' => 'manga-comic',
            '/(viễn tưởng|sci-fi|tương lai)/u' => 'khoa-hoc-vien-tuong',
            '/(khoa học|sinh học|vũ trụ|lập trình|code|php|laravel|web|công nghệ|ai\b)/u' => 'khoa-hoc',
            '/(kỹ năng|tâm lý|phát triển bản thân|tư duy|cuộc sống|chữa lành|giao tiếp)/u' => 'tam-ly-ky-nang-song',
            '/(kinh tế|khởi nghiệp|tài chính|đầu tư|kinh doanh|quản trị|bán hàng)/u' => 'kinh-te-khoi-nghiep',
            '/(tiểu thuyết|truyện dài|kinh điển)/u' => 'tieu-thuyet',
            '/(văn học|truyện ngắn|tản văn|thơ)/u' => 'van-hoc',
        ];

        // 3. Tách từ khóa sạch để ưu tiên tìm sách/tác giả khớp trực tiếp trước khi fallback sang thể loại
        $keywords = $this->extractSearchKeywords($queryLower);

        if (! empty($keywords)) {
            $phrase = implode(' ', $keywords);
            $directMatches = Product::with('category')
                ->withCount('rentals')
                ->where(function ($q) use ($phrase, $keywords) {
                    $q->where('name', 'like', "%{$phrase}%")
                        ->orWhere('author', 'like', "%{$phrase}%");

                    if (count($keywords) > 1) {
                        $q->orWhere(function ($sub) use ($keywords) {
                            foreach ($keywords as $kw) {
                                $sub->where(function ($inner) use ($kw) {
                                    $inner->where('name', 'like', "%{$kw}%")
                                        ->orWhere('author', 'like', "%{$kw}%");
                                });
                            }
                        });
                    }
                })
                ->orderByDesc('rentals_count')
                ->take($limit)
                ->get();

            if ($directMatches->isNotEmpty()) {
                return $this->formatResults($directMatches);
            }
        }

        // 4. Khớp không dấu trên tên sách hoặc tác giả nếu người dùng gõ không dấu (ví dụ: "de men", "nguyen nhat anh")
        $normalizedQuery = $this->normalizeVietnamese($queryLower);
        $normalizedKeywords = $this->extractSearchKeywords($normalizedQuery, true);
        if (! empty($normalizedKeywords)) {
            $candidates = Product::with('category')
                ->withCount('rentals')
                ->select(['id', 'name', 'author', 'description', 'category_id', 'image', 'price', 'rental_price_per_day', 'stock'])
                ->get();

            $scored = [];
            foreach ($candidates as $p) {
                $haystack = $this->normalizeVietnamese(($p->name ?? '').' '.($p->author ?? ''));
                $score = 0;
                $normPhrase = implode(' ', $normalizedKeywords);
                if (str_contains($haystack, $normPhrase)) {
                    $score += 10;
                } else {
                    foreach ($normalizedKeywords as $nkw) {
                        if (preg_match('/\b'.preg_quote($nkw, '/').'\b/u', $haystack)) {
                            $score += 2;
                        }
                    }
                }

                if ($score >= (count($normalizedKeywords) > 1 ? 4 : 2)) {
                    $scored[] = ['product' => $p, 'score' => $score];
                }
            }

            if (! empty($scored)) {
                usort($scored, fn (array $a, array $b) => $b['score'] <=> $a['score']);
                $matchedCollection = collect(array_slice(array_column($scored, 'product'), 0, $limit));

                return $this->formatResults($matchedCollection);
            }
        }

        // 5. Khớp theo bản đồ thể loại
        foreach ($topicMap as $pattern => $categoryKey) {
            if (preg_match($pattern, $queryLower)) {
                $res = $this->timSachTheoTheLoai($categoryKey, $limit);
                if (! empty($res)) {
                    return $res;
                }
            }
        }

        // 6. Khớp theo tên danh mục thực tế trong DB
        $categories = Category::all(['id', 'name', 'slug']);
        foreach ($categories as $cat) {
            if (mb_stripos($queryLower, mb_strtolower($cat->name, 'UTF-8')) !== false) {
                $res = $this->timSachTheoTheLoai($cat->slug, $limit);
                if (! empty($res)) {
                    return $res;
                }
            }
        }

        // 7. Sách hot / thịnh hành / đánh giá cao
        if (preg_match('/(hot|thịnh hành|mượn nhiều|thuê nhiều|đọc nhiều|top|nổi bật|hay nhất|đánh giá cao|đề xuất|gợi ý)/u', $queryLower)) {
            return $this->timSachThinhHanh($limit);
        }

        return [];
    }

    /**
     * Tách các từ khóa có nghĩa từ câu hỏi tiếng Việt
     *
     * @return array<int, string>
     */
    public function extractSearchKeywords(string $text, bool $alreadyNormalized = false): array
    {
        $stopWords = [
            'tim', 'kiem', 'sach', 'cuon', 'quyen', 'bo', 'truyen', 'tac', 'pham',
            'cho', 'minh', 'toi', 'ban', 'em', 'anh', 'chi', 'voi', 'co', 'khong',
            'nao', 'hay', 'gi', 've', 'cua', 'gia', 'thue', 'muon', 'doc', 'xem',
            'bao', 'nhieu', 'tien', 'ngay', 'phi', 'nhe', 'a', 'oi', 'vay', 'nhi',
            'di', 'nha', 'duoc', 'muon', 'thu', 'vien', 'gen', 'z', 'goi', 'y',
            'the', 'loai', 'huong', 'dan', 'cach', 'la', 'nhung', 'cac', 'mot',
            'tìm', 'kiếm', 'sách', 'cuốn', 'quyển', 'bộ', 'truyện', 'tác', 'phẩm',
            'cho', 'mình', 'tôi', 'bạn', 'với', 'có', 'không', 'nào', 'gì', 'về',
            'của', 'giá', 'thuê', 'mượn', 'đọc', 'xem', 'nhiêu', 'tiền', 'ngày',
            'phí', 'nhé', 'ạ', 'ơi', 'vậy', 'nhỉ', 'đi', 'được', 'muốn', 'thư',
            'viện', 'gợi', 'ý', 'thể', 'loại', 'hướng', 'dẫn', 'cách', 'là',
            'lam', 'sao', 'de', 'hieu', 'qua', 'hon', 'nhu', 'the', 'nao', 'tai', 'vi',
            'làm', 'sao', 'để', 'hiệu', 'quả', 'hơn', 'như', 'thế', 'tại', 'vì',
            'những', 'các', 'một', 'giúp', 'biết', 'hỏi', 'mua', 'bán', 'nên',
        ];

        $cleaned = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        $parts = preg_split('/\s+/u', trim((string) $cleaned)) ?: [];

        $keywords = [];
        foreach ($parts as $word) {
            $w = $alreadyNormalized ? $word : mb_strtolower($word, 'UTF-8');
            if (mb_strlen($w, 'UTF-8') < 2) {
                continue;
            }
            if (in_array($w, $stopWords, true)) {
                continue;
            }
            $keywords[] = $w;
        }

        return array_values(array_unique($keywords));
    }

    /**
     * Chuẩn hóa tiếng Việt có dấu thành không dấu để tìm kiếm linh hoạt
     */
    public function normalizeVietnamese(string $str): string
    {
        $str = mb_strtolower($str, 'UTF-8');
        $map = [
            'a' => '/[àáạảãâầấậẩẫăằắặẳẵ]/u',
            'e' => '/[èéẹẻẽêềếệểễ]/u',
            'i' => '/[ìíịỉĩ]/u',
            'o' => '/[òóọỏõôồốộổỗơờớợởỡ]/u',
            'u' => '/[ùúụủũưừứựửữ]/u',
            'y' => '/[ỳýỵỷỹ]/u',
            'd' => '/[đ]/u',
        ];

        foreach ($map as $ascii => $pattern) {
            $str = (string) preg_replace($pattern, $ascii, $str);
        }

        return $str;
    }

    /**
     * Định dạng kết quả trả về đồng nhất cho Chatbot và Function Calling
     *
     * @param  Collection<int, Product>  $products
     * @return array<int, array<string, mixed>>
     */
    public function formatResults(Collection $products, ?string $defaultBadge = null): array
    {
        return $products->map(function (Product $p) use ($defaultBadge) {
            return $this->formatProduct($p, $defaultBadge);
        })->values()->toArray();
    }

    /**
     * Định dạng chi tiết một sản phẩm sách
     *
     * @return array<string, mixed>
     */
    public function formatProduct(Product $p, ?string $defaultBadge = null): array
    {
        $rentalsCount = (int) ($p->rentals_count ?? 0);
        $badge = $defaultBadge;

        if (! $badge) {
            if ($rentalsCount >= 10) {
                $badge = '🔥 #1 Thịnh Hành';
            } elseif ($rentalsCount >= 3) {
                $badge = '🔥 Hot Tháng';
            } elseif ($rentalsCount > 0) {
                $badge = '⚡ Được Mượn Nhiều';
            } else {
                $badge = '✨ Gợi Ý';
            }
        }

        return [
            'id' => $p->id,
            'name' => $p->name,
            'author' => $p->author ?? 'Tác giả Thư viện',
            'category' => $p->category?->name ?? 'Tổng hợp',
            'image_url' => $p->image_url,
            'price' => (float) $p->price,
            'price_formatted' => number_format((float) $p->price, 0, ',', '.').'đ',
            'daily_rental_rate' => (float) $p->daily_rental_rate,
            'daily_rental_rate_formatted' => number_format((float) $p->daily_rental_rate, 0, ',', '.').'đ/ngày',
            'rating' => (float) $p->average_rating,
            'rentals_count' => $rentalsCount,
            'badge' => $badge,
            'stock' => (int) $p->stock,
            'url' => route('products.show', $p->id),
        ];
    }

    /**
     * Khai báo Schema Function Declarations theo chuẩn Gemini Function Calling (Slide 9)
     *
     * @return array<int, array<string, mixed>>
     */
    public function getGeminiFunctionDeclarations(): array
    {
        return [
            [
                'name' => 'timSanPham',
                'description' => 'Tìm kiếm các cuốn sách trong Thư viện Gen Z có mức giá bán hoặc giá thuê mỗi ngày tối đa phù hợp với ngân sách của bạn đọc.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'giaToiDa' => [
                            'type' => 'NUMBER',
                            'description' => 'Mức giá hoặc phí thuê tối đa bằng VNĐ (Ví dụ: 5000 để tìm sách thuê dưới 5k/ngày, hoặc 150000 để tìm sách dưới 150k)',
                        ],
                        'limit' => [
                            'type' => 'INTEGER',
                            'description' => 'Số lượng sách tối đa cần lấy (mặc định: 5)',
                        ],
                    ],
                    'required' => ['giaToiDa'],
                ],
            ],
            [
                'name' => 'timSachTheoTheLoai',
                'description' => 'Tìm kiếm các cuốn sách theo thể loại cụ thể trong Thư viện Gen Z như Tình cảm, Văn học, Kỹ năng, Boy love, Trinh thám, Khoa học...',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'theLoai' => [
                            'type' => 'STRING',
                            'description' => 'Thể loại sách cần tìm (ví dụ: tình cảm, văn học, kỹ năng, boy love, manga...)',
                        ],
                        'limit' => [
                            'type' => 'INTEGER',
                            'description' => 'Số lượng sách tối đa cần lấy (mặc định: 5)',
                        ],
                    ],
                    'required' => ['theLoai'],
                ],
            ],
            [
                'name' => 'timSachThinhHanh',
                'description' => 'Lấy danh sách các cuốn sách hot nhất, được thuê mượn nhiều nhất tháng hoặc tuần tại Thư viện Gen Z.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'limit' => [
                            'type' => 'INTEGER',
                            'description' => 'Số lượng sách hot cần lấy (mặc định: 5)',
                        ],
                    ],
                ],
            ],
        ];
    }
}
