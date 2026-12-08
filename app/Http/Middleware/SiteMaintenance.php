<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use DateTimeZone;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SiteMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = Setting::query()->whereIn('key', ['default_language', 'timezone', 'maintenance_mode'])->get()->mapWithKeys(
            fn (Setting $setting): array => [$setting->key => $setting->value],
        );
        $language = $settings->get('default_language');
        if (is_string($language) && in_array($language, ['en', 'ne'], true)) {
            app()->setLocale($language);
        }

        $timezone = $settings->get('timezone');
        if (is_string($timezone) && in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            config(['app.timezone' => $timezone]);
            date_default_timezone_set($timezone);
        }

        if ($settings->get('maintenance_mode', false) && ! $request->user()?->is_admin) {
            return response()->view('pages.maintenance', status: Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $next($request);
    }
}
