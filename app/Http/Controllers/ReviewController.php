<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    /**
     * Lưu hoặc cập nhật đánh giá / bình luận cho cuốn sách
     */
    public function store(Request $request, ?Product $product = null): RedirectResponse|JsonResponse
    {
        $productId = ($product && $product->exists) ? $product->id : $request->input('product_id');

        $validated = $request->validate([
            'product_id' => ($product && $product->exists) ? 'nullable' : 'required|exists:products,id',
            'rating' => 'required|integer|between:1,5',
            'comment' => 'required|string|min:3|max:1000',
        ], [
            'rating.required' => 'Vui lòng chọn số sao đánh giá (1 - 5 sao).',
            'rating.between' => 'Số sao đánh giá phải từ 1 đến 5.',
            'comment.required' => 'Vui lòng nhập nội dung nhận xét hoặc cảm nhận của bạn về cuốn sách.',
            'comment.min' => 'Nội dung nhận xét quá ngắn (tối thiểu 3 ký tự).',
            'comment.max' => 'Nội dung nhận xét không được vượt quá 1000 ký tự.',
        ]);

        $product = Product::findOrFail($productId);

        $user = Auth::user();

        Review::updateOrCreate(
            [
                'user_id' => $user->id,
                'product_id' => $product->id,
            ],
            [
                'rating' => $validated['rating'],
                'comment' => trim($validated['comment']),
            ]
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Cảm ơn bạn đã gửi đánh giá & bình luận cho cuốn sách "'.$product->name.'"!',
            ]);
        }

        return back()->with('success', 'Cảm ơn bạn đã gửi đánh giá & bình luận cho cuốn sách "'.$product->name.'"!');
    }

    /**
     * Xóa đánh giá / bình luận
     */
    public function destroy(Review $review): RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'admin' && $review->user_id !== $user->id) {
            abort(403, 'Bạn không có quyền xóa đánh giá này.');
        }

        $review->delete();

        return back()->with('success', 'Đã xóa bình luận đánh giá thành công.');
    }
}
