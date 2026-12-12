<?php

namespace App\Http\Controllers;

use App\Models\BookRental;
use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\BorrowCooldownService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * 1. Hiển thị danh sách sản phẩm (hỗ trợ lọc theo danh mục)
     */
    public function index(Request $request)
    {
        $query = Product::with('category')
            ->withCount('rentals')
            ->withAvg('reviews', 'rating');

        // Tìm kiếm theo từ khóa (Tên sách, Tác giả, Mô tả)
        $search = $request->query('search') ?: $request->query('keyword');
        if (! empty($search)) {
            $search = trim((string) $search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Lọc theo Danh mục
        $selectedCategory = null;
        if ($request->filled('category')) {
            $slugOrId = $request->query('category');
            $selectedCategory = Category::where('slug', $slugOrId)
                ->orWhere('id', $slugOrId)
                ->first();

            if ($selectedCategory) {
                $query->where(function ($q) use ($selectedCategory) {
                    $q->where('category_id', $selectedCategory->id)
                        ->orWhere('name', 'like', '%'.$selectedCategory->name.'%')
                        ->orWhere('description', 'like', '%'.$selectedCategory->name.'%');
                });
            }
        }

        // Lọc theo mức phí thuê theo ngày (daily rental fee)
        $priceRange = $request->query('price_range');
        if ($priceRange) {
            match ($priceRange) {
                'under_3k' => $query->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereNotNull('rental_price_per_day')->where('rental_price_per_day', '<', 3000);
                    })->orWhere(function ($sub) {
                        $sub->whereNull('rental_price_per_day')->where('price', '<', 100000);
                    });
                }),
                '3k_5k' => $query->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereNotNull('rental_price_per_day')->whereBetween('rental_price_per_day', [3000, 5000]);
                    })->orWhere(function ($sub) {
                        $sub->whereNull('rental_price_per_day')->whereBetween('price', [100000, 166667]);
                    });
                }),
                'over_5k' => $query->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereNotNull('rental_price_per_day')->where('rental_price_per_day', '>', 5000);
                    })->orWhere(function ($sub) {
                        $sub->whereNull('rental_price_per_day')->where('price', '>', 166667);
                    });
                }),
                'under_100k' => $query->where('price', '<', 100000),
                '100k_200k' => $query->whereBetween('price', [100000, 200000]),
                '200k_500k' => $query->whereBetween('price', [200000, 500000]),
                'over_500k' => $query->where('price', '>', 500000),
                default => null,
            };
        }

        // Lọc theo trạng thái sách (Sẵn sàng cho thuê, v.v.)
        $status = $request->query('status', $request->query('rental_type'));
        if ($status) {
            match ($status) {
                'available', 'in_stock', 'rent', 'daily_rental' => $query->where('stock', '>', 0),
                'out_of_stock' => $query->where('stock', '<=', 0),
                default => null,
            };
        }

        // Sắp xếp nâng cao
        $sort = $request->query('sort', 'newest');
        match ($sort) {
            'most_rented', 'popular' => $query->orderByDesc('rentals_count')->orderByDesc('id'),
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('id'),
            'rating' => $query->orderByDesc('reviews_avg_rating')->orderByDesc('id'),
            default => $query->latest('id'),
        };

        $products = $query->paginate(24)->withQueryString();
        $categories = Category::orderBy('order_index')->orderBy('name')->get();
        $totalProducts = Product::count();
        $inStockCount = Product::where('stock', '>', 0)->count();
        $outOfStockCount = Product::where('stock', '<=', 0)->count();

        $rentalType = $status;

        return view('products.index', compact(
            'products',
            'selectedCategory',
            'categories',
            'totalProducts',
            'inStockCount',
            'outOfStockCount',
            'search',
            'priceRange',
            'rentalType',
            'status',
            'sort'
        ));
    }

    /**
     * 2. Hiển thị giao diện Form thêm sản phẩm mới
     */
    public function create()
    {
        $categories = Category::orderBy('order_index')->orderBy('name')->get();

        return view('products.create', compact('categories'));
    }

    /**
     * 3. Tiếp nhận, kiểm tra tính hợp lệ (Validation) và lưu sản phẩm mới
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'author' => 'nullable|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'price' => 'required|numeric|min:0',
            'rental_price_per_day' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'image_url' => 'nullable|string|max:2048',
        ], [
            'name.required' => 'Tên sách không được để trống.',
            'category_id.exists' => 'Danh mục đã chọn không hợp lệ.',
            'price.required' => 'Giá sản phẩm không được để trống.',
            'price.numeric' => 'Giá sản phẩm phải là chữ số.',
            'rental_price_per_day.numeric' => 'Đơn giá thuê mỗi ngày phải là chữ số.',
            'stock.integer' => 'Số lượng tồn kho phải là số nguyên.',
            'image.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'image.mimes' => 'Hình ảnh phải có định dạng: jpeg, png, jpg, gif hoặc webp.',
            'image.max' => 'Dung lượng hình ảnh không được vượt quá 2MB.',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        } elseif ($request->filled('image_url')) {
            $validated['image'] = trim((string) $request->input('image_url'));
        }
        unset($validated['image_url']);

        $validated['stock'] = $validated['stock'] ?? 0;

        $product = Product::create($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Thêm sản phẩm thành công!',
                'product' => $product->load('category'),
                'product_url' => route('products.show', $product),
            ]);
        }

        return redirect()->route('products.index')->with('success', 'Thêm sản phẩm thành công!');
    }

    /**
     * Nhập thêm sản phẩm đơn lẻ hoặc hàng loạt bằng dữ liệu JSON
     */
    public function importJson(Request $request)
    {
        $rawJson = null;

        if ($request->hasFile('json_file')) {
            $file = $request->file('json_file');
            if (! $file->isValid()) {
                return back()->withInput()->withErrors(['json_file' => 'Tệp JSON tải lên không hợp lệ hoặc bị lỗi khi truyền tải.']);
            }
            $rawJson = file_get_contents($file->getRealPath());
        } elseif ($request->filled('json_data')) {
            $rawJson = (string) $request->input('json_data');
        } elseif ($request->getContent() && ($request->isJson() || $request->wantsJson())) {
            $rawJson = $request->getContent();
        }

        if (empty($rawJson) || ! is_string($rawJson) || trim($rawJson) === '') {
            $errorMsg = 'Vui lòng cung cấp nội dung JSON hoặc chọn tệp .json để tải lên.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errorMsg], 422);
            }

            return back()->withInput()->withErrors(['json_data' => $errorMsg]);
        }

        $decoded = json_decode($rawJson, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            $errorMsg = 'Định dạng JSON không hợp lệ: '.json_last_error_msg();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errorMsg], 422);
            }

            return back()->withInput()->withErrors(['json_data' => $errorMsg]);
        }

        // Chuẩn hóa dữ liệu: hỗ trợ danh sách mảng hoặc bọc trong keys như products/data/books hoặc 1 object đơn lẻ
        $items = [];
        if (isset($decoded['products']) && is_array($decoded['products'])) {
            $items = $decoded['products'];
        } elseif (isset($decoded['data']) && is_array($decoded['data'])) {
            $items = $decoded['data'];
        } elseif (isset($decoded['books']) && is_array($decoded['books'])) {
            $items = $decoded['books'];
        } elseif (array_is_list($decoded)) {
            $items = $decoded;
        } else {
            $items = [$decoded];
        }

        if (empty($items)) {
            $errorMsg = 'Dữ liệu JSON không chứa sách hoặc sản phẩm nào để thêm.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errorMsg], 422);
            }

            return back()->withInput()->withErrors(['json_data' => $errorMsg]);
        }

        $createdProducts = [];
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($items as $index => $item) {
                $rowNumber = $index + 1;
                if (! is_array($item)) {
                    $errors[] = "Mục số {$rowNumber} không phải là đối tượng sản phẩm hợp lệ.";

                    continue;
                }

                $name = trim((string) ($item['name'] ?? $item['title'] ?? $item['ten_sach'] ?? ''));
                if ($name === '') {
                    $errors[] = "Mục số {$rowNumber} thiếu tên sách ('name').";

                    continue;
                }

                $rawPrice = $item['price'] ?? $item['gia'] ?? null;
                if ($rawPrice === null || ! is_numeric($rawPrice) || (float) $rawPrice < 0) {
                    $errors[] = "Mục '{$name}' có đơn giá ('price') không hợp lệ (phải là số >= 0).";

                    continue;
                }
                $price = (float) $rawPrice;

                // Giá thuê mỗi ngày (tùy chọn)
                $rentalPrice = null;
                $rawRental = $item['rental_price_per_day'] ?? $item['rental_price'] ?? $item['gia_thue_ngay'] ?? null;
                if ($rawRental !== null && is_numeric($rawRental) && (float) $rawRental >= 0) {
                    $rentalPrice = (float) $rawRental;
                }

                // Số lượng tồn kho (mặc định 10 hoặc số được truyền)
                $stock = 10;
                $rawStock = $item['stock'] ?? $item['quantity'] ?? $item['so_luong'] ?? null;
                if ($rawStock !== null && is_numeric($rawStock)) {
                    $stock = max(0, (int) $rawStock);
                }

                // Nhận diện danh mục thông minh: ID hoặc Tên/Slug
                $categoryId = null;
                $rawCat = $item['category_id'] ?? $item['category'] ?? $item['category_name'] ?? $item['the_loai'] ?? $item['danh_muc'] ?? null;
                if ($rawCat !== null) {
                    if (is_numeric($rawCat)) {
                        $categoryId = Category::where('id', (int) $rawCat)->value('id');
                    }
                    if (! $categoryId && is_string($rawCat) && trim($rawCat) !== '') {
                        $catName = trim($rawCat);
                        $slug = Str::slug($catName);
                        $categoryId = Category::where('slug', $catName)
                            ->orWhere('slug', $slug)
                            ->orWhere('name', $catName)
                            ->orWhere('name', 'LIKE', '%'.$catName.'%')
                            ->value('id');

                        // Nếu danh mục chưa có, tự động tạo mới
                        if (! $categoryId && $slug !== '') {
                            $maxOrder = Category::max('order_index') ?? 0;
                            $newCat = Category::create([
                                'name' => $catName,
                                'slug' => $slug,
                                'order_index' => $maxOrder + 1,
                            ]);
                            $categoryId = $newCat->id;
                        }
                    }
                }

                $author = isset($item['author']) || isset($item['tac_gia'])
                    ? trim((string) ($item['author'] ?? $item['tac_gia']))
                    : null;
                $description = isset($item['description']) || isset($item['mo_ta'])
                    ? trim((string) ($item['description'] ?? $item['mo_ta']))
                    : null;
                $image = isset($item['image_url']) || isset($item['image']) || isset($item['hinh_anh'])
                    ? trim((string) ($item['image_url'] ?? $item['image'] ?? $item['hinh_anh']))
                    : null;

                $product = Product::create([
                    'name' => $name,
                    'author' => $author ?: null,
                    'description' => $description ?: null,
                    'price' => $price,
                    'rental_price_per_day' => $rentalPrice,
                    'stock' => $stock,
                    'category_id' => $categoryId,
                    'image' => $image ?: null,
                ]);

                $createdProducts[] = $product;
            }

            if (! empty($errors)) {
                DB::rollBack();
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Dữ liệu JSON không hợp lệ.',
                        'errors' => $errors,
                    ], 422);
                }

                return back()->withInput()->withErrors(['json_data' => implode(' | ', $errors)]);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lỗi khi nhập sản phẩm: '.$e->getMessage(),
                ], 500);
            }

            return back()->withInput()->withErrors(['json_data' => 'Đã xảy ra lỗi trong quá trình lưu dữ liệu: '.$e->getMessage()]);
        }

        $count = count($createdProducts);
        $successMsg = "Đã nhập thành công {$count} cuốn sách từ dữ liệu JSON!";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'count' => $count,
                'products' => $createdProducts,
            ]);
        }

        return redirect()->route('products.index')->with('success', $successMsg);
    }

    /**
     * Dùng AI (Gemini) để phân tích và chuẩn hóa văn bản / dữ liệu thô (Fahasa, danh sách copy-paste) thành JSON chuẩn
     */
    public function aiParseJson(Request $request): JsonResponse
    {
        $rawText = trim((string) $request->input('raw_text', ''));
        if ($rawText === '') {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng cung cấp văn bản hoặc dữ liệu thô để AI xử lý.',
            ], 422);
        }

        $key = config('services.gemini.key');
        if (empty($key)) {
            return response()->json([
                'success' => false,
                'message' => 'Hệ thống chưa cấu hình GEMINI_API_KEY. Vui lòng kiểm tra file .env.',
            ], 500);
        }

        $prompt = <<<TXT
