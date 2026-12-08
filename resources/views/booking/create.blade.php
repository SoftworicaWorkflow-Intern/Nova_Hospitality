@extends('layouts.app')

@section('title', 'Book '.$room['name'].' — Nova Hospitality')

@section('content')
    <section class="booking-page" style="background: #fff;" aria-labelledby="booking-page-title">
        <div class="booking-page__heading">
            <p class="eyebrow"><span></span> Reservation request</p>
            <h1 id="booking-page-title">Book <em>{{ $room['name'] }}</em></h1>
            <p>Complete your details below. The payment method is recorded as a preference and is not charged on this website.</p>
        </div>

        @if ($bookingStatus !== 'open')
            <div class="form-feedback form-feedback--error" role="status">
                Online booking requests are {{ $bookingStatus === 'paused' ? 'temporarily paused' : 'currently closed' }}. Please contact us to enquire about availability.
            </div>
        @else
        <div class="booking-page__grid">
            <aside class="booking-summary" aria-label="Booking summary">
                <img src="{{ asset($room['image']) }}" alt="{{ $room['image_alt'] }}" width="1200" height="800">
                <div class="booking-summary__copy">
                    <span class="booking-summary__label">Selected room</span>
                    <h2>{{ $room['name'] }}</h2>
                    @php
                        preg_match('/(\d+)/', str_replace([',', ' '], '', $room['price']), $priceMatch);
                        $nightlyRate = isset($priceMatch[1]) ? (int) $priceMatch[1] : 0;
                    @endphp
                    <strong data-nightly-price data-nightly-rate="{{ $nightlyRate }}">{{ $room['price'] }}</strong>
                    <div class="booking-total" data-booking-total>
                        <span>Estimated total</span>
                        <strong>Choose dates</strong>
                    </div>
                </div>
            </aside>

            <form class="booking-form" method="POST" action="{{ route('booking.store') }}">
                @csrf
                <input type="hidden" name="room_name" value="{{ $room['name'] }}">

                @if ($errors->any())
                    <div class="form-feedback form-feedback--error" role="alert">
                        Please check the highlighted fields and try again.
                    </div>
                @endif

                <div class="form-row">
                    <div class="form-field">
                        <label for="name">Full name</label>
                        <input id="name" name="name" type="text" autocomplete="name" maxlength="120" value="{{ old('name') }}" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                        @error('name')<span class="field-error" id="name-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-field">
                        <label for="email">Email address</label>
                        <input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="{{ old('email') }}" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')<span class="field-error" id="email-error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="form-field">
                    <label for="phone">Phone number</label>
                    <input id="phone" name="phone" type="tel" autocomplete="tel" maxlength="30" value="{{ old('phone') }}" required @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                    @error('phone')<span class="field-error" id="phone-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-row booking-form__dates">
                    <div class="form-field">
                        <label for="check_in">Check-in date</label>
                        <input id="check_in" name="check_in" type="date" min="{{ now()->toDateString() }}" value="{{ old('check_in') }}" data-minimum-nights="{{ $minimumNights }}" required @error('check_in') aria-invalid="true" aria-describedby="check-in-error" @enderror>
                        @error('check_in')<span class="field-error" id="check-in-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-field">
                        <label for="check_out">Check-out date</label>
                        <input id="check_out" name="check_out" type="date" min="{{ old('check_in') ?: now()->addDay()->toDateString() }}" value="{{ old('check_out') }}" required @error('check_out') aria-invalid="true" aria-describedby="check-out-error" @enderror>
                        @error('check_out')<span class="field-error" id="check-out-error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="form-field">
                    <label for="guests">Number of guests</label>
                    <input id="guests" name="guests" type="number" min="1" max="{{ $maximumGuests }}" value="{{ old('guests', 1) }}" required @error('guests') aria-invalid="true" aria-describedby="guests-error" @enderror>
                    @error('guests')<span class="field-error" id="guests-error">{{ $message }}</span>@enderror
                </div>

                <p class="booking-form__policy"><strong>Minimum stay:</strong> {{ $minimumNights }} {{ \Illuminate\Support\Str::plural('night', $minimumNights) }}. {{ $cancellationPolicy }}</p>

                <fieldset class="payment-options">
                    <legend>Payment method</legend>
                    @foreach ($paymentMethods as $method)
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="{{ $method }}" @checked(old('payment_method', 'Pay at hotel') === $method)>
                            <span class="payment-option__label">
                                @if ($method === 'eSewa')
                                    <img class="payment-option__logo payment-option__logo--esewa" src="{{ asset('images/esewa-payment-logo.png') }}" alt="eSewa payment logo" width="270" height="120">
                                @elseif ($method === 'Khalti')
                                    <img class="payment-option__logo payment-option__logo--khalti" src="{{ asset('images/khalti-payment-logo.png') }}" alt="Khalti by IME payment logo" width="572" height="336">
                                @else
                                    {{ $method }}
                                @endif
                            </span>
                        </label>
                    @endforeach
                    @error('payment_method')<span class="field-error">{{ $message }}</span>@enderror
                </fieldset>

                <x-button type="submit">Confirm booking <span aria-hidden="true">↗</span></x-button>
            </form>
        </div>
        @endif
    </section>
@endsection
