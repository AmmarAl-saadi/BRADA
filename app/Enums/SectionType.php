<?php

namespace App\Enums;

enum SectionType: string
{
    case Hero = 'hero';
    case Lookbook = 'lookbook';
    case FootwearWheel = 'footwear_wheel';
    case CategoryTiles = 'category_tiles';
    case NewArrivals = 'new_arrivals';
    case Rack = 'rack';
    case BestSellers = 'best_sellers';
    case Promo = 'promo';
    case FeaturedCollection = 'featured_collection';
    case Story = 'story';
    case Testimonials = 'testimonials';
    case Gallery = 'gallery';
    case Newsletter = 'newsletter';

    public function label(): string
    {
        return __('homepage.sections.'.$this->value);
    }

    public function view(): string
    {
        return 'store.sections.'.$this->value;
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
