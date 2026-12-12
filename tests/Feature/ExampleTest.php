<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('dashboard'));
    }

    public function test_footer_renders_correctly(): void
    {
        $response = $this->get(route('products.index'));

        $response->assertOk();
        $response->assertSee('THƯ VIỆN');
        $response->assertSee('thuvien@example.com');
        $response->assertSee('(024) 3825 2468');
        $response->assertSee('Truy cập nhanh');
        $response->assertDontSee('Không gian đọc yên tĩnh & hiện đại');
        $response->assertDontSee('Thẻ bạn đọc trực tuyến tiện ích');
    }

    public function test_navbar_and_guest_logo_renders_thu_vien_genz_and_flat_book_icon(): void
    {
        $response = $this->get(route('products.index'));
        $response->assertOk();
        $response->assertSee('THƯ VIỆN GENZ');
        $response->assertSee('THƯ VIỆN TRỰC TUYẾN');
        $response->assertDontSee('QUẢN LÝ THƯ VIỆN');
        $response->assertSee('viewBox="0 0 218 172"', false);

        $guestResponse = $this->get(route('login'));
        $guestResponse->assertOk();
        $guestResponse->assertSee('THƯ VIỆN GENZ');
        $guestResponse->assertSee('THƯ VIỆN TRỰC TUYẾN');
        $guestResponse->assertDontSee('QUẢN LÝ THƯ VIỆN');
        $guestResponse->assertSee('viewBox="0 0 218 172"', false);
    }

    public function test_back_button_renders_at_top_of_page(): void
    {
        $response = $this->get(route('products.index'));

        $response->assertOk();
        $response->assertSee('Quay lại');
        $response->assertSee('window.history.back()', false);
    }

    public function test_member_cannot_see_quick_stats_on_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('Tổng sản phẩm');
        $response->assertDontSee('Còn hàng');
        $response->assertDontSee('Hết hàng');
        $response->assertDontSee('Vai trò tài khoản');
        $response->assertDontSee('Thao tác nhanh');
        $response->assertSee('Chào mừng đến với Thư viện GenZ!');
        $response->assertSee('Khám phá Thư viện');
        $response->assertSee('Chọn cuốn bạn sách yêu thích và bắt đầu trải nghiệm thuê/mượn sách ngay hôm nay.');
    }

    public function test_admin_can_see_quick_stats_on_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Tổng sản phẩm');
        $response->assertSee('Còn hàng');
        $response->assertSee('Hết hàng');
        $response->assertSee('Vai trò tài khoản');
        $response->assertSee('Thao tác nhanh');
        $response->assertSee('Quản lý Sách');
        $response->assertSee('Chào mừng đến với Trang quản trị Admin!');
        $response->assertSee('Trang quản trị viên');
        $response->assertSee('Tổng quan hoạt động, thống kê sách và quản lý mượn/thuê của thư viện.');
    }

    public function test_guest_can_access_dashboard_without_login(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Trang chủ');
        $response->assertSee('Kho sách thư viện');
        $response->assertSee('Chào mừng đến với Thư viện GenZ!');
        $response->assertSee('Khám phá Thư viện');
        $response->assertSee('Chọn cuốn bạn sách yêu thích và bắt đầu trải nghiệm thuê/mượn sách ngay hôm nay.');
        $response->assertDontSee('Thao tác nhanh');
        $response->assertDontSee('Tổng sản phẩm');
    }

    public function test_guest_nav_home_link_goes_to_dashboard_without_login_redirect(): void
    {
        $response = $this->get('/');
        $response->assertRedirect(route('dashboard'));

        $homeResponse = $this->get(route('dashboard'));
        $homeResponse->assertOk();
        $homeResponse->assertSee(route('dashboard'));
        $homeResponse->assertSee('Trang chủ');
        $homeResponse->assertSee('Đăng nhập');
        $homeResponse->assertDontSee('Lịch sử thuê - mượn sách');
    }

    public function test_dashboard_has_search_toolbar_and_view_mode_switcher(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        Product::create([
            'name' => 'Sách Lập Trình Dashboard',
            'price' => 120000,
            'stock' => 10,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Kho sách thư viện');
        $response->assertSee('L10.49 22L9.48 21.3L9.17 21.38L8.32 22', false);
        $response->assertSee('Lưới thẻ');
        $response->assertSee('Bảng biểu');
        $response->assertSee('Tìm kiếm nhanh tên sách...');
        $response->assertSee('Sách Lập Trình Dashboard');
    }
}
