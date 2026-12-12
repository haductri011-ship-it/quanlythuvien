<?php

namespace Tests\Feature;

use App\Models\BookRental;
use App\Models\Borrowing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_profile_page_displays_e_reader_elements(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Hồ sơ cá nhân');
        $response->assertSee('THƯ VIỆN GENZ');
        $response->assertSee('MÃ ĐỘC GIẢ');
        $response->assertSee('GÓI THÀNH VIÊN');
        $response->assertSee('Chưa đăng ký gói');
        $response->assertSee('Số điện thoại (Nhận OTP / SMS)');
        $response->assertSee('Cấu hình Đổi mật khẩu');
        $response->assertSee('Khu vực nguy hiểm (Danger Zone)');
        $response->assertSee('confirm-user-deletion');
    }

    public function test_user_can_update_phone_number(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Nguyễn Văn Đọc Sách',
                'email' => $user->email,
                'phone' => '0987654321',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Nguyễn Văn Đọc Sách', $user->name);
        $this->assertSame('0987654321', $user->phone);
    }

    public function test_profile_page_displays_vip_exp_ranking_system(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Tiến trình Thăng hạng Hội viên');
        $response->assertSee('VIP System');
        $response->assertSee('Hạng Đồng');
        $response->assertSee('Hạng Bạc');
        $response->assertSee('Hạng Vàng');
        $response->assertSee('Hạng Kim Cương');
        $response->assertSee('5.000 EXP');
        $response->assertSee('50.000 EXP');
        $response->assertSee('200.000 EXP');
    }

    public function test_profile_page_displays_correct_progress_bar_format_for_120k_exp(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile?exp=120000');

        $response->assertOk();
        // Kiểm tra đúng định dạng yêu cầu: 120.000 / 200.000 EXP
        $response->assertSee('120.000 / 200.000 EXP');
        $response->assertSee('Hạng Vàng');
        $response->assertSee('60%');
        $response->assertSee('80.000 EXP');
    }

    public function test_profile_page_caps_progress_bar_at_max_vip_without_overflowing_current_exp(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile?exp=495950');

        $response->assertOk();
        // Tiến trình được giới hạn ở mốc MAX (200.000 / 200.000 EXP) thay vì tràn số 495.950 / 200.000
        $response->assertSee('200.000 / 200.000 EXP');
        // Tổng điểm tích lũy hiện tại bên trái vẫn giữ nguyên 495.950 để tôn vinh người dùng
        $response->assertSee('495.950');
        $response->assertSee('Hạng Kim Cương');
        $response->assertSee('MAX VIP (100%)');
        $response->assertDontSee('495.950 / 200.000 EXP');
    }

    public function test_profile_calculates_exp_from_rentals_and_borrowings(): void
    {
        $user = User::factory()->create(['name' => 'VIP Reader']);

        BookRental::create([
            'user_id' => $user->id,
            'renter_name' => $user->name,
            'renter_phone' => '0912345678',
            'book_title' => 'Sách Học Làm Giàu',
            'rental_days' => 5,
            'daily_rate' => 10000,
            'total_price' => 50000,
            'start_date' => now(),
            'end_date' => now()->addDays(5),
            'status' => 'Đang thuê',
        ]);

        Borrowing::create([
            'reader_name' => $user->name,
            'book_title' => 'Sách Miễn Phí 1',
            'borrow_date' => now(),
            'due_date' => now()->addDays(7),
            'status' => 'Đang mượn',
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        // 50.000 VNĐ (50.000 EXP) + 1 cuốn mượn (1.000 EXP) = 51.000 EXP -> Hạng Vàng
        $response->assertSee('51.000 / 200.000 EXP');
        $response->assertSee('Hạng Vàng');
    }

    public function test_profile_displays_pricing_cards_section_and_subscription_ui(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Đăng ký Gói đọc sách');
        $response->assertSee('Tích lũy VIP');
        $response->assertSee('Gói 1 Tháng');
        $response->assertSee('Gói 6 Tháng');
        $response->assertSee('Gói 1 Năm');
        $response->assertSee('29.000');
        $response->assertSee('139.000');
        $response->assertSee('239.000');
        $response->assertSee('Tiết kiệm 20%');
        $response->assertSee('Tiết kiệm 31% - Best Value');
        $response->assertSee('Tặng 29.000 EXP');
        $response->assertSee('Tặng 80.000 EXP');
        $response->assertSee('Đăng ký / Gia hạn VIP');
        $response->assertSee('Chưa đăng ký gói');
    }

    public function test_user_can_subscribe_to_monthly_plan_and_reach_silver_tier(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->post('/profile/subscription', [
                'plan' => 'monthly',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile')
            ->assertSessionHas('success_subscription');

        $user->refresh();

        $this->assertSame('monthly', $user->subscription_plan);
        $this->assertSame(29000, $user->subscription_exp);
        $this->assertNotNull($user->subscription_expires_at);

        // Kiểm tra sau khi đăng ký được cộng 29.000 EXP và tự động đạt Hạng Bạc
        $profileResponse = $this->actingAs($user)->get('/profile');
        $profileResponse->assertOk();
        $profileResponse->assertSee('Hạng Bạc');
        $profileResponse->assertSee('29.000');
    }

    public function test_user_can_subscribe_to_yearly_plan_and_reach_diamond_max_vip(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->post('/profile/subscription', [
                'plan' => 'yearly',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('yearly', $user->subscription_plan);
        $this->assertSame(200000, $user->subscription_exp);

        // Đạt Hạng Kim Cương MAX VIP: 200.000 / 200.000 EXP
        $profileResponse = $this->actingAs($user)->get('/profile');
        $profileResponse->assertOk();
        $profileResponse->assertSee('Hạng Kim Cương');
        $profileResponse->assertSee('200.000 / 200.000 EXP');
        $profileResponse->assertSee('MAX VIP (100%)');
    }

    public function test_subscribing_extends_existing_active_subscription(): void
    {
        $futureDate = now()->addDays(20);
        $user = User::factory()->create([
            'subscription_plan' => 'monthly',
            'subscription_expires_at' => $futureDate,
            'subscription_exp' => 29000,
        ]);

        $response = $this
            ->actingAs($user)
            ->post('/profile/subscription', [
                'plan' => 'six_months',
            ]);

        $response->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('six_months', $user->subscription_plan);
        $this->assertSame(29000 + 80000, $user->subscription_exp);
        // Hạn mới = Hạn cũ + 6 tháng
        $this->assertTrue($user->subscription_expires_at->gt($futureDate->copy()->addMonths(5)));
    }

    public function test_navigation_displays_vip_quick_access_button_for_regular_user(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this
            ->actingAs($user)
            ->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Mua gói VIP');
        $response->assertSee('👑');
    }

    public function test_navigation_does_not_display_vip_quick_access_button_for_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this
            ->actingAs($admin)
            ->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('Mua gói VIP');
    }

    public function test_member_card_displays_active_subscription_details_with_expiration_date(): void
    {
        $expiryDate = now()->addMonths(6);
        $user = User::factory()->create([
            'role' => 'user',
            'subscription_plan' => 'six_months',
            'subscription_expires_at' => $expiryDate,
            'subscription_exp' => 80000,
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Gói Premium');
        $response->assertSee('(Hạn: '.$expiryDate->format('d/m/Y').')');
        $response->assertSee('Đăng ký / Gia hạn VIP');
    }

    public function test_pricing_plans_section_is_hidden_for_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this
            ->actingAs($admin)
            ->get('/profile');

        $response->assertOk();
        $response->assertDontSee('Đăng ký Gói đọc sách & Tích lũy VIP', false);
        $response->assertDontSee('id="pricing-plans"', false);
    }

    public function test_vip_system_card_is_view_only_for_admin_without_personal_ranking_or_exp_progression(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this
            ->actingAs($admin)
            ->get('/profile');

        $response->assertOk();
        // Admin chỉ xem mốc tham chiếu và thông tin hệ thống
        $response->assertSee('Chế độ Xem thông tin Hệ thống (Admin View-Only)');
        $response->assertSee('Không áp dụng EXP');
        $response->assertSee('Vai trò: Quản trị viên (Toàn quyền)');
        $response->assertSee('Quản trị viên (Toàn quyền hệ thống)');
        $response->assertSee('Bảng tiêu chuẩn mốc thăng hạng Độc giả (Tham chiếu)');
        $response->assertSee('Hạng Đồng');
        $response->assertSee('Hạng Bạc');
        $response->assertSee('Hạng Vàng');
        $response->assertSee('Hạng Kim Cương');

        // Admin KHÔNG sử dụng hệ thống này: không có rank cá nhân, không có thanh progress cá nhân, không có "Còn thiếu EXP"
        $response->assertDontSee('Hạng hiện tại:');
        $response->assertDontSee('Điểm tích lũy hiện tại');
        $response->assertDontSee('Còn thiếu');
        $response->assertDontSee('Hiện tại');
    }

    public function test_pricing_plans_section_is_displayed_for_regular_user(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Đăng ký Gói đọc sách & Tích lũy VIP', false);
        $response->assertSee('id="pricing-plans"', false);
        $response->assertSee('Hạng hiện tại:');
        $response->assertSee('Điểm tích lũy hiện tại');
        $response->assertDontSee('Chế độ Xem thông tin Hệ thống (Admin View-Only)');
    }

    public function test_admin_is_redirected_when_accessing_vip_packages_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this
            ->actingAs($admin)
            ->get('/vip-packages');

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('info', 'Tài khoản Admin đã có toàn quyền truy cập hệ thống');
    }

    public function test_admin_is_redirected_when_accessing_subscriptions_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this
            ->actingAs($admin)
            ->get('/subscriptions');

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('info', 'Tài khoản Admin đã có toàn quyền truy cập hệ thống');
    }

    public function test_admin_is_redirected_when_submitting_subscription_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this
            ->actingAs($admin)
            ->post('/profile/subscription', [
                'plan' => 'yearly',
            ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('info', 'Tài khoản Admin đã có toàn quyền truy cập hệ thống');
    }

    public function test_regular_user_is_redirected_to_profile_pricing_plans_when_accessing_vip_packages(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this
            ->actingAs($user)
            ->get('/vip-packages');

        $response->assertRedirect(route('profile.edit').'#pricing-plans');
    }

    public function test_guest_is_redirected_to_login_when_accessing_vip_packages(): void
    {
        $response = $this->get('/vip-packages');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('info', 'Vui lòng đăng nhập để xem và đăng ký các gói VIP.');
    }

    public function test_user_with_active_yearly_subscription_cannot_repurchase_any_subscription(): void
    {
        $expiry = now()->addMonths(12);
        $user = User::factory()->create([
            'role' => 'user',
            'subscription_plan' => 'yearly',
            'subscription_expires_at' => $expiry,
            'subscription_exp' => 200000,
        ]);

        $response = $this
            ->actingAs($user)
            ->post('/profile/subscription', [
                'plan' => 'yearly',
            ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHas('info_subscription', 'Bạn đã là thành viên VIP (Gói 1 Năm). Bạn không cần phải mua thêm gói nào nữa!');

        $user->refresh();
        $this->assertSame('yearly', $user->subscription_plan);
        $this->assertSame(200000, $user->subscription_exp);
    }

    public function test_user_with_active_monthly_subscription_cannot_repurchase_monthly_plan(): void
    {
        $expiry = now()->addDays(25);
        $user = User::factory()->create([
            'role' => 'user',
            'subscription_plan' => 'monthly',
            'subscription_expires_at' => $expiry,
            'subscription_exp' => 29000,
        ]);

        $response = $this
            ->actingAs($user)
            ->post('/profile/subscription', [
                'plan' => 'monthly',
            ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHas('error_subscription', 'Bạn đang sử dụng Gói 1 Tháng. Vui lòng chọn nâng cấp lên Gói 6 Tháng hoặc Gói 1 Năm.');

        $user->refresh();
        $this->assertSame('monthly', $user->subscription_plan);
    }

    public function test_user_with_active_monthly_subscription_can_upgrade_to_yearly_plan(): void
    {
        $expiry = now()->addDays(20);
        $user = User::factory()->create([
            'role' => 'user',
            'subscription_plan' => 'monthly',
            'subscription_expires_at' => $expiry,
            'subscription_exp' => 29000,
        ]);

        $response = $this
            ->actingAs($user)
            ->post('/profile/subscription', [
                'plan' => 'yearly',
            ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHas('success_subscription');

        $user->refresh();
        $this->assertSame('yearly', $user->subscription_plan);
        $this->assertSame(229000, $user->subscription_exp);
        $this->assertTrue($user->hasActiveYearlySubscription());
    }

    public function test_profile_and_vip_modal_display_you_are_already_vip_for_active_yearly_user(): void
    {
        $expiry = now()->addMonths(11);
        $user = User::factory()->create([
            'role' => 'user',
            'subscription_plan' => 'yearly',
            'subscription_expires_at' => $expiry,
            'subscription_exp' => 200000,
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Bạn đã là thành viên VIP');
        $response->assertSee('MAX VIP • HẠNG KIM CƯƠNG');
        $response->assertSee('Bạn đã là thành viên VIP, không cần phải mua thêm gói nào nữa!');
        $response->assertDontSee('Đăng ký Gói 1 Tháng');
    }

    public function test_profile_displays_upgrade_cta_for_active_monthly_user(): void
    {
        $expiry = now()->addDays(20);
        $user = User::factory()->create([
            'role' => 'user',
            'subscription_plan' => 'monthly',
            'subscription_expires_at' => $expiry,
            'subscription_exp' => 29000,
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Nâng cấp lên gói 6 tháng hoặc 1 năm');
        $response->assertSee('Nâng cấp lên Gói 6 Tháng');
        $response->assertSee('Nâng cấp lên Gói 1 Năm');
    }
}
