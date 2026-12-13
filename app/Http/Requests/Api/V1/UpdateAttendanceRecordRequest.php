<?php

namespace App\Http\Requests\Api\V1;

use App\Models\AttendanceRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAttendanceRecordRequest extends FormRequest
{
    /**
     * 対象勤怠を更新できるユーザーか確認する。
     *
     * @return bool 更新が許可される場合はtrue
     */
    public function authorize(): bool
    {
        return $this->user()?->can(
            'update',
            $this->route('attendanceRecord')
        ) ?? false;
    }

    /**
     * 送信された更新項目の検証ルールを定義する。
     *
     * @return array<string, array<int, mixed>> 検証ルール
     */
    public function rules(): array
    {
        /** @var AttendanceRecord $attendance */
        $attendance = $this->route('attendanceRecord');

        return [
            'date' => [
                'sometimes',
                'required',
                'date_format:Y-m-d',
                Rule::unique('attendance_records', 'work_date')
                    ->where('user_id', $attendance->user_id)
                    ->ignore($attendance->id),
            ],
            'clock_in' => [
                'sometimes',
                'required',
                'date_format:H:i:s',
            ],
            'clock_out' => [
                'sometimes',
                'nullable',
                'date_format:H:i:s',
            ],
            'comment' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * 入力値と既存値を使って出退勤の前後関係を検証する。
     *
     * @param Validator $validator バリデーター
     * @return void
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (
                !$this->exists('clock_in')
                && !$this->exists('clock_out')
            ) {
                return;
            }

            if (
                $validator->errors()->has('clock_in')
                || $validator->errors()->has('clock_out')
            ) {
                return;
            }

            /** @var AttendanceRecord $attendance */
            $attendance = $this->route('attendanceRecord');

            $clockIn = $this->exists('clock_in')
                ? $this->input('clock_in')
                : $attendance->clock_in_at?->format('H:i:s');

            $clockOut = $this->exists('clock_out')
                ? $this->input('clock_out')
                : $attendance->clock_out_at?->format('H:i:s');

            if (
                $clockIn !== null
                && $clockOut !== null
                && $clockOut <= $clockIn
            ) {
                $validator->errors()->add(
                    'clock_out',
                    '退勤時刻は出勤時刻より後の時刻を指定してください。'
                );
            }
        });
    }

    /**
     * 更新時の日本語エラーメッセージを定義する。
     *
     * @return array<string, string> エラーメッセージ
     */
    public function messages(): array
    {
        return [
            'date.required'
            => '勤怠日は必須です。',
            'date.date_format'
            => '勤怠日は YYYY-MM-DD 形式で指定してください。',
            'date.unique'
            => 'この日付の勤怠は既に登録されています。',
            'clock_in.required'
            => '出勤時刻は必須です。',
            'clock_in.date_format'
            => '出勤時刻は HH:MM:SS 形式で指定してください。',
            'clock_out.date_format'
            => '退勤時刻は HH:MM:SS 形式で指定してください。',
            'comment.max'
            => '備考は 255 文字以内で入力してください。',
            'comment.string'
            => '備考は文字列で入力してください。',
        ];
    }
}