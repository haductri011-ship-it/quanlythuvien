<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Hiển thị danh sách thông báo hoặc trả về dữ liệu JSON cho Notification Bell Dropdown
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = Auth::user();

        // Tự động tạo một vài thông báo khởi đầu nếu người dùng chưa có thông báo nào
        if ($user->notifications()->count() === 0) {
            $this->seedInitialNotifications($user);
        }

        if ($request->wantsJson() || $request->ajax()) {
            $notifications = $user->notifications()->take(10)->get();
            $unreadCount = $user->notifications()->unread()->count();

            return response()->json([
                'success' => true,
                'unread_count' => $unreadCount,
                'notifications' => $notifications->map(fn ($n) => [
                    'id' => $n->id,
                    'title' => $n->title,
                    'message' => $n->message,
                    'type' => $n->type,
                    'link' => $n->link,
                    'is_read' => (bool) $n->is_read,
                    'time_ago' => $n->created_at->diffForHumans(),
                ]),
            ]);
        }

        $notifications = $user->notifications()->paginate(15);
        $unreadCount = $user->notifications()->unread()->count();

        return view('notifications.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Đánh dấu 1 thông báo là đã đọc
     */
    public function markAsRead(Request $request, Notification $notification): RedirectResponse|JsonResponse
    {
        if ($notification->user_id && $notification->user_id !== Auth::id()) {
            abort(403, 'Bạn không có quyền truy cập thông báo này.');
        }

        $notification->markAsRead();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã đánh dấu thông báo là đã đọc.',
                'unread_count' => Auth::user()->notifications()->unread()->count(),
            ]);
        }

        if ($notification->link) {
            return redirect($notification->link);
        }

        return back()->with('success', 'Đã đánh dấu thông báo là đã đọc.');
    }

    /**
     * Đánh dấu tất cả thông báo là đã đọc
     */
    public function markAllAsRead(Request $request): RedirectResponse|JsonResponse
    {
        Auth::user()->notifications()->unread()->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã đánh dấu tất cả thông báo là đã đọc.',
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }

    /**
     * Xóa 1 thông báo
     */
    public function destroy(Notification $notification): RedirectResponse
    {
        if ($notification->user_id && $notification->user_id !== Auth::id()) {
            abort(403, 'Bạn không có quyền xóa thông báo này.');
        }

        $notification->delete();

        return back()->with('success', 'Đã xóa thông báo.');
    }

    /**
     * Tạo thông báo khởi tạo cho người dùng mới
     */
    private function seedInitialNotifications($user): void
    {
        $samples = [
            [
                'title' => 'Chào mừng bạn đến với Thư viện GenZ! 🎉',
                'message' => 'Tài khoản của bạn đã sẵn sàng. Khám phá ngay kho sách phong phú và trải nghiệm thuê sách trực tuyến tiện lợi.',
                'type' => 'success',
                'link' => route('products.index'),
                'created_at' => now()->subMinutes(15),
            ],
            [
                'title' => 'Ưu đãi Đặc quyền Gói Đọc Sách VIP 👑',
                'message' => 'Nâng cấp VIP hôm nay để được miễn phí mượn sách và nhận ưu đãi độc quyền lên tới 50%.',
                'type' => 'vip',
                'link' => route('profile.edit').'#vip-subscription',
                'created_at' => now()->subHours(2),
            ],
            [
                'title' => 'Gợi ý sách hay tuần này 📚',
                'message' => 'Các tựa sách "Dế Mèn Phiêu Lưu Ký", "Nhà Giả Kim" đang có sẵn trong kho. Đặt mượn ngay hôm nay!',
                'type' => 'info',
                'link' => route('products.index'),
                'created_at' => now()->subDay(),
            ],
        ];

        foreach ($samples as $sample) {
            $user->notifications()->create($sample);
        }
    }
}