Bạn là chuyên gia trích xuất dữ liệu sản phẩm sách tiếng Việt cho nền tảng thư viện thương mại điện tử.
Nhiệm vụ: Phân tích kỹ đoạn văn bản hoặc dữ liệu thô dưới đây (có thể là thông tin sách copy từ Fahasa, Tiki, bảng dữ liệu, danh sách gạch đầu dòng, hoặc mô tả tự do) và trích xuất thành một mảng JSON danh sách sách.

CẤU TRÚC JSON MỖI PHẦN TỬ BẮT BUỘC THEO ĐÚNG CÁC TRƯỜNG SAU:
- "name": (string, bắt buộc) Tên sách chuẩn hóa, viết hoa chữ cái đầu phù hợp.
- "author": (string, tùy chọn) Tên tác giả nếu có, nếu không tìm thấy hãy suy luận theo tác phẩm nổi tiếng hoặc ghi "Nhiều tác giả".
- "category": (string, tùy chọn) Tên thể loại sách tương ứng (ví dụ: "Văn học", "Kinh tế", "Kỹ năng sống", "Khoa học", "Bách khoa toàn thư", "Tâm lý học", "Thiếu nhi"...).
- "price": (number, bắt buộc) Giá bán lẻ của sách (chữ số nguyên VNĐ, ví dụ 120000; loại bỏ toàn bộ chữ "đ", "vnđ", dấu chấm phẩy). Nếu thiếu giá, ước lượng hợp lý từ 80000 đến 190000.
- "rental_price_per_day": (number, tùy chọn) Đơn giá thuê mỗi ngày (khoảng 3% giá bìa, ví dụ 3600).
- "stock": (number, tùy chọn) Số lượng tồn kho (mặc định 10 đến 20 cuốn).
- "description": (string, tùy chọn) Tóm tắt nội dung cuốn sách ngắn gọn và cuốn hút trong 1 đến 2 câu.
- "image_url": (string, tùy chọn) Đường link ảnh bìa nếu có trong văn bản thô, hoặc link ảnh Unsplash về sách phù hợp nếu không có (ví dụ https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=500).

