<?php

namespace App\Http\Controllers;

use App\Models\BookRental;
use App\Models\Borrowing;
use App\Models\BorrowRequest;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BorrowRequestController extends Controller
{
    /**
     * Hiển thị danh sách yêu cầu mượn sách
     */
    public function index(Request $request)
    {
        $status = $request->get('status');

        $query = BorrowRequest::query()->latest('request_date');

        if ($status && in_array($status, ['Chờ duyệt', 'Đã duyệt', 'Từ chối'])) {
            $query->where('status', $status);
        }

        $borrowRequests = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => BorrowRequest::count(),
            'pending' => BorrowRequest::where('status', 'Chờ duyệt')->count(),
            'approved' => BorrowRequest::where('status', 'Đã duyệt')->count(),
            'rejected' => BorrowRequest::where('status', 'Từ chối')->count(),
        ];

        return view('borrow_requests.index', compact('borrowRequests', 'stats', 'status'));
    }

    /**
     * Tạo mới một yêu cầu mượn sách
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'reader_name' => 'required|string|max:255',
            'book_title' => 'required|string|max:255',
            'request_date' => 'required|date',
            'note' => 'nullable|string',
        ], [
            'reader_name.required' => 'Họ và tên độc giả không được để trống.',
            'book_title.required' => 'Tên sách mượn không được để trống.',
            'request_date.required' => 'Ngày yêu cầu không được để trống.',
            'request_date.date' => 'Ngày yêu cầu không hợp lệ.',
        ]);

        $validated['status'] = 'Chờ duyệt';

        $borrowRequest = BorrowRequest::create($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã gửi yêu cầu mượn sách thành công! Vui lòng chờ quản trị viên xét duyệt.',
                'borrow_request' => $borrowRequest,
            ]);
        }

        if (auth()->check() && auth()->user()->role !== 'admin') {
            return back()->with('success', 'Đã gửi yêu cầu mượn sách thành công! Vui lòng chờ quản trị viên xét duyệt.');
        }

        return redirect()->route('borrow-requests.index')->with('success', 'Đã tạo yêu cầu mượn sách thành công!');
    }

    /**
     * Duyệt yêu cầu mượn sách
     */
    public function approve(BorrowRequest $borrowRequest)
    {
        $borrowRequest->update(['status' => 'Đã duyệt']);

        $product = Product::where('name', $borrowRequest->book_title)->first();
        $user = User::where('name', $borrowRequest->reader_name)->first();

        // 1. Tự động tạo bản ghi mượn - trả sách cho độc giả (Mỗi cuốn sách mượn cố định là 2 ngày)
        Borrowing::create([
            'reader_name' => $borrowRequest->reader_name,
            'book_title' => $borrowRequest->book_title,
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDays(2)->toDateString(),
            'return_date' => null,
            'status' => 'Đang mượn',
            'note' => $borrowRequest->note ?? 'Được duyệt từ yêu cầu mượn ngày '.Carbon::parse($borrowRequest->request_date)->format('d/m/Y'),
        ]);

        // 2. Đồng bộ tạo bản ghi BookRental để độc giả thấy trong lịch sử thuê/mượn và có thể đọc sách online (Cố định 2 ngày)
        BookRental::create([
            'product_id' => $product?->id,
            'user_id' => $user?->id,
            'renter_name' => $borrowRequest->reader_name,
            'renter_phone' => $user?->phone,
            'book_title' => $borrowRequest->book_title,
            'rental_days' => 2,
            'daily_rate' => 0,
            'total_price' => 0,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'status' => 'Đang mượn',
            'note' => $borrowRequest->note ?? 'Được duyệt từ yêu cầu mượn ngày '.Carbon::parse($borrowRequest->request_date)->format('d/m/Y'),
        ]);

        // 3. Trừ số lượng tồn kho sách nếu có trong hệ thống
        if ($product && $product->stock > 0) {
            $product->decrement('stock');
            Product::clearHotBadgesCache();
        }

        return redirect()->route('borrow-requests.index')->with('success', "Đã duyệt yêu cầu mượn sách của độc giả {$borrowRequest->reader_name} thành công!");
    }

    /**
     * Từ chối yêu cầu mượn sách
     */
    public function reject(BorrowRequest $borrowRequest)
    {
        $borrowRequest->update(['status' => 'Từ chối']);

        return redirect()->route('borrow-requests.index')->with('success', "Đã từ chối yêu cầu mượn sách của độc giả {$borrowRequest->reader_name}.");
    }

    /**
     * Xem chi tiết yêu cầu mượn sách
     */
    public function show(BorrowRequest $borrowRequest)
    {
        return response()->json($borrowRequest);
    }

    /**
     * Xóa yêu cầu mượn sách
     */
    public function destroy(BorrowRequest $borrowRequest)
    {
        $borrowRequest->delete();

        return redirect()->route('borrow-requests.index')->with('success', 'Đã xóa yêu cầu mượn sách thành công!');
    }
}
