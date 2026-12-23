<?php

namespace Tests\Feature\Auth;

use App\Models\SsoException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 學校單一登入：一級單位限制、例外名單、與本地帳號各自獨立 */
class CyutSsoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.cyut.app_name' => 'ordertest', 'services.cyut.guid' => 'test-guid', 'services.cyut.allowed_units' => 'AW0', 'services.cyut.url' => 'https://sso.test']);
    }

    private function employee(string $col, string $dep): array
    {
        return ['ColNo' => $col, 'ColName' => '單位'.$col, 'DepNo' => $dep, 'DepName' => '組別'.$dep];
    }

    private function ssoLogin(array $employees, array $data = [])
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['https://sso.test/getUserInfo/test-guid/*' => Http::response($data + [
            'UserLoginAccount' => 'T1234', 'UserName' => '王小明', 'Roles' => ['Employees'], 'Employees' => $employees, 'Teacher' => null,
        ])]);

        return $this->get('/auth/callback?token=abc');
    }

    public function test_login_page_links_to_school_and_registration_is_closed(): void
    {
        $this->get('/login')->assertOk()->assertSee('使用學校帳號登入')->assertDontSee(route('register'));
        $this->get('/auth/cyut')->assertRedirect('https://sso.test/cyApp/ordertest');
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@example.com', 'password' => 'Passw0rd!x', 'password_confirmation' => 'Passw0rd!x'])->assertNotFound();
        $this->assertSame(0, User::count());
    }

    public function test_everything_stays_off_until_configured(): void
    {
        config(['services.cyut.guid' => null]);

        $this->get('/login')->assertOk()->assertDontSee('使用學校帳號登入')->assertSee(route('register'));
        $this->get('/auth/cyut')->assertNotFound();
        $this->get('/auth/callback?token=abc')->assertNotFound();
        $this->get('/register')->assertOk();
    }

    public function test_second_level_units_under_the_allowed_first_level_unit_can_log_in(): void
    {
        $this->ssoLogin([$this->employee('AW0', 'AW4')])->assertRedirect(route('menu.index'));

        $user = User::firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['t1234', 't1234@cyut.edu.tw', '王小明', '單位AW0・組別AW4', 'user', '0.00'],
            [$user->sso_account, $user->email, $user->name, $user->sso_unit, $user->role, (string) $user->balance]);

        // 第二次登入沿用同一個帳號；兼任多個單位時只要有一個符合即可
        $user->update(['balance' => 300]);
        $this->ssoLogin([$this->employee('AB0', 'AB1'), $this->employee('aw0 ', 'AW2')], ['UserName' => '王大明'])->assertRedirect(route('menu.index'));
        $this->assertSame(1, User::count());
        $this->assertSame(['王大明', '300.00'], [$user->fresh()->name, (string) $user->fresh()->balance]);
    }

    public function test_only_the_first_level_unit_counts(): void
    {
        // 二級單位代碼剛好是 AW0、一級單位不是：不能登入
        foreach ([[$this->employee('AB0', 'AW0')], [$this->employee('AW00', 'AW4')], []] as $employees) {
            $this->ssoLogin($employees)->assertRedirect(route('login'))->assertSessionHasErrors('sso');
        }
        $this->ssoLogin([$this->employee('AW0', 'AW4')], ['Roles' => ['Employees', 'Students']])->assertSessionHasErrors('sso');
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_exceptions_allow_other_units_until_they_expire(): void
    {
        $exception = SsoException::create(['account' => 't1234', 'expires_on' => today()]);
        $this->ssoLogin([$this->employee('AB0', 'AB1')])->assertRedirect(route('menu.index'));
        $this->assertAuthenticated();
        $this->post('/logout');

        $exception->update(['expires_on' => today()->subDay()]);
        $this->ssoLogin([$this->employee('AB0', 'AB1')])->assertSessionHasErrors('sso');
        $this->assertGuest();
    }

    public function test_deactivated_school_account_is_rejected_even_when_listed_as_exception(): void
    {
        $this->ssoLogin([$this->employee('AW0', 'AW4')]);
        $this->post('/logout');
        User::firstOrFail()->update(['is_active' => false]);
        SsoException::create(['account' => 't1234']);

        $this->ssoLogin([$this->employee('AW0', 'AW4')])->assertRedirect(route('login'))->assertSessionHasErrors('sso');
        $this->assertGuest();
    }

    public function test_local_account_with_the_same_email_is_never_taken_over(): void
    {
        $local = User::factory()->create(['email' => 't1234@cyut.edu.tw', 'balance' => 500]);

        $this->ssoLogin([$this->employee('AW0', 'AW4')])->assertSessionHasErrors('sso');
        $this->assertGuest();
        $this->assertNull($local->fresh()->sso_account);
        $this->assertSame(1, User::count());
    }

    public function test_local_accounts_still_log_in_but_school_accounts_cannot_use_a_password(): void
    {
        $local = User::factory()->create(['password' => Hash::make('Passw0rd!x')]);
        $this->post('/login', ['email' => $local->email, 'password' => 'Passw0rd!x']);
        $this->assertAuthenticatedAs($local);
        $this->post('/logout')->assertRedirect('/');

        $school = User::factory()->create(['sso_account' => 't9', 'password' => Hash::make('Passw0rd!x')]);
        $this->post('/login', ['email' => $school->email, 'password' => 'Passw0rd!x']);
        $this->assertGuest();

        $this->actingAs($school)->get(route('security.edit'))->assertRedirect(route('appearance.edit'));
        $this->actingAs($school)->get(route('appearance.edit'))->assertOk()->assertDontSee(route('security.edit'));
        $this->post('/logout')->assertRedirectContains('https://sso.test/User/LogOff/');
    }

    public function test_school_errors_are_shown_without_leaking_the_guid(): void
    {
        $this->get('/auth/callback')->assertSessionHasErrors('sso');

        Http::fake(['*' => Http::response('', 500)]);
        $this->get('/auth/callback?token=abc')->assertRedirect(route('login'))->assertSessionHasErrors('sso');

        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(fn () => throw new ConnectionException('cURL error https://sso.test/getUserInfo/test-guid/abc'));
        $this->followingRedirects()->get('/auth/callback?token=abc')->assertOk()->assertSee('暫時無法連線')->assertDontSee('test-guid');
    }

    public function test_admin_manages_the_exception_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs(User::factory()->create())->get(route('admin.sso-exceptions.index'))->assertForbidden();

        $this->actingAs($admin)->post(route('admin.sso-exceptions.store'), ['account' => ' T5678@cyut.edu.tw ', 'note' => '支援專案'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sso_exceptions', ['account' => 't5678', 'created_by' => $admin->id]);
        $this->assertDatabaseHas('activity_logs', ['description' => '新增登入例外：t5678（支援專案）']);
        $this->post(route('admin.sso-exceptions.store'), ['account' => 't5678'])->assertSessionHasErrors('account');
        $this->post(route('admin.sso-exceptions.store'), ['account' => 'a/b'])->assertSessionHasErrors('account');
        $this->post(route('admin.sso-exceptions.store'), ['account' => 'x1', 'expires_on' => today()->subDay()->toDateString()])->assertSessionHasErrors('expires_on');
        $this->get(route('admin.sso-exceptions.index'))->assertOk()->assertSee('t5678')->assertSee('尚未登入過');

        $this->delete(route('admin.sso-exceptions.destroy', SsoException::firstOrFail()));
        $this->assertSame(0, SsoException::count());

        $school = User::factory()->create(['sso_account' => 't9']);
        $this->get(route('admin.users.edit', $school))->assertOk()->assertSee('t9')->assertDontSee('重設密碼');
        $this->patch(route('admin.users.update', $school), ['name' => 'x', 'email' => 'x@example.com'])->assertForbidden();
    }
}
