<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_sorting_preserves_search_and_pagination(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true, 'name' => 'Admin']));
        foreach (range('A', 'M') as $letter) {
            User::factory()->create(['name' => 'Customer '.$letter]);
        }

        $url = '/dashboard/users?q=Customer';
        $this->get($url)->assertSeeInOrder(['Customer M', 'Customer L']);
        $this->get($url.'&sort=name')
            ->assertSeeInOrder(['Customer A', 'Customer B'])
            ->assertDontSee('Customer M')
            ->assertInertia(fn (Assert $page) => $page->component('dashboard/users/index')
                ->where('users.next_page_url', fn ($url) => str_contains($url, 'q=Customer&sort=name&page=2')));
        $this->get($url.'&sort=name&page=2')->assertSee('Customer M');
    }

    public function test_access_requires_verified_admin(): void
    {
        $this->get('/dashboard/users')->assertRedirect(route('login'));
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard/users')->assertForbidden();
        $this->post('/dashboard/users')->assertForbidden();
        $this->actingAs(User::factory()->unverified()->create(['is_admin' => true]))->get('/dashboard/users')->assertRedirect(route('verification.notice'));
    }

    public function test_admin_can_manage_members(): void
    {
        Notification::fake();
        $admin = User::factory()->create();
        $this->artisan('admin:grant', ['email' => $admin->email])->assertSuccessful();
        $this->actingAs($admin->refresh())->get('/dashboard/users')->assertOk();
        $this->get('/admin')->assertNotFound();
        $this->get('/admin/users')->assertNotFound();
        $this->get('/admin/categories')->assertNotFound();
        $this->delete('/dashboard/users/'.$admin->id)->assertForbidden();
        $this->get('/dashboard/users/create')->assertInertia(fn (Assert $page) => $page->component('dashboard/users/form'));
        $data = ['name' => 'Member', 'email' => 'member@example.com', 'password' => 'Secure1234!', 'password_confirmation' => 'Secure1234!', 'is_admin' => true];
        $this->post('/dashboard/users', $data)->assertSessionHasNoErrors()->assertRedirect();
        $user = User::whereEmail($data['email'])->firstOrFail();
        $this->assertFalse($user->is_admin);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->post('/dashboard/users', $data)->assertSessionHasErrors('email');
        $url = '/dashboard/users/'.$user->id;
        $this->get('/dashboard/users?q=member')->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.email', $user->email)->missing('users.data.0.password'));
        $this->get($url)->assertInertia(fn (Assert $page) => $page->component('dashboard/users/show')->where('user.email', $user->email));
        $this->get($url.'/edit')->assertInertia(fn (Assert $page) => $page->component('dashboard/users/form'));
        $user->markEmailAsVerified();
        $this->put($url, ['name' => 'Updated', 'email' => 'new@example.com'])->assertRedirect($url);
        $this->assertSame('Updated', $user->refresh()->name);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->delete($url)->assertRedirect('/dashboard/users');
        $this->assertModelMissing($user);
    }
}
