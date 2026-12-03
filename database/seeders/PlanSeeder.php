<?php

namespace Database\Seeders;

use App\Enums\PlanType;
use App\Enums\PriceTier;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 料金表
        $matrix = [
            //                              一般   大学生   ｼﾆｱ  高校生以下
            PlanType::VISITOR_1DAY->value => [2600, 2600, 2600, 2600],
            PlanType::VISITOR_MINUTS_120->value => [2200,  2200, 2200, 2200],
            PlanType::ONE_DAY->value => [2100,  1900,  1900,   1600],
            PlanType::MINUTES_120->value => [1600,  1400,  1400,  1200],
            PlanType::MONTHLY->value => [12000, 10000, 10000, 9000],
            PlanType::FIFTEEN_DAY->value => [6000,  5000,  5000,  4500],
            PlanType::HALF_YEAR->value => [58000, 49000, 49000, 43000],
        ];

        // 月パスの継続割：[2か月目, 3か月目以降]（列の並びは上と同じ）
        $monthlySteps = [
            [11000, 10000],
            [9000, 8000],
            [9000, 8000],
            [8000, 7000],
        ];

        // 列の並び。上の配列のインデックス0/1/2 と対応させる。
        $tiers = [
            PriceTier::GENERAL, // [0]
            PriceTier::STUDENT, // [1]
            PriceTier::SENIOR, // [2]
            PriceTier::KIDS, // [3]
        ];

        $sort = 0;
        foreach ($matrix as $planTypeValue => $prices) {
            $planType = PlanType::from($planTypeValue);

            foreach ($tiers as $i => $tier) {
                Plan::updateOrCreate(
                    [
                        'price_tier' => $tier->value,
                        'plan_type' => $planType->value,
                    ],
                    [
                        'name' => $tier->label().' '.$planType->label(),
                        'price' => $prices[$i],
                        'price_second_month' => $planType === PlanType::MONTHLY ? $monthlySteps[$i][0] : null,
                        'price_from_third_month' => $planType === PlanType::MONTHLY ? $monthlySteps[$i][1] : null,
                        'is_active' => true,
                        'sort_order' => $sort++,
                    ]);
            }
        }
    }
}
