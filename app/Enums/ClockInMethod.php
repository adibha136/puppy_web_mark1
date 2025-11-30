<?php

namespace App\Enums;

enum ClockInMethod: string
{
    case Web = 'web';
    case Mobile = 'mobile';
    case Desktop = 'desktop';
    case QrScan = 'qr_scan';

    public function label(): string
    {
        return match ($this) {
            self::Web => __('app.web'),
            self::Mobile => __('app.mobile_app'),
            self::Desktop => __('app.desktop'),
            self::QrScan => __('app.qr_scan'),
        };
    }

    public static function all(): array
    {
        return array_map(fn($case) => $case->value, self::cases());
    }
}
