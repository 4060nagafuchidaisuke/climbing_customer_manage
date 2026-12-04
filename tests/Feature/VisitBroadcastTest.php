<?php

namespace Tests\Feature;

use App\Events\CheckedIn;
use App\Events\CheckedOut;
use App\Models\Member;
use App\Models\Staff;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// 入退店のお知らせ（Reverb）は、ログイン中のスタッフだけが聞ける非公開チャンネルに、来店記録の id だけを流す
class VisitBroadcastTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // チャンネルの認可を確かめるため、Reverb の設定を入れる（実際には接続しない）
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => '1',
        ]);

        // テストは null の接続で起動しているので、Reverb の接続にもチャンネルの認可を登録し直す
        require base_path('routes/channels.php');
    }

    private function visit(): Visit
    {
        return Visit::create([
            'member_id' => Member::factory()->create()->id,
            'check_in_at' => now(),
            'visit_type' => 'member',
            'visit_source' => 'barcode',
        ]);
    }

    public function test_入店と退店は同じ非公開チャンネルに送る(): void
    {
        $visit = $this->visit();

        foreach ([new CheckedIn($visit), new CheckedOut($visit)] as $event) {
            $channels = $event->broadcastOn();
            $this->assertCount(1, $channels);
            $this->assertSame('private-visits', $channels[0]->name);
        }
    }

    public function test_流すのは来店記録のidだけ(): void
    {
        $visit = $this->visit();

        $this->assertSame(['visit_id' => $visit->id], (new CheckedIn($visit))->broadcastWith());
        $this->assertSame(['visit_id' => $visit->id], (new CheckedOut($visit))->broadcastWith());
    }

    public function test_ログイン中のスタッフはチャンネルを聞ける(): void
    {
        $this->actingAs(Staff::factory()->create())
            ->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-visits'])
            ->assertOk()
            ->assertJsonStructure(['auth']);
    }

    public function test_ログインしていない人はチャンネルを聞けない(): void
    {
        $this->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-visits'])
            ->assertForbidden();
    }

    public function test_ダッシュボードは非公開チャンネルを聞く(): void
    {
        $this->actingAs(Staff::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee("window.Echo.private('visits')", false)
            ->assertDontSee("window.Echo.channel('visits')", false);
    }
}
