<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * 休憩テーブルを作成する。
     */
    public function up(): void
    {
        Schema::create('breaks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendance_records')->onDelete('cascade');
            $table->datetime('break_start_at');
            $table->datetime('break_end_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * 休憩テーブルを削除する。
     */
    public function down(): void
    {
        Schema::dropIfExists('breaks');
    }
};
