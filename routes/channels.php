<?php

use App\Models\Staff;
use Illuminate\Support\Facades\Broadcast;

// 入退店のお知らせ（CheckedIn / CheckedOut）。ログイン中の有効なスタッフだけが聞ける
Broadcast::channel('visits', function (Staff $staff) {
    return $staff->is_active;
});
