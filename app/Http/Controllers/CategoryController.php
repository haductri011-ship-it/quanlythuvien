<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /**
     * Đảm bảo chỉ Quản trị viên (Admin) mới có quyền truy cập và thao tác danh mục
     */
    private function ensureIsAdmin(): void
    {
        if (! auth()->check() || auth()->user()->role !== 'admin') {
            abort(403, 'Bạn không có quyền thực hiện thao tác này. Chỉ Quản trị viên mới được phép quản lý danh mục.');
        }
    }

    /**
     * Hiển thị danh sách danh mục sách theo thứ tự sắp xếp kèm số lượng sách
     */
    public function index()
    {
        $this->ensureIsAdmin();

        $categories = Category::withCount('products')
            ->orderBy('order_index', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $viewName = view()->exists('admin.categories.index') ? 'admin.categories.index' : 'categories.index';

        return view($viewName, compact('categories'));
    }

    /**
     * Sắp xếp lại thứ tự danh mục (Drag and Drop Reorder)
     */
    public function reorder(Request $request)
    {
        $this->ensureIsAdmin();

        $request->validate([
            'order' => 'nullable|array',
            'order.*' => 'integer|exists:categories,id',
            'items' => 'nullable|array',
            'items.*.id' => 'required_with:items|integer|exists:categories,id',
            'items.*.order_index' => 'required_with:items|integer|min:0',
        ]);

        if ($request->has('items') && is_array($request->items)) {
            foreach ($request->items as $item) {
                Category::where('id', $item['id'])->update([
                    'order_index' => (int) $item['order_index'],
                ]);
            }
        } elseif ($request->has('order') && is_array($request->order)) {
            foreach ($request->order as $position => $id) {
                Category::where('id', $id)->update([
                    'order_index' => $position + 1,
                ]);
            }
        }

        app()->forgetInstance('view.globalCategories');

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật thứ tự danh mục thành công!',
        ]);
    }

    /**
     * Thêm danh mục mới
     */
    public function store(Request $request)
    {
        $this->ensureIsAdmin();

        // Tự động sinh slug từ name nếu không nhập hoặc để trống
        $rawSlug = $request->filled('slug') ? $request->input('slug') : $request->input('name');
        $slug = Str::slug($rawSlug);

        if (empty($slug)) {
            $slug = 'danh-muc-'.time();
        }

        $request->merge(['slug' => $slug]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:categories,slug',
            'description' => 'nullable|string',
        ], [
            'name.required' => 'Tên danh mục không được để trống.',
            'slug.required' => 'Đường dẫn (slug) không được để trống.',
            'slug.unique' => 'Đường dẫn (slug) này đã tồn tại, vui lòng chọn đường dẫn khác.',
        ]);

        $maxOrder = Category::max('order_index') ?? 0;
        $validated['order_index'] = $maxOrder + 1;

        Category::create($validated);

        app()->forgetInstance('view.globalCategories');

        return redirect()->route('categories.index')->with('success', 'Thêm danh mục mới thành công!');
    }

    /**
     * Cập nhật danh mục
     */
    public function update(Request $request, Category $category)
    {
        $this->ensureIsAdmin();

        // Tự động sinh slug từ name nếu không nhập hoặc để trống
        $rawSlug = $request->filled('slug') ? $request->input('slug') : $request->input('name');
        $slug = Str::slug($rawSlug);

        if (empty($slug)) {
            $slug = 'danh-muc-'.$category->id;
        }

        $request->merge(['slug' => $slug]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'slug')->ignore($category->id),
            ],
            'description' => 'nullable|string',
        ], [
            'name.required' => 'Tên danh mục không được để trống.',
            'slug.required' => 'Đường dẫn (slug) không được để trống.',
            'slug.unique' => 'Đường dẫn (slug) này đã tồn tại, vui lòng chọn đường dẫn khác.',
        ]);

        $category->update($validated);

        app()->forgetInstance('view.globalCategories');

        return redirect()->route('categories.index')->with('success', 'Cập nhật danh mục thành công!');
    }

    /**
     * Xóa danh mục
     */
    public function destroy(Category $category)
    {
        $this->ensureIsAdmin();

        $categoryName = $category->name;
        $category->delete();

        app()->forgetInstance('view.globalCategories');

        return redirect()->route('categories.index')->with('success', "Đã xóa danh mục '{$categoryName}' thành công!");
    }
}
