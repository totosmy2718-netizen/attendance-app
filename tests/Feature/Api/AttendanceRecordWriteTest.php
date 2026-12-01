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
}