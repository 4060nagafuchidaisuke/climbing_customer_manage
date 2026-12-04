<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Staff;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// 本番前の点検（2026-12）の小さな改善
class SmallFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_退店済みの来店はもう一度退店しても時刻が変わらない(): void
    {
        $checkedOutAt = Carbon::parse('2026-12-04 12:00:00');
        $visit = Visit::create([
            'member_id' => Member::factory()->create()->id,
            'check_in_at' => '2026-12-04 10:00:00',
            'check_out_at' => $checkedOutAt,
            'visit_type' => 'member',
            'visit_source' => 'barcode',
        ]);

        $this->actingAs(Staff::factory()->create())
            ->patch(route('visits.checkout', $visit))
            ->assertSessionHas('error');

        $this->assertTrue($visit->fresh()->check_out_at->equalTo($checkedOutAt));
    }

    public function test_会員の削除ルートはない(): void
    {
        $member = Member::factory()->create();

        $this->actingAs(Staff::factory()->admin()->create())
            ->delete('/members/'.$member->id)
            ->assertStatus(405);

        $this->assertModelExists($member);
    }

    public function test_新規登録の確認画面の_ur_lはスラッシュ区切り(): void
    {
        $this->assertSame(url('/members/confirm'), route('members.confirm'));
    }

    public function test_売上画面におかしな条件を渡しても500にならない(): void
    {
        $admin = Staff::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('sales.details', ['plan_type' => 'no_such_plan']))
            ->assertSessionHasErrors('plan_type');

        $this->actingAs($admin)
            ->get(route('sales.index', ['from' => ['x'], 'to' => '2026-12-01']))
            ->assertSessionHasErrors('from');

        $this->actingAs($admin)
            ->get(route('sales.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk();
    }
}
