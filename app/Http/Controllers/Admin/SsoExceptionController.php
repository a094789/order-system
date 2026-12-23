<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SsoException;
use App\Models\SsoRequest;
use App\Support\CyutSso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** 登入例外：審核使用申請，以及管理例外名單 */
class SsoExceptionController extends Controller
{
    public function index()
    {
        return view('admin.sso-exceptions.index', [
            'exceptions' => SsoException::with(['user', 'creator', 'request'])->latest('id')->get(),
            'pending' => SsoRequest::where('status', SsoRequest::PENDING)->oldest()->get(),
            'rejected' => SsoRequest::with('reviewer')->where('status', SsoRequest::REJECTED)->latest('reviewed_at')->get(),
            'units' => config('services.cyut.allowed_units'),
            'ssoEnabled' => CyutSso::enabled(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['account' => SsoException::normalizeAccount($request->input('account'))]);

        $data = $request->validate([
            'account' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9._-]+$/', 'unique:sso_exceptions,account'],
            'note' => 'nullable|string|max:100',
            'expires_on' => 'nullable|date_format:Y-m-d|after_or_equal:today',
        ], [
            'account.required' => '請輸入學校帳號。',
            'account.regex' => '學校帳號只能有英文、數字、點、底線和連字號。',
            'account.unique' => '這個帳號已經在名單裡。',
            'expires_on.after_or_equal' => '到期日不能早於今天。',
        ]);

        $exception = DB::transaction(function () use ($data) {
            // 對方剛好也送了申請：一起標成核准，不要留在待審核
            SsoRequest::where('account', $data['account'])->update(['status' => SsoRequest::APPROVED, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);

            return SsoException::create($data + ['created_by' => auth()->id()]);
        });

        return redirect()->route('admin.sso-exceptions.index')->with('success', "已將 {$exception->account} 加入例外名單。");
    }

    /** 核准（已拒絕的也可以改成核准）：加入例外名單，對方下次登入就能使用 */
    public function approve(Request $request, SsoRequest $ssoRequest)
    {
        $data = $request->validateWithBag('request'.$ssoRequest->id, ['expires_on' => 'nullable|date_format:Y-m-d|after_or_equal:today'], [
            'expires_on.after_or_equal' => '到期日不能早於今天。',
        ]);

        $done = $this->review($ssoRequest, [SsoRequest::PENDING, SsoRequest::REJECTED], SsoRequest::APPROVED, function (SsoRequest $row) use ($data) {
            // 名單裡可能還有同一人已到期的紀錄，直接更新
            SsoException::updateOrCreate(['account' => $row->account], [
                'note' => $row->reason, 'expires_on' => $data['expires_on'] ?? null, 'created_by' => auth()->id(),
            ]);
        });

        return $this->reviewed($done, "已核准 {$ssoRequest->name}，對方再登入一次就能使用。");
    }

    public function reject(SsoRequest $ssoRequest)
    {
        $done = $this->review($ssoRequest, [SsoRequest::PENDING], SsoRequest::REJECTED, fn (SsoRequest $row) => ActivityLog::record('update', $row, label: '拒絕'));

        return $this->reviewed($done, "已拒絕 {$ssoRequest->name} 的申請。");
    }

    /** 開放重新申請：移除被拒絕的紀錄 */
    public function reopen(SsoRequest $ssoRequest)
    {
        $done = (bool) SsoRequest::whereKey($ssoRequest->id)->where('status', SsoRequest::REJECTED)->delete();
        if ($done) {
            ActivityLog::record('update', $ssoRequest, label: '重新開放');
        }

        return $this->reviewed($done, "{$ssoRequest->name} 可以重新申請了。");
    }

    /** 鎖住申請再改狀態，兩位管理員同時審核時只有第一個生效 */
    private function review(SsoRequest $ssoRequest, array $from, string $to, callable $then): bool
    {
        return DB::transaction(function () use ($ssoRequest, $from, $to, $then) {
            $row = SsoRequest::whereKey($ssoRequest->id)->lockForUpdate()->first();
            if (! $row || ! in_array($row->status, $from, true)) {
                return false;
            }
            $row->update(['status' => $to, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
            $then($row);

            return true;
        });
    }

    private function reviewed(bool $done, string $message)
    {
        $back = redirect()->route('admin.sso-exceptions.index');

        return $done ? $back->with('success', $message) : $back->withErrors(['message' => '這筆申請已經處理過了。']);
    }

    public function destroy(SsoException $exception)
    {
        $exception->delete();

        return redirect()->route('admin.sso-exceptions.index')->with('success', "已將 {$exception->account} 移出例外名單，下次登入時生效。");
    }
}
