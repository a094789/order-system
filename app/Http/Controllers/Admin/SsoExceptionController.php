<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SsoException;
use App\Support\CyutSso;
use Illuminate\Http\Request;

/** 登入例外名單 */
class SsoExceptionController extends Controller
{
    public function index()
    {
        return view('admin.sso-exceptions.index', [
            'exceptions' => SsoException::with(['user', 'creator'])->latest('id')->get(),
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

        $exception = SsoException::create($data + ['created_by' => auth()->id()]);

        return redirect()->route('admin.sso-exceptions.index')->with('success', "已將 {$exception->account} 加入例外名單。");
    }

    public function destroy(SsoException $exception)
    {
        $exception->delete();

        return redirect()->route('admin.sso-exceptions.index')->with('success', "已將 {$exception->account} 移出例外名單，下次登入時生效。");
    }
}
