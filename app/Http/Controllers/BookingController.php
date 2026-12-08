<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Setting;
use App\Services\HomepageContentLoader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BookingController extends Controller
{
    private const PAYMENT_METHODS = ['Pay at hotel', 'eSewa', 'Khalti'];

    public function create(string $room, HomepageContentLoader $contentLoader): View
    {
        $room = $this->findRoom($room, $contentLoader);

        abort_if($room === null, 404);

        return view('booking.create', [
            'room' => $room,
            'bookingStatus' => Setting::getValue('booking_status', 'open'),
            'minimumNights' => $this->minimumNights(),
            'maximumGuests' => $this->maximumGuests(),
            'cancellationPolicy' => Setting::getValue('cancellation_policy', 'Contact Nova Hospitality directly to discuss changes or cancellations.'),
            'paymentMethods' => $this->paymentMethods(),
        ]);
    }

    public function store(Request $request, HomepageContentLoader $contentLoader): RedirectResponse
    {
        abort_unless(Setting::getValue('booking_status', 'open') === 'open', 503);

        $roomNames = collect($contentLoader->load()['rooms']['types'])
            ->pluck('name')
            ->all();

        $validator = Validator::make($request->all(), [
            'room_name' => ['required', 'string', 'in:'.implode(',', $roomNames)],
            'name' => ['required', 'string', 'max:120', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'email', 'max:254'],
            'phone' => ['required', 'string', 'min:7', 'max:30', 'regex:/^[0-9+\s()-]+$/'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1', 'max:'.$this->maximumGuests()],
            'payment_method' => ['required', 'string', 'in:'.implode(',', $this->paymentMethods())],
        ]);
        $minimumNights = $this->minimumNights();
        $validator->after(function ($validator) use ($request, $minimumNights): void {
            if ($validator->errors()->hasAny(['check_in', 'check_out'])) {
                return;
            }

            $nights = Carbon::parse($request->input('check_in'))
                ->diffInDays(Carbon::parse($request->input('check_out')));

            if ($nights < $minimumNights) {
                $validator->errors()->add('check_out', 'The stay must be at least '.$minimumNights.' nights.');
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $room = collect($contentLoader->load()['rooms']['types'])
            ->firstWhere('name', $validated['room_name']);

        $checkIn = Carbon::parse($validated['check_in']);
        $checkOut = Carbon::parse($validated['check_out']);
        $nights = $checkIn->diffInDays($checkOut);
        $nightlyRate = $this->nightlyRate($room['price']);

        $validated['total_price'] = $nights * $nightlyRate;
        $validated['reference'] = $this->generateReference();
        $validated['status'] = 'pending';

        $booking = Booking::query()->create($validated);

        return redirect()->route('booking.confirmation', $booking->reference);
    }

    public function confirmation(string $reference): View
    {
        $booking = Booking::query()->where('reference', $reference)->firstOrFail();

        return view('booking.confirmation', ['booking' => $booking]);
    }

    private function findRoom(string $slug, HomepageContentLoader $contentLoader): ?array
    {
        foreach ($contentLoader->load()['rooms']['types'] as $room) {
            if (Str::slug($room['name']) === $slug) {
                return $room;
            }
        }

        return null;
    }

    private function generateReference(): string
    {
        do {
            $reference = 'NV'.Str::upper(Str::random(8));
        } while (Booking::query()->where('reference', $reference)->exists());

        return $reference;
    }

    private function nightlyRate(string $price): int
    {
        preg_match('/(\d+)/', preg_replace('/[,\s]/', '', $price), $matches);

        return isset($matches[1]) ? (int) $matches[1] : 0;
    }

    private function minimumNights(): int
    {
        return max(1, min(30, (int) Setting::getValue('booking_min_nights', 1)));
    }

    private function maximumGuests(): int
    {
        return max(1, min(10, (int) Setting::getValue('booking_max_guests', 10)));
    }

    /**
     * @return list<string>
     */
    private function paymentMethods(): array
    {
        $configured = Setting::getValue('payment_methods', self::PAYMENT_METHODS);
        $methods = is_array($configured)
            ? array_values(array_intersect(self::PAYMENT_METHODS, $configured))
            : self::PAYMENT_METHODS;

        return $methods ?: self::PAYMENT_METHODS;
    }
}
