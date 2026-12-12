<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Favorite;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(): Product
    {
        $category = Category::create([
            'name' => 'Công nghệ',
            'slug' => 'cong-nghe',
        ]);

        return Product::create([
            'name' => 'Laravel Masterclass',
            'author' => 'Taylor Otwell',
            'price' => 120000,
            'rental_price_per_day' => 3600,
            'stock' => 10,
            'category_id' => $category->id,
        ]);
    }

    public function test_guest_cannot_view_favorites_page(): void
    {
        $response = $this->get(route('favorites.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_wishlist_alias_redirects_to_favorites_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/wishlist');

        $response->assertRedirect(route('favorites.index'));
    }

    public function test_authenticated_user_can_view_favorites_page_with_empty_state(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('favorites.index'));

        $response->assertStatus(200);
        $response->assertSee('Tủ Sách Yêu Thích Của Tôi');
        $response->assertSee('Tủ sách yêu thích của bạn đang trống');
        $response->assertSee('Khám phá ngay');
    }

    public function test_authenticated_user_can_view_favorites_page_with_products(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        Favorite::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $response = $this->actingAs($user)->get(route('favorites.index'));

        $response->assertStatus(200);
        $response->assertSee('Tủ Sách Yêu Thích Của Tôi');
        $response->assertSee('1 cuốn');
        $response->assertSee($product->name);
        $response->assertSee('Taylor Otwell');
    }

    public function test_guest_cannot_toggle_favorite(): void
    {
        $product = $this->createProduct();

        $response = $this->postJson(route('favorites.toggle', $product->id));

        $response->assertStatus(401);
        $this->assertDatabaseMissing('favorites', [
            'product_id' => $product->id,
        ]);
    }

    public function test_authenticated_user_can_favorite_a_book(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $response = $this->actingAs($user)->postJson(route('favorites.toggle', $product->id));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'is_favorited' => true,
                'product_id' => $product->id,
            ]);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_authenticated_user_can_unfavorite_a_book(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        Favorite::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $response = $this->actingAs($user)->postJson(route('favorites.toggle', $product->id));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'is_favorited' => false,
                'product_id' => $product->id,
            ]);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_authenticated_user_can_fetch_favorite_ids(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        Favorite::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $response = $this->actingAs($user)->getJson(route('favorites.ids'));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'favorite_ids' => [$product->id],
            ]);
    }

    public function test_admin_is_redirected_from_favorites_index_to_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('favorites.index'));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('info', 'Tài khoản Quản trị viên không sử dụng tính năng tủ sách yêu thích.');
    }

    public function test_admin_is_redirected_from_wishlist_alias_to_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('favorites.alias'));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('info', 'Tài khoản Quản trị viên không sử dụng tính năng tủ sách yêu thích.');
    }

    public function test_admin_cannot_toggle_favorites_and_receives_403(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();

        $response = $this->actingAs($admin)->postJson(route('favorites.toggle', $product->id));

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Tài khoản Quản trị viên không sử dụng tính năng tủ sách yêu thích.',
            ]);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $admin->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_admin_receives_empty_favorites_ids(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->getJson(route('favorites.ids'));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'favorite_ids' => [],
            ]);
    }

    public function test_admin_views_dashboard_and_products_without_favorite_buttons(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->createProduct();

        // 1. Dashboard không có nút thả tim lưu yêu thích
        $dashboardResponse = $this->actingAs($admin)->get(route('dashboard'));
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertDontSee('$store.favorites.toggle');
        $dashboardResponse->assertDontSee('Tủ sách yêu thích');

        // 2. Chi tiết sách không có nút thả tim lưu yêu thích
        $productResponse = $this->actingAs($admin)->get(route('products.show', $product));
        $productResponse->assertStatus(200);
        $productResponse->assertDontSee('$store.favorites.toggle');
    }
}
