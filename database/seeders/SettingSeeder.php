<?php

namespace Database\Seeders;

use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Services\SettingService;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(SettingService $settings): void
    {
        $settings->setMany([
            'site.name' => 'Brada',
            'site.tagline' => 'Considered clothing, made to last.',
            'site.tagline_ar' => 'ملابس مدروسة، مصنوعة لتدوم.',
            'site.email' => 'hello@brada.store',
            'site.phone' => '+962 7 9000 0000',
            'site.whatsapp' => '+962 7 9000 0000',
            'site.address' => '12 Rainbow Street, Jabal Amman, Amman',
            'site.installed' => true,
            'site.announcement_enabled' => true,
            'site.announcement_text' => 'Free delivery on orders over JOD 50 — use code WELCOME10 for 10% off',
            'site.announcement_text_ar' => 'توصيل مجاني للطلبات فوق 50 ديناراً — استخدم الكود WELCOME10 لخصم 10%',
            'site.announcement_link' => '/shop',
            'theme.published_at' => now()->toDateTimeString(),
            'orders.number_prefix' => 'BRD',
            'tax.rate' => 0,
            'shipping.free_over' => 50,
            'shipping.default_cost' => 3.5,
            'shipping.delivery_time' => '1–3 working days',
            'payments.cod_enabled' => true,
            'payments.bank_enabled' => true,
            'payments.bank_details' => "Bank: Jordan Kuwait Bank\nAccount name: Brada Trading\nIBAN: JO00 0000 0000 0000 0000 0000 0000",
        ]);

        if (ShippingZone::count() === 0) {
            $amman = ShippingZone::create([
                'name' => 'Amman & Central',
                'governorates' => ['Amman', 'Zarqa', 'Balqa', 'Madaba'],
                'is_active' => true,
                'position' => 0,
            ]);

            ShippingRate::create([
                'shipping_zone_id' => $amman->id,
                'name' => 'Standard delivery',
                'type' => 'flat',
                'amount' => 3.5,
                'free_over' => 50,
                'delivery_time' => '1–2 working days',
                'is_active' => true,
            ]);

            ShippingRate::create([
                'shipping_zone_id' => $amman->id,
                'name' => 'Same-day (orders before 1pm)',
                'type' => 'flat',
                'amount' => 6,
                'delivery_time' => 'Today',
                'is_active' => true,
            ]);

            $north = ShippingZone::create([
                'name' => 'North',
                'governorates' => ['Irbid', 'Jerash', 'Ajloun', 'Mafraq'],
                'is_active' => true,
                'position' => 1,
            ]);

            ShippingRate::create([
                'shipping_zone_id' => $north->id,
                'name' => 'Standard delivery',
                'type' => 'flat',
                'amount' => 4.5,
                'free_over' => 60,
                'delivery_time' => '2–3 working days',
                'is_active' => true,
            ]);

            $south = ShippingZone::create([
                'name' => 'South',
                'governorates' => ['Karak', 'Tafilah', 'Maan', 'Aqaba'],
                'is_active' => true,
                'position' => 2,
            ]);

            ShippingRate::create([
                'shipping_zone_id' => $south->id,
                'name' => 'Standard delivery',
                'type' => 'flat',
                'amount' => 5.5,
                'free_over' => 70,
                'delivery_time' => '2–4 working days',
                'is_active' => true,
            ]);
        }
    }
}
