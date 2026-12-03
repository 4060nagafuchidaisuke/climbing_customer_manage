<?php

namespace Tests\Feature;

use App\Enums\MemberCategory;
use App\Enums\PlanStatus;
use App\Enums\PlanType;
use App\Models\Member;
use App\Models\MemberPlan;
use App\Models\Plan;
use App\Models\Staff;
use App\Services\SalesReportService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// プランを乗り換えても前のプランの売上は残る。入力ミスのときだけ取り消して売上から外す
class PlanChangeSalesTest extends TestCase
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

    // 12/1 に月パス（¥12,000）を買った一般の会員
    private function memberWithMonthly(): Member
    {
        $member = Member::factory()->create(['category' => MemberCategory::GENERAL, 'registration_fee_paid' => true]);
        $plan = Plan::where('plan_type', PlanType::MONTHLY)->where('price_tier', 'general')->firstOrFail();

        MemberPlan::factory()->create([
            'member_id' => $member->id,
            'plan_id' => $plan->id,
            'price_paid' => 12000,
            'paid_at' => '2026-12-01 10:00:00',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'cancelled_at' => null,
        ]);

        return $member;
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
            'category' => 'general',
            'registration_fee_paid' => '1',
            'plan_type' => 'half_year',
        ], $overrides);
    }

    private function totalOn(string $date): int
    {
        return (int) app(SalesReportService::class)->summary($date, $date)->total;
    }

    public function test_乗り換えても前のプランの売上は残る(): void
    {
        $member = $this->memberWithMonthly();

        $this->actingAs(Staff::factory()->create())
            ->put(route('members.update', $member), $this->updateData($member))
            ->assertRedirect(route('members.show', $member));

        $old = $member->memberPlans()->oldest('id')->first();
        $this->assertSame(PlanStatus::CANCELLED, $old->status);
        $this->assertNull($old->voided_at);

        $this->assertSame(12000, $this->totalOn('2026-12-01')); // 前のプランの支払日
        $this->assertSame(58000, $this->totalOn('2026-12-10')); // 半年パスは今日
        $this->assertCount(1, app(SalesReportService::class)->details(date: '2026-12-01'));
    }

    public function test_入力ミスにチェックすると前のプランは売上から外れる(): void
    {
        $member = $this->memberWithMonthly();

        $this->actingAs(Staff::factory()->create())
            ->put(route('members.update', $member), $this->updateData($member, ['void_current_plan' => '1']));

        $old = $member->memberPlans()->oldest('id')->first();
        $this->assertSame(PlanStatus::VOIDED, $old->status);
        $this->assertNotNull($old->cancelled_at);

        $this->assertSame(0, $this->totalOn('2026-12-01'));
        $this->assertCount(0, app(SalesReportService::class)->details(date: '2026-12-01'));
        $this->assertSame(58000, $this->totalOn('2026-12-10'));
    }

    public function test_プランを変えないときはチェックしても何も取り消さない(): void
    {
        $member = $this->memberWithMonthly();

        $this->actingAs(Staff::factory()->create())
            ->put(route('members.update', $member), $this->updateData($member, ['plan_type' => 'monthly', 'void_current_plan' => '1']));

        $this->assertSame(1, $member->memberPlans()->count());
        $this->assertNull($member->memberPlans()->first()->voided_at);
        $this->assertSame(12000, $this->totalOn('2026-12-01'));
    }

    public function test_編集画面に入力ミスのチェック欄が出る(): void
    {
        $member = $this->memberWithMonthly();

        $this->actingAs(Staff::factory()->create())
            ->get(route('members.edit', $member))
            ->assertOk()
            ->assertSee('name="void_current_plan"', false)
            ->assertSee('今のプラン（月パス・¥12,000）は入力ミスなので取り消す');
    }

    public function test_会員詳細に乗り換え済みと取り消しが日本語で出る(): void
    {
        $member = $this->memberWithMonthly();
        $staff = Staff::factory()->create();

        $this->actingAs($staff)->put(route('members.update', $member), $this->updateData($member));
        $this->actingAs($staff)->put(route('members.update', $member), $this->updateData($member, ['plan_type' => '15_day', 'void_current_plan' => '1']));

        $this->actingAs($staff)
            ->get(route('members.show', $member))
            ->assertOk()
            ->assertSee('乗り換え済み')
            ->assertSee('取り消し（入力ミス）')
            ->assertSee('取り消し・売上に入りません');
    }

    public function test_売上の明細に乗り換え済みの印が出る(): void
    {
        $member = $this->memberWithMonthly();
        $admin = Staff::factory()->admin()->create();

        $this->actingAs($admin)->put(route('members.update', $member), $this->updateData($member));

        $this->actingAs($admin)
            ->get(route('sales.details', ['date' => '2026-12-01']))
            ->assertOk()
            ->assertSee('乗り換え済み');
    }
}
