<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Http\RedirectResponse;

class LoginResponse implements LoginResponseContract
{
    /**
     * ログインしたユーザーの権限に応じて画面を切り替える。
     *
     * @param \Illuminate\Http\Request $request リクエスト
     * @return RedirectResponse リダイレクトレスポンス
     */
    public function toResponse($request): RedirectResponse
    {
        if ($request->user()->admin_status) {
            return redirect('/admin/attendance/list');
        }

        return redirect('/attendance');
    }
}