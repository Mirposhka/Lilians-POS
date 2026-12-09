<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        AliasLoader::getInstance(Facade::defaultAliases()->all())->register();

        view()->composer(['layouts.master', 'layouts.auth', 'auth.login'], function ($view) {
            $setting = Schema::hasTable('settings') ? Setting::first() : null;

            $view->with('setting', $setting ?? new Setting([
                'company_name' => config('app.name', 'Lilians POS'),
                'address' => '',
                'phone' => '',
                'receipt_type' => 1,
                'discount' => 0,
                'logo_path' => '/img/logo.png',
                'member_card_path' => '/img/member.png',
            ]));
        });
    }

    public function boot(): void
    {
        //
    }
}
