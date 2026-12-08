<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    /**
     * 修正申請をAPIのレスポンス用に整形する。
     *
     * @param Request $request APIリクエスト
     * @return array<string, mixed> 修正申請情報
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'requested_clock_in' => $this->requested_clock_in_at
                    ?->format('H:i:s'),
            'requested_clock_out' => $this->requested_clock_out_at
                    ?->format('H:i:s'),
            'comment' => $this->memo,
            'status' => $this->status,
        ];
    }
}