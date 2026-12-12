<?php

namespace App\Http\Controllers;

use App\Models\Borrowing;
use App\Models\BorrowRequest;
use App\Models\User;
use Illuminate\Http\Request;

class ReaderController extends Controller
{
    /**
     * Hiển thị danh sách độc giả thư viện
     */
    public function index(Request $request)
    {
        $search = $request->get('search');

        $query = User::where('role', 'user')->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $readers = $query->paginate(20)->withQueryString();

        $stats = [
            'total_readers' => User::where('role', 'user')->count(),
            'active_borrowings' => Borrowing::where('status', 'Đang mượn')->count(),
            'pending_requests' => BorrowRequest::where('status', 'Chờ duyệt')->count(),
        ];

        return view('readers.index', compact('readers', 'stats', 'search'));
    }
}
