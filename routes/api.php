<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AttendanceRecordController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1')->group(function (): void {
    // AP01：勤怠一覧
    Route::get('/attendance-records', [
        AttendanceRecordController::class,
        'index',
    ]);

    // AP02：勤怠詳細
    Route::get('/attendance-records/{attendanceRecord}', [
        AttendanceRecordController::class,
        'show',
    ]);

    Route::middleware('auth:sanctum')->group(function (): void {
        // AP03：勤怠登録
        Route::post('/attendance-records', [
            AttendanceRecordController::class,
            'store',
        ]);

        // AP04：勤怠更新
        Route::match(
            ['put', 'patch'],
            '/attendance-records/{attendanceRecord}',
            [AttendanceRecordController::class, 'update']
        );

        // AP05：勤怠削除
        Route::delete('/attendance-records/{attendanceRecord}', [
            AttendanceRecordController::class,
            'destroy',
        ]);
    });
});