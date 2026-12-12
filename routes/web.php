<?php

use App\Http\Controllers\BookReaderController;
use App\Http\Controllers\BookRentalController;
use App\Http\Controllers\BorrowingController;
use App\Http\Controllers\BorrowRequestController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReaderController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SettingController;
use App\Models\BookRental;
use App\Models\Borrowing;
use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

// Tuyến mặc định: Điều hướng thẳng người dùng vào Trang chủ (Dashboard)
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Tuyến chuyển hướng /admin về Trang quản trị (Dashboard)
Route::get('/admin', function () {
    return redirect()->route('dashboard');
})->name('admin.dashboard');

// Tuyến xem / đăng ký gói đọc sách VIP (Tự động phân quyền và chuyển hướng Admin)
Route::match(['get', 'post'], '/vip-packages', function () {
    if (auth()->check() && auth()->user()->isAdmin()) {
        return redirect()->route('dashboard')->with('info', 'Tài khoản Admin đã có toàn quyền truy cập hệ thống');
    }

    if (auth()->check()) {
        return redirect()->to(route('profile.edit').'#pricing-plans');
    }

    return redirect()->route('login')->with('info', 'Vui lòng đăng nhập để xem và đăng ký các gói VIP.');
})->name('vip.packages');

Route::match(['get', 'post'], '/subscriptions', function () {
    if (auth()->check() && auth()->user()->isAdmin()) {
        return redirect()->route('dashboard')->with('info', 'Tài khoản Admin đã có toàn quyền truy cập hệ thống');
    }

    if (auth()->check()) {
        return redirect()->to(route('profile.edit').'#pricing-plans');
    }

    return redirect()->route('login')->with('info', 'Vui lòng đăng nhập để xem và đăng ký các gói VIP.');
})->name('subscriptions.index');

// 1. NHÓM ROUTE CÔNG KHAI: Khách vãng lai và mọi người dùng đều có quyền xem danh sách và chi tiết sách
Route::get('/about', function () {
    return view('pages.about');
})->name('about');

Route::get('/faqs', function () {
    return view('pages.faqs');
})->name('faqs');

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::post('/products/{product}/borrow', [ProductController::class, 'borrow'])->name('products.borrow');
Route::post('/products/{product}/rent', [ProductController::class, 'rent'])->name('products.rent');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
Route::get('/rentals', [BookRentalController::class, 'index'])->name('rentals.index');
Route::get('/rentals/{rental}', [BookRentalController::class, 'show'])->name('rentals.show');
Route::patch('/rentals/{rental}/return', [BookRentalController::class, 'returnBook'])->name('rentals.return');
Route::patch('/rentals/{rental}/extend', [BookRentalController::class, 'extend'])->name('rentals.extend');

// Cho phép người dùng đã đăng nhập gửi yêu cầu mượn sách
Route::middleware('auth')->group(function () {
    Route::post('/borrow-requests', [BorrowRequestController::class, 'store'])->name('borrow-requests.store');
});

