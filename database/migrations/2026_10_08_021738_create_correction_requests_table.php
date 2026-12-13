<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * 修正申請テーブルを作成する。
     */
    public function up(): void
    {
        Schema::create('correction_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendance_records')->onDelete('cascade');
            $table->datetime('requested_clock_in_at');
            $table->datetime('requested_clock_out_at');
            $table->string('memo');
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    /**
     * 修正申請テーブルを削除する。
     */
    public function down(): void
    {
        Schema::dropIfExists('correction_requests');
    }
};
