<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_manage_categories(): void
    {
        $this->get('/dashboard/categories')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post('/dashboard/categories', ['name' => 'Books'])->assertForbidden();
    }

    public function test_category_crud(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $base = '/dashboard/categories';
        $this->get("$base/create")->assertInertia(fn (Assert $page) => $page->component('dashboard/categories/form'));
        $this->post($base, ['name' => 'Books'])->assertSessionHasNoErrors();
        $category = Category::sole();
        $url = "$base/$category->id";
        $this->get($url)->assertInertia(fn (Assert $page) => $page->component('dashboard/categories/show')->where('category.name', 'Books'));
        $this->post($base, ['name' => 'Books'])->assertSessionHasErrors('name');
        $this->get("$url/edit")->assertInertia(fn (Assert $page) => $page->component('dashboard/categories/form'));
        $this->put($url, ['name' => 'Books', 'description' => 'Fiction'])->assertRedirect($url);
        $this->get($url)->assertSee('Fiction');
        $this->delete($url)->assertRedirect($base);
        $this->assertModelMissing($category);
    }

    public function test_sort_strategy_is_selected_per_request(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Category::create(['name' => 'Audio']);
        Category::create(['name' => 'Video']);
        $this->get('/dashboard/categories')->assertSeeInOrder(['Audio', 'Video']);
        $this->get('/dashboard/categories?sort=newest')->assertSeeInOrder(['Video', 'Audio']);
        $this->get('/dashboard/categories?sort=newest&q=Audio')->assertInertia(fn (Assert $page) => $page->component('dashboard/categories/index')->has('categories.data', 1)->where('categories.data.0.name', 'Audio'));
    }
}
