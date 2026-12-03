<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// 期間パスの継続（編集画面の「継続」ボタン）。料金はスタッフが手で直せる
class RenewPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // 空欄なら料金表どおり（月パスは継続割）
            'price' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'price' => '継続の料金',
        ];
    }
}
