<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\BookRental;
use App\Models\Borrowing;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Bảng danh mục 3 Gói đọc sách Online & Quà tặng EXP thăng hạng
     */
    public const SUBSCRIPTION_PLANS = [
        'monthly' => [
            'key' => 'monthly',
            'name' => 'Gói 1 Tháng',
            'duration_months' => 1,
            'price' => 29000,
            'price_formatted' => '29.000 đ',
            'period' => '/tháng',
            'bonus_exp' => 29000,
            'bonus_exp_formatted' => '+29.000 EXP',
            'badge' => null,
            'save_tag' => null,
            'tier_target' => 'Hạng Bạc',
            'description' => 'Trải nghiệm trọn vẹn đọc sách online không giới hạn trong 30 ngày.',
            'features' => [
                'Tặng ngay +29.000 EXP (Kích hoạt Hạng Bạc)',
                'Đọc không giới hạn toàn bộ kho sách online',
                'Không quảng cáo & không giới hạn lượt tải đọc',
                'Hỗ trợ đọc trên Mobile, Tablet & E-Reader',
            ],
        ],
        'six_months' => [
            'key' => 'six_months',
            'name' => 'Gói 6 Tháng',
            'duration_months' => 6,
            'price' => 139000,
            'price_formatted' => '139.000 đ',
            'period' => '/6 tháng',
            'bonus_exp' => 80000,
            'bonus_exp_formatted' => '+80.000 EXP',
            'badge' => 'Tiết kiệm 20%',
            'save_tag' => 'Tiết kiệm 20%',
            'tier_target' => 'Hạng Vàng',
            'description' => 'Lựa chọn tiết kiệm cho mọt sách chính hiệu.',
            'features' => [
                'Tặng ngay +80.000 EXP (Kích hoạt Hạng Vàng)',
                'Tiết kiệm 20% so với đăng ký từng tháng',
                'Đọc không giới hạn kho sách chất lượng cao',
                'Mượn tối đa 5 cuốn sách vật lý cùng lúc',
                'Ưu tiên duyệt yêu cầu mượn & hỗ trợ 24/7',
            ],
        ],
        'yearly' => [
            'key' => 'yearly',
            'name' => 'Gói 1 Năm',
            'duration_months' => 12,
            'price' => 239000,
            'price_formatted' => '239.000 đ',
            'period' => '/năm',
            'bonus_exp' => 200000,
            'bonus_exp_formatted' => '+200.000 EXP',
            'badge' => 'Tiết kiệm 31% - Best Value',
            'save_tag' => 'Tiết kiệm 31%',
            'tier_target' => 'Hạng Kim Cương (MAX VIP)',
            'description' => 'Gói đọc sách toàn diện nhất - Kích hoạt ngay Hạng Kim Cương MAX VIP.',
            'features' => [
                'Tặng ngay +200.000 EXP (Kích hoạt Hạng Kim Cương - MAX VIP)',
                'Tiết kiệm 31% chi phí - Giá trị tối ưu nhất',
                'Toàn quyền truy cập mọi đầu sách độc quyền & mới nhất',
                'Không giới hạn số lượt mượn/thuê sách',
                'Huy hiệu Độc giả Hoàng gia & CSKH VIP riêng biệt',
            ],
        ],
    ];

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $totalRentals = BookRental::where('renter_name', $user->name)->count();
        $totalBorrowings = Borrowing::where('reader_name', $user->name)->count();
        $tierData = $this->calculateMembershipTier($request, $user);

        $currentSessionId = $request->session()->getId();
        $activeSessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function ($s) use ($currentSessionId) {
                $agent = $s->user_agent ?? '';

                return (object) [
                    'id' => $s->id,
                    'ip_address' => $s->ip_address,
                    'device_name' => $this->parseUserAgentName($agent),
                    'is_current' => $s->id === $currentSessionId,
                    'last_activity' => Carbon::createFromTimestamp($s->last_activity),
                    'last_activity_human' => Carbon::createFromTimestamp($s->last_activity)->diffForHumans(),
                ];
            });

        // Đảm bảo luôn hiển thị thiết bị hiện tại nếu sessions table chưa có bản ghi (ví dụ môi trường test hoặc session driver khác)
        if ($activeSessions->isEmpty() || ! $activeSessions->contains('is_current', true)) {
            $agent = $request->userAgent() ?? '';
            $currentSessionItem = (object) [
                'id' => $currentSessionId,
                'ip_address' => $request->ip() ?: '127.0.0.1',
                'device_name' => $this->parseUserAgentName($agent),
                'is_current' => true,
                'last_activity' => now(),
                'last_activity_human' => 'Vừa xong',
            ];

            $activeSessions = $activeSessions->prepend($currentSessionItem);
        }

        $activeDeviceTokens = $user->deviceTokens()
            ->orderByDesc('last_used_at')
            ->get();

        return view('profile.edit', [
            'user' => $user,
            'totalRentals' => $totalRentals,
            'totalBorrowings' => $totalBorrowings,
            'tierData' => $tierData,
            'plans' => self::SUBSCRIPTION_PLANS,
            'activeSessions' => $activeSessions,
            'activeDeviceTokens' => $activeDeviceTokens,
        ]);
    }

    /**
     * Tính toán tiến trình thăng hạng Hội viên (VIP EXP Ranking)
     * - Tỷ lệ quy đổi: 1.000 VNĐ chi tiêu thuê sách = 1.000 EXP
     * - Mượn 1 cuốn sách miễn phí = 1.000 EXP
     * - Hạng Đồng: 0 EXP (Tài khoản mới)
     * - Hạng Bạc: 5.000 EXP (Tương đương mượn 5 cuốn miễn phí)
     * - Hạng Vàng: 50.000 EXP (Tương đương chi tiêu 50k thuê sách)
     * - Hạng Kim Cương: 200.000 EXP (Tương đương chi tiêu 200k thuê sách)
     *
     * @return array<string, mixed>
     */
    protected function calculateMembershipTier(Request $request, $user): array
    {
        $totalSpent = (float) BookRental::where(function ($q) use ($user) {
            $q->where('user_id', $user->id);
            if ($user->name) {
                $q->orWhere('renter_name', $user->name);
            }
        })->where('status', '!=', 'Đã hủy')->sum('total_price');

        $totalBorrowings = Borrowing::where('reader_name', $user->name)->count();

        $freeRentals = BookRental::where(function ($q) use ($user) {
            $q->where('user_id', $user->id);
            if ($user->name) {
                $q->orWhere('renter_name', $user->name);
            }
        })->where('status', '!=', 'Đã hủy')
            ->where(function ($q) {
                $q->where('total_price', '<=', 0)
                    ->orWhere('status', 'Đang mượn');
            })->count();

        // 1.000 VNĐ chi tiêu = 1.000 EXP, 1 cuốn mượn miễn phí = 1.000 EXP + Điểm thưởng đăng ký Gói đọc sách
        $subscriptionExp = (int) ($user->subscription_exp ?? 0);
        $naturalExp = (int) ($totalSpent + (($totalBorrowings + $freeRentals) * 1000) + $subscriptionExp);

        // Hỗ trợ truyền qua query ?exp=xxx để kiểm tra/demo linh hoạt
        $currentExp = ($request->has('exp') && is_numeric($request->query('exp')))
            ? max(0, (int) $request->query('exp'))
            : $naturalExp;

        $tiers = [
            [
                'key' => 'dong',
                'name' => 'Hạng Đồng',
                'min_exp' => 0,
                'next_exp' => 5000,
                'desc' => 'Tài khoản mới',
                'badge' => '0 EXP',
                'color' => 'amber',
            ],
            [
                'key' => 'bac',
                'name' => 'Hạng Bạc',
                'min_exp' => 5000,
                'next_exp' => 50000,
                'desc' => 'Tương đương mượn 5 cuốn miễn phí',
                'badge' => '5.000 EXP',
                'color' => 'slate',
            ],
            [
                'key' => 'vang',
                'name' => 'Hạng Vàng',
                'min_exp' => 50000,
                'next_exp' => 200000,
                'desc' => 'Tương đương chi tiêu 50k thuê sách',
                'badge' => '50.000 EXP',
                'color' => 'yellow',
            ],
            [
                'key' => 'kim-cuong',
                'name' => 'Hạng Kim Cương',
                'min_exp' => 200000,
                'next_exp' => 200000,
                'desc' => 'Tương đương chi tiêu 200k thuê sách',
                'badge' => '200.000 EXP',
                'color' => 'cyan',
            ],
        ];

        $maxExp = 200000;
        $isMaxVip = $currentExp >= $maxExp;

        if ($currentExp < 5000) {
            $currentTier = $tiers[0];
            $nextTier = $tiers[1];
            $targetExp = 5000;
        } elseif ($currentExp < 50000) {
            $currentTier = $tiers[1];
            $nextTier = $tiers[2];
            $targetExp = 50000;
        } elseif ($currentExp < $maxExp) {
            $currentTier = $tiers[2];
            $nextTier = $tiers[3];
            $targetExp = $maxExp;
        } else {
            $currentTier = $tiers[3];
            $nextTier = null;
            $targetExp = $maxExp;
        }

        // Giới hạn số điểm hiển thị trên thanh tiến trình tối đa bằng targetExp (tránh tràn 495.950 / 200.000)
        $progressExp = min($currentExp, $targetExp);
        $percent = $targetExp > 0 ? min(100, max(0, round(($progressExp / $targetExp) * 100, 1))) : 100;
        $remainingExp = max(0, $targetExp - $currentExp);

        // Chuỗi hiển thị chuẩn: "200.000 / 200.000 EXP" khi MAX VIP hoặc "120.000 / 200.000 EXP" khi chưa max
        $formattedProgress = number_format($progressExp, 0, ',', '.').' / '.number_format($targetExp, 0, ',', '.').' EXP';

        return [
            'current_exp' => $currentExp,
            'progress_exp' => $progressExp,
            'is_max_vip' => $isMaxVip,
            'current_tier' => $currentTier,
            'next_tier' => $nextTier,
            'target_exp' => $targetExp,
            'percent' => $percent,
            'remaining_exp' => $remainingExp,
            'formatted_progress' => $formattedProgress,
            'tiers' => $tiers,
        ];
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Xử lý đăng ký hoặc gia hạn gói đọc sách online
     */
    public function subscribe(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->isAdmin()) {
            return Redirect::route('dashboard')->with('info', 'Tài khoản Admin đã có toàn quyền truy cập hệ thống');
        }

        // Đã mua gói 1 năm còn hạn thì không cần và không thể mua thêm gói nào nữa
        if ($user->hasActiveYearlySubscription()) {
            return Redirect::back(fallback: route('profile.edit'))
                ->with('info', 'Bạn đã là thành viên VIP (Gói 1 Năm), không cần phải mua thêm gói nào nữa.')
                ->with('info_subscription', 'Bạn đã là thành viên VIP (Gói 1 Năm). Bạn không cần phải mua thêm gói nào nữa!');
        }

        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:monthly,six_months,yearly'],
        ]);

        $planKey = $validated['plan'];

        // Nếu đang ở gói 1 tháng thì chỉ cho phép nâng cấp lên gói 6 tháng hoặc 1 năm
        if ($user->hasActiveMonthlySubscription() && $planKey === 'monthly') {
            return Redirect::back(fallback: route('profile.edit'))
                ->with('info', 'Bạn đang sử dụng Gói 1 Tháng. Vui lòng chọn nâng cấp lên Gói 6 Tháng hoặc Gói 1 Năm.')
                ->with('error_subscription', 'Bạn đang sử dụng Gói 1 Tháng. Vui lòng chọn nâng cấp lên Gói 6 Tháng hoặc Gói 1 Năm.');
        }

        // Nếu đang ở gói 6 tháng thì chỉ cho phép nâng cấp lên gói 1 năm
        if ($user->hasActiveSixMonthsSubscription() && in_array($planKey, ['monthly', 'six_months'], true)) {
            return Redirect::back(fallback: route('profile.edit'))
                ->with('info', 'Bạn đang sử dụng Gói 6 Tháng. Vui lòng chọn nâng cấp lên Gói 1 Năm.')
                ->with('error_subscription', 'Bạn đang sử dụng Gói 6 Tháng. Vui lòng chọn nâng cấp lên Gói 1 Năm.');
        }
        $plan = self::SUBSCRIPTION_PLANS[$planKey];

        // Tính ngày hết hạn (cộng dồn nếu gói hiện tại còn hạn)
        $currentExpiry = $user->subscription_expires_at;
        $baseDate = ($currentExpiry && $currentExpiry->isFuture()) ? $currentExpiry : now();
        $newExpiry = $baseDate->copy()->addMonths($plan['duration_months']);

        $user->subscription_plan = $planKey;
        $user->subscription_expires_at = $newExpiry;
        $user->subscription_exp = (int) ($user->subscription_exp ?? 0) + $plan['bonus_exp'];
        $user->save();

        return Redirect::route('profile.edit')->with('success_subscription', [
            'plan_name' => $plan['name'],
            'bonus_exp' => number_format($plan['bonus_exp'], 0, ',', '.'),
            'tier_target' => $plan['tier_target'],
            'expires_at' => $newExpiry->format('d/m/Y'),
        ]);
    }

    /**
     * Thu hồi một phiên đăng nhập Web cụ thể của người dùng
     */
    public function destroySession(Request $request, string $sessionId): RedirectResponse
    {
        $user = $request->user();

        $session = DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', $sessionId)
            ->first();

        if ($session) {
            DB::table('sessions')->where('id', $sessionId)->delete();

            // Nếu người dùng tự thu hồi phiên hiện tại của chính mình, đăng xuất về trang chủ
            if ($sessionId === $request->session()->getId()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect('/');
            }
        }

        return Redirect::route('profile.edit')->with('status', 'session-revoked');
    }

    /**
     * Đăng xuất khỏi toàn bộ các thiết bị/phiên Web khác (Giữ lại phiên hiện tại)
     */
    public function destroyOtherSessions(Request $request): RedirectResponse
    {
        $user = $request->user();
        $currentSessionId = $request->session()->getId();

        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->delete();

        return Redirect::route('profile.edit')->with('status', 'other-sessions-revoked');
    }

    /**
     * Thu hồi token thiết bị API cụ thể
     */
    public function destroyDeviceToken(Request $request, int $tokenId): RedirectResponse
    {
        $request->user()->deviceTokens()->where('id', $tokenId)->delete();

        return Redirect::route('profile.edit')->with('status', 'device-token-revoked');
    }

    /**
     * Nhận diện tên thiết bị / trình duyệt thân thiện từ User-Agent
     */
    protected function parseUserAgentName(?string $userAgent): string
    {
        if (empty($userAgent)) {
            return 'Thiết bị Web không xác định';
        }

        $platform = 'Máy tính';
        if (str_contains($userAgent, 'Windows')) {
            $platform = 'Windows';
        } elseif (str_contains($userAgent, 'Macintosh') || str_contains($userAgent, 'Mac OS')) {
            $platform = 'macOS';
        } elseif (str_contains($userAgent, 'iPhone')) {
            $platform = 'iPhone';
        } elseif (str_contains($userAgent, 'iPad')) {
            $platform = 'iPad';
        } elseif (str_contains($userAgent, 'Android')) {
            $platform = 'Android';
        } elseif (str_contains($userAgent, 'Linux')) {
            $platform = 'Linux';
        }

        $browser = 'Trình duyệt Web';
        if (str_contains($userAgent, 'Edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($userAgent, 'Chrome/')) {
            $browser = 'Chrome';
        } elseif (str_contains($userAgent, 'Safari/') && ! str_contains($userAgent, 'Chrome/')) {
            $browser = 'Safari';
        } elseif (str_contains($userAgent, 'Firefox/')) {
            $browser = 'Firefox';
        }

        return "{$browser} ({$platform})";
    }
}
