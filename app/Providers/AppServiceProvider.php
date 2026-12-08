<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function ($view): void {
            $publicKeys = [
                'site_name',
                'tagline',
                'site_title',
                'site_description',
                'default_language',
                'contact_email',
                'contact_phone',
                'contact_address',
                'social_facebook',
                'social_instagram',
                'social_youtube',
                'logo_path',
                'favicon_path',
                'primary_color',
                'secondary_color',
                'meta_title',
                'meta_description',
                'meta_keywords',
                'google_analytics_id',
            ];
            $settings = Setting::query()->whereIn('key', $publicKeys)->get()->mapWithKeys(
                fn (Setting $setting): array => [$setting->key => $setting->value],
            )->all();

            $view->with('siteSettings', $settings);
        });
    }
}
