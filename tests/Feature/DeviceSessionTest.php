<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDeviceToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeviceSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_displays_manage_devices_section(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Quản lý Thiết bị');
        $response->assertSee('Phiên Đăng Nhập');
        $response->assertSee('Phiên đăng nhập Web');
        $response->assertSee('Thiết bị hiện tại');
    }

    public function test_user_can_revoke_other_web_sessions_from_profile(): void
    {
        $user = User::factory()->create();

        // Giả lập thêm 2 phiên từ thiết bị khác trong bảng sessions
        DB::table('sessions')->insert([
            [
                'id' => 'session_device_iphone_123',
                'user_id' => $user->id,
                'ip_address' => '192.168.1.45',
                'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)',
                'payload' => serialize(['user_id' => $user->id]),
                'last_activity' => time() - 300,
            ],
            [
                'id' => 'session_device_tablet_456',
                'user_id' => $user->id,
                'ip_address' => '192.168.1.80',
                'user_agent' => 'Mozilla/5.0 (iPad; CPU OS 16_5 like Mac OS X)',
                'payload' => serialize(['user_id' => $user->id]),
                'last_activity' => time() - 600,
            ],
        ]);

        $this->assertSame(2, DB::table('sessions')->where('user_id', $user->id)->count());

        $response = $this
            ->actingAs($user)
            ->withSession(['test' => true])
            ->post('/profile/sessions/logout-others');

        $response->assertRedirect('/profile');
        $response->assertSessionHas('status', 'other-sessions-revoked');

        // Hai phiên khác đã bị xóa khỏi cơ sở dữ liệu
        $this->assertDatabaseMissing('sessions', ['id' => 'session_device_iphone_123']);
        $this->assertDatabaseMissing('sessions', ['id' => 'session_device_tablet_456']);
    }

    public function test_user_can_revoke_single_web_session(): void
    {
        $user = User::factory()->create();

        DB::table('sessions')->insert([
            'id' => 'session_to_delete_999',
            'user_id' => $user->id,
            'ip_address' => '10.0.0.5',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Edge/120',
            'payload' => serialize(['user_id' => $user->id]),
            'last_activity' => time(),
        ]);

        $response = $this
            ->actingAs($user)
            ->delete('/profile/sessions/session_to_delete_999');

        $response->assertRedirect('/profile');
        $response->assertSessionHas('status', 'session-revoked');

        $this->assertDatabaseMissing('sessions', ['id' => 'session_to_delete_999']);
    }

    public function test_user_can_revoke_api_device_token_from_profile(): void
    {
        $user = User::factory()->create();

        $token = UserDeviceToken::factory()->create([
            'user_id' => $user->id,
            'device_name' => 'Android Phone',
        ]);

        $response = $this
            ->actingAs($user)
            ->delete('/profile/device-tokens/'.$token->id);

        $response->assertRedirect('/profile');
        $response->assertSessionHas('status', 'device-token-revoked');

        $this->assertDatabaseMissing('user_device_tokens', ['id' => $token->id]);
    }
}
