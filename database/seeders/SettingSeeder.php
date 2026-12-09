<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::query()->updateOrCreate(
            ['id' => 1],
            [
                'company_name' => 'Lilians POS',
                'address' => '123 Main Street',
                'phone' => '081234779987',
                'receipt_type' => 1,
                'discount' => 5,
                'logo_path' => '/img/logo.png',
                'member_card_path' => '/img/member.png',
            ]
        );
    }
}
