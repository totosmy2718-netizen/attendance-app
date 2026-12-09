<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use App\Models\Attendance;

class AttendanceRecordWriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_勤怠を登録できるか(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        // このユーザーがSanctumで認証された状態にする
        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/v1/attendance-records', [
            'date' => '2026-11-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '通常勤務',
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('attendances', [
            'id' => $response->json('data.id'),
            'user_id' => $user->id,
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
            'memo' => '通常勤務',
        ]);

        $this->assertTrue(
            Attendance::where('id', $response->json('data.id'))
                ->whereDate('work_date', '2026-11-10')
                ->exists()
        );
    }

    public function test_必須項目がない場合は422と日本語エラーが返る(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/v1/attendance-records', []);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'date',
            'clock_in',
        ]);

        $response->assertJsonPath(
            'errors.date.0',
            '勤怠日は必須です。'
        );

        $response->assertJsonPath(
            'errors.clock_in.0',
            '出勤時刻は必須です。'
        );

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_本人の勤怠を更新できるか(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
            'memo' => '修正前',
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->putJson(
            '/api/v1/attendance-records/' . $attendance->id,
            [
                'date' => '2026-11-10',
                'clock_in' => '09:30:00',
                'clock_out' => '18:30:00',
                'comment' => '修正後',
            ]
        );

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $attendance->id);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'user_id' => $user->id,
            'clock_in_at' => '2026-11-10 09:30:00',
            'clock_out_at' => '2026-11-10 18:30:00',
            'memo' => '修正後',
        ]);

        $this->assertTrue(
            Attendance::where('id', $attendance->id)
                ->whereDate('work_date', '2026-11-10')
                ->exists()
        );
    }

    public function test_存在しない勤怠を更新すると404が返る(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->putJson(
            '/api/v1/attendance-records/99999',
            [
                'comment' => '備考を修正',
            ]
        );

        $response->assertStatus(404);

        $response->assertExactJson([
            'error' => '勤怠情報が見つかりませんでした。',
        ]);
    }

    public function test_本人の勤怠を削除できるか(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->deleteJson(
            '/api/v1/attendance-records/' . $attendance->id
        );

        $response->assertStatus(204);
        $this->assertSame('', $response->getContent());

        $this->assertDatabaseMissing('attendances', [
            'id' => $attendance->id,
        ]);
    }

    public function test_存在しない勤怠を削除すると404が返る(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->deleteJson(
            '/api/v1/attendance-records/99999'
        );

        $response->assertStatus(404);

        $response->assertExactJson([
            'error' => '勤怠情報が見つかりませんでした。',
        ]);
    }

    public function test_未認証では勤怠を登録できない(): void
    {
        $response = $this->postJson('/api/v1/attendance-records', [
            'date' => '2026-11-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '通常勤務',
        ]);

        $response->assertStatus(401);

        $response->assertExactJson([
            'message' => 'Unauthenticated.',
        ]);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_未認証では勤怠を削除できない(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
        ]);

        $response = $this->deleteJson(
            '/api/v1/attendance-records/' . $attendance->id
        );

        $response->assertStatus(401);

        $response->assertExactJson([
            'message' => 'Unauthenticated.',
        ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
        ]);
    }

    public function test_未認証では勤怠を更新できない(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
            'memo' => '修正前',
        ]);

        $response = $this->putJson(
            '/api/v1/attendance-records/' . $attendance->id,
            [
                'comment' => '修正後',
            ]
        );

        $response->assertStatus(401);

        $response->assertExactJson([
            'message' => 'Unauthenticated.',
        ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'memo' => '修正前',
        ]);
    }

    public function test_他人の勤怠は更新できない(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $otherUser = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $otherUser->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
            'memo' => '修正前',
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->putJson(
            '/api/v1/attendance-records/' . $attendance->id,
            [
                'comment' => '修正後',
            ]
        );

        $response->assertStatus(403);

        $response->assertExactJson([
            'error' => 'この操作を実行する権限がありません。',
        ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'memo' => '修正前',
        ]);
    }

    public function test_他人の勤怠は削除できない(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $otherUser = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $otherUser->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->deleteJson(
            '/api/v1/attendance-records/' . $attendance->id
        );

        $response->assertStatus(403);

        $response->assertExactJson([
            'error' => 'この操作を実行する権限がありません。',
        ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
        ]);
    }

    public function test_PATCHで備考だけ更新できる(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
            'memo' => '修正前',
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->patchJson(
            '/api/v1/attendance-records/' . $attendance->id,
            [
                'comment' => '備考だけ修正',
            ]
        );

        $response->assertStatus(200);
        $response->assertJsonPath('data.comment', '備考だけ修正');

        $attendance->refresh();

        $this->assertSame(
            '2026-11-10',
            $attendance->work_date->toDateString()
        );
        $this->assertSame(
            '2026-11-10 09:00:00',
            $attendance->clock_in_at->format('Y-m-d H:i:s')
        );
        $this->assertSame(
            '2026-11-10 18:00:00',
            $attendance->clock_out_at->format('Y-m-d H:i:s')
        );
        $this->assertSame('備考だけ修正', $attendance->memo);
    }

    public function test_管理者は一般ユーザーの勤怠を更新できる(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
            'memo' => '修正前',
        ]);

        Sanctum::actingAs($admin, ['*']);

        $response = $this->putJson(
            '/api/v1/attendance-records/' . $attendance->id,
            [
                'comment' => '管理者が修正',
            ]
        );

        $response->assertStatus(200);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'user_id' => $user->id,
            'memo' => '管理者が修正',
        ]);
    }

    public function test_管理者は一般ユーザーの勤怠を削除できる(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
        ]);

        Sanctum::actingAs($admin, ['*']);

        $response = $this->deleteJson(
            '/api/v1/attendance-records/' . $attendance->id
        );

        $response->assertStatus(204);

        $this->assertDatabaseMissing('attendances', [
            'id' => $attendance->id,
        ]);
    }

    public function test_勤務日を変更すると休憩日時も更新される(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
        ]);

        $firstBreak = $attendance->attendance_breaks()->create([
            'break_start_at' => '2026-11-10 12:00:00',
            'break_end_at' => '2026-11-10 13:00:00',
        ]);

        $secondBreak = $attendance->attendance_breaks()->create([
            'break_start_at' => '2026-11-10 15:00:00',
            'break_end_at' => '2026-11-10 15:15:00',
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->patchJson(
            '/api/v1/attendance-records/' . $attendance->id,
            [
                'date' => '2026-11-11',
            ]
        );

        $response->assertStatus(200);

        $attendance->refresh();

        $this->assertSame(
            '2026-11-11',
            $attendance->work_date->toDateString()
        );

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in_at' => '2026-11-11 09:00:00',
            'clock_out_at' => '2026-11-11 18:00:00',
        ]);

        $this->assertDatabaseHas('attendance_breaks', [
            'id' => $firstBreak->id,
            'attendance_id' => $attendance->id,
            'break_start_at' => '2026-11-11 12:00:00',
            'break_end_at' => '2026-11-11 13:00:00',
        ]);

        $this->assertDatabaseHas('attendance_breaks', [
            'id' => $secondBreak->id,
            'attendance_id' => $attendance->id,
            'break_start_at' => '2026-11-11 15:00:00',
            'break_end_at' => '2026-11-11 15:15:00',
        ]);

        $this->assertDatabaseCount('attendance_breaks', 2);
    }

    public function test_勤務日を変更しても休憩終了日時のnullは維持される(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => null,
        ]);

        $break = $attendance->attendance_breaks()->create([
            'break_start_at' => '2026-11-10 12:00:00',
            'break_end_at' => null,
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->patchJson(
            '/api/v1/attendance-records/' . $attendance->id,
            [
                'date' => '2026-11-11',
            ]
        );

        $response->assertStatus(200);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in_at' => '2026-11-11 09:00:00',
            'clock_out_at' => null,
        ]);

        $this->assertDatabaseHas('attendance_breaks', [
            'id' => $break->id,
            'attendance_id' => $attendance->id,
            'break_start_at' => '2026-11-11 12:00:00',
            'break_end_at' => null,
        ]);
    }

    public function test_勤務日を変更しても修正申請履歴は変更されない(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
        ]);

        $correctionRequestId = \Illuminate\Support\Facades\DB::table(
            'correction_requests'
        )->insertGetId([
                    'attendance_id' => $attendance->id,
                    'requested_clock_in_at' => '2026-11-10 09:00:00',
                    'requested_clock_out_at' => '2026-11-10 18:00:00',
                    'memo' => '過去の修正申請',
                    'status' => 'approved',
                    'created_at' => '2026-11-10 19:00:00',
                    'updated_at' => '2026-11-10 20:00:00',
                ]);

        $correctionBreakId = \Illuminate\Support\Facades\DB::table(
            'correction_request_breaks'
        )->insertGetId([
                    'correction_request_id' => $correctionRequestId,
                    'requested_break_start_at' => '2026-11-10 12:00:00',
                    'requested_break_end_at' => '2026-11-10 13:00:00',
                ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->patchJson(
            '/api/v1/attendance-records/' . $attendance->id,
            [
                'date' => '2026-11-11',
            ]
        );

        $response->assertStatus(200);

        $attendance->refresh();

        $this->assertSame(
            '2026-11-11',
            $attendance->work_date->toDateString()
        );

        $this->assertDatabaseHas('correction_requests', [
            'id' => $correctionRequestId,
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-11-10 09:00:00',
            'requested_clock_out_at' => '2026-11-10 18:00:00',
            'memo' => '過去の修正申請',
            'status' => 'approved',
            'created_at' => '2026-11-10 19:00:00',
            'updated_at' => '2026-11-10 20:00:00',
        ]);

        $this->assertDatabaseHas('correction_request_breaks', [
            'id' => $correctionBreakId,
            'correction_request_id' => $correctionRequestId,
            'requested_break_start_at' => '2026-11-10 12:00:00',
            'requested_break_end_at' => '2026-11-10 13:00:00',
        ]);

        $this->assertDatabaseCount('correction_requests', 1);
        $this->assertDatabaseCount('correction_request_breaks', 1);
    }

    public function test_備考のみ更新した場合は休憩日時が変更されない(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-11-10',
            'clock_in_at' => '2026-11-10 09:00:00',
            'clock_out_at' => '2026-11-10 18:00:00',
            'memo' => '修正前',
        ]);

        $break = $attendance->attendance_breaks()->create([
            'break_start_at' => '2026-11-10 12:00:00',
            'break_end_at' => '2026-11-10 13:00:00',
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->patchJson(
            '/api/v1/attendance-records/' . $attendance->id,
            [
                'comment' => '備考だけ修正',
            ]
        );

        $response->assertStatus(200);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'memo' => '備考だけ修正',
        ]);

        $this->assertDatabaseHas('attendance_breaks', [
            'id' => $break->id,
            'attendance_id' => $attendance->id,
            'break_start_at' => '2026-11-10 12:00:00',
            'break_end_at' => '2026-11-10 13:00:00',
        ]);
    }
}