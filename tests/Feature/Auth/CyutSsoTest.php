<?php

namespace Tests\Feature\Auth;

use App\Models\SsoException;
use App\Models\SsoRequest;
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
        foreach ([[$this->employee('AB0', 'AW0')], [$this->employee('AW00', 'AW4')]] as $employees) {
            $this->ssoLogin($employees)->assertRedirect(route('sso.request.create'));
        }
        $this->ssoLogin([])->assertRedirect(route('login'))->assertSessionHasErrors('sso');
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
        $this->ssoLogin([$this->employee('AB0', 'AB1')])->assertRedirect(route('sso.request.create'));
        $this->assertGuest();
    }

    public function test_other_staff_apply_and_can_log_in_after_approval(): void
    {
        $other = [$this->employee('AB0', 'AB1')];
        $this->ssoLogin($other)->assertRedirect(route('sso.request.create'));
        $this->get('/access-request')->assertOk()->assertSee('你的單位尚未開放')->assertSee('王小明')->assertSee('單位AB0・組別AB1');
        $this->post('/access-request', ['reason' => ''])->assertSessionHasErrors('reason');

        // 身分只認學校給的資料，重複送出只有一筆
        $this->post('/access-request', ['reason' => '支援專案', 'account' => 'boss', 'name' => '假名', 'status' => 'approved'])->assertRedirect(route('sso.request.create'));
        $this->post('/access-request', ['reason' => '再送一次']);
        $row = SsoRequest::sole();
        $this->assertSame(['t1234', '王小明', '支援專案', 'pending'], [$row->account, $row->name, $row->reason, $row->status]);
        $this->get('/access-request')->assertSee('申請已送出')->assertDontSee('送出申請');
        $this->assertGuest();
        $this->get('/menu')->assertRedirect(route('login'));
        $this->assertSame(0, User::count());

        $admin = User::factory()->create(['role' => 'admin', 'name' => '管理員甲']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('件使用申請待審核');
        $this->get(route('admin.sso-exceptions.index'))->assertSee('待審核・1 件')->assertSee('支援專案');
        $this->post(route('admin.sso-exceptions.approve', $row), ['expires_on' => today()->subDay()->toDateString()])->assertSessionHasErrors('expires_on', null, 'request'.$row->id);
        $this->post(route('admin.sso-exceptions.approve', $row), ['expires_on' => today()->addMonth()->toDateString()])->assertSessionHasNoErrors();
        $this->post(route('admin.sso-exceptions.reject', $row))->assertSessionHasErrors('message');
        $this->assertDatabaseHas('sso_exceptions', ['account' => 't1234', 'note' => '支援專案', 'created_by' => $admin->id]);
        $this->assertDatabaseHas('activity_logs', ['description' => '新增登入例外：t1234（支援專案）']);
        $this->get(route('admin.dashboard'))->assertDontSee('件使用申請待審核');
        $this->post('/logout');

        $this->ssoLogin($other)->assertRedirect(route('menu.index'));
        $this->assertAuthenticated();
        $this->post('/logout');

        // 到期後可以重新申請，再核准時沿用原本那筆名單
        SsoException::sole()->update(['expires_on' => today()->subDay()]);
        $this->ssoLogin($other)->assertRedirect(route('sso.request.create'));
        $this->post('/access-request', ['reason' => '延長']);
        $this->assertSame(['pending', '延長'], [$row->fresh()->status, $row->fresh()->reason]);
        $this->actingAs($admin)->post(route('admin.sso-exceptions.approve', $row));
        $this->assertNull(SsoException::sole()->expires_on);
    }

    public function test_rejected_applicants_stay_out_until_an_admin_changes_it(): void
    {
        $other = [$this->employee('AB0', 'AB1')];
        $admin = User::factory()->create(['role' => 'admin']);
        $row = SsoRequest::create(['account' => 't1234', 'name' => '王小明', 'reason' => '試用']);

        $this->actingAs(User::factory()->create())->post(route('admin.sso-exceptions.approve', $row))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.sso-exceptions.reject', $row))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_logs', ['description' => '拒絕使用申請：t1234 王小明']);
        $this->get(route('admin.sso-exceptions.index'))->assertSee('已拒絕・1 人');
        $this->post('/logout');

        $this->ssoLogin($other);
        $this->get('/access-request')->assertSee('申請未通過')->assertDontSee('送出申請');
        $this->post('/access-request', ['reason' => '再試一次']);
        $this->assertSame('rejected', $row->fresh()->status);

        $this->actingAs($admin)->delete(route('admin.sso-exceptions.reopen', $row));
        $this->assertSame(0, SsoRequest::count());

        // 手動加入名單時，待審核的申請一起結案
        $row = SsoRequest::create(['account' => 't1234', 'name' => '王小明', 'reason' => '試用']);
        $this->post(route('admin.sso-exceptions.store'), ['account' => 't1234']);
        $this->assertSame('approved', $row->fresh()->status);
    }

    public function test_application_needs_a_recent_school_login_and_an_active_account(): void
    {
        $this->get('/access-request')->assertRedirect(route('login'));
        $this->post('/access-request', ['reason' => 'x'])->assertRedirect(route('login'));

        $this->ssoLogin([$this->employee('AB0', 'AB1')], ['Roles' => ['Employees', 'Students']])->assertRedirect(route('login'));
        $this->get('/access-request')->assertRedirect(route('login'));

        $this->ssoLogin([$this->employee('AB0', 'AB1')]);
        $this->travel(31)->minutes();
        $this->post('/access-request', ['reason' => 'x'])->assertRedirect(route('login'));
        $this->travelBack();

        $this->ssoLogin([$this->employee('AB0', 'AB1')]);
        User::factory()->create(['sso_account' => 't1234', 'is_active' => false]);
        $this->post('/access-request', ['reason' => 'x'])->assertSessionHasErrors('sso');
        $this->ssoLogin([$this->employee('AB0', 'AB1')])->assertRedirect(route('login'))->assertSessionHasErrors('sso');
        $this->assertSame(0, SsoRequest::count());

        $this->ssoLogin([$this->employee('AB0', 'AB1')], ['UserLoginAccount' => 'T5']);
        $this->post('/access-request/leave')->assertRedirectContains('https://sso.test/User/LogOff/');
        $this->get('/access-request')->assertRedirect(route('login'));

        config(['services.cyut.guid' => null]);
        $this->get('/access-request')->assertNotFound();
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
