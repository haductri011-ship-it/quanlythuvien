<?php

namespace Tests\Feature;

use App\Models\BorrowRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BorrowRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_borrow_requests_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        BorrowRequest::create([
            'reader_name' => 'Nguyễn Văn A',
            'book_title' => 'Dế Mèn...',
            'request_date' => '2026-09-28',
            'status' => 'Chờ duyệt',
        ]);

        $response = $this->actingAs($admin)->get(route('borrow-requests.index'));

        $response->assertStatus(200);
        $response->assertSee('Nguyễn Văn A');
        $response->assertSee('Dế Mèn...');
        $response->assertSee('Chờ duyệt');
        $response->assertSee('Duyệt');
        $response->assertSee('Từ chối');
    }

    public function test_admin_can_approve_borrow_request(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $borrowRequest = BorrowRequest::create([
            'reader_name' => 'Nguyễn Văn A',
            'book_title' => 'Dế Mèn...',
            'request_date' => '2026-09-28',
            'status' => 'Chờ duyệt',
        ]);

        $response = $this->actingAs($admin)->patch(route('borrow-requests.approve', $borrowRequest));

        $response->assertRedirect(route('borrow-requests.index'));

        $this->assertDatabaseHas('borrow_requests', [
            'id' => $borrowRequest->id,
            'status' => 'Đã duyệt',
        ]);

        $this->assertDatabaseHas('borrowings', [
            'reader_name' => 'Nguyễn Văn A',
            'book_title' => 'Dế Mèn...',
            'status' => 'Đang mượn',
        ]);
    }

    public function test_admin_can_reject_borrow_request(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $borrowRequest = BorrowRequest::create([
            'reader_name' => 'Nguyễn Văn A',
            'book_title' => 'Dế Mèn...',
            'request_date' => '2026-09-28',
            'status' => 'Chờ duyệt',
        ]);

        $response = $this->actingAs($admin)->patch(route('borrow-requests.reject', $borrowRequest));

        $response->assertRedirect(route('borrow-requests.index'));

        $this->assertDatabaseHas('borrow_requests', [
            'id' => $borrowRequest->id,
            'status' => 'Từ chối',
        ]);
    }

    public function test_admin_can_view_categories_borrowings_and_readers_pages(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->get(route('categories.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('borrowings.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('readers.index'))->assertStatus(200);
    }

    public function test_regular_user_cannot_access_borrow_requests_admin_page(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $response = $this->actingAs($user)->get(route('borrow-requests.index'));

        $response->assertStatus(403);
    }
}
