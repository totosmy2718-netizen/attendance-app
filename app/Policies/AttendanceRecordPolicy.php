<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendanceRecordPolicy
{
    /**
     * 管理者には操作を許可する。
     *
     * @param User $user 操作するユーザー
     * @param string $ability 確認する操作名
     * @return bool|null 許可する場合はtrue、個別判定へ進む場合はnull
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->admin_status ? true : null;
    }

    /**
     * 本人の勤怠更新を許可する。
     *
     * @param User $user 操作するユーザー
     * @param Attendance $attendanceRecord 対象勤怠
     * @return bool 本人の場合はtrue
     */
    public function update(
        User $user,
        Attendance $attendanceRecord
    ): bool {
        return $user->id === $attendanceRecord->user_id;
    }

    /**
     * 本人の勤怠削除を許可する。
     *
     * @param User $user 操作するユーザー
     * @param Attendance $attendanceRecord 対象勤怠
     * @return bool 本人の場合はtrue
     */
    public function delete(
        User $user,
        Attendance $attendanceRecord
    ): bool {
        return $user->id === $attendanceRecord->user_id;
    }
}