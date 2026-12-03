<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PlanUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'price' => ['required', 'integer', 'min:0'],
            // 月パスの継続割（2か月目・3か月目以降）。空欄ならひとつ前の料金を使う。月パス以外の画面には出さない
            'price_second_month' => ['nullable', 'integer', 'min:0'],
            'price_from_third_month' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
            // 表示順は編集画面に出していないので、送られてきたときだけ受け付ける
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    // 日本語化
    public function attributes(): array
    {
        return [
            'price' => '料金',
            'price_second_month' => '2か月目の料金',
            'price_from_third_month' => '3か月目以降の料金',
            'is_active' => '有効状態',
            'sort_order' => '表示順',
        ];
    }
}
