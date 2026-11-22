<?php

namespace App\Enums;

enum ProductStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Scheduled = 'scheduled';
    case Archived = 'archived';

    public function label(): string
    {
        return __('status.product.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'stone',
            self::Published => 'emerald',
            self::Scheduled => 'amber',
            self::Archived => 'red',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
