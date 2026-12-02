<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\HomepageContent;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(): View
    {
        $content = array_replace_recursive(
            config('homepage'),
            HomepageContent::query()->find(1)?->content ?? [],
        );
        $now = now();
        $monthStart = $now->copy()->startOfMonth()->subMonths(5);
        $monthEnd = $now->copy()->endOfMonth();
        $monthlyActivity = [];

        for ($offset = 0; $offset < 6; $offset++) {
            $month = $monthStart->copy()->addMonths($offset);
            $monthlyActivity[$month->format('Y-m')] = [
                'label' => $month->format('M'),
                'bookings' => 0,
                'enquiries' => 0,
            ];
        }

        foreach (Booking::query()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->select('created_at')
            ->cursor() as $booking) {
            $monthKey = $booking->created_at->format('Y-m');
            $monthlyActivity[$monthKey]['bookings']++;
        }

        foreach (ContactMessage::query()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->select('created_at')
            ->cursor() as $message) {
            $monthKey = $message->created_at->format('Y-m');
            $monthlyActivity[$monthKey]['enquiries']++;
        }

        $activityMax = 1;
        foreach ($monthlyActivity as $month) {
            $activityMax = max($activityMax, $month['bookings'], $month['enquiries']);
        }

        foreach ($monthlyActivity as &$month) {
            $month['bookings_height'] = $month['bookings'] === 0
                ? 0
                : max(3, (int) round($month['bookings'] / $activityMax * 100));
            $month['enquiries_height'] = $month['enquiries'] === 0
                ? 0
                : max(3, (int) round($month['enquiries'] / $activityMax * 100));
        }
        unset($month);

        $roomBookingCounts = Booking::query()
            ->select('room_name')
            ->selectRaw('COUNT(*) as booking_count')
            ->groupBy('room_name')
            ->pluck('booking_count', 'room_name');
        $roomNames = collect($content['rooms']['types'])
            ->pluck('name')
            ->merge($roomBookingCounts->keys())
            ->filter()
            ->unique()
            ->values();
        $roomDemand = $roomNames
            ->map(static fn (string $roomName): array => [
                'name' => $roomName,
                'bookings' => (int) $roomBookingCounts->get($roomName, 0),
            ])
            ->sortByDesc('bookings')
            ->values();
        $maxRoomBookings = max(1, (int) $roomDemand->max('bookings'));
        $roomDemand = $roomDemand
            ->map(static fn (array $room): array => [
                ...$room,
                'width' => $room['bookings'] === 0
                    ? 0
                    : max(3, (int) round($room['bookings'] / $maxRoomBookings * 100)),
            ])
            ->all();
        $unreadMessages = ContactMessage::query()->whereNull('read_at')->count();
        $latestMessages = ContactMessage::query()->latest()->limit(5)->get();
        $bookingCount = Booking::query()->count();

        return view('admin.dashboard', [
            'roomCount' => count($content['rooms']['types']),
            'galleryCount' => count($content['gallery']['images']),
            'bookingCount' => $bookingCount,
            'messageCount' => ContactMessage::query()->count(),
            'unreadMessages' => $unreadMessages,
            'latestMessages' => $latestMessages,
            'monthlyActivity' => array_values($monthlyActivity),
            'hasMonthlyActivity' => collect($monthlyActivity)->contains(
                static fn (array $month): bool => $month['bookings'] > 0 || $month['enquiries'] > 0,
            ),
            'roomDemand' => $roomDemand,
            'maxRoomBookings' => $maxRoomBookings,
        ]);
    }
}
