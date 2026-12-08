<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $sections = $this->sections();
        $navigationSections = array_diff_key($sections, [
            'seo' => true,
            'email' => true,
            'contact' => true,
            'booking' => true,
            'branding' => true,
            'system' => true,
        ]);
        $activeSection = $request->query('section', 'general');
        abort_unless(array_key_exists($activeSection, $sections) || $activeSection === 'security', 404);

        $savedSettings = Setting::query()->get()->mapWithKeys(
            fn (Setting $setting): array => [$setting->key => $setting->value],
        )->all();
        $settings = [];

        foreach ($sections as $section) {
            foreach ($section['fields'] as $field) {
                if ($field['type'] === 'password') {
                    $settings[$field['key']] = ! empty($savedSettings[$field['key']]);

                    continue;
                }

                $settings[$field['key']] = $savedSettings[$field['key']] ?? $field['default'] ?? '';
            }
        }

        return view('admin.settings', [
            'sections' => $navigationSections,
            'activeSection' => $activeSection,
            'activeSettings' => $sections[$activeSection] ?? [
                'title' => 'Security settings',
                'description' => 'Protect your administrator account with a strong password.',
            ],
            'settings' => $settings,
            'unreadMessages' => ContactMessage::query()->whereNull('read_at')->count(),
        ]);
    }

    public function updateSection(Request $request, string $section): RedirectResponse
    {
        $sections = $this->sections();
        abort_unless(array_key_exists($section, $sections), 404);

        $rules = [];
        foreach ($sections[$section]['fields'] as $field) {
            $rules['settings.'.$field['key']] = $this->validationRules($field);
            if ($field['type'] === 'checkboxes') {
                $rules['settings.'.$field['key'].'.*'] = ['required', 'string', 'in:'.implode(',', array_keys($field['options']))];
            }
        }

        $validated = $request->validate($rules);
        $replacedImages = [];

        DB::transaction(function () use ($request, $section, $sections, $validated, &$replacedImages): void {
            foreach ($sections[$section]['fields'] as $field) {
                $key = $field['key'];
                $value = $validated['settings'][$key] ?? null;

                if ($field['type'] === 'image') {
                    $upload = $request->file('settings.'.$key);
                    if (! $upload instanceof UploadedFile) {
                        continue;
                    }

                    $previousPath = Setting::getValue($key);
                    $value = 'storage/'.$upload->storePublicly('settings', 'public');
                    if (is_string($previousPath) && str_starts_with($previousPath, 'storage/settings/')) {
                        $replacedImages[] = substr($previousPath, strlen('storage/'));
                    }
                }

                if ($field['type'] === 'password') {
                    if (! is_string($value) || $value === '') {
                        continue;
                    }

                    $value = Crypt::encryptString($value);
                }

                if ($field['type'] === 'toggle') {
                    $value = (bool) $value;
                }

                if ($value === null && ! in_array($field['type'], ['image', 'password'], true)) {
                    $value = '';
                }

                if ($field['type'] === 'color') {
                    $value = ltrim($value, '#');
                }

                Setting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $value],
                );
            }
        });

        foreach (array_unique($replacedImages) as $path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()
            ->route('admin.settings.edit', ['section' => $section])
            ->with('success', $sections[$section]['title'].' saved successfully.');
    }

    public function clearCache(): RedirectResponse
    {
        Artisan::call('cache:clear');

        return back()->with('success', 'Application cache cleared successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'confirmed', 'different:current_password'],
        ]);

        $request->user()->forceFill(['password' => $validated['password']])->save();

        return back()->with('success', 'Your password has been updated.');
    }

    /**
     * @return array<string, array{title: string, description: string, icon: string, fields: list<array<string, mixed>>}>
     */
    private function sections(): array
    {
        return [
            'general' => [
                'title' => 'General settings',
                'description' => 'Set the name and signature guests see across your website.',
                'icon' => 'M12 3 14.8 9.2 21 12l-6.2 2.8L12 21l-2.8-6.2L3 12l6.2-2.8L12 3Z',
                'fields' => [
                    ['key' => 'site_name', 'label' => 'Website name', 'type' => 'text', 'required' => true, 'max' => 120, 'default' => config('app.name')],
                    ['key' => 'tagline', 'label' => 'Tagline', 'type' => 'text', 'required' => false, 'max' => 180, 'default' => 'Stay, Relax, Belong'],
                ],
            ],
            'website' => [
                'title' => 'Website settings',
                'description' => 'Fine-tune your public title, description, language, and local time zone.',
                'icon' => 'M3 5h18M5 3v4m14-4v4M4 9h16v11H4zM8 13h3m-3 3h7',
                'fields' => [
                    ['key' => 'site_title', 'label' => 'Website title', 'type' => 'text', 'required' => true, 'max' => 160, 'default' => config('app.name').' | A New Chapter in Hospitality'],
                    ['key' => 'site_description', 'label' => 'Website description', 'type' => 'textarea', 'required' => false, 'max' => 320, 'default' => 'Nova Hospitality — a new place to slow down, feel at home, and make every stay memorable. Discover our vision for thoughtful hospitality in Kawasoti, Nepal.'],
                    ['key' => 'default_language', 'label' => 'Default language', 'type' => 'select', 'required' => true, 'default' => config('app.locale'), 'options' => ['en' => 'English', 'ne' => 'Nepali']],
                    ['key' => 'timezone', 'label' => 'Timezone', 'type' => 'select', 'required' => true, 'default' => config('app.timezone'), 'options' => ['UTC' => 'UTC', 'Asia/Kathmandu' => 'Asia/Kathmandu (Nepal)', 'Asia/Kolkata' => 'Asia/Kolkata (India)', 'Europe/London' => 'Europe/London', 'America/New_York' => 'America/New_York']],
                ],
            ],
            'contact' => [
                'title' => 'Contact settings',
                'description' => 'Keep guest contact details and social profiles current across the site.',
                'icon' => 'M4 5h16v14H4zM4 7l8 6 8-6m-15 9h4m2 0h5',
                'fields' => [
                    ['key' => 'contact_email', 'label' => 'Contact email', 'type' => 'email', 'required' => true, 'max' => 254, 'default' => 'sagarshrestha813@gmail.com'],
                    ['key' => 'contact_phone', 'label' => 'Phone number', 'type' => 'tel', 'required' => true, 'max' => 30, 'default' => '9855016037'],
                    ['key' => 'contact_address', 'label' => 'Address', 'type' => 'textarea', 'required' => true, 'max' => 250, 'default' => 'Kawasoti-7, Nawalparasi East, Nepal'],
                    ['key' => 'social_facebook', 'label' => 'Facebook URL', 'type' => 'url', 'required' => false, 'max' => 2048, 'default' => ''],
                    ['key' => 'social_instagram', 'label' => 'Instagram URL', 'type' => 'url', 'required' => false, 'max' => 2048, 'default' => ''],
                    ['key' => 'social_youtube', 'label' => 'YouTube URL', 'type' => 'url', 'required' => false, 'max' => 2048, 'default' => ''],
                ],
            ],
            'branding' => [
                'title' => 'Branding settings',
                'description' => 'Manage your logo, browser icon, and the colors used throughout the public site.',
                'icon' => 'M12 3 14.8 9.2 21 12l-6.2 2.8L12 21l-2.8-6.2L3 12l6.2-2.8L12 3Zm0 5v8',
                'fields' => [
                    ['key' => 'logo_path', 'label' => 'Website logo', 'type' => 'image', 'required' => false, 'default' => 'images/nova-hospitality-logo.jpg', 'help' => 'JPG, PNG, or WebP · up to 5 MB'],
                    ['key' => 'favicon_path', 'label' => 'Favicon', 'type' => 'image', 'required' => false, 'default' => 'images/nova-hospitality-logo.jpg', 'help' => 'JPG, PNG, or WebP · up to 2 MB', 'max_kb' => 2048],
                    ['key' => 'primary_color', 'label' => 'Primary color', 'type' => 'color', 'required' => true, 'default' => '35ad4e'],
                    ['key' => 'secondary_color', 'label' => 'Secondary color', 'type' => 'color', 'required' => true, 'default' => '20231f'],
                ],
            ],
            'seo' => [
                'title' => 'SEO settings',
                'description' => 'Control search snippets and your optional Google Analytics measurement ID.',
                'icon' => 'M10 14 21 3m-7 0h7v7M21 14v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h6',
                'fields' => [
                    ['key' => 'meta_title', 'label' => 'Meta title', 'type' => 'text', 'required' => true, 'max' => 160, 'default' => config('app.name').' — A New Chapter in Hospitality'],
                    ['key' => 'meta_description', 'label' => 'Meta description', 'type' => 'textarea', 'required' => false, 'max' => 320, 'default' => 'Nova Hospitality — a new place to slow down, feel at home, and make every stay memorable. Discover our vision for thoughtful hospitality in Kawasoti, Nepal.'],
                    ['key' => 'meta_keywords', 'label' => 'Keywords', 'type' => 'text', 'required' => false, 'max' => 500, 'default' => ''],
                    ['key' => 'google_analytics_id', 'label' => 'Google Analytics measurement ID', 'type' => 'text', 'required' => false, 'max' => 40, 'default' => '', 'pattern' => '^(G-[A-Z0-9]+|UA-[0-9]+-[0-9]+)$', 'help' => 'Use a measurement ID such as G-XXXXXXXXXX.'],
                ],
            ],
            'email' => [
                'title' => 'Email settings',
                'description' => 'Configure SMTP delivery and the sender details used for outgoing messages.',
                'icon' => 'M3 5h18v14H3zM3 7l9 6 9-6m-9 6v6',
                'fields' => [
                    ['key' => 'smtp_host', 'label' => 'SMTP host', 'type' => 'text', 'required' => false, 'max' => 255, 'default' => ''],
                    ['key' => 'smtp_port', 'label' => 'SMTP port', 'type' => 'number', 'required' => false, 'min' => 1, 'max' => 65535, 'default' => '587'],
                    ['key' => 'smtp_username', 'label' => 'SMTP username', 'type' => 'text', 'required' => false, 'max' => 255, 'default' => ''],
                    ['key' => 'smtp_password', 'label' => 'SMTP password', 'type' => 'password', 'required' => false, 'max' => 500, 'default' => ''],
                    ['key' => 'smtp_encryption', 'label' => 'Encryption', 'type' => 'select', 'required' => true, 'default' => 'tls', 'options' => ['tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'None']],
                    ['key' => 'sender_name', 'label' => 'Sender name', 'type' => 'text', 'required' => false, 'max' => 120, 'default' => config('app.name')],
                    ['key' => 'sender_email', 'label' => 'Sender email', 'type' => 'email', 'required' => false, 'max' => 254, 'default' => ''],
                ],
            ],
            'booking' => [
                'title' => 'Booking settings',
                'description' => 'Set booking availability and the rules guests must follow.',
                'icon' => 'M4 5h16v16H4zM8 3v4m8-4v4M4 9h16m-11 5h2m3 0h2m-7 4h2',
                'fields' => [
                    ['key' => 'booking_status', 'label' => 'Booking status', 'type' => 'select', 'required' => true, 'default' => 'open', 'options' => ['open' => 'Accepting bookings', 'paused' => 'Temporarily paused', 'closed' => 'Closed']],
                    ['key' => 'booking_min_nights', 'label' => 'Minimum stay (nights)', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 30, 'default' => 1],
                    ['key' => 'booking_max_guests', 'label' => 'Maximum guests per booking', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 10, 'default' => 10],
                    ['key' => 'cancellation_policy', 'label' => 'Cancellation policy', 'type' => 'textarea', 'required' => false, 'max' => 1000, 'default' => 'Contact Nova Hospitality directly to discuss changes or cancellations.'],
                ],
            ],
            'payment' => [
                'title' => 'Payment settings',
                'description' => 'Choose the payment preferences offered on booking requests. This site records preferences and does not charge guests online.',
                'icon' => 'M3 6h18v12H3zM3 10h18m-14 4h4m5 0h2',
                'fields' => [
                    ['key' => 'payment_methods', 'label' => 'Available payment methods', 'type' => 'checkboxes', 'required' => true, 'default' => ['Pay at hotel', 'eSewa', 'Khalti'], 'options' => ['Pay at hotel' => 'Pay at hotel', 'eSewa' => 'eSewa', 'Khalti' => 'Khalti']],
                    ['key' => 'esewa_merchant_id', 'label' => 'eSewa merchant ID', 'type' => 'text', 'required' => false, 'max' => 120, 'default' => ''],
                    ['key' => 'khalti_public_key', 'label' => 'Khalti public key', 'type' => 'text', 'required' => false, 'max' => 255, 'default' => ''],
                ],
            ],
            'system' => [
                'title' => 'System settings',
                'description' => 'Manage site availability and clear the application cache when needed.',
                'icon' => 'M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM4 4l2 2m14-2-2 2',
                'fields' => [
                    ['key' => 'maintenance_mode', 'label' => 'Maintenance mode', 'type' => 'toggle', 'required' => true, 'default' => false, 'help' => 'When enabled, public pages show a maintenance notice. Admin pages remain available.'],
                    ['key' => 'admin_items_per_page', 'label' => 'Admin items per page', 'type' => 'select', 'required' => true, 'default' => '15', 'options' => ['10' => '10 items', '15' => '15 items', '20' => '20 items', '50' => '50 items']],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $field
     * @return list<string>
     */
    private function validationRules(array $field): array
    {
        $required = $field['required'] ? 'required' : 'nullable';

        return match ($field['type']) {
            'text' => [$required, 'string', 'max:'.$field['max'], ...($field['pattern'] ?? null ? ['regex:/'.$field['pattern'].'/i'] : [])],
            'textarea' => [$required, 'string', 'max:'.$field['max']],
            'email' => [$required, 'email', 'max:'.$field['max']],
            'tel' => [$required, 'string', 'max:'.$field['max'], 'regex:/^[0-9+\s()-]+$/'],
            'url' => [$required, 'url:http,https', 'max:'.$field['max']],
            'select' => [$required, 'string', 'in:'.implode(',', array_keys($field['options']))],
            'color' => [$required, 'regex:/^#?[A-Fa-f0-9]{6}$/'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.($field['max_kb'] ?? 5120)],
            'password' => ['nullable', 'string', 'max:'.$field['max']],
            'number' => [$required, 'integer', 'min:'.$field['min'], 'max:'.$field['max']],
            'checkboxes' => [$required, 'array', 'min:1'],
            'toggle' => ['required', 'boolean'],
            default => ['prohibited'],
        };
    }
}
