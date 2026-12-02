@extends('layouts.admin')

@section('title', 'Bookings — Nova Hospitality')
@section('admin-context', 'Bookings')

@section('content')
    <div class="admin-page-heading">
        <div>
            <p class="admin-eyebrow">{{ $bookings->total() }} total requests</p>
            <h1>Booking requests</h1>
            <p class="admin-description">Bookings submitted through the website, newest first.</p>
        </div>
    </div>

    <section class="admin-card admin-inbox" aria-label="Booking requests">
        @forelse ($bookings as $booking)
            <article class="admin-booking" aria-label="Booking {{ $booking->reference }}">
                <div class="admin-booking__top">
                    <div>
                        <p class="admin-booking__reference">
                            <span>Reference {{ $booking->reference }}</span>
                            <time datetime="{{ $booking->created_at->toIso8601String() }}">Submitted {{ $booking->created_at->format('M j, Y · g:i a') }}</time>
                        </p>
                        <h2 class="admin-booking__name">{{ $booking->name }}</h2>
                        <p class="admin-booking__contact">
                            <a href="mailto:{{ $booking->email }}">{{ $booking->email }}</a>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $booking->phone) }}">{{ $booking->phone }}</a>
                        </p>
                    </div>
                    <div class="admin-booking__summary">
                        <span class="admin-booking__status">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span>
                        <strong class="admin-booking__total">Rs {{ number_format($booking->total_price) }}</strong>
                    </div>
                </div>

                <dl class="admin-booking__details">
                    <div>
                        <dt>Room</dt>
                        <dd>{{ $booking->room_name }}</dd>
                    </div>
                    <div>
                        <dt>Check-in</dt>
                        <dd>{{ $booking->check_in->format('M j, Y') }}</dd>
                    </div>
                    <div>
                        <dt>Check-out</dt>
                        <dd>{{ $booking->check_out->format('M j, Y') }}</dd>
                    </div>
                    <div>
                        <dt>Guests</dt>
                        <dd>{{ $booking->guests }} {{ $booking->guests === 1 ? 'guest' : 'guests' }}</dd>
                    </div>
                    <div>
                        <dt>Payment</dt>
                        <dd>{{ $booking->payment_method }}</dd>
                    </div>
                </dl>
            </article>
        @empty
            <div class="admin-empty-state">
                <span aria-hidden="true">▦</span>
                <h2>No bookings yet</h2>
                <p>Guest bookings submitted through the website will appear here.</p>
            </div>
        @endforelse
        @if ($bookings->hasPages())
            <div class="admin-pagination">{{ $bookings->links() }}</div>
        @endif
    </section>

@endsection
