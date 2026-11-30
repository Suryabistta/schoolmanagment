<?php

namespace App\Enums;

enum InquiryStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case UnderReview = 'under_review';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => __('New'),
            self::Contacted => __('Contacted'),
            self::UnderReview => __('Under review'),
            self::Closed => __('Closed'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::New => 'bg-blue-50 text-blue-800',
            self::Contacted => 'bg-amber-50 text-amber-800',
            self::UnderReview => 'bg-violet-50 text-violet-800',
            self::Closed => 'bg-slate-100 text-slate-600',
        };
    }
}
