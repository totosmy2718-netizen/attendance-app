<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexAttendanceRecordRequest;
use App\Http\Resources\AttendanceRecordResource;
use App\Models\AttendanceRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use App\Http\Requests\Api\V1\StoreAttendanceRecordRequest;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\Api\V1\UpdateAttendanceRecordRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class AttendanceRecordController extends Controller
{
    /**
     * 検索条件に一致する勤怠をページ単位で取得する。
     *
     * @param IndexAttendanceRecordRequest $request 一覧取得リクエスト
     * @return AnonymousResourceCollection 整形済みの勤怠一覧
     */
    public function index(
        IndexAttendanceRecordRequest $request
    ): AnonymousResourceCollection {
        $validated = $request->validated();

        $attendances = AttendanceRecord::with(['user', 'breaks'])
            // ユーザーIDがあれば絞り込む
            ->when(
                isset($validated['user_id']),
                function (Builder $query) use ($validated): void {
                    $query->where('user_id', $validated['user_id']);
                }
            )
            // 日付があれば絞り込む
            ->when(
                isset($validated['date']),
                function (Builder $query) use ($validated): void {
                    $query->whereDate('work_date', $validated['date']);
                }
            )
            // 月があれば、その月の範囲に絞り込む
            ->when(
                isset($validated['month']),
                function (Builder $query) use ($validated): void {
                    $month = Carbon::parse($validated['month'] . '-01');

                    $query->whereBetween('work_date', [
                        $month->toDateString(),
                        $month->copy()->endOfMonth()->toDateString(),
                    ]);
                }
            )
            ->latest('work_date')
            ->paginate(
                (int) ($validated['per_page'] ?? 20),
                ['*'],
                'page',
                (int) ($validated['page'] ?? 1)
            );

        return AttendanceRecordResource::collection($attendances);
    }

    /**
     * 指定した勤怠とユーザー・休憩・修正申請を取得する。
     *
     * @param AttendanceRecord $attendanceRecord 対象の勤怠
     * @return AttendanceRecordResource 勤怠詳細のレスポンス
     */
    public function show(
        AttendanceRecord $attendanceRecord
    ): AttendanceRecordResource {
        $attendanceRecord->load([
            'user',
            'breaks',
            'applications',
        ]);

        return new AttendanceRecordResource($attendanceRecord);
    }

    /**
     * 認証ユーザーの勤怠を登録する。
     *
     * @param StoreAttendanceRecordRequest $request 勤怠登録リクエスト
     * @return JsonResponse 登録した勤怠とHTTPステータス201
     */
    public function store(
        StoreAttendanceRecordRequest $request
    ): JsonResponse {
        $validated = $request->validated();

        $workDate = $validated['date'];
        $clockOut = $validated['clock_out'] ?? null;

        $attendanceRecord = $request->user()->attendanceRecords()->create([
            'work_date' => $workDate,
            'clock_in_at' => $workDate . ' ' . $validated['clock_in'],
            'clock_out_at' => $clockOut !== null
                ? $workDate . ' ' . $clockOut
                : null,
            'memo' => $validated['comment'] ?? null,
        ]);

        $attendanceRecord->load([
            'user',
            'breaks',
        ]);

        return (new AttendanceRecordResource($attendanceRecord))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * 指定した勤怠の送信された項目を更新する。
     *
     * @param UpdateAttendanceRecordRequest $request 勤怠更新リクエスト
     * @param AttendanceRecord $attendanceRecord 更新対象の勤怠
     * @return AttendanceRecordResource 更新後の勤怠
     */
    public function update(
        UpdateAttendanceRecordRequest $request,
        AttendanceRecord $attendanceRecord
    ): AttendanceRecordResource {
        $this->authorize('update', $attendanceRecord);

        $validated = $request->validated();

        $workDate = $validated['date']
            ?? $attendanceRecord->work_date->toDateString();
        $isWorkDateChanged = $workDate
            !== $attendanceRecord->work_date->toDateString();

        $updates = [];

        if (array_key_exists('date', $validated)) {
            $updates['work_date'] = $workDate;
        }

        // 勤務日または出勤時刻が変更された場合
        if (
            array_key_exists('date', $validated)
            || array_key_exists('clock_in', $validated)
        ) {
            $clockIn = $validated['clock_in']
                ?? $attendanceRecord->clock_in_at?->format('H:i:s');

            $updates['clock_in_at'] = $clockIn !== null
                ? $workDate . ' ' . $clockIn
                : null;
        }

        // 勤務日または退勤時刻が変更された場合
        if (
            array_key_exists('date', $validated)
            || array_key_exists('clock_out', $validated)
        ) {
            $clockOut = array_key_exists('clock_out', $validated)
                ? $validated['clock_out']
                : $attendanceRecord->clock_out_at?->format('H:i:s');

            $updates['clock_out_at'] = $clockOut !== null
                ? $workDate . ' ' . $clockOut
                : null;
        }

        if (array_key_exists('comment', $validated)) {
            $updates['memo'] = $validated['comment'];
        }

        DB::transaction(function () use ($attendanceRecord, $updates, $workDate, $isWorkDateChanged): void {
            $attendanceRecord->update($updates);

            if ($isWorkDateChanged) {
                foreach ($attendanceRecord->breaks as $break) {
                    $break->update([
                        'break_start_at' => $workDate . ' '
                            . $break->break_start_at->format('H:i:s'),

                        'break_end_at' => $break->break_end_at !== null
                            ? $workDate . ' ' . $break->break_end_at->format('H:i:s')
                            : null,
                    ]);
                }
            }
        });

        $attendanceRecord->load([
            'user',
            'breaks',
        ]);

        return new AttendanceRecordResource($attendanceRecord);
    }

    /**
     * 権限を確認し、指定した勤怠を削除する。
     *
     * @param AttendanceRecord $attendanceRecord 削除対象の勤怠
     * @return Response 本文のないHTTPステータス204
     */
    public function destroy(AttendanceRecord $attendanceRecord): Response
    {
        $this->authorize('delete', $attendanceRecord);

        $attendanceRecord->delete();

        return response()->noContent();
    }
}