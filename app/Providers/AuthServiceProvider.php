<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use App\Models\AttendanceRecord;
use App\Policies\AttendanceRecordPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * モデルとポリシーの紐付けを定義する。
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        AttendanceRecord::class => AttendanceRecordPolicy::class,
    ];

    /**
     * 認証・認可サービスを登録する。
     */
    public function boot(): void
    {
        //
    }
}
