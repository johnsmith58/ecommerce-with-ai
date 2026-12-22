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
        $this->actingAs(User::factory()->create(['is_admin' => true]))->post($base, ['stock_quantity' => -1])->assertSessionHasErrors(['name', 'description', 'price', 'stock_quantity', 'images', 'category_ids']);
        $this->post($base, ['category_ids' => [999], 'images' => [UploadedFile::fake()->create('test.txt')]])->assertSessionHasErrors(['category_ids.0', 'images.0']);
        foreach (['-1', '1.234', '10000000000'] as $price) {
            $this->post($base, ['price' => $price])->assertSessionHasErrors('price');
        }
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
        $data = ['name' => 'Notebook', 'price' => '12.50', 'stock_quantity' => '0', 'description' => 'Lined paper', 'category_ids' => [$a->id, $b->id]];
        $this->post($base, $data + ['images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]])->assertSessionHasNoErrors();
        $product = Product::sole();
        $url = "$base/$product->id";
        $paths = $product->images;
        $this->assertCount(2, $paths);
        Storage::disk('public')->assertExists($paths);
        $this->get("$base?q=Note&sort=newest")->assertInertia(fn (Assert $page) => $page->component('dashboard/products/index')->where('products.data.0.price', '12.50')->has('products.data.0.categories', 2));
        $this->get($url)->assertInertia(fn (Assert $page) => $page->component('dashboard/products/show')->where('product.price', '12.50')->where('product.stock_quantity', 0));
        $this->delete('/dashboard/categories/'.$a->id)->assertSessionHasErrors('category');
        $this->get("$url/edit")->assertInertia(fn (Assert $page) => $page->component('dashboard/products/form')->has('product.images', 2));
        $data['price'] = '0';
        $data['stock_quantity'] = 4;
        $data['category_ids'] = [$b->id];
        $this->post($url, $data + ['_method' => 'put'])->assertRedirect($url);
        $this->assertSame($paths, $product->refresh()->images);
        $this->assertSame('0.00', $product->price);
        $this->assertSame(4, $product->stock_quantity);
        $this->assertSame([$b->id], $product->categories->modelKeys());
        $this->put($url, $data + ['remove_images' => $paths])->assertSessionHasErrors('images');
        $this->put($url, $data + ['remove_images' => ['products/other.jpg']])->assertSessionHasErrors('remove_images.0');
        $this->put($url, $data + ['cover_index' => 2])->assertSessionHasErrors('images');
        $this->post($url, $data + ['_method' => 'put', 'cover_index' => '2', 'images' => [UploadedFile::fake()->image('new.jpg')]])->assertRedirect($url);
        $gallery = $product->refresh()->images;
        $this->assertCount(3, $gallery);
        $this->assertSame($paths, array_slice($gallery, 1));
        Storage::disk('public')->assertExists($gallery);
        $this->put($url, $data + ['cover_index' => 1, 'remove_images' => [$paths[0]]])->assertRedirect($url);
        $this->assertSame([$paths[1], $gallery[0]], $product->refresh()->images);
        Storage::disk('public')->assertMissing($paths[0]);
        $current = $product->refresh()->images;
        Storage::disk('public')->assertExists($current);
        $this->delete($url)->assertRedirect($base);
        Storage::disk('public')->assertMissing($current);
        $this->assertModelMissing($product);
        $this->assertDatabaseCount('category_product', 0);
    }
}
