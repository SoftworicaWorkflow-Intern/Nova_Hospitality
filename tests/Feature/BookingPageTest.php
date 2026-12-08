<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_rooms_link_to_the_booking_form_for_the_selected_room(): void
    {
        $response = $this->get(route('rooms.index'));

        $response->assertOk()
            ->assertSee(route('booking.create', ['room' => 'suite-room']), false);
    }

    public function test_booking_form_renders_for_a_valid_room(): void
    {
        $response = $this->get(route('booking.create', ['room' => 'suite-room']));

        $response->assertOk()
            ->assertSeeText('Suite Room')
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('name="payment_method"', false)
            ->assertSee('images/esewa-payment-logo.png', false)
            ->assertSee('alt="eSewa payment logo"', false)
            ->assertSee('images/khalti-payment-logo.png', false)
            ->assertSee('alt="Khalti by IME payment logo"', false);
    }

    public function test_valid_booking_is_saved_and_shown_on_confirmation_page(): void
    {
        $response = $this->post(route('booking.store'), [
            'room_name' => 'Suite Room',
            'name' => 'Ram Sharma',
            'email' => 'ram@example.com',
            'phone' => '+977 9855016037',
            'check_in' => now()->addWeek()->toDateString(),
            'check_out' => now()->addWeek()->addDays(2)->toDateString(),
            'guests' => 2,
            'payment_method' => 'eSewa',
        ]);

        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('booking.confirmation', $booking->reference));

        $this->assertModelExists($booking);
        self::assertSame('Ram Sharma', $booking->name);
        self::assertSame('eSewa', $booking->payment_method);
        self::assertSame('Suite Room', $booking->room_name);
        self::assertSame(6000, $booking->total_price);

        $this->get(route('booking.confirmation', $booking->reference))
            ->assertOk()
            ->assertSeeText('Thank you')
            ->assertSeeText($booking->reference)
            ->assertSeeText('eSewa');
    }

    public function test_family_room_two_night_total_is_calculated_as_five_thousand_rupees(): void
    {
        $this->post(route('booking.store'), [
            'room_name' => 'Family Room',
            'name' => 'Sita Rai',
            'email' => 'sita@example.com',
            'phone' => '9855016037',
            'check_in' => now()->addWeek()->toDateString(),
            'check_out' => now()->addWeek()->addDays(2)->toDateString(),
            'guests' => 3,
            'payment_method' => 'Pay at hotel',
        ]);

        $booking = Booking::query()->firstOrFail();
        self::assertSame(5000, $booking->total_price);

        $this->get(route('booking.confirmation', $booking->reference))
            ->assertOk()
            ->assertSeeText('Rs 5,000');
    }

    public function test_booking_rejects_missing_guest_information(): void
    {
        $response = $this->from(route('booking.create', ['room' => 'suite-room']))
            ->post(route('booking.store'), [
                'room_name' => 'Suite Room',
            ]);

        $response->assertRedirect(route('booking.create', ['room' => 'suite-room']));
        $response->assertSessionHasErrors([
            'name',
            'email',
            'phone',
            'check_in',
            'check_out',
            'guests',
            'payment_method',
        ]);
        self::assertSame(0, Booking::query()->count());
    }
}
