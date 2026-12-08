<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_settings_navigation_hides_removed_sections_and_preserves_security_settings(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('General settings')
            ->assertSee('Website settings')
            ->assertDontSee('Contact settings')
            ->assertDontSee('Branding settings')
            ->assertDontSee('SEO settings')
            ->assertDontSee('Email settings')
            ->assertDontSee('Booking settings')
            ->assertDontSee(route('admin.settings.edit', ['section' => 'seo']), false)
            ->assertDontSee(route('admin.settings.edit', ['section' => 'email']), false)
            ->assertDontSee(route('admin.settings.edit', ['section' => 'contact']), false)
            ->assertDontSee(route('admin.settings.edit', ['section' => 'booking']), false)
            ->assertDontSee(route('admin.settings.edit', ['section' => 'branding']), false)
            ->assertSee('Payment settings')
            ->assertDontSee('System settings')
            ->assertDontSee(route('admin.settings.edit', ['section' => 'system']), false)
            ->assertSee(route('admin.settings.edit', ['section' => 'security']), false);

        $this->get(route('admin.settings.edit', ['section' => 'security']))
            ->assertOk()
            ->assertSee('Change password')
            ->assertSee('data-password-toggle', false);
    }

    public function test_admin_saves_contact_details_that_are_reflected_on_the_public_contact_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $settings = [
            'contact_email' => 'stay@example.com',
            'contact_phone' => '+977 9800000000',
            'contact_address' => 'Lakeside, Pokhara',
            'social_facebook' => 'https://facebook.com/nova-hospitality',
            'social_instagram' => '',
            'social_youtube' => '',
        ];

        $this->actingAs($admin)
            ->put(route('admin.settings.section.update', ['section' => 'contact']), ['settings' => $settings])
            ->assertRedirect(route('admin.settings.edit', ['section' => 'contact']))
            ->assertSessionHas('success');

        $this->assertSame('stay@example.com', Setting::getValue('contact_email'));
        $this->assertSame('+977 9800000000', Setting::getValue('contact_phone'));
        $this->assertSame('Lakeside, Pokhara', Setting::getValue('contact_address'));

        $this->get(route('pages.contact'))
            ->assertOk()
            ->assertSee('stay@example.com')
            ->assertSee('+977 9800000000')
            ->assertSee('Lakeside, Pokhara')
            ->assertSee('href="https://facebook.com/nova-hospitality"', false);
    }

    public function test_contact_settings_reject_non_web_social_links_without_saving_them(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->put(route('admin.settings.section.update', ['section' => 'contact']), [
                'settings' => [
                    'contact_email' => 'stay@example.com',
                    'contact_phone' => '+977 9800000000',
                    'contact_address' => 'Lakeside, Pokhara',
                    'social_facebook' => 'javascript:alert(1)',
                    'social_instagram' => '',
                    'social_youtube' => '',
                ],
            ])
            ->assertSessionHasErrors(['settings.social_facebook']);

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_smtp_password_is_encrypted_and_never_rendered_back_to_the_form(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $password = 'smtp-secret-value';

        $this->actingAs($admin)
            ->put(route('admin.settings.section.update', ['section' => 'email']), [
                'settings' => [
                    'smtp_host' => 'smtp.example.com',
                    'smtp_port' => '587',
                    'smtp_username' => 'mailer@example.com',
                    'smtp_password' => $password,
                    'smtp_encryption' => 'tls',
                    'sender_name' => 'Nova Hospitality',
                    'sender_email' => 'mailer@example.com',
                ],
            ])
            ->assertRedirect(route('admin.settings.edit', ['section' => 'email']))
            ->assertSessionHas('success');

        $encryptedPassword = Setting::query()->where('key', 'smtp_password')->firstOrFail()->getRawOriginal('value');
        $this->assertNotSame($password, $encryptedPassword);
        $this->assertSame($password, Crypt::decryptString(Setting::getValue('smtp_password')));

        $this->get(route('admin.settings.edit', ['section' => 'email']))
            ->assertOk()
            ->assertSee('Saved securely')
            ->assertDontSee($password);
    }

    public function test_uploaded_brand_assets_are_saved_and_used_by_the_public_site(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->put(route('admin.settings.section.update', ['section' => 'branding']), [
                'settings' => [
                    'logo_path' => UploadedFile::fake()->createWithContent('nova-logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/pWQAAAAASUVORK5CYII=')),
                    'favicon_path' => '',
                    'primary_color' => '#35ad4e',
                    'secondary_color' => '#20231f',
                ],
            ])
            ->assertRedirect(route('admin.settings.edit', ['section' => 'branding']))
            ->assertSessionHas('success');

        $logoPath = Setting::getValue('logo_path');
        $this->assertIsString($logoPath);
        $this->assertStringStartsWith('storage/settings/', $logoPath);
        Storage::disk('public')->assertExists(substr($logoPath, strlen('storage/')));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(asset($logoPath), false);
    }

    public function test_booking_settings_control_availability_stay_length_and_payment_choices(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->put(route('admin.settings.section.update', ['section' => 'booking']), [
                'settings' => [
                    'booking_status' => 'open',
                    'booking_min_nights' => '2',
                    'booking_max_guests' => '3',
                    'cancellation_policy' => 'Contact us at least 48 hours before arrival.',
                ],
            ])
            ->assertSessionHas('success');

        $this->put(route('admin.settings.section.update', ['section' => 'payment']), [
            'settings' => [
                'payment_methods' => ['eSewa'],
                'esewa_merchant_id' => '',
                'khalti_public_key' => '',
            ],
        ])->assertSessionHas('success');

        $this->get(route('booking.create', ['room' => 'suite-room']))
            ->assertOk()
            ->assertSee('max="3"', false)
            ->assertSee('data-minimum-nights="2"', false)
            ->assertSee('Contact us at least 48 hours before arrival.')
            ->assertSee('value="eSewa"', false)
            ->assertDontSee('value="Khalti"', false);

        $checkIn = now()->addWeek()->toDateString();
        $this->from(route('booking.create', ['room' => 'suite-room']))
            ->post(route('booking.store'), [
                'room_name' => 'Suite Room',
                'name' => 'A Guest',
                'email' => 'guest@example.com',
                'phone' => '9855016037',
                'check_in' => $checkIn,
                'check_out' => now()->addWeek()->addDay()->toDateString(),
                'guests' => 3,
                'payment_method' => 'eSewa',
            ])
            ->assertSessionHasErrors(['check_out']);

        $this->assertDatabaseCount('bookings', 0);

        $this->post(route('booking.store'), [
            'room_name' => 'Suite Room',
            'name' => 'A Guest',
            'email' => 'guest@example.com',
            'phone' => '9855016037',
            'check_in' => $checkIn,
            'check_out' => now()->addWeek()->addDays(2)->toDateString(),
            'guests' => 3,
            'payment_method' => 'eSewa',
        ])->assertRedirect();

        $this->assertDatabaseHas('bookings', ['payment_method' => 'eSewa', 'guests' => 3]);
    }

    public function test_maintenance_mode_hides_public_pages_but_keeps_admin_accessible(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Setting::query()->create(['key' => 'maintenance_mode', 'value' => true]);

        $this->get(route('home'))
            ->assertServiceUnavailable()
            ->assertSee('We’ll be');

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk();
    }

    public function test_admin_can_clear_cache_without_removing_saved_settings(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Setting::query()->create(['key' => 'site_name', 'value' => 'Nova Hospitality']);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit', ['section' => 'system']))
            ->post(route('admin.settings.cache.clear'))
            ->assertRedirect(route('admin.settings.edit', ['section' => 'system']))
            ->assertSessionHas('success', 'Application cache cleared successfully.');

        $this->assertSame('Nova Hospitality', Setting::getValue('site_name'));
    }

    public function test_system_page_size_preference_controls_admin_lists(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Setting::query()->create(['key' => 'admin_items_per_page', 'value' => '10']);

        $this->actingAs($admin)
            ->get(route('admin.contacts.index'))
            ->assertOk()
            ->assertViewHas('messages', fn ($messages): bool => $messages->perPage() === 10);

        $this->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertViewHas('bookings', fn ($bookings): bool => $bookings->perPage() === 10);
    }

    public function test_settings_updates_require_admin_access_and_reject_invalid_sections(): void
    {
        $payload = ['settings' => ['site_name' => 'Updated Nova', 'tagline' => 'A considered stay.']];
        $smtpSecret = Crypt::encryptString('existing-secret');
        Setting::query()->create(['key' => 'smtp_password', 'value' => $smtpSecret]);

        $this->put(route('admin.settings.section.update', ['section' => 'general']), $payload)
            ->assertRedirect(route('login'));

        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user)
            ->put(route('admin.settings.section.update', ['section' => 'general']), $payload)
            ->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->put(route('admin.settings.section.update', ['section' => 'unknown']), $payload)
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(route('admin.settings.section.update', ['section' => 'general']), [
                'settings' => [
                    'site_name' => 'Updated Nova',
                    'tagline' => 'A considered stay.',
                    'smtp_password' => 'attacker-controlled-value',
                ],
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseCount('settings', 3);
        $this->assertSame('existing-secret', Crypt::decryptString(Setting::getValue('smtp_password')));
    }
}
