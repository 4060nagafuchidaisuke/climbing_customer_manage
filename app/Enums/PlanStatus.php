<?php

namespace App\Enums;

enum PlanStatus: string
{
    // 契約状態を型に指定
    case ACTIVE = 'active';
    case EXPIRED = 'expired';
    case CANCELLED = 'cancelled'; // 乗り換えで使えなくなった（売上には入る）
    case VOIDED = 'voided';       // 入力ミスで取り消した（売上から外す）

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => '継続中',
            self::EXPIRED => '期限切れ',
            self::CANCELLED => '乗り換え済み',
            self::VOIDED => '取り消し（入力ミス）',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public function isEnded(): bool
    {
        return match ($this) {
            self::EXPIRED,
            self::CANCELLED,
            self::VOIDED => true,

            self::ACTIVE => false,
        };
    }
}
