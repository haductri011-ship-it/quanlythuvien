<?php

namespace App\Http\Controllers;

use App\Models\BookRental;
use App\Models\Notification;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookRentalController extends Controller
{
    /**
     * Hiển thị danh sách / lịch sử thuê sách (hỗ trợ tìm kiếm theo số điện thoại, tên người thuê, tên sách, mã đơn và trạng thái)
     */
    public function index(Request $request)
    {
        $query = BookRental::with(['product', 'user'])->latest();

        // Tìm kiếm theo từ khóa (Số điện thoại, tên người thuê, tên sách, mã đơn)
        if ($request->filled('keyword')) {
            $keyword = trim((string) $request->input('keyword'));
            $cleanId = preg_replace('/[^0-9]/', '', $keyword);

            $query->where(function ($q) use ($keyword, $cleanId) {
                $q->where('renter_phone', 'like', "%{$keyword}%")
                    ->orWhere('renter_name', 'like', "%{$keyword}%")
                    ->orWhere('book_title', 'like', "%{$keyword}%");

                if (! empty($cleanId)) {
                    $q->orWhere('id', (int) $cleanId);
                }
            });
        }

        // Lọc theo trạng thái (hỗ trợ các trạng thái động theo thời gian: Quá hạn, Sắp hết hạn, Trả sớm, v.v.)
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $statusFilter = $request->input('status');
            $today = Carbon::today()->toDateString();
            $tomorrow = Carbon::today()->addDay()->toDateString();

            if ($statusFilter === 'Chờ duyệt') {
                $query->where('status', 'Chờ duyệt');
            } elseif ($statusFilter === 'Từ chối') {
                $query->where('status', 'Từ chối');
            } elseif ($statusFilter === 'Quá hạn' || $statusFilter === 'OVERDUE') {
                $query->where(function ($q) use ($today) {
                    $q->where('status', 'Quá hạn')
                        ->orWhere('status', 'OVERDUE')
                        ->orWhere(function ($sub) use ($today) {
                            $sub->unreturned()
                                ->where('end_date', '<', $today);
                        });
                });
            } elseif ($statusFilter === 'Sắp hết hạn' || str_starts_with($statusFilter, 'Sắp hết hạn')) {
                $query->where(function ($q) use ($today, $tomorrow) {
                    $q->where('status', 'Sắp hết hạn')
                        ->orWhere(function ($sub) use ($today, $tomorrow) {
                            $sub->unreturned()
                                ->whereBetween('end_date', [$today, $tomorrow]);
                        });
                });
            } elseif ($statusFilter === 'Đang mượn' || str_starts_with($statusFilter, 'Đang mượn')) {
                $query->unreturned()
                    ->where(function ($q) {
                        $q->where('total_price', '<=', 0)
                            ->orWhere('status', 'Đang mượn');
                    })
                    ->where(function ($q) use ($tomorrow) {
                        $q->where('end_date', '>', $tomorrow)->orWhereNull('end_date');
                    });
            } elseif ($statusFilter === 'Đang thuê') {
                $query->unreturned()
                    ->where('total_price', '>', 0)
                    ->where(function ($q) use ($tomorrow) {
                        $q->where('end_date', '>', $tomorrow)->orWhereNull('end_date');
                    });
            } elseif ($statusFilter === 'Trả sớm' || $statusFilter === 'RETURNED_EARLY') {
                $query->where(function ($q) {
                    $q->where('status', 'Trả sớm')
                        ->orWhere('status', 'RETURNED_EARLY');
                });
            } elseif ($statusFilter === 'Đã trả' || $statusFilter === 'RETURNED' || str_starts_with(strtoupper($statusFilter), 'RETURNED')) {
                // Trả về TẤT CẢ các đơn sách đã hoàn thành việc trả:
                // Trả sớm (RETURNED_EARLY), Trả đúng hạn (RETURNED_ON_TIME), Trả quá hạn (RETURNED_LATE), Đã trả, v.v.
                // status.startsWith('RETURNED') || isReturned == true
                $query->returned();
            } else {
                $query->where('status', $statusFilter);
            }
        }

        $rentals = $query->paginate(20)->withQueryString();

        return view('rentals.index', compact('rentals'));
    }

    /**
     * Xác nhận trả sách thuê:
     * - Trả sớm: Nếu bấm trả trước hạn >= 1 ngày (hoặc sớm hơn hạn) -> Đổi thành 'Trả sớm'
     * - Đã trả: Đã trả đúng hạn hoặc sau hạn -> Đổi thành 'Đã trả'
     * - Cập nhật return_date, cộng lại +1 tồn kho sách vào DB
     */
    public function returnBook(Request $request, BookRental $rental)
    {
        if ($rental->isReturned()) {
            return back()->with('error', "Đơn thuê #{$rental->id} này đã được xác nhận trả trước đó!");
        }

        $today = Carbon::today();
        $endDate = $rental->end_date ? $rental->end_date->copy()->startOfDay() : null;

        // Trả trước hạn >= 1 ngày hoặc sớm hơn hạn hẹn trả
        $isEarlyReturn = $endDate && $today->lt($endDate);
        $newStatus = $isEarlyReturn ? 'Trả sớm' : 'Đã trả';

        DB::transaction(function () use ($rental, $newStatus, $today) {
            $rental->update([
                'status' => $newStatus,
                'return_date' => $today->toDateString(),
            ]);

            $product = $rental->product ?: Product::where('name', $rental->book_title)->first();
            if ($product) {
                $product->increment('stock');
            }
        });

        $rental->refresh();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Trả sách \"{$rental->book_title}\" thành công! Trạng thái: {$newStatus}.",
                'rental' => $rental,
                'status' => $newStatus,
                'stock' => $rental->product ? $rental->product->stock : null,
            ]);
        }

        return back()->with('success', "Trả sách \"{$rental->book_title}\" thành công! Trạng thái: {$newStatus}. Đã hoàn lại +1 vào số lượng tồn kho.");
    }

    /**
     * Hiển thị chi tiết đơn thuê sách / phiếu thuê sách
     */
    public function show(BookRental $rental)
    {
        $rental->load(['product', 'user']);

        return view('rentals.show', compact('rental'));
    }

    /**
     * Gia hạn thêm thời gian thuê / mượn sách trực tuyến
     */
    public function extend(Request $request, BookRental $rental)
    {
        if ($rental->isReturned()) {
            return back()->with('error', "Đơn sách #{$rental->id} này đã được xác nhận trả, không thể gia hạn thêm.");
        }

        $validated = $request->validate([
            'days' => 'required|integer|min:1|max:60',
        ], [
            'days.required' => 'Vui lòng chọn hoặc nhập số ngày cần gia hạn.',
            'days.integer' => 'Số ngày gia hạn phải là số nguyên hợp lệ.',
            'days.min' => 'Thời gian gia hạn tối thiểu là 1 ngày.',
            'days.max' => 'Thời gian gia hạn mỗi lần tối đa là 60 ngày.',
        ]);

        $days = (int) $validated['days'];
        $currentEnd = $rental->end_date ? Carbon::parse($rental->end_date)->startOfDay() : Carbon::today();

        // Nếu đã quá hạn thì gia hạn tính từ hôm nay, nếu còn hạn thì nối tiếp từ hạn cũ
        $baseDate = $currentEnd->isPast() ? Carbon::today() : $currentEnd;
        $newEndDate = $baseDate->copy()->addDays($days);

        // Tính thêm chi phí (nếu là đơn thuê có phí)
        $dailyRate = (float) ($rental->daily_rate ?: ($rental->product ? $rental->product->daily_rental_rate : 0));
        $additionalFee = 0.0;
        if (! $rental->isBorrow() && $dailyRate > 0) {
            $additionalFee = (float) round($dailyRate * $days);
        }

        $newTotalPrice = (float) $rental->total_price + $additionalFee;
        $newRentalDays = (int) $rental->rental_days + $days;
        $noteAddition = "\n[Gia hạn +{$days} ngày (Hạn mới: ".$newEndDate->format('d/m/Y').') vào lúc '.now()->format('d/m/Y H:i').']';

        DB::transaction(function () use ($rental, $newEndDate, $newRentalDays, $newTotalPrice, $noteAddition) {
            $rental->update([
                'end_date' => $newEndDate->toDateString(),
                'rental_days' => $newRentalDays,
                'total_price' => $newTotalPrice,
                'note' => trim(($rental->note ?? '').$noteAddition),
            ]);

            // Tự động tạo thông báo gửi tới người dùng
            if ($rental->user_id) {
                Notification::create([
                    'user_id' => $rental->user_id,
                    'title' => 'Gia hạn sách thành công! ⏱️',
                    'message' => "Đơn sách \"{$rental->book_title}\" (#{$rental->id}) đã được gia hạn thêm {$rental->rental_days} ngày. Hạn trả mới: ".$newEndDate->format('d/m/Y').'.',
                    'type' => 'success',
                    'link' => route('rentals.show', $rental),
                ]);
            }
        });

        $rental->refresh();

        $feeFormatted = $additionalFee > 0 ? ' (Phí gia hạn thêm: '.number_format($additionalFee, 0, ',', '.').'đ)' : '';
        $msg = "Gia hạn thành công cuốn sách \"{$rental->book_title}\" thêm {$days} ngày! Hạn trả mới: ".$newEndDate->format('d/m/Y')."{$feeFormatted}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'rental' => $rental,
                'new_end_date' => $newEndDate->format('d/m/Y'),
                'additional_fee' => $additionalFee,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Phê duyệt đơn thuê sách sau khi Admin đối soát chuyển khoản thành công
     */
    public function approve(Request $request, BookRental $rental)
    {
        if ($rental->status !== 'Chờ duyệt') {
            return back()->with('error', "Đơn thuê #{$rental->id} không ở trạng thái chờ duyệt (Hiện tại: {$rental->status}).");
        }

        $startDate = Carbon::today();
        $endDate = $startDate->copy()->addDays($rental->rental_days);

        DB::transaction(function () use ($rental, $startDate, $endDate) {
            $rental->update([
                'status' => 'Đang thuê',
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
            ]);

            // Gửi thông báo đến tài khoản người thuê (nếu có)
            if ($rental->user_id) {
                Notification::create([
                    'user_id' => $rental->user_id,
                    'title' => 'Đơn thuê sách đã được duyệt! 📖',
                    'message' => "Quản trị viên đã xác nhận thanh toán cho đơn thuê \"{$rental->book_title}\" (#BR-{$rental->id}). Bạn có thể đọc sách online ngay bây giờ (Hạn đọc: {$endDate->format('d/m/Y')}).",
                    'type' => 'success',
                    'link' => route('products.read', $rental->product_id ?: 1),
                ]);
            }
        });

        $rental->refresh();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã duyệt đơn thuê #{$rental->id} cho độc giả {$rental->renter_name} thành công!",
                'rental' => $rental,
            ]);
        }

        return back()->with('success', "Đã duyệt đơn thuê #{$rental->id} cho độc giả {$rental->renter_name} thành công! Quyền đọc sách đã được mở khóa.");
    }

    /**
     * Từ chối đơn thuê sách (Chưa nhận được chuyển khoản hoặc thông tin không hợp lệ)
     */
    public function reject(Request $request, BookRental $rental)
    {
        if ($rental->status !== 'Chờ duyệt') {
            return back()->with('error', "Đơn thuê #{$rental->id} không ở trạng thái chờ duyệt (Hiện tại: {$rental->status}).");
        }

        DB::transaction(function () use ($rental) {
            $rental->update([
                'status' => 'Từ chối',
            ]);

            // Hoàn lại +1 tồn kho đã giữ trước đó
            $product = $rental->product ?: Product::where('name', $rental->book_title)->first();
            if ($product) {
                $product->increment('stock');
                Product::clearHotBadgesCache();
            }

            // Gửi thông báo đến tài khoản người thuê (nếu có)
            if ($rental->user_id) {
                Notification::create([
                    'user_id' => $rental->user_id,
                    'title' => 'Đơn thuê sách bị từ chối ⚠️',
                    'message' => "Yêu cầu thuê cuốn sách \"{$rental->book_title}\" (#BR-{$rental->id}) đã bị từ chối do chưa nhận được giao dịch chuyển khoản hợp lệ.",
                    'type' => 'warning',
                    'link' => route('rentals.show', $rental->id),
                ]);
            }
        });

        $rental->refresh();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Đã từ chối đơn thuê #{$rental->id} của độc giả {$rental->renter_name}. Đã hoàn lại 1 cuốn vào tồn kho.",
                'rental' => $rental,
            ]);
        }

        return back()->with('success', "Đã từ chối đơn thuê #{$rental->id} của độc giả {$rental->renter_name}. Số lượng sách đã được hoàn lại vào kho.");
    }
}
