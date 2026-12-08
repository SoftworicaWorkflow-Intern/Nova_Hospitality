@extends('layouts.admin')

@section('title', 'Edit booking — Nova Hospitality')
@section('admin-context', 'Bookings')

@section('content')
    <div class="admin-page-heading">
        <div>
            <p class="admin-eyebrow">Reference {{ $booking->reference }}</p>
            <h1>Edit booking</h1>
            <p class="admin-description">Update the guest and stay details for this booking.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="admin-notice admin-notice--error" role="alert">Please review the highlighted fields and try again.</div>
    @endif

    <section class="admin-card admin-booking-edit">
        <form class="admin-form" method="POST" action="{{ route('admin.bookings.update', $booking) }}">
            @csrf
            @method('PUT')

            <div class="admin-fields">
                <div class="admin-field">
                    <label for="booking-name">Full name</label>
                    <input id="booking-name" name="name" type="text" maxlength="120" value="{{ old('name', $booking->name) }}" required @error('name') aria-invalid="true" @enderror>
                    @error('name')<span class="admin-error">{{ $message }}</span>@enderror
                </div>
                <div class="admin-field">
                    <label for="booking-email">Email address</label>
                    <input id="booking-email" name="email" type="email" maxlength="254" value="{{ old('email', $booking->email) }}" required @error('email') aria-invalid="true" @enderror>
                    @error('email')<span class="admin-error">{{ $message }}</span>@enderror
                </div>
                <div class="admin-field">
                    <label for="booking-phone">Phone number</label>
                    <input id="booking-phone" name="phone" type="tel" maxlength="30" value="{{ old('phone', $booking->phone) }}" required @error('phone') aria-invalid="true" @enderror>
                    @error('phone')<span class="admin-error">{{ $message }}</span>@enderror
                </div>
                <div class="admin-field">
                    <label for="booking-room">Room</label>
                    <select id="booking-room" name="room_name" required @error('room_name') aria-invalid="true" @enderror>
                        @foreach ($roomNames as $roomName)
                            <option value="{{ $roomName }}" @selected(old('room_name', $booking->room_name) === $roomName)>{{ $roomName }}</option>
                        @endforeach
                    </select>
                    @error('room_name')<span class="admin-error">{{ $message }}</span>@enderror
                </div>
                <div class="admin-field">
                    <label for="booking-check-in">Check-in date</label>
                    <input id="booking-check-in" name="check_in" type="date" value="{{ old('check_in', $booking->check_in->toDateString()) }}" required @error('check_in') aria-invalid="true" @enderror>
                    @error('check_in')<span class="admin-error">{{ $message }}</span>@enderror
                </div>
                <div class="admin-field">
                    <label for="booking-check-out">Check-out date</label>
                    <input id="booking-check-out" name="check_out" type="date" value="{{ old('check_out', $booking->check_out->toDateString()) }}" required @error('check_out') aria-invalid="true" @enderror>
                    @error('check_out')<span class="admin-error">{{ $message }}</span>@enderror
                </div>
                <div class="admin-field">
                    <label for="booking-guests">Number of guests</label>
                    <input id="booking-guests" name="guests" type="number" min="1" max="10" value="{{ old('guests', $booking->guests) }}" required @error('guests') aria-invalid="true" @enderror>
                    @error('guests')<span class="admin-error">{{ $message }}</span>@enderror
                </div>
                <div class="admin-field">
                    <label for="booking-payment-method">Payment preference</label>
                    <select id="booking-payment-method" name="payment_method" required @error('payment_method') aria-invalid="true" @enderror>
                        @foreach ($paymentMethods as $paymentMethod)
                            <option value="{{ $paymentMethod }}" @selected(old('payment_method', $booking->payment_method) === $paymentMethod)>{{ $paymentMethod }}</option>
                        @endforeach
                    </select>
                    @error('payment_method')<span class="admin-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="admin-save-row">
                <a class="admin-back-link" href="{{ route('admin.bookings.index') }}">Back to bookings</a>
                <button class="admin-button" type="submit">Save changes</button>
            </div>
        </form>
    </section>
@endsection
