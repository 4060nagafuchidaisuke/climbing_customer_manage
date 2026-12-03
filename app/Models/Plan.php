<?php

namespace App\Models;

use App\Enums\PlanType;
use App\Enums\PriceTier;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'name',
        'price_tier',
        'plan_type',
        'price',
        'price_second_month',
        'price_from_third_month',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_tier' => PriceTier::class,
            'plan_type' => PlanType::class,
            'is_active' => 'boolean',
        ];
    }

    // 継続して何か月目かで変わる料金（月パスの継続割）
    // 1か月目は price。2か月目・3か月目以降の料金が空なら、ひとつ前の料金を使う（月パス以外はいつも price）
    public function priceForMonth(int $monthNumber): int
    {
        return match (true) {
            $monthNumber >= 3 => $this->price_from_third_month ?? $this->price_second_month ?? $this->price,
            $monthNumber === 2 => $this->price_second_month ?? $this->price,
            default => $this->price,
        };
    }
}
