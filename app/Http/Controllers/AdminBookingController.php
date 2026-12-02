<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Contracts\View\View;

class AdminBookingController extends Controller
{
    public function index(): View
    {
        return view('admin.bookings', [
            'bookings' => Booking::query()->latest()->paginate(15),
        ]);
    }
}
