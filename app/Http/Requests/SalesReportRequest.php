<?php

namespace App\Http\Requests;

use App\Enums\PlanType;
use App\Enums\PriceTier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// 売上画面・明細画面の絞り込み条件（管理者のみ。ルートの can:admin で確認済み）
// 形のおかしい値（配列・存在しない区分など）は 500 にせず、入力エラーにする
class SalesReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
            'plan_type' => ['nullable', Rule::enum(PlanType::class)],
            'price_tier' => ['nullable', Rule::enum(PriceTier::class)],
        ];
    }

    public function attributes(): array
    {
        return [
            'from' => '開始日',
            'to' => '終了日',
            'date' => '日付',
            'month' => '月',
            'plan_type' => '利用タイプ',
            'price_tier' => '料金区分',
        ];
    }
}
