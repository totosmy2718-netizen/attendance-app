<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * 管理者フラグのカラム名をis_adminからadmin_statusに変更する。
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('is_admin', 'admin_status');
        });
    }

    /**
     * 管理者フラグのカラム名をadmin_statusからis_adminに戻す。
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('admin_status', 'is_admin');
        });
    }
};
