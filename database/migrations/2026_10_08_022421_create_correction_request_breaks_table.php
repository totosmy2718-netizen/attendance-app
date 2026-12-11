<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * 修正申請に紐づく休憩テーブルを作成する。
     */
    public function up(): void
    {
        Schema::create('correction_request_breaks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('correction_request_id')->constrained()->onDelete('cascade');
            $table->datetime('requested_break_start_at');
            $table->datetime('requested_break_end_at');
            $table->timestamps();
        });
    }

    /**
     * 修正申請に紐づく休憩テーブルを削除する。
     */
    public function down(): void
    {
        Schema::dropIfExists('correction_request_breaks');
    }
};
