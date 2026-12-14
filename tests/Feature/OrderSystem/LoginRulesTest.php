<?php

namespace Tests\Feature\OrderSystem;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\OrderSystem\Concerns\CreatesOrderSystemData;
use Tests\TestCase;

class LoginRulesTest extends TestCase
{
    use CreatesOrderSystemData, RefreshDatabase;

    public function test_login_page_is_available(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_guest_visiting_root_is_sent_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_admin_lands_on_admin_dashboard_after_login(): void
    {
        $admin = $this->admin();

        $response = $this->post('/login', ['email' => $admin->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_user_lands_on_menu_after_login(): void
    {
        $user = $this->member();

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('menu.index'));
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = $this->member();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = $this->member(['is_active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => '您的帳號已被停用，請聯絡管理員。']);

        $this->assertGuest();
    }

    public function test_user_deactivated_during_session_is_logged_out(): void
    {
        $user = $this->member();
        $this->actingAs($user)->get(route('menu.index'))->assertOk();

        $user->update(['is_active' => false]);

        $this->get(route('menu.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $user = $this->member();

        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs($this->member())->post('/logout')->assertRedirect();

        $this->assertGuest();
    }

    public function test_user_cannot_open_admin_pages(): void
    {
        $this->actingAs($this->member())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_can_open_user_pages(): void
    {
        $admin = $this->admin();

        foreach (['menu.index', 'orders.index', 'wallet.index'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }

    public function test_registration_creates_regular_user_with_empty_wallet(): void
    {
        $response = $this->post('/register', [
            'name' => '新用戶',
            'email' => 'new@example.com',
            'password' => 'Str0ng!Pass',
            'password_confirmation' => 'Str0ng!Pass',
        ]);

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertSame('0.00', (string) $user->balance);
        $response->assertRedirect(route('menu.index'));
    }

    public function test_registration_requires_strong_password(): void
    {
        $this->post('/register', [
            'name' => '新用戶',
            'email' => 'weak@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'weak@example.com']);
    }
}