// 2. NHÓM ROUTE QUẢN TRỊ ADMIN: Bắt buộc đăng nhập ('auth') VÀ mang vai trò Admin ('role:admin')
Route::middleware(['auth', 'role:admin'])->group(function () {
    // Quản lý Sách
    Route::post('/products/import-json', [ProductController::class, 'importJson'])->name('products.import-json');
    Route::post('/products/ai-parse-json', [ProductController::class, 'aiParseJson'])->name('products.ai-parse-json');
    Route::resource('products', ProductController::class)->except(['index', 'show']);

    // Quản lý Danh mục sách
    Route::post('/categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

    // Quản lý Yêu cầu mượn sách
    Route::get('/borrow-requests', [BorrowRequestController::class, 'index'])->name('borrow-requests.index');
    Route::get('/borrow-requests/{borrowRequest}', [BorrowRequestController::class, 'show'])->name('borrow-requests.show');
    Route::patch('/borrow-requests/{borrowRequest}/approve', [BorrowRequestController::class, 'approve'])->name('borrow-requests.approve');
    Route::patch('/borrow-requests/{borrowRequest}/reject', [BorrowRequestController::class, 'reject'])->name('borrow-requests.reject');
    Route::delete('/borrow-requests/{borrowRequest}', [BorrowRequestController::class, 'destroy'])->name('borrow-requests.destroy');

    // Phê duyệt và từ chối đơn thuê sách trả phí
    Route::patch('/rentals/{rental}/approve', [BookRentalController::class, 'approve'])->name('rentals.approve');
    Route::patch('/rentals/{rental}/reject', [BookRentalController::class, 'reject'])->name('rentals.reject');

    // Quản lý Mượn - trả sách
    Route::get('/borrowings', [BorrowingController::class, 'index'])->name('borrowings.index');
    Route::post('/borrowings', [BorrowingController::class, 'store'])->name('borrowings.store');
    Route::patch('/borrowings/{borrowing}/return', [BorrowingController::class, 'returnBook'])->name('borrowings.return');
    Route::delete('/borrowings/{borrowing}', [BorrowingController::class, 'destroy'])->name('borrowings.destroy');

    // Quản lý Độc giả
    Route::get('/readers', [ReaderController::class, 'index'])->name('readers.index');

    // Quản lý Cài đặt Footer
    Route::get('/settings/footer', [SettingController::class, 'editFooter'])->name('settings.footer.edit');
    Route::put('/settings/footer', [SettingController::class, 'updateFooter'])->name('settings.footer.update');
});

// Tuyến đọc sách điện tử trực tuyến (E-Book Reader): Đọc online, mục lục, thanh công cụ, chế độ đọc & kiểm soát thời hạn thuê
Route::get('/products/{product}/read', [BookReaderController::class, 'show'])->name('products.read');
Route::post('/products/{product}/read/progress', [BookReaderController::class, 'saveProgress'])->name('products.read.progress');

// Chi tiết sản phẩm / sách (công khai): Hỗ trợ cả 2 tên route 'products.show' và 'books.show'
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
Route::get('/books/{product}', [ProductController::class, 'show'])->name('books.show');

// Route Trang chủ (Dashboard) của hệ thống: Cho phép cả khách vãng lai và người dùng đã đăng nhập truy cập
Route::get('/dashboard', function () {
    $totalProducts = Product::count();
    $inStockCount = Product::where('stock', '>', 0)->count();
    $outOfStockCount = Product::where('stock', '<=', 0)->count();
    $products = Product::with('category')
        ->withCount('rentals')
        ->withCount('reviews')
        ->withAvg('reviews', 'rating')
        ->latest()
        ->get();
    $recentProducts = $products;

    $totalCategories = Category::count();
    $pendingRequests = BorrowRequest::where('status', 'Chờ duyệt')->count();
    $activeBorrowings = Borrowing::where('status', 'Đang mượn')->count();
    $totalReaders = User::where('role', 'user')->count();

    // Dữ liệu phân tích và thống kê (Admin Analytics)
    $totalRevenue = (float) BookRental::sum('total_price');
    $totalRentals = BookRental::count();

    $months = collect(range(5, 0))->map(function ($i) {
        $date = Carbon::now()->subMonths($i);

        return [
            'key' => $date->format('Y-m'),
            'label' => 'Tháng '.$date->format('m/Y'),
            'short_label' => 'T'.$date->format('m'),
        ];
    });

    $chartLabels = $months->pluck('short_label')->toArray();
    $monthlyRevenue = [];
    $monthlyRentals = [];
    $monthlyBorrowings = [];

    foreach ($months as $m) {
        $start = Carbon::createFromFormat('Y-m', $m['key'])->startOfMonth();
        $end = Carbon::createFromFormat('Y-m', $m['key'])->endOfMonth();

        $monthlyRevenue[] = (float) BookRental::whereBetween('created_at', [$start, $end])->sum('total_price');
        $monthlyRentals[] = BookRental::whereBetween('created_at', [$start, $end])->count();
        $monthlyBorrowings[] = Borrowing::whereBetween('created_at', [$start, $end])->count();
    }

    $topBooks = Product::withCount('rentals')
        ->with('category')
        ->orderByDesc('rentals_count')
        ->take(5)
        ->get();

    $topCustomers = User::where('role', 'user')
        ->withCount('rentals')
        ->orderByDesc('rentals_count')
        ->take(5)
        ->get();

    return view('dashboard', compact(
        'totalProducts',
        'inStockCount',
        'outOfStockCount',
        'products',
        'recentProducts',
        'totalCategories',
        'pendingRequests',
        'activeBorrowings',
        'totalReaders',
        'totalRevenue',
        'totalRentals',
        'chartLabels',
        'monthlyRevenue',
        'monthlyRentals',
        'monthlyBorrowings',
        'topBooks',
        'topCustomers'
    ));
})->name('dashboard');

// Nhóm quản lý hồ sơ cá nhân và người dùng đã đăng nhập
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/subscription', [ProfileController::class, 'subscribe'])->name('profile.subscription');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::delete('/profile/sessions/{sessionId}', [ProfileController::class, 'destroySession'])->name('profile.sessions.destroy');
    Route::post('/profile/sessions/logout-others', [ProfileController::class, 'destroyOtherSessions'])->name('profile.sessions.destroy-others');
    Route::delete('/profile/device-tokens/{tokenId}', [ProfileController::class, 'destroyDeviceToken'])->name('profile.device-tokens.destroy');

    // Quản lý Sách Yêu Thích (Favorites / Wishlist)
    Route::get('/yeu-thich', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::get('/wishlist', function () {
        if (auth()->check() && auth()->user()->role === 'admin') {
            return redirect()->route('dashboard')->with('info', 'Tài khoản Quản trị viên không sử dụng tính năng tủ sách yêu thích.');
        }

        return redirect()->route('favorites.index');
    })->name('favorites.alias');
    Route::post('/favorites/{product}/toggle', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::post('/favorites/toggle', [FavoriteController::class, 'toggleFromBody'])->name('favorites.toggle.base');
    Route::get('/favorites/ids', [FavoriteController::class, 'ids'])->name('favorites.ids');

    // Quản lý Thêm vào giỏ sách (Cart)
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');

    // Quản lý Thông báo (Notifications)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Đánh giá & Nhận xét sách (Reviews & Ratings)
    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
});

// Trợ lý ảo Chatbot thông minh (Gemini AI)
Route::get('/chatbot', [ChatbotController::class, 'index'])->name('chatbot');
Route::get('/chatbot/history', [ChatbotController::class, 'history'])->name('chatbot.history');
Route::post('/chatbot/send', [ChatbotController::class, 'send'])
    ->middleware('throttle:20,1')
    ->name('chatbot.send');
Route::post('/chatbot/reset', [ChatbotController::class, 'reset'])
    ->name('chatbot.reset');

require __DIR__.'/auth.php';
