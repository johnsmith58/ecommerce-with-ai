<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_permissions_and_validation(): void
    {
        $base = '/dashboard/products';
        $this->get($base)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post($base)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))->post($base, ['stock_quantity' => -1])->assertSessionHasErrors(['name', 'description', 'stock_quantity', 'images', 'category_ids']);
        $this->post($base, ['category_ids' => [999], 'images' => [UploadedFile::fake()->create('test.txt')]])->assertSessionHasErrors(['category_ids.0', 'images.0']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_crud_with_categories_and_images(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $a = Category::create(['name' => 'Office']);
        $b = Category::create(['name' => 'Stationery']);
        $base = '/dashboard/products';
        $this->get("$base/create")->assertInertia(fn (Assert $page) => $page->component('dashboard/products/form')->has('categories', 2));
        $data = ['name' => 'Notebook', 'stock_quantity' => '0', 'description' => 'Lined paper', 'category_ids' => [$a->id, $b->id]];
        $this->post($base, $data + ['images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]])->assertSessionHasNoErrors();
        $product = Product::sole();
        $url = "$base/$product->id";
        $paths = $product->images;
        $this->assertCount(2, $paths);
        Storage::disk('public')->assertExists($paths);
        $this->get("$base?q=Note&sort=newest")->assertInertia(fn (Assert $page) => $page->component('dashboard/products/index')->has('products.data.0.categories', 2));
        $this->get($url)->assertInertia(fn (Assert $page) => $page->component('dashboard/products/show')->where('product.stock_quantity', 0));
        $this->delete('/dashboard/categories/'.$a->id)->assertSessionHasErrors('category');
        $this->get("$url/edit")->assertInertia(fn (Assert $page) => $page->component('dashboard/products/form')->has('product.images', 2));
        $data['stock_quantity'] = 4;
        $data['category_ids'] = [$b->id];
        $this->post($url, $data + ['_method' => 'put'])->assertRedirect($url);
        $this->assertSame($paths, $product->refresh()->images);
        $this->assertSame(4, $product->stock_quantity);
        $this->assertSame([$b->id], $product->categories->modelKeys());
        $this->post($url, $data + ['_method' => 'put', 'images' => [UploadedFile::fake()->image('new.jpg')]])->assertRedirect($url);
        Storage::disk('public')->assertMissing($paths);
        $current = $product->refresh()->images;
        Storage::disk('public')->assertExists($current);
        $this->delete($url)->assertRedirect($base);
        Storage::disk('public')->assertMissing($current);
        $this->assertModelMissing($product);
        $this->assertDatabaseCount('category_product',0);
    }
}
