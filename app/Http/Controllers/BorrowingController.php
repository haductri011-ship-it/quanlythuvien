<?php

namespace App\Http\Controllers;

use App\Models\BookRental;
use App\Models\Borrowing;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BorrowingController extends Controller
{
    /**
     * Hiển thị danh sách mượn - trả sách
     */
    public function index(Request $request)
    {
        $status = $request->get('status');

        $query = Borrowing::query()->latest('borrow_date');

        if ($status && in_array($status, ['Đang mượn', 'Đã trả', 'Quá hạn'])) {
            $query->where('status', $status);
        }

        $borrowings = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => Borrowing::count(),
            'borrowing' => Borrowing::where('status', 'Đang mượn')->count(),
            'returned' => Borrowing::where('status', 'Đã trả')->count(),
            'overdue' => Borrowing::where('status', 'Quá hạn')->count(),
        ];

        return view('borrowings.index', compact('borrowings', 'stats', 'status'));
    }

    /**
     * Tạo mới phiếu mượn sách
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'reader_name' => 'required|string|max:255',
            'book_title' => 'required|string|max:255',
            'borrow_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:borrow_date',
            'note' => 'nullable|string',
        ], [
            'reader_name.required' => 'Tên độc giả không được để trống.',
            'book_title.required' => 'Tên sách không được để trống.',
            'borrow_date.required' => 'Ngày mượn không được để trống.',
            'due_date.required' => 'Hạn trả không được để trống.',
            'due_date.after_or_equal' => 'Hạn trả phải sau hoặc cùng ngày mượn.',
        ]);

        $validated['status'] = 'Đang mượn';

        Borrowing::create($validated);

        // Đồng bộ tạo bản ghi BookRental để tính thống kê và nhãn Hot Tuần / Hot Tháng
        $product = Product::where('name', $validated['book_title'])->first();
        $startDate = Carbon::parse($validated['borrow_date']);
        $endDate = Carbon::parse($validated['due_date']);
        $rentalDays = max(1, (int) $startDate->diffInDays($endDate));

        BookRental::create([
            'product_id' => $product?->id,
            'user_id' => auth()->id(),
            'renter_name' => $validated['reader_name'],
            'renter_phone' => null,
            'book_title' => $validated['book_title'],
            'rental_days' => $rentalDays,
            'daily_rate' => 0,
            'total_price' => 0,
            'start_date' => $validated['borrow_date'],
            'end_date' => $validated['due_date'],
            'status' => 'Đang mượn',
            'note' => $validated['note'] ?: 'Ghi nhận mượn sách từ ban quản trị',
        ]);

        if ($product && $product->stock > 0) {
            $product->decrement('stock');
        }

        Product::clearHotBadgesCache();

        return redirect()->route('borrowings.index')->with('success', 'Ghi nhận mượn sách thành công!');
    }

    /**
     * Xác nhận trả sách
     */
    public function returnBook(Borrowing $borrowing)
    {
        $borrowing->update([
            'status' => 'Đã trả',
            'return_date' => now()->toDateString(),
        ]);

        $product = Product::where('name', $borrowing->book_title)->first();
        if ($product) {
            $product->increment('stock');
        }

        return redirect()->route('borrowings.index')->with('success', "Đã ghi nhận độc giả {$borrowing->reader_name} trả sách {$borrowing->book_title} thành công!");
    }

    /**
     * Xóa phiếu mượn sách
     */
    public function destroy(Borrowing $borrowing)
    {
        $borrowing->delete();

        return redirect()->route('borrowings.index')->with('success', 'Đã xóa bản ghi mượn trả thành công!');
    }
}
