<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_has_workspace_navigation_and_overview(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        ContactMessage::query()->create([
            'name' => 'A Guest',
            'email' => 'guest@example.com',
            'subject' => 'Room question',
            'message' => 'Please share more information.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertDontSee('Edit homepage')
            ->assertSee('Rooms')
            ->assertSee(route('admin.bookings.index'), false)
            ->assertSee('Contact')
            ->assertSee('Gallery')
            ->assertSee('Settings')
            ->assertSee('Recent messages')
            ->assertSee('Room question')
            ->assertSee('data-admin-menu-toggle', false)
            ->assertSee('data-fullscreen-toggle', false)
            ->assertSee('data-admin-clock', false)
            ->assertSee('data-admin-menu-toggle', false)
            ->assertSee('data-logout-dialog', false)
            ->assertSee('Cancel')
            ->assertSee('OK')
            ->assertSee('data-admin-logout', false);
    }

    public function test_admin_booking_inbox_displays_live_booking_details_safely(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $booking = $this->createBooking('Suite Room', now()->subDay());
        $booking->forceFill([
            'reference' => 'NVBOOKING1',
            'name' => 'Guest <script>alert("xss")</script>',
            'email' => 'guest@example.com',
            'total_price' => 6000,
        ])->save();

        $this->actingAs($admin)
            ->get('/admin/bookings')
            ->assertOk()
            ->assertSee('Booking requests')
            ->assertSee('NVBOOKING1')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>', false)
            ->assertSee('guest@example.com')
            ->assertSee('9855016037')
            ->assertSee('Suite Room')
            ->assertSee($booking->check_in->format('M j, Y'))
            ->assertSee('2 guests')
            ->assertSee('Pay at hotel')
            ->assertSee('Rs 6,000')
            ->assertSee('Pending')
            ->assertDontSee('Delete booking')
            ->assertDontSee('data-booking-delete', false)
            ->assertDontSee('data-booking-delete-dialog', false);
    }

    public function test_admin_booking_inbox_shows_an_empty_state_without_records(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/admin/bookings')
            ->assertOk()
            ->assertSee('No bookings yet');
    }

    public function test_booking_deletion_is_not_available_from_the_admin_inbox(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $booking = $this->createBooking('Suite Room', now()->subDay());

        $this->actingAs($admin)
            ->delete('/admin/bookings/'.$booking->id)
            ->assertNotFound();

        $this->assertModelExists($booking);
    }

    public function test_guests_are_redirected_to_login_from_the_booking_inbox(): void
    {
        $this->get('/admin/bookings')
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_users_are_forbidden_from_the_booking_inbox(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get('/admin/bookings')
            ->assertForbidden();
    }

    public function test_dashboard_charts_reflect_recent_booking_and_enquiry_data(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $currentMonth = now()->startOfMonth();
        $previousMonth = $currentMonth->copy()->subMonth();

        $this->createBooking('Suite Room', $currentMonth->copy()->addDay());
        $this->createBooking('Family Room', $previousMonth->copy()->addDay());
        $this->createBooking('Family Room', $previousMonth->copy()->addDays(2));
        $this->createEnquiry($currentMonth->copy()->addDays(3));
        $this->createEnquiry($previousMonth->copy()->addDays(4));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Bookings and enquiries')
            ->assertSee('Bookings by room')
            ->assertSee('aria-label="'.$currentMonth->format('M').': 1 booking, 1 enquiry"', false)
            ->assertSee('aria-label="'.$previousMonth->format('M').': 2 bookings, 1 enquiry"', false)
            ->assertSee('aria-label="Suite Room: 1 booking"', false)
            ->assertSee('aria-label="Family Room: 2 bookings"', false);
    }

    public function test_contact_inbox_displays_messages_and_can_mark_them_read(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $message = ContactMessage::query()->create([
            'name' => 'A Guest',
            'email' => 'guest@example.com',
            'phone' => '9855016037',
            'subject' => 'A question about rooms',
            'message' => 'Could you share current room availability?',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.contacts.index'))
            ->get(route('admin.contacts.index'))
            ->assertOk()
            ->assertSee('A question about rooms')
            ->assertSee('9855016037')
            ->assertSee('Could you share current room availability?')
            ->assertDontSee('data-contact-message-toggle', false)
            ->assertSee('Mark as read');

        $this->post(route('admin.contacts.read', $message))
            ->assertRedirect(route('admin.contacts.index'))
            ->assertSessionHas('success');

        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_long_contact_messages_have_a_see_more_anchor(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $message = ContactMessage::query()->create([
            'name' => 'A Guest',
            'email' => 'guest@example.com',
            'subject' => 'Detailed enquiry',
            'message' => str_repeat('Please send details about your rooms and services. ', 10),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.contacts.index'))
            ->assertOk()
            ->assertSee('data-contact-message-toggle', false)
            ->assertSee('href="#contact-message-'.$message->id.'"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('See more...');
    }

    public function test_admin_can_change_password_from_settings(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => Hash::make('old-password-123'),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings.edit', ['section' => 'security']))
            ->assertOk()
            ->assertSee('Change password')
            ->assertSee('data-password-toggle', false)
            ->assertSee('aria-controls="current-password"', false)
            ->assertSee('aria-controls="new-password"', false)
            ->assertSee('aria-controls="password-confirmation"', false);

        $this->put(route('admin.settings.password.update'), [
            'current_password' => 'old-password-123',
            'password' => 'new-password-1234',
            'password_confirmation' => 'new-password-1234',
        ])->assertRedirect(route('admin.settings.edit', ['section' => 'security']))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-password-1234', $admin->fresh()->password));
    }

    private function createBooking(string $roomName, Carbon $createdAt): Booking
    {
        $booking = Booking::query()->create([
            'reference' => 'NV'.strtoupper(str()->random(8)),
            'room_name' => $roomName,
            'name' => 'Dashboard Guest',
            'email' => 'guest@example.com',
            'phone' => '9855016037',
            'check_in' => now()->addWeek()->toDateString(),
            'check_out' => now()->addWeek()->addDay()->toDateString(),
            'guests' => 2,
            'payment_method' => 'Pay at hotel',
            'status' => 'pending',
        ]);
        $booking->created_at = $createdAt;
        $booking->save();

        return $booking;
    }

    private function createEnquiry(Carbon $createdAt): void
    {
        $message = ContactMessage::query()->create([
            'name' => 'Dashboard Guest',
            'email' => 'guest@example.com',
            'subject' => 'Booking enquiry',
            'message' => 'I have a question about a room.',
        ]);
        $message->created_at = $createdAt;
        $message->save();
    }
}
