<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_view_category_index(): void
    {
        $admin = $this->createAdmin();

        Category::create([
            'name' => 'Công nghệ thông tin',
            'slug' => 'cong-nghe-thong-tin',
            'description' => 'Sách chuyên ngành CNTT',
        ]);

        $response = $this->actingAs($admin)->get(route('categories.index'));

        $response->assertStatus(200);
        $response->assertSee('Công nghệ thông tin');
        $response->assertSee('cong-nghe-thong-tin');
    }

    public function test_admin_can_create_category_with_auto_generated_slug(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('categories.store'), [
            'name' => 'Khoa học viễn tưởng',
            'slug' => '',
            'description' => 'Mô tả khoa học viễn tưởng',
        ]);

        $response->assertRedirect(route('categories.index'));

        $category = Category::where('name', 'Khoa học viễn tưởng')->first();
        $this->assertNotNull($category);
        $this->assertEquals('khoa-hoc-vien-tuong', $category->slug);
    }

    public function test_admin_can_create_category_with_custom_slug(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('categories.store'), [
            'name' => 'Kinh tế & Đầu tư',
            'slug' => 'sach-kinh-te-dac-biet',
            'description' => 'Mô tả kinh tế',
        ]);

        $response->assertRedirect(route('categories.index'));

        $category = Category::where('name', 'Kinh tế & Đầu tư')->first();
        $this->assertNotNull($category);
        $this->assertEquals('sach-kinh-te-dac-biet', $category->slug);
    }

    public function test_admin_can_update_category_with_custom_slug(): void
    {
        $admin = $this->createAdmin();

        $category = Category::create([
            'name' => 'Tâm lý học',
            'slug' => 'tam-ly-hoc',
            'description' => 'Sách tâm lý',
        ]);

        $response = $this->actingAs($admin)->put(route('categories.update', $category), [
            'name' => 'Tâm lý học hành vi',
            'slug' => 'tam-ly-hoc-hanh-vi-2026',
            'description' => 'Cập nhật mô tả',
        ]);

        $response->assertRedirect(route('categories.index'));

        $category->refresh();
        $this->assertEquals('Tâm lý học hành vi', $category->name);
        $this->assertEquals('tam-ly-hoc-hanh-vi-2026', $category->slug);
    }

    public function test_admin_cannot_create_category_with_duplicate_slug(): void
    {
        $admin = $this->createAdmin();

        Category::create([
            'name' => 'Lịch sử thế giới',
            'slug' => 'lich-su-the-gioi',
        ]);

        $response = $this->actingAs($admin)->from(route('categories.index'))->post(route('categories.store'), [
            'name' => 'Lịch sử nhân loại',
            'slug' => 'lich-su-the-gioi',
        ]);

        $response->assertSessionHasErrors('slug');
        $this->assertCount(1, Category::all());
    }

    public function test_admin_can_reorder_categories(): void
    {
        $admin = $this->createAdmin();

        $c1 = Category::create(['name' => 'Danh mục 1', 'slug' => 'danh-muc-1', 'order_index' => 1]);
        $c2 = Category::create(['name' => 'Danh mục 2', 'slug' => 'danh-muc-2', 'order_index' => 2]);
        $c3 = Category::create(['name' => 'Danh mục 3', 'slug' => 'danh-muc-3', 'order_index' => 3]);

        $response = $this->actingAs($admin)->postJson(route('categories.reorder'), [
            'order' => [$c3->id, $c1->id, $c2->id],
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertEquals(1, $c3->fresh()->order_index);
        $this->assertEquals(2, $c1->fresh()->order_index);
        $this->assertEquals(3, $c2->fresh()->order_index);
    }

    public function test_non_admin_cannot_reorder_categories(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $c1 = Category::create(['name' => 'Danh mục 1', 'slug' => 'danh-muc-1', 'order_index' => 1]);
        $c2 = Category::create(['name' => 'Danh mục 2', 'slug' => 'danh-muc-2', 'order_index' => 2]);

        $response = $this->actingAs($user)->postJson(route('categories.reorder'), [
            'order' => [$c2->id, $c1->id],
        ]);

        $response->assertStatus(403);
    }

    public function test_admin_can_view_category_index_with_books_count(): void
    {
        $admin = $this->createAdmin();

        $category = Category::create([
            'name' => 'Trinh thám',
            'slug' => 'trinh-tham',
            'description' => 'Sách hồi hộp ly kỳ',
        ]);

        Product::create([
            'name' => 'Sherlock Holmes Toàn Tập',
            'author' => 'Arthur Conan Doyle',
            'price' => 120000,
            'stock' => 5,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($admin)->get(route('categories.index'));

        $response->assertStatus(200);
        $response->assertSee('Trinh thám');
        $response->assertSee('1 cuốn');
    }

    public function test_admin_can_delete_category_and_orphaned_books_have_category_null(): void
    {
        $admin = $this->createAdmin();

        $category = Category::create([
            'name' => 'Tiểu thuyết lãng mạn',
            'slug' => 'tieu-thuyet-lang-man',
            'description' => 'Sách tình cảm',
        ]);

        $book = Product::create([
            'name' => 'Rừng Na Uy',
            'author' => 'Haruki Murakami',
            'price' => 95000,
            'stock' => 3,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($admin)->delete(route('categories.destroy', $category));

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);

        $book->refresh();
        $this->assertNull($book->category_id);
    }

    public function test_non_admin_cannot_access_or_modify_categories(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'Văn học', 'slug' => 'van-hoc']);

        // Index
        $this->actingAs($user)->get(route('categories.index'))->assertStatus(403);

        // Store
        $this->actingAs($user)->post(route('categories.store'), [
            'name' => 'Manga',
            'slug' => 'manga',
        ])->assertStatus(403);

        // Update
        $this->actingAs($user)->put(route('categories.update', $category), [
            'name' => 'Văn học cổ điển',
            'slug' => 'van-hoc-co-dien',
        ])->assertStatus(403);

        // Destroy
        $this->actingAs($user)->delete(route('categories.destroy', $category))->assertStatus(403);
    }

    public function test_guest_cannot_access_or_modify_categories(): void
    {
        $category = Category::create(['name' => 'Kỹ năng sống', 'slug' => 'ky-nang-song']);

        // Index
        $this->get(route('categories.index'))->assertRedirect(route('login'));

        // Store
        $this->post(route('categories.store'), ['name' => 'Test'])->assertRedirect(route('login'));

        // Update
        $this->put(route('categories.update', $category), ['name' => 'Update'])->assertRedirect(route('login'));

        // Destroy
        $this->delete(route('categories.destroy', $category))->assertRedirect(route('login'));
    }

    public function test_view_composer_shares_global_categories_to_views(): void
    {
        $cat = Category::create([
            'name' => 'Triết học phương Đông',
            'slug' => 'triet-hoc-phuong-dong',
        ]);

        // Guest view dashboard
        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertViewHas('globalCategories');

        $globalCategories = $response->viewData('globalCategories');
        $this->assertTrue($globalCategories->contains('id', $cat->id));
        $this->assertNotNull($globalCategories->first()->products_count);
    }
}
