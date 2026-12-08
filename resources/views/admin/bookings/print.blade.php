@extends('layouts.admin')

@section('title', 'Print booking '.$booking->reference.' — Nova Hospitality')
@section('admin-context', 'Bookings')

@section('content')
    <div class="admin-page-heading admin-booking-print__toolbar">
        <div>
            <p class="admin-eyebrow">Booking reference {{ $booking->reference }}</p>
            <h1>Print booking</h1>
        </div>
        <button class="admin-button" type="button" data-booking-print>Print this booking</button>
    </div>

    <article class="admin-card admin-booking-print" aria-label="Booking {{ $booking->reference }}">
        <p class="admin-eyebrow">Nova Hospitality booking</p>
        <p class="admin-booking__reference">
            <span>Reference {{ $booking->reference }}</span>
            <time datetime="{{ $booking->created_at->toIso8601String() }}">Submitted {{ $booking->created_at->format('M j, Y · g:i a') }}</time>
        </p>
        <h2 class="admin-booking-print__name">{{ $booking->name }}</h2>
        <p class="admin-booking__contact">
            <a href="mailto:{{ $booking->email }}">{{ $booking->email }}</a>
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $booking->phone) }}">{{ $booking->phone }}</a>
        </p>
        <div class="admin-booking__summary admin-booking-print__summary">
            <span class="admin-booking__status">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span>
            <strong class="admin-booking__total">Rs {{ number_format($booking->total_price) }}</strong>
        </div>

        @include('admin.partials.booking-details', ['booking' => $booking])
    </article>
@endsection
