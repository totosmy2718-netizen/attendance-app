<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * 勤怠テーブルを作成する。
     */
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->date('work_date');
            $table->datetime('clock_in_at');
            $table->datetime('clock_out_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'work_date']);
        });
    }

    /**
     * 勤怠テーブルを削除する。
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};
