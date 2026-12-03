<?php

use App\Enums\PlanType;
use App\Enums\PriceTier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 月パスの継続割（2026-12 からのお店の料金）
//   初月（price）／ 2か月目 ／ 3か月目以降 で料金が下がる
//   大人 12,000 → 11,000 → 10,000、大学生・シニア 10,000 → 9,000 → 8,000、高校生以下 9,000 → 8,000 → 7,000
// 月パス以外のプランは空のまま（いつも price）
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedInteger('price_second_month')->nullable()->after('price');
            $table->unsignedInteger('price_from_third_month')->nullable()->after('price_second_month');
        });

        // 運用中の DB（Mac mini）にも初期値を入れる。管理者があとから料金プラン画面で変えられる
        $stepPrices = [
            PriceTier::GENERAL->value => [11000, 10000],
            PriceTier::STUDENT->value => [9000, 8000],
            PriceTier::SENIOR->value => [9000, 8000],
            PriceTier::KIDS->value => [8000, 7000],
        ];

        foreach ($stepPrices as $tier => [$second, $third]) {
            DB::table('plans')
                ->where('plan_type', PlanType::MONTHLY->value)
                ->where('price_tier', $tier)
                ->update([
                    'price_second_month' => $second,
                    'price_from_third_month' => $third,
                ]);
        }

        // 料金区分の呼び名を「キッズ」→「高校生以下」に変えたので、プラン名もそろえる（例：キッズ 月パス → 高校生以下 月パス）
        foreach (PlanType::cases() as $planType) {
            DB::table('plans')
                ->where('price_tier', PriceTier::KIDS->value)
                ->where('plan_type', $planType->value)
                ->update(['name' => PriceTier::KIDS->label().' '.$planType->label()]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['price_second_month', 'price_from_third_month']);
        });
    }
};
