<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    /**
     * Hiển thị trang Danh Sách Sách Yêu Thích (Tủ sách yêu thích) của người dùng
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Tài khoản Quản trị viên không sử dụng tính năng tủ sách yêu thích -> Chuyển hướng về Dashboard
        if ($user && $user->role === 'admin') {
            return redirect()->route('dashboard')->with('info', 'Tài khoản Quản trị viên không sử dụng tính năng tủ sách yêu thích.');
        }

        $favoriteProducts = $user->favoriteProducts()
            ->with('category')
            ->orderByPivot('created_at', 'desc')
            ->get();

        return view('favorites.index', compact('favoriteProducts'));
    }

    /**
     * Bật / tắt trạng thái yêu thích của một cuốn sách (Toggle Favorite)
     */
    public function toggle(Request $request, Product $product): JsonResponse
    {
        $user = $request->user();

        // Chặn tài khoản Quản trị viên thao tác thả tim yêu thích sách
        if ($user && $user->role === 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản Quản trị viên không sử dụng tính năng tủ sách yêu thích.',
            ], 403);
        }

        $favorite = $user->favorites()->where('product_id', $product->id)->first();

        if ($favorite) {
            $favorite->delete();
            $isFavorited = false;
            $message = "Đã bỏ '{$product->name}' khỏi danh sách yêu thích.";
        } else {
            $user->favorites()->create([
                'product_id' => $product->id,
            ]);
            $isFavorited = true;
            $message = "❤️ Đã lưu '{$product->name}' vào danh sách yêu thích!";
        }

        $favoriteIds = $user->favorites()->pluck('product_id')->map(fn ($id) => (int) $id)->values()->all();

        return response()->json([
            'success' => true,
            'is_favorited' => $isFavorited,
            'product_id' => (int) $product->id,
            'message' => $message,
            'favorite_ids' => $favoriteIds,
        ]);
    }

    /**
     * Lấy danh sách ID các cuốn sách đã yêu thích của người dùng hiện tại
     */
    public function ids(Request $request): JsonResponse
    {
        $user = $request->user();

        // Admin không có danh sách yêu thích
        if ($user && $user->role === 'admin') {
            return response()->json([
                'success' => true,
                'favorite_ids' => [],
            ]);
        }

        $favoriteIds = $user
            ? $user->favorites()->pluck('product_id')->map(fn ($id) => (int) $id)->values()->all()
            : [];

        return response()->json([
            'success' => true,
            'favorite_ids' => $favoriteIds,
        ]);
    }

    /**
     * Bật / tắt trạng thái yêu thích từ JSON Body (POST /favorites/toggle)
     */
    public function toggleFromBody(Request $request): JsonResponse
    {
        $productId = $request->input('product_id') ?? $request->input('id');
        if (! $productId) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng cung cấp mã sản phẩm (product_id).',
            ], 422);
        }

        $product = Product::findOrFail($productId);

        return $this->toggle($request, $product);
    }
}
