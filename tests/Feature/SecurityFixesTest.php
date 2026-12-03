<?php

namespace Tests\Feature;

use App\Enums\MemberCategory;
use App\Enums\PlanStatus;
use App\Enums\PlanType;
use App\Enums\StaffRole;
use App\Models\Member;
use App\Models\MemberPlan;
use App\Models\Plan;
use App\Models\Staff;
use App\Models\Visit;
use App\Services\MemberPlanService;
use App\Services\SalesReportService;
use Database\Seeders\PlanSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

// 本番前の点検（2026-12）で見つかった問題の修正
class SecurityFixesTest extends TestCase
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

    private function guestData(): array
    {
        return [
            'last_name' => '山田',
            'first_name' => '太郎',
            'last_name_kana' => 'ヤマダ',
            'first_name_kana' => 'タロウ',
            'phone' => '09012345678',
            'is_minor' => '0',
            'residence_area' => 'saga_inside',
            'climbing_experience' => 'first_time',
            'agreement' => '1',
        ];
    }

    private function generalMember(): Member
    {
        return Member::factory()->create(['category' => MemberCategory::GENERAL, 'registration_fee_paid' => true]);
    }

    private function addPlan(Member $member, PlanType $type, string $start, ?string $end, array $overrides = []): MemberPlan
    {
        $plan = Plan::where('plan_type', $type)->where('price_tier', 'general')->firstOrFail();

        return MemberPlan::factory()->create(array_merge([
            'member_id' => $member->id,
            'plan_id' => $plan->id,
            'price_paid' => $plan->price,
            'paid_at' => $start.' 10:00:00',
            'start_date' => $start,
            'end_date' => $end,
            'cancelled_at' => null,
        ], $overrides));
    }

    // ── ゲスト登録 ──────────────────────────────

    public function test_q_rからフォームを開かずに確認や登録へ直接送っても会員は作られない(): void
    {
        $this->post(route('register.guest.confirm'), $this->guestData())
            ->assertRedirect(route('register.guest.expired'));

        $this->withSession(['guest_member' => $this->guestData()])
            ->post(route('register.guest.store'))
            ->assertRedirect(route('register.guest.expired'));

        $this->assertSame(0, Member::count());
    }

    public function test_q_rからフォームを開けば確認から登録まで進める(): void
    {
        $this->get(URL::signedRoute('register.guest.form'))->assertOk();

        $this->post(route('register.guest.confirm'), $this->guestData())->assertOk();
        $this->post(route('register.guest.store'))->assertRedirect(route('register.guest.complete'));

        $this->assertSame(1, Member::count());
    }

    public function test_確認画面の修正するリンクは送られてきた値を使わない(): void
    {
        $this->get(URL::signedRoute('register.guest.form'));

        $this->post(route('register.guest.confirm'), $this->guestData() + ['signed_url' => 'javascript:alert(1)'])
            ->assertOk()
            ->assertDontSee('javascript:alert(1)', false)
            ->assertSee('/register/guest?signature=', false);
    }

    public function test_ゲスト登録は短時間に送りすぎると止まる(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->get(route('register.guest.expired'))->assertOk();
        }

        $this->get(route('register.guest.expired'))->assertStatus(429);
    }

    // ── スタッフ管理 ──────────────────────────────

    public function test_管理者が1人だけでも自分の名前は直せる(): void
    {
        Staff::query()->delete();
        $admin = Staff::factory()->admin()->create(['name' => '旧名']);

        $this->actingAs($admin)
            ->put(route('staffs.update', $admin), [
                'name' => '新しい名前',
                'role' => StaffRole::ADMIN->value,
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('error');

        $this->assertSame('新しい名前', $admin->fresh()->name);
    }

    public function test_最後の管理者は降格できない(): void
    {
        Staff::query()->delete();
        $admin = Staff::factory()->admin()->create();
        $other = Staff::factory()->admin()->inactive()->create(); // 無効の管理者は数えない

        $this->actingAs($admin)
            ->put(route('staffs.update', $admin), [
                'name' => $admin->name,
                'role' => StaffRole::STAFF->value,
                'is_active' => '1',
            ]);

        $this->assertSame(StaffRole::ADMIN, $admin->fresh()->role);
        $this->assertNotNull($other);
    }

    // ── 受付 ──────────────────────────────

    public function test_reverbが止まっていても入店はエラーにならない(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test',
            'broadcasting.connections.reverb.secret' => 'test',
            'broadcasting.connections.reverb.app_id' => '1',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => 1, // 誰も待っていないポート
            'broadcasting.connections.reverb.options.scheme' => 'http',
        ]);
        $member = $this->generalMember();

        $this->actingAs(Staff::factory()->create())
            ->from(route('checkin.index'))
            ->post(route('checkin.process'), ['barcode' => $member->member_code])
            ->assertSessionHas('result_status', 'checkin')
            ->assertSessionMissing('checkin_error');

        $this->assertSame(1, Visit::count());
    }

    public function test_入店の結果に今のプランが出る(): void
    {
        $member = $this->generalMember();
        $this->addPlan($member, PlanType::MONTHLY, '2026-12-01', '2026-12-31');

        $this->actingAs(Staff::factory()->create())
            ->from(route('checkin.index'))
            ->post(route('checkin.process'), ['barcode' => $member->member_code])
            ->assertSessionHas('result_plan', PlanType::MONTHLY->label());
    }

    // ── 会員・プラン ──────────────────────────────

    public function test_編集でほかの会員と同じメールにするとエラーで止まる(): void
    {
        Member::factory()->create(['email' => 'taken@example.com']);
        $member = $this->generalMember();

        $this->actingAs(Staff::factory()->create())
            ->put(route('members.update', $member), [
                'member_code' => $member->member_code,
                'last_name' => $member->last_name,
                'first_name' => '太郎',
                'last_name_kana' => 'ヤマダ',
                'first_name_kana' => 'タロウ',
                'phone' => '09012345678',
                'is_minor' => '0',
                'residence_area' => 'saga_inside',
                'climbing_experience' => 'first_time',
                'email' => 'taken@example.com',
                'contact_type' => 'email',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_継続を続けて押しても2回目は登録されない(): void
    {
        $member = $this->generalMember();
        $this->addPlan($member, PlanType::MONTHLY, '2026-11-16', '2026-12-16');
        $service = app(MemberPlanService::class);

        $service->renew($member);

        $this->expectException(DomainException::class);
        try {
            $service->renew($member);
        } finally {
            $this->assertSame(2, $member->memberPlans()->count());
        }
    }

    public function test_少し時間をおけばもう一度継続できる(): void
    {
        $member = $this->generalMember();
        $this->addPlan($member, PlanType::MONTHLY, '2026-11-16', '2026-12-16');
        $service = app(MemberPlanService::class);

        $service->renew($member);
        Carbon::setTestNow(now()->addSeconds(MemberPlanService::DOUBLE_SUBMIT_SECONDS + 1));
        $service->renew($member);

        $this->assertSame(3, $member->memberPlans()->count());
    }

    public function test_入力ミスの取り消しは最新の1件だけで先払いの継続分は売上に残る(): void
    {
        $member = $this->generalMember();
        $current = $this->addPlan($member, PlanType::MONTHLY, '2026-11-16', '2026-12-16');
        $prepaid = $this->addPlan($member, PlanType::MONTHLY, '2026-12-17', '2027-01-16', ['paid_at' => '2026-12-05 10:00:00']);

        app(MemberPlanService::class)->change($member, PlanType::HALF_YEAR, voidCurrent: true);

        $this->assertSame(PlanStatus::VOIDED, $prepaid->fresh()->status);
        $this->assertSame(PlanStatus::CANCELLED, $current->fresh()->status);
        $this->assertSame((int) $current->price_paid, (int) app(SalesReportService::class)->summary('2026-11-16', '2026-11-16')->total);
    }

    public function test_1日利用は使った当日だけ今のプランになる(): void
    {
        $member = $this->generalMember();
        $yesterday = $this->addPlan($member, PlanType::ONE_DAY, '2026-12-09', null);

        $this->assertSame(PlanStatus::EXPIRED, $yesterday->fresh()->status);
        $this->assertNull($member->fresh()->activePlan);

        $today = $this->addPlan($member, PlanType::ONE_DAY, '2026-12-10', null);
        $this->assertSame(PlanStatus::ACTIVE, $today->fresh()->status);
        $this->assertSame($today->id, $member->fresh()->activePlan->id);
    }

    public function test_昨日1日利用した人が今日も1日利用を選ぶと新しく登録される(): void
    {
        $member = $this->generalMember();
        $this->addPlan($member, PlanType::ONE_DAY, '2026-12-09', null);

        app(MemberPlanService::class)->change($member, PlanType::ONE_DAY);

        $this->assertSame(2, $member->memberPlans()->count());
        $this->assertSame(2, $member->memberPlans()->whereNull('cancelled_at')->count()); // 昨日の分は期限切れなので解約しない
    }
}
