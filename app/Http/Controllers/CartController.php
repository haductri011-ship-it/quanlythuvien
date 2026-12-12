<?php

namespace App\Http\Controllers;

use App\Models\BookRental;
use App\Models\BorrowRequest;
use App\Models\Product;
use App\Services\BorrowCooldownService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CartController extends Controller
{
    /**
     * Hiển thị trang Giỏ sách (Rental / Borrow Cart Page)
     */
    public function index(): View|RedirectResponse
    {
        if (auth()->check() && auth()->user()->role === 'admin') {
            return redirect()->route('dashboard')->with('error', 'Tài khoản Quản trị viên không thể sử dụng giỏ sách thuê/mượn.');
        }

        return view('cart.index');
    }

    /**
     * Tiếp nhận và xử lý 'Xác nhận Thuê/Mượn hàng loạt' từ Giỏ sách
     */
    public function checkout(Request $request): JsonResponse|RedirectResponse
    {
        if (auth()->check() && auth()->user()->role === 'admin') {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tài khoản Quản trị viên không thể thực hiện thuê/mượn sách qua giỏ hàng.',
                ], 403);
            }

            return redirect()->route('dashboard')->with('error', 'Tài khoản Quản trị viên không thể thực hiện thuê/mượn sách qua giỏ hàng.');
        }
        $validated = $request->validate([
            'renter_name' => 'required|string|max:255',
            'renter_phone' => 'nullable|string|max:20',
            'note' => 'nullable|string|max:1000',
            'start_date' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|exists:products,id',
            'items.*.rental_days' => 'required|integer|min:1|max:365',
            'items.*.type' => 'required|string|in:rent,borrow',
        ], [
            'renter_name.required' => 'Vui lòng nhập họ và tên người thuê/mượn sách.',
            'items.required' => 'Giỏ sách của bạn hiện đang trống.',
            'items.min' => 'Vui lòng chọn ít nhất 1 cuốn sách trong giỏ.',
            'items.*.rental_days.required' => 'Số ngày thuê/mượn không được để trống.',
            'items.*.rental_days.min' => 'Số ngày thuê/mượn tối thiểu là 1 ngày.',
        ]);

        $renterName = trim($validated['renter_name']);
        $renterPhone = ! empty($validated['renter_phone']) ? trim($validated['renter_phone']) : (auth()->user()?->phone ?? null);
        $note = ! empty($validated['note']) ? trim($validated['note']) : null;
        $startDate = ! empty($validated['start_date']) ? Carbon::parse($validated['start_date']) : Carbon::today();

        $createdRentals = [];
        $createdBorrowRequests = [];
        $overallTotal = 0;

        try {
            DB::transaction(function () use ($validated, $renterName, $renterPhone, $note, $startDate, &$createdRentals, &$createdBorrowRequests, &$overallTotal) {
                foreach ($validated['items'] as $itemData) {
                    /** @var Product $product */
                    $product = Product::where('id', $itemData['id'])->lockForUpdate()->firstOrFail();

                    if ($product->stock < 1) {
                        throw new \RuntimeException("Sách \"{$product->name}\" hiện đã hết hàng trong kho, vui lòng bỏ sách này khỏi giỏ!");
                    }

                    $isBorrow = ($itemData['type'] === 'borrow') || ((float) $product->price <= 0 && (float) $product->rental_price_per_day <= 0);
                    $days = $isBorrow ? 2 : (int) $itemData['rental_days'];
                    $endDate = $startDate->copy()->addDays($days);

                    if ($isBorrow) {
                        // Kiểm tra quy định thời gian chờ mượn sách: mượn cố định 2 ngày + chờ 5 ngày sau khi hết hạn
                        $cooldown = app(BorrowCooldownService::class)->getCooldown(auth()->user(), $product, $renterName);
                        if ($cooldown) {
                            throw new \RuntimeException($cooldown['message']);
                        }

                        // Độc giả chỉ mượn sách -> gửi sang phần yêu cầu xét duyệt mượn sách của trang quản trị
                        $itemNote = $note ?: 'Mượn sách từ giỏ hàng (Miễn phí)';
                        if ($renterPhone && ! str_contains($itemNote, $renterPhone)) {
                            $itemNote .= " - SĐT: {$renterPhone}";
                        }

                        $borrowRequest = BorrowRequest::create([
                            'reader_name' => $renterName,
                            'book_title' => $product->name,
                            'request_date' => $startDate->toDateString(),
                            'status' => 'Chờ duyệt',
                            'note' => $itemNote,
                        ]);

                        $createdBorrowRequests[] = $borrowRequest;
                    } else {
                        // Thuê sách đã mất phí -> không cần phải duyệt nữa, kích hoạt đơn và trừ kho ngay
                        $dailyRate = $product->daily_rental_rate;
                        $totalPrice = $product->calculateRentalPrice($days);
                        $overallTotal += $totalPrice;

                        $rental = BookRental::create([
                            'product_id' => $product->id,
                            'user_id' => auth()->id(),
                            'renter_name' => $renterName,
                            'renter_phone' => $renterPhone,
                            'book_title' => $product->name,
                            'rental_days' => $days,
                            'daily_rate' => $dailyRate,
                            'total_price' => $totalPrice,
                            'start_date' => $startDate->toDateString(),
                            'end_date' => $endDate->toDateString(),
                            'status' => 'Đang thuê',
                            'note' => $note ?: 'Thuê sách hàng loạt từ giỏ',
                        ]);

                        $product->decrement('stock');
                        $createdRentals[] = $rental;
                    }
                }
            });

            Product::clearHotBadgesCache();
        } catch (\RuntimeException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        $rentCount = count($createdRentals);
        $borrowCount = count($createdBorrowRequests);
        $totalCount = $rentCount + $borrowCount;

        if ($rentCount > 0 && $borrowCount > 0) {
            $successMsg = "Thuê thành công {$rentCount} cuốn sách và đã gửi {$borrowCount} yêu cầu mượn sách tới Quản trị viên để xét duyệt!";
            $redirectUrl = route('rentals.index');
        } elseif ($rentCount > 0) {
            $successMsg = "Xác nhận thuê thành công {$rentCount} cuốn sách! Đơn thuê trả phí đã được kích hoạt ngay.";
            $redirectUrl = route('rentals.index');
        } else {
            $successMsg = "Đã gửi thành công {$borrowCount} yêu cầu mượn sách tới Quản trị viên để xét duyệt!";
            $redirectUrl = route('products.index');
        }

        $purchasedIds = array_column($validated['items'], 'id');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'count' => $totalCount,
                'rent_count' => $rentCount,
                'borrow_count' => $borrowCount,
                'total_price' => $overallTotal,
                'purchased_ids' => $purchasedIds,
                'redirect_url' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('success', $successMsg);
    }

    /**
     * Thêm sản phẩm vào giỏ mượn / thuê sách (Bảo vệ bởi Middleware auth)
     */
    public function add(Request $request): JsonResponse
    {
        if (auth()->check() && auth()->user()->role === 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản Quản trị viên không thể sử dụng giỏ mượn/thuê sách.',
            ], 403);
        }

        $validated = $request->validate([
            'id' => 'required|integer|exists:products,id',
            'rental_days' => 'nullable|integer|min:1|max:365',
            'type' => 'nullable|string|in:rent,borrow',
        ], [
            'id.required' => 'Mã sách không được để trống.',
            'id.exists' => 'Cuốn sách này không tồn tại trong hệ thống.',
        ]);

        /** @var Product $product */
        $product = Product::findOrFail($validated['id']);

        if ($product->stock < 1) {
            return response()->json([
                'success' => false,
                'message' => "Sách '{$product->name}' hiện đã hết hàng trong kho!",
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Đã thêm cuốn sách '{$product->name}' vào giỏ sách thành công!",
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'author' => $product->author,
                'price' => (float) $product->price,
                'daily_rental_rate' => (float) $product->daily_rental_rate,
                'image_url' => $product->image_url,
                'stock' => $product->stock,
            ],
        ]);
    }
}
