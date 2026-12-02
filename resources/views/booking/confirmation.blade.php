@extends('layouts.app')

@section('title', 'Booking confirmation — Nova Hospitality')

@section('content')
    <section class="booking-confirmation" style="background: #fff;" aria-labelledby="booking-confirmation-title">
        <div class="booking-confirmation__card" style="background: #fff;">
            <span class="booking-confirmation__icon" aria-hidden="true">✓</span>
            <p class="eyebrow"><span></span> Reservation received</p>
            <h1 id="booking-confirmation-title">Thank you, <em>{{ $booking->name }}</em></h1>
            <p class="booking-confirmation__intro">Your booking request has been recorded. Nova Hospitality will confirm availability and final payment details.</p>

            <dl class="booking-confirmation__details">
                <div><dt>Reference</dt><dd>{{ $booking->reference }}</dd></div>
                <div><dt>Room</dt><dd>{{ $booking->room_name }}</dd></div>
                <div><dt>Check-in</dt><dd>{{ $booking->check_in->format('M j, Y') }}</dd></div>
                <div><dt>Check-out</dt><dd>{{ $booking->check_out->format('M j, Y') }}</dd></div>
                <div><dt>Guests</dt><dd>{{ $booking->guests }}</dd></div>
                <div><dt>Total price</dt><dd>Rs {{ number_format($booking->total_price) }}</dd></div>
                <div><dt>Payment preference</dt><dd>{{ $booking->payment_method }}</dd></div>
                <div><dt>Email</dt><dd>{{ $booking->email }}</dd></div>
                <div><dt>Phone</dt><dd>{{ $booking->phone }}</dd></div>
            </dl>

            <x-button href="{{ route('rooms.index') }}">Back to rooms <span aria-hidden="true">↗</span></x-button>
        </div>
    </section>
@endsection
