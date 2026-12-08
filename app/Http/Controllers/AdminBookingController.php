<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

class AdminBookingController extends Controller
{
    public function index(): View
    {
        $perPage = (int) Setting::getValue('admin_items_per_page', 15);
        $perPage = in_array($perPage, [10, 15, 20, 50], true) ? $perPage : 15;

        return view('admin.bookings', [
            'bookings' => Booking::query()->latest()->paginate($perPage),
        ]);
    }
}
