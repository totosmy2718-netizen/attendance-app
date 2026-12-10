<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\AttendanceBreak;
use App\Models\CorrectionRequest;

class AttendanceRecordReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_勤怠一覧をJSONで取得できる(): void
    {
        $this->seed();

        $response = $this->getJson('/api/v1/attendance-records');

        $response->assertOk();

        $response->assertJsonStructure([
            'data' => [],
            'meta' => [
                'current_page',
                'last_page',
                'per_page',
                'total',
            ],
        ]);

        $this->assertIsArray($response->json('data'));
    }

    public function test_勤怠詳細がJSONで取得できるか(): void
    {
        $user = User::factory()->create([
            'name' => '山田太郎',
            'admin_status' => false,
        ]);

        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
        ]);

        $break = AttendanceBreak::create([
            'attendance_id' => $attendance->id,
            'break_start_at' => '2026-11-10 12:00:00',
            'break_end_at' => '2026-11-10 13:00:00',
        ]);

        $application = CorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-11-10 09:30:00',
            'requested_clock_out_at' => '2026-11-10 18:30:00',
            'memo' => '打刻時刻を修正したい',
            'status' => 'pending',
        ]);

        $response = $this->getJson(
            '/api/v1/attendance-records/' . $attendance->id
        );

        $response->assertStatus(200);

        $response->assertJsonPath('data.id', $attendance->id);
        $response->assertJsonPath('data.date', '2026-11-10');

        // ユーザーの情報が合っているか
        $response->assertJsonPath('data.user.id', $user->id);
        $response->assertJsonPath('data.user.name', '山田太郎');

        // 休憩が含まれているか
        $response->assertJsonCount(1, 'data.breaks');
        $response->assertJsonPath('data.breaks.0.id', $break->id);
        $response->assertJsonPath('data.breaks.0.break_in', '12:00:00');
        $response->assertJsonPath('data.breaks.0.break_out', '13:00:00');

        // 修正申請が含まれるか
        $response->assertJsonCount(1, 'data.applications');
        $response->assertJsonPath(
            'data.applications.0.id',
            $application->id
        );
        $response->assertJsonPath(
            'data.applications.0.comment',
            '打刻時刻を修正したい'
        );
    }

    public function test_存在しない勤怠は404とエラーJSONが返る(): void
    {
        $response = $this->getJson(
            '/api/v1/attendance-records/99999'
        );

        $response->assertStatus(404);

        $response->assertExactJson([
            'error' => '勤怠情報が見つかりませんでした。',
        ]);
    }
}