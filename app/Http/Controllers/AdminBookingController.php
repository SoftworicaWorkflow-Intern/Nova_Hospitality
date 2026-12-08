<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Setting;
use App\Services\BookingPriceCalculator;
use App\Services\HomepageContentLoader;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AdminBookingController extends Controller
{
    public function index(): View
    {
        $perPage = (int) Setting::getValue('admin_items_per_page', 15);
        $perPage = in_array($perPage, [10, 15, 20, 50], true) ? $perPage : 15;

        $bookingCounts = Booking::query()
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as pending', [Booking::STATUS_PENDING])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as confirmed', [Booking::STATUS_CONFIRMED])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as cancelled', [Booking::STATUS_CANCELLED])
            ->first();

        return view('admin.bookings', [
            'bookings' => Booking::query()->latest()->paginate($perPage),
            'bookingStats' => [
                ['label' => 'Total bookings', 'count' => (int) $bookingCounts->total],
                ['label' => 'Pending', 'count' => (int) $bookingCounts->pending],
                ['label' => 'Confirmed', 'count' => (int) $bookingCounts->confirmed],
                ['label' => 'Cancelled', 'count' => (int) $bookingCounts->cancelled],
            ],
        ]);
    }

    public function edit(Booking $booking, HomepageContentLoader $contentLoader): View
    {
        $roomNames = collect($contentLoader->load()['rooms']['types'])
            ->pluck('name')
            ->push($booking->room_name)
            ->unique()
            ->values();

        return view('admin.booking-edit', [
            'booking' => $booking,
            'roomNames' => $roomNames,
            'paymentMethods' => Booking::PAYMENT_METHODS,
        ]);
    }

    public function update(
        Request $request,
        Booking $booking,
        HomepageContentLoader $contentLoader,
        BookingPriceCalculator $priceCalculator,
    ): RedirectResponse {
        $roomTypes = collect($contentLoader->load()['rooms']['types']);
        $roomNames = $roomTypes->pluck('name')
            ->push($booking->room_name)
            ->unique()
            ->values()
            ->all();

        $validated = $request->validate([
            'room_name' => ['required', 'string', 'max:120', Rule::in($roomNames)],
            'name' => ['required', 'string', 'max:120', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'email', 'max:254'],
            'phone' => ['required', 'string', 'min:7', 'max:30', 'regex:/^[0-9+\s()-]+$/'],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1', 'max:10'],
            'payment_method' => ['required', 'string', Rule::in(Booking::PAYMENT_METHODS)],
        ]);

        $roomChanged = $validated['room_name'] !== $booking->room_name;
        $checkIn = Carbon::parse($validated['check_in']);
        $checkOut = Carbon::parse($validated['check_out']);
        $datesChanged = $booking->check_in->toDateString() !== $validated['check_in']
            || $booking->check_out->toDateString() !== $validated['check_out'];

        if ($roomChanged) {
            $room = $roomTypes->firstWhere('name', $validated['room_name']);

            if ($room === null) {
                return back()->withInput()->withErrors(['room_name' => 'Select an available room.']);
            }

            $validated['total_price'] = $priceCalculator->totalForStay($room['price'], $checkIn, $checkOut);
        } elseif ($datesChanged) {
            $previousNights = (int) $booking->check_in->diffInDays($booking->check_out);
            $nightlyRate = $previousNights > 0
                ? (int) round($booking->total_price / $previousNights)
                : 0;
            $validated['total_price'] = $priceCalculator->totalAtNightlyRate($nightlyRate, $checkIn, $checkOut);
        }

        $booking->update($validated);

        return redirect()->route('admin.bookings.index')->with('success', 'Booking updated.');
    }

    public function confirm(Booking $booking): RedirectResponse
    {
        return $this->changeStatus(
            $booking,
            Booking::STATUS_PENDING,
            Booking::STATUS_CONFIRMED,
            'Booking confirmed.',
        );
    }

    public function reject(Booking $booking): RedirectResponse
    {
        return $this->changeStatus(
            $booking,
            Booking::STATUS_PENDING,
            Booking::STATUS_CANCELLED,
            'Booking rejected and marked as cancelled.',
        );
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        return $this->changeStatus(
            $booking,
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_CANCELLED,
            'Booking cancelled.',
        );
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $booking->delete();

        return redirect()->route('admin.bookings.index')->with('success', 'Booking permanently deleted.');
    }

    public function print(Booking $booking): View
    {
        return view('admin.bookings.print', ['booking' => $booking]);
    }

    private function changeStatus(
        Booking $booking,
        string $currentStatus,
        string $newStatus,
        string $successMessage,
    ): RedirectResponse {
        $updated = Booking::query()
            ->whereKey($booking->getKey())
            ->where('status', $currentStatus)
            ->update(['status' => $newStatus]);

        if ($updated !== 1) {
            return back()->with('error', 'This booking has changed. Refresh the page and try again.');
        }

        return back()->with('success', $successMessage);
    }
}
