<?php

declare(strict_types=1);

namespace App\Modules\Review\Enums;

/**
 * A product review's moderation state (decision D11). Only approved reviews are shown.
 */
enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting approval',
            self::Approved => 'Published',
            self::Rejected => 'Not published',
        };
    }
}
