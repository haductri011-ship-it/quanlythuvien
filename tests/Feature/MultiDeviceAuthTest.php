<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiDeviceAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_on_device_a_and_receive_tokens(): void
    {
        $user = User::factory()->create([
            'email' => 'reader@example.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'reader@example.com',
            'password' => 'secret123',
            'device_id' => 'iphone-device-01',
            'device_name' => 'iPhone 15 Pro Max',
            'device_type' => 'mobile',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('device.device_id', 'iphone-device-01')
            ->assertJsonPath('device.device_name', 'iPhone 15 Pro Max')
            ->assertJsonStructure([
                'success',
                'message',
                'user' => ['id', 'name', 'email', 'role'],
                'device' => ['id', 'device_id', 'device_name', 'device_type'],
                'tokens' => [
                    'token_type',
                    'access_token',
                    'access_token_expires_at',
                    'refresh_token',
                    'refresh_token_expires_at',
                ],
            ]);

        $this->assertDatabaseHas('user_device_tokens', [
            'user_id' => $user->id,
            'device_id' => 'iphone-device-01',
            'device_name' => 'iPhone 15 Pro Max',
        ]);
    }

    public function test_multi_device_login_maintains_parallel_active_sessions_without_overwriting_tokens(): void
    {
        $user = User::factory()->create([
            'email' => 'multi@example.com',
            'password' => 'password123',
        ]);

        // 1. Đăng nhập từ Thiết bị A (iPhone)
        $loginA = $this->postJson('/api/auth/login', [
            'email' => 'multi@example.com',
            'password' => 'password123',
            'device_id' => 'device-a-iphone',
            'device_name' => 'iPhone Độc Giả',
            'device_type' => 'mobile',
        ]);
        $loginA->assertOk();
        $tokenA = $loginA->json('tokens.access_token');

        // 2. Đăng nhập tiếp từ Thiết bị B (MacBook Chrome)
        $loginB = $this->postJson('/api/auth/login', [
            'email' => 'multi@example.com',
            'password' => 'password123',
            'device_id' => 'device-b-macbook',
            'device_name' => 'MacBook Chrome',
            'device_type' => 'desktop',
        ]);
        $loginB->assertOk();
        $tokenB = $loginB->json('tokens.access_token');

        // Đảm bảo 2 token khác nhau và đều tồn tại song song trong Database
        $this->assertNotSame($tokenA, $tokenB);
        $this->assertSame(2, $user->deviceTokens()->count());

        // 3. Thiết bị A gọi API => Thành công, KHÔNG hề bị văng phiên hay bị đè token!
        $responseA = $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson('/api/auth/me');
        $responseA->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'multi@example.com')
            ->assertJsonPath('current_device.device_id', 'device-a-iphone');

        // 4. Thiết bị B cũng gọi API song song => Thành công!
        $responseB = $this->withHeader('Authorization', 'Bearer '.$tokenB)
            ->getJson('/api/auth/me');
        $responseB->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'multi@example.com')
            ->assertJsonPath('current_device.device_id', 'device-b-macbook');

        // 5. Kiểm tra danh sách thiết bị hiển thị đủ 2 thiết bị
        $devicesResponse = $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson('/api/auth/devices');
        $devicesResponse->assertOk()
            ->assertJsonPath('total_active_devices', 2);
    }

    public function test_refresh_token_rotates_tokens_for_single_device_leaving_other_devices_intact(): void
    {
        $user = User::factory()->create([
            'email' => 'refresh@example.com',
            'password' => 'password123',
        ]);

        $loginA = $this->postJson('/api/auth/login', [
            'email' => 'refresh@example.com',
            'password' => 'password123',
            'device_id' => 'device-a',
            'device_name' => 'Device A',
        ]);
        $refreshTokenA = $loginA->json('tokens.refresh_token');

        $loginB = $this->postJson('/api/auth/login', [
            'email' => 'refresh@example.com',
            'password' => 'password123',
            'device_id' => 'device-b',
            'device_name' => 'Device B',
        ]);
        $tokenB = $loginB->json('tokens.access_token');

        // Gọi refresh token cho Thiết bị A
        $refreshResponse = $this->postJson('/api/auth/refresh', [
            'refresh_token' => $refreshTokenA,
            'device_id' => 'device-a',
        ]);

        $refreshResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['tokens' => ['access_token', 'refresh_token']]);

        $newTokenA = $refreshResponse->json('tokens.access_token');

        // Thiết bị A dùng token mới thành công
        $this->withHeader('Authorization', 'Bearer '.$newTokenA)
            ->getJson('/api/auth/me')
            ->assertOk();

        // Thiết bị B vẫn duy trì token cũ bình thường không bị ảnh hưởng
        $this->withHeader('Authorization', 'Bearer '.$tokenB)
            ->getJson('/api/auth/me')
            ->assertOk();
    }

    public function test_logout_on_one_device_only_invalidates_that_device_leaving_others_active(): void
    {
        $user = User::factory()->create([
            'email' => 'logout@example.com',
            'password' => 'password123',
        ]);

        $loginA = $this->postJson('/api/auth/login', [
            'email' => 'logout@example.com',
            'password' => 'password123',
            'device_id' => 'device-a',
        ]);
        $tokenA = $loginA->json('tokens.access_token');

        $loginB = $this->postJson('/api/auth/login', [
            'email' => 'logout@example.com',
            'password' => 'password123',
            'device_id' => 'device-b',
        ]);
        $tokenB = $loginB->json('tokens.access_token');

        // Đăng xuất từ Thiết bị A
        $logoutA = $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->postJson('/api/auth/logout');
        $logoutA->assertOk();

        // Thiết bị A bị hủy token (401)
        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson('/api/auth/me')
            ->assertStatus(401);

        // Thiết bị B VẪN HOẠT ĐỘNG HOÀN TOÀN BÌNH THƯỜNG!
        $this->withHeader('Authorization', 'Bearer '.$tokenB)
            ->getJson('/api/auth/me')
            ->assertOk();
    }

    public function test_logout_other_devices_endpoint_revokes_all_sessions_except_current(): void
    {
        $user = User::factory()->create([
            'email' => 'logout_others@example.com',
            'password' => 'password123',
        ]);

        $loginA = $this->postJson('/api/auth/login', [
            'email' => 'logout_others@example.com',
            'password' => 'password123',
            'device_id' => 'device-a',
        ]);
        $tokenA = $loginA->json('tokens.access_token');

        $loginB = $this->postJson('/api/auth/login', [
            'email' => 'logout_others@example.com',
            'password' => 'password123',
            'device_id' => 'device-b',
        ]);
        $tokenB = $loginB->json('tokens.access_token');

        // Thiết bị A yêu cầu đăng xuất tất cả các thiết bị khác
        $response = $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->postJson('/api/auth/logout-other-devices');
        $response->assertOk()
            ->assertJsonPath('revoked_count', 1);

        // Thiết bị A vẫn duy trì
        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson('/api/auth/me')
            ->assertOk();

        // Thiết bị B đã bị đăng xuất
        $this->withHeader('Authorization', 'Bearer '.$tokenB)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_revoke_specific_device_by_id(): void
    {
        $user = User::factory()->create([
            'email' => 'revoke@example.com',
            'password' => 'password123',
        ]);

        $loginA = $this->postJson('/api/auth/login', [
            'email' => 'revoke@example.com',
            'password' => 'password123',
            'device_id' => 'device-a',
        ]);
        $tokenA = $loginA->json('tokens.access_token');

        $loginB = $this->postJson('/api/auth/login', [
            'email' => 'revoke@example.com',
            'password' => 'password123',
            'device_id' => 'device-b',
        ]);
        $tokenB = $loginB->json('tokens.access_token');

        // Thiết bị A thu hồi thiết bị B qua route DELETE
        $response = $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->deleteJson('/api/auth/devices/device-b');
        $response->assertOk();

        // Thiết bị B bị 401
        $this->withHeader('Authorization', 'Bearer '.$tokenB)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }
}
