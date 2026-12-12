<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FooterSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_footer_settings_page(): void
    {
        $response = $this->get(route('settings.footer.edit'));

        $response->assertRedirect(route('login'));
    }

    public function test_regular_user_cannot_access_footer_settings_page(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $response = $this->actingAs($user)->get(route('settings.footer.edit'));

        $response->assertStatus(403);
    }

    public function test_admin_can_view_footer_settings_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->get(route('settings.footer.edit'));

        $response->assertStatus(200);
        $response->assertSee('Cài đặt Thông tin Footer');
        $response->assertSee('footer_email');
        $response->assertSee('footer_phone');
        $response->assertDontSee('footer_address');
        $response->assertDontSee('footer_opening_hours');
    }

    public function test_admin_can_update_footer_settings(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $updateData = [
            'footer_description' => 'Hệ thống lưu trữ và cung cấp tài liệu phục vụ nghiên cứu và học tập.',
            'footer_email' => 'contact@dhqg-library.edu.vn',
            'footer_phone' => '024 3869 1234',
            'footer_phone_secondary' => '0912 999 888',
            'footer_copyright' => 'Trung Tâm Thư Viện ĐHQG. Bảo lưu mọi quyền.',
        ];

        $response = $this->actingAs($admin)->put(route('settings.footer.update'), $updateData);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('settings.footer.edit'));
        $response->assertSessionHas('success', 'Cập nhật thông tin Footer thành công!');

        foreach ($updateData as $key => $val) {
            $this->assertDatabaseHas('settings', [
                'key' => $key,
                'value' => $val,
            ]);
        }
    }

    public function test_updated_footer_settings_are_rendered_dynamically_in_views(): void
    {
        Setting::set('footer_email', 'dynamic-test@library.com');
        Setting::set('footer_phone', '0999 888 777');

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('products.index'));

        $response->assertStatus(200);
        $response->assertSee('dynamic-test@library.com');
        $response->assertSee('0999 888 777');
        $response->assertDontSee('Địa chỉ:');
        $response->assertDontSee('Giờ mở cửa phục vụ:');
    }

    public function test_footer_email_must_be_valid_email(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->put(route('settings.footer.update'), [
            'footer_email' => 'not-an-email',
            'footer_phone' => '0123456789',
        ]);

        $response->assertSessionHasErrors(['footer_email']);
    }
}