QUY TẮC PHẢN HỒI:
- Bắt buộc trả về định dạng mảng JSON thuần túy [ { ... }, { ... } ].
- Đảm bảo JSON hợp lệ, không chứa cú pháp thừa ngoài JSON.

DỮ LIỆU THÔ CẦN XỬ LÝ:
{$rawText}
TXT;

        try {
            $model = config('services.gemini.model', 'gemini-flash-lite-latest');
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->timeout(35)
                ->post($url, [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => $prompt]],
                        ],
                    ],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if ($response->successful()) {
                $body = $response->json();
                $replyText = $body['candidates'][0]['content']['parts'][0]['text'] ?? '';
                $replyText = trim($replyText);
                $replyText = preg_replace('/^```(?:json)?\s*/i', '', $replyText);
                $replyText = preg_replace('/\s*```$/', '', $replyText);

                $decoded = json_decode($replyText, true);
                if (is_array($decoded)) {
                    $items = array_is_list($decoded) ? $decoded : [$decoded];

                    return response()->json([
                        'success' => true,
                        'message' => 'AI đã chuẩn hóa thành công dữ liệu sách!',
                        'json_string' => json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                        'count' => count($items),
                        'data' => $items,
                    ]);
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'AI không thể nhận diện định dạng sách từ nội dung này. Vui lòng kiểm tra lại văn bản thô.',
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi kết nối AI: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * 4. Xem chi tiết thông tin một sản phẩm
     */
    public function show(Request $request, string $id)
    {
        $product = Product::with(['category', 'reviews.user'])->findOrFail($id);

        $selectedCategory = null;
        if ($request->filled('category')) {
            $slugOrId = $request->query('category');
            $selectedCategory = Category::where('slug', $slugOrId)
                ->orWhere('id', $slugOrId)
                ->first();
        }

        if ($selectedCategory) {
            $previousProduct = Product::where('category_id', $selectedCategory->id)
                ->where('id', '<', $product->id)
                ->orderByDesc('id')
                ->first();

            $nextProduct = Product::where('category_id', $selectedCategory->id)
                ->where('id', '>', $product->id)
                ->orderBy('id')
                ->first();
        } else {
            $previousProduct = Product::where('id', '<', $product->id)
                ->orderByDesc('id')
                ->first();

            $nextProduct = Product::where('id', '>', $product->id)
                ->orderBy('id')
                ->first();
        }

        $user = auth()->user();
        $hasReadAccess = false;
        $hasPendingBorrow = false;
        $hasPendingRental = false;

        if ($user) {
            if ($user->isAdmin() || $user->hasActiveSubscription()) {
                $hasReadAccess = true;
            } else {
                $today = Carbon::today()->toDateString();
                $hasReadAccess = BookRental::where('product_id', $product->id)
                    ->where(function ($q) use ($user) {
                        $q->where('user_id', $user->id)
                            ->orWhere('renter_name', $user->name);
                    })
                    ->unreturned()
                    ->where(function ($query) use ($today) {
                        $query->where('end_date', '>=', $today)
                            ->orWhereNull('end_date');
                    })
                    ->exists();

                if (! $hasReadAccess) {
                    $hasPendingRental = BookRental::where('product_id', $product->id)
                        ->where(function ($q) use ($user) {
                            $q->where('user_id', $user->id)
                                ->orWhere('renter_name', $user->name);
                        })
                        ->where('status', 'Chờ duyệt')
                        ->exists();

                    $hasPendingBorrow = BorrowRequest::where('book_title', $product->name)
                        ->where('reader_name', $user->name)
                        ->where('status', 'Chờ duyệt')
                        ->exists();
                }
            }
        }

        $borrowCooldown = $user ? app(BorrowCooldownService::class)->getCooldown($user, $product) : null;

        return view('products.show', compact('product', 'previousProduct', 'nextProduct', 'selectedCategory', 'hasReadAccess', 'hasPendingBorrow', 'hasPendingRental', 'borrowCooldown'));
    }

    /**
     * 5. Hiển thị giao diện Form chỉnh sửa sản phẩm
     */
    public function edit(string $id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::orderBy('order_index')->orderBy('name')->get();

        return view('products.edit', compact('product', 'categories'));
    }

    /**
     * 6. Kiểm tra dữ liệu cập nhật và lưu thay đổi vào cơ sở dữ liệu
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'author' => 'nullable|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'price' => 'required|numeric|min:0',
            'rental_price_per_day' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'image_url' => 'nullable|string|max:2048',
        ], [
            'name.required' => 'Tên sách không được để trống.',
            'category_id.exists' => 'Danh mục đã chọn không hợp lệ.',
            'price.required' => 'Giá sản phẩm không được để trống.',
            'price.numeric' => 'Giá sản phẩm phải là chữ số.',
            'rental_price_per_day.numeric' => 'Đơn giá thuê mỗi ngày phải là chữ số.',
            'stock.integer' => 'Số lượng tồn kho phải là số nguyên.',
            'image.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'image.mimes' => 'Hình ảnh phải có định dạng: jpeg, png, jpg, gif hoặc webp.',
            'image.max' => 'Dung lượng hình ảnh không được vượt quá 2MB.',
        ]);

        $product = Product::findOrFail($id);

        if ($request->hasFile('image')) {
            // Xóa ảnh cũ nếu có trong storage
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $validated['image'] = $request->file('image')->store('products', 'public');
        } elseif ($request->filled('image_url')) {
            $validated['image'] = trim((string) $request->input('image_url'));
        }
        unset($validated['image_url']);

        $product->update($validated);

        return redirect()->route('products.index')->with('success', 'Cập nhật sản phẩm thành công!');
    }

    /**
     * 7. Xóa sản phẩm khỏi hệ thống
     */
    public function destroy(string $id)
    {
        $product = Product::findOrFail($id);

        if ($product->image && Storage::disk('public')->exists($product->image)) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Xóa sản phẩm thành công!');
    }

    /**
     * 8. Mượn sách thực tế từ trang Chi tiết sách (Gửi yêu cầu mượn sách sang Quản trị viên để xét duyệt)
     */
    public function borrow(Request $request, Product $product)
    {
        if ($product->stock <= 0) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sách này hiện đã hết hàng trong kho, không thể gửi yêu cầu mượn!',
                ], 422);
            }

            return back()->with('error', 'Sách này hiện đã hết hàng trong kho, không thể gửi yêu cầu mượn!');
        }

        $validated = $request->validate([
            'reader_name' => 'nullable|string|max:255',
            'renter_name' => 'nullable|string|max:255',
            'renter_phone' => 'nullable|string|max:20',
            'borrow_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:borrow_date',
            'start_date' => 'nullable|date',
            'rental_days' => 'nullable|integer|min:1|max:365',
            'note' => 'nullable|string|max:1000',
        ], [
            'borrow_date.date' => 'Ngày mượn không đúng định dạng.',
            'due_date.date' => 'Hạn trả không đúng định dạng.',
            'due_date.after_or_equal' => 'Hạn trả phải sau hoặc cùng ngày mượn.',
        ]);

        $readerName = $validated['reader_name']
            ?? $validated['renter_name']
            ?? (auth()->user()?->name ?? 'Bạn đọc thư viện');

        // Kiểm tra thời gian chờ mượn sách: mượn cố định 2 ngày + chờ 5 ngày sau khi hết hạn
        $cooldown = app(BorrowCooldownService::class)->getCooldown(auth()->user(), $product, $readerName);
        if ($cooldown) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'in_cooldown' => true,
                    'message' => $cooldown['message'],
                    'remaining_text' => $cooldown['remaining_text'],
                    'cooldown_until' => $cooldown['cooldown_until']->toISOString(),
                ], 422);
            }

            return back()->with('error', $cooldown['message']);
        }

        $requestDateStr = $validated['borrow_date']
            ?? $validated['start_date']
            ?? now()->toDateString();
        $requestDate = Carbon::parse($requestDateStr);

        $note = $validated['note'] ?? null;
        if (! empty($validated['renter_phone']) && ! str_contains($note ?? '', $validated['renter_phone'])) {
            $note = ($note ? $note.' - ' : '').'SĐT: '.$validated['renter_phone'];
        }

        // Tạo yêu cầu mượn sách với trạng thái 'Chờ duyệt' để chuyển sang trang Quản trị xét duyệt
        $borrowRequest = BorrowRequest::create([
            'reader_name' => $readerName,
            'book_title' => $product->name,
            'request_date' => $requestDate->toDateString(),
            'status' => 'Chờ duyệt',
            'note' => $note ?: 'Yêu cầu mượn sách từ thư viện',
        ]);

        $successMsg = "Đã gửi yêu cầu mượn sách \"{$product->name}\" thành công! Yêu cầu của bạn đã được chuyển đến ban quản trị để xét duyệt.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_borrow_request' => true,
                'message' => $successMsg,
                'borrow_request' => $borrowRequest,
                'stock' => $product->stock,
                'formatted_total' => '0',
            ]);
        }

        return back()
            ->with('success', $successMsg)
            ->with('borrow_request_sent', true)
            ->with('borrow_request', $borrowRequest);
    }

    /**
     * 9. Thuê sách thực tế từ trang Chi tiết sách (Tính phí theo ngày, tạo đơn thuê & trừ 1 tồn kho)
     */
    public function rent(Request $request, Product $product)
    {
        if ($product->stock <= 0) {
            return back()->with('error', 'Sách này hiện đã hết hàng trong kho, không thể tạo đơn thuê!');
        }

        $validated = $request->validate([
            'renter_name' => 'required|string|max:255',
            'renter_phone' => 'nullable|string|max:20',
            'rental_days' => 'required|integer|min:1|max:365',
            'start_date' => 'required|date',
            'note' => 'nullable|string|max:1000',
        ], [
            'renter_name.required' => 'Họ và tên người thuê không được để trống.',
            'rental_days.required' => 'Vui lòng chọn số ngày thuê.',
            'rental_days.integer' => 'Số ngày thuê phải là số nguyên.',
            'rental_days.min' => 'Số ngày thuê tối thiểu là 1 ngày.',
            'start_date.required' => 'Ngày bắt đầu thuê không được để trống.',
            'start_date.date' => 'Ngày bắt đầu thuê không hợp lệ.',
        ]);

        $dailyRate = $product->daily_rental_rate;
        $rentalDays = (int) $validated['rental_days'];
        $totalPrice = $product->calculateRentalPrice($rentalDays);
        $startDate = Carbon::parse($validated['start_date']);
        $endDate = $startDate->copy()->addDays($rentalDays);

        $rental = null;
        DB::transaction(function () use ($validated, $product, $dailyRate, $rentalDays, $totalPrice, $startDate, $endDate, &$rental) {
            $rental = BookRental::create([
                'product_id' => $product->id,
                'user_id' => auth()->id(),
                'renter_name' => $validated['renter_name'],
                'renter_phone' => $validated['renter_phone'] ?? null,
                'book_title' => $product->name,
                'rental_days' => $rentalDays,
                'daily_rate' => $dailyRate,
                'total_price' => $totalPrice,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => 'Chờ duyệt',
                'note' => $validated['note'] ?? null,
            ]);

            $product->decrement('stock');
        });

        Product::clearHotBadgesCache();
        $product->refresh();
        $formattedTotal = number_format($totalPrice, 0, ',', '.');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'pending_approval' => true,
                'message' => 'Đã gửi yêu cầu thuê sách! Vui lòng chờ Quản trị viên đối soát chuyển khoản và xét duyệt.',
                'rental' => $rental,
                'rental_url' => route('rentals.show', $rental->id),
                'stock' => $product->stock,
                'formatted_total' => $formattedTotal,
            ]);
        }

        return back()
            ->with('success', "Đã gửi yêu cầu thuê sách \"{$product->name}\" ({$rentalDays} ngày - {$formattedTotal} ₫)! Vui lòng chờ Quản trị viên đối soát chuyển khoản và xét duyệt.")
            ->with('rent_success', true)
            ->with('rental', $rental)
            ->with('rental_url', route('rentals.show', $rental->id));
    }
}
