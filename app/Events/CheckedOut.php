<?php

namespace App\Events;

use App\Models\Visit;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CheckedOut implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public Visit $visit)
    {
        //
    }

    /**
     * ログイン中のスタッフだけが聞ける非公開チャンネルに送る（routes/channels.php で認可）
     *
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('visits'),
        ];
    }

    /**
     * 送る中身は来店記録の id だけ（ダッシュボードは受け取ったら再読み込みするだけなので、会員の情報は流さない）
     *
     * @return array<string, int>
     */
    public function broadcastWith(): array
    {
        return ['visit_id' => $this->visit->id];
    }
}
