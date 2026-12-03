<?php

namespace Tests\Feature;

use App\Enums\MemberCategory;
use App\Enums\PlanType;
use App\Models\Member;
use App\Models\MemberPlan;
use App\Models\Plan;
use App\Models\Staff;
use App\Services\MemberPlanService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// 月パスの継続割（初月 → 2か月目 → 3か月目以降）と、料金を手で直す
class MonthlyStepPriceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
        Carbon::setTestNow('2026-12-10 15:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function member(MemberCategory $category = MemberCategory::GENERAL): Member
    {
        return Member::factory()->create(['category' => $category, 'registration_fee_paid' => true]);
    }

    // 会員に過去のパスを付ける
    private function addPass(Member $member, PlanType $planType, string $start, string $end, array $overrides = []): MemberPlan
    {
        $plan = Plan::where('plan_type', $planType)->where('price_tier', $member->category->priceTier())->firstOrFail();

        return MemberPlan::factory()->create(array_merge([
            'member_id' => $member->id,
            'plan_id' => $plan->id,
            'price_paid' => $plan->price,
            'start_date' => $start,
            'end_date' => $end,
            'cancelled_at' => null,
        ], $overrides));
    }

    private function updateData(Member $member, array $overrides = []): array
    {
        return array_merge([
            'member_code' => $member->member_code,
            'last_name' => $member->last_name,
            'first_name' => $member->first_name ?? '太郎',
            'last_name_kana' => 'ヤマダ',
            'first_name_kana' => 'タロウ',
            'phone' => '09012345678',
            'is_minor' => '0',
            'residence_area' => 'saga_inside',
            'climbing_experience' => 'first_time',
            'category' => $member->category->value,
            'registration_fee_paid' => '1',
        ], $overrides);
    }

    public function test_料金表に月パスの2か月目と3か月目以降の料金が入っている(): void
    {
        $expected = [
            'general' => [12000, 11000, 10000],
            'student' => [10000, 9000, 8000],
            'senior' => [10000, 9000, 8000],
            'kids' => [9000, 8000, 7000],
        ];

        foreach ($expected as $tier => [$first, $second, $third]) {
            $plan = Plan::where('plan_type', PlanType::MONTHLY)->where('price_tier', $tier)->firstOrFail();
            $this->assertSame([$first, $second, $third], [$plan->priceForMonth(1), $plan->priceForMonth(2), $plan->priceForMonth(5)], $tier);
        }

        // 月パス以外はいつも同じ料金
        $halfYear = Plan::where('plan_type', PlanType::HALF_YEAR)->where('price_tier', 'general')->firstOrFail();
        $this->assertSame($halfYear->price, $halfYear->priceForMonth(3));
    }

    public function test_月パスを続けて継続すると2か月目_3か月目以降と安くなる(): void
    {
        $member = $this->member();
        $this->addPass($member, PlanType::MONTHLY, '2026-11-16', '2026-12-16');
        $service = app(MemberPlanService::class);

        // 続けて押すと二度押し扱いになるので、1回ごとに少し時間をおく
        $second = $service->renew($member);
        $this->assertSame(11000, $second->price_paid);

        Carbon::setTestNow(now()->addMinute());
        $third = $service->renew($member);
        $this->assertSame(10000, $third->price_paid);

        Carbon::setTestNow(now()->addMinute());
        $fourth = $service->renew($member);
        $this->assertSame(10000, $fourth->price_paid);
    }

    public function test_期限切れから30日以内なら続いているとみなす(): void
    {
        $member = $this->member(MemberCategory::UNIVERSITY);
        // 11/9 に終わり、12/10 に再開 → 使っていない日は 11/10〜12/9 の30日
        $this->addPass($member, PlanType::MONTHLY, '2026-10-10', '2026-11-09');

        $preview = app(MemberPlanService::class)->renewalPreview($member);

        $this->assertSame(2, $preview['month_number']);
        $this->assertSame(9000, $preview['price']);
    }

    public function test_期限切れから30日を超えて空くと初月の料金に戻る(): void
    {
        $member = $this->member(MemberCategory::HIGH_SCHOOL);
        $this->addPass($member, PlanType::MONTHLY, '2026-09-09', '2026-10-09');
        $this->addPass($member, PlanType::MONTHLY, '2026-10-10', '2026-11-08'); // 使っていない日は 11/9〜12/9 の31日

        $preview = app(MemberPlanService::class)->renewalPreview($member);

        $this->assertSame(1, $preview['month_number']);
        $this->assertSame(9000, $preview['price']);
    }

    public function test_途中が空いていたら空いたところから数え直す(): void
    {
        $member = $this->member();
        $this->addPass($member, PlanType::MONTHLY, '2026-05-01', '2026-05-31'); // ここで途切れる
        $this->addPass($member, PlanType::MONTHLY, '2026-10-10', '2026-11-09');
        $this->addPass($member, PlanType::MONTHLY, '2026-11-10', '2026-12-10');

        $preview = app(MemberPlanService::class)->renewalPreview($member);

        $this->assertSame(3, $preview['month_number']);
        $this->assertSame(10000, $preview['price']);
    }

    public function test_入力ミスで取り消した月パスは数えない(): void
    {
        $member = $this->member();
        $this->addPass($member, PlanType::MONTHLY, '2026-10-10', '2026-11-09', ['cancelled_at' => '2026-10-10 10:00:00', 'voided_at' => '2026-10-10 10:00:00']);
        $this->addPass($member, PlanType::MONTHLY, '2026-11-12', '2026-12-12');

        $this->assertSame(2, app(MemberPlanService::class)->renewalPreview($member)['month_number']);
    }

    public function test_継続のときに料金を手で直せる(): void
    {
        $member = $this->member();
        $this->addPass($member, PlanType::MONTHLY, '2026-11-16', '2026-12-16');

        $this->actingAs(Staff::factory()->create())
            ->post(route('members.plans.renew', $member), ['price' => '10000'])
            ->assertRedirect(route('members.edit', $member));

        $this->assertSame(10000, $member->latestPlan()->first()->price_paid);
    }

    public function test_継続の料金欄が空なら料金表どおり(): void
    {
        $member = $this->member();
        $this->addPass($member, PlanType::MONTHLY, '2026-11-16', '2026-12-16');

        $this->actingAs(Staff::factory()->create())
            ->post(route('members.plans.renew', $member), ['price' => '']);

        $this->assertSame(11000, $member->latestPlan()->first()->price_paid);
    }

    public function test_継続の料金はマイナスにできない(): void
    {
        $member = $this->member();
        $this->addPass($member, PlanType::MONTHLY, '2026-11-16', '2026-12-16');

        $this->actingAs(Staff::factory()->create())
            ->from(route('members.edit', $member))
            ->post(route('members.plans.renew', $member), ['price' => '-1'])
            ->assertSessionHasErrors('price');

        $this->assertSame(1, $member->memberPlans()->count());
    }

    public function test_編集画面の継続欄に何か月目かと料金が最初から入っている(): void
    {
        $member = $this->member();
        $this->addPass($member, PlanType::MONTHLY, '2026-11-16', '2026-12-16');

        $this->actingAs(Staff::factory()->create())
            ->get(route('members.edit', $member))
            ->assertOk()
            ->assertSee('2か月目の料金（料金表 ¥11,000）')
            ->assertSee('value="11000"', false);
    }

    public function test_期限切れ後に編集画面で月パスを選び直すと継続割になる(): void
    {
        $member = $this->member();
        $this->addPass($member, PlanType::MONTHLY, '2026-11-01', '2026-12-01'); // 12/1 で期限切れ

        $this->actingAs(Staff::factory()->create())
            ->put(route('members.update', $member), $this->updateData($member, ['plan_type' => 'monthly']))
            ->assertRedirect(route('members.show', $member));

        $this->assertSame(11000, $member->latestPlan()->first()->price_paid);
    }

    public function test_編集画面でプランを変えるときに料金を手で決められる(): void
    {
        $member = $this->member();
        $this->addPass($member, PlanType::FIFTEEN_DAY, '2026-12-01', '2026-12-16');

        $this->actingAs(Staff::factory()->create())
            ->put(route('members.update', $member), $this->updateData($member, ['plan_type' => 'monthly', 'plan_price' => '10000']));

        $latest = $member->latestPlan()->with('plan')->first();
        $this->assertSame(PlanType::MONTHLY, $latest->plan->plan_type);
        $this->assertSame(10000, $latest->price_paid);
    }

    public function test_新規登録で料金を手で決めると確認画面に出て、その料金で登録される(): void
    {
        $this->actingAs(Staff::factory()->admin()->create())
            ->post(route('members.confirm'), [
                'last_name' => '山田',
                'first_name' => '太郎',
                'last_name_kana' => 'ヤマダ',
                'first_name_kana' => 'タロウ',
                'phone' => '09012345678',
                'is_minor' => '0',
                'residence_area' => 'saga_inside',
                'climbing_experience' => 'first_time',
                'agreement' => '1',
                'category' => 'general',
                'registration_fee_paid' => '1',
                'plan_type' => 'monthly',
                'plan_price' => '11000',
            ])
            ->assertOk()
            ->assertSee('¥11,000（手で決めた金額）');

        $this->post(route('members.store'))->assertRedirect();

        $this->assertSame(11000, MemberPlan::latest('id')->first()->price_paid);
    }

    public function test_新規登録で料金を空欄にすると料金表どおり(): void
    {
        $this->actingAs(Staff::factory()->admin()->create())
            ->post(route('members.confirm'), [
                'last_name' => '山田',
                'first_name' => '太郎',
                'last_name_kana' => 'ヤマダ',
                'first_name_kana' => 'タロウ',
                'phone' => '09012345678',
                'is_minor' => '0',
                'residence_area' => 'saga_inside',
                'climbing_experience' => 'first_time',
                'agreement' => '1',
                'category' => 'general',
                'registration_fee_paid' => '1',
                'plan_type' => 'monthly',
                'plan_price' => '',
            ])
            ->assertSee('料金表どおり');

        $this->post(route('members.store'));

        $this->assertSame(12000, MemberPlan::latest('id')->first()->price_paid);
    }

    public function test_管理者が料金プラン画面で2か月目と3か月目以降の料金を変えられる(): void
    {
        $plan = Plan::where('plan_type', PlanType::MONTHLY)->where('price_tier', 'general')->firstOrFail();
        $admin = Staff::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('plans.edit', $plan))
            ->assertOk()
            ->assertSee('2か月目の料金')
            ->assertSee('3か月目以降の料金');

        $this->actingAs($admin)
            ->put(route('plans.update', $plan), [
                'price' => '12500',
                'price_second_month' => '11500',
                'price_from_third_month' => '10500',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $plan->refresh();
        $this->assertSame([12500, 11500, 10500], [$plan->price, $plan->price_second_month, $plan->price_from_third_month]);
    }

    public function test_月パス以外の料金編集画面には継続割の欄が出ない(): void
    {
        $plan = Plan::where('plan_type', PlanType::HALF_YEAR)->where('price_tier', 'general')->firstOrFail();

        $this->actingAs(Staff::factory()->admin()->create())
            ->get(route('plans.edit', $plan))
            ->assertOk()
            ->assertDontSee('2か月目の料金');
    }
}
