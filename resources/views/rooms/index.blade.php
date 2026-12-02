@extends('layouts.app')

@section('title', 'Rooms — Nova Hospitality')

@section('content')
    <section class="rooms-page" aria-labelledby="rooms-page-title">
        <div class="rooms-page__hero">
            <div class="rooms-page__intro">
                <p class="eyebrow"><span></span> Rooms and stays</p>
                <h1 id="rooms-page-title">{{ $rooms['title_first'] }} <em>{{ $rooms['title_second'] }}</em></h1>
                <p>{{ $rooms['intro'] }}</p>
                <x-button href="{{ route('home') }}#contact">Ask about availability <span aria-hidden="true">↗</span></x-button>
            </div>
            <figure class="rooms-page__photo">
                <img src="{{ asset($rooms['image']) }}" alt="{{ $rooms['image_alt'] }}" width="1200" height="800">
                <figcaption>
                    <span>Illustrative reference · not a Nova room</span>
                    @if (filled($rooms['credit'] ?? null))
                        @if (filled($rooms['credit_url'] ?? null))
                            <a href="{{ $rooms['credit_url'] }}" target="_blank" rel="noopener noreferrer">{{ $rooms['credit'] }}</a>
                        @else
                            <span>{{ $rooms['credit'] }}</span>
                        @endif
                    @endif
                </figcaption>
            </figure>
        </div>

        <p class="rooms-page__notice" role="note">{{ $rooms['draft_notice'] }}</p>

        <div class="rooms-grid">
            @foreach ($rooms['types'] as $index => $room)
                    <article class="room-option room-option--featured @if ($index % 2 === 1) room-option--featured-reverse @endif">
                        <div class="room-option__copy">
                            <p class="room-option__label">{{ filled($room['label'] ?? null) ? $room['label'] : ($index === 0 ? 'Suite stay' : 'Room category') }}</p>
                            <h2>{{ $room['name'] }}</h2>
                            <p class="room-option__description">{{ $room['description'] }}</p>

                            <div class="room-option__facts">
                                <span><strong>Capacity</strong> {{ $room['capacity'] ?? 'Not specified' }}</span>
                                <span><strong>Bed</strong> {{ $room['bed_type'] ?? 'Not specified' }}</span>
                            </div>

                            <div class="room-option__amenities" aria-label="Room amenities">
                                @foreach ($room['amenities'] ?? ['wifi', 'bed', 'room_service', 'breakfast'] as $amenity)
                                    @if ($amenity === 'wifi')
                                        <div class="room-amenity"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 10.5a9 9 0 0 1 14 0M8 14a5 5 0 0 1 8 0M11 17.5a1.7 1.7 0 0 1 2 0"/><circle cx="12" cy="20" r=".8"/></svg><span>Wifi</span></div>
                                    @elseif ($amenity === 'bed')
                                        <div class="room-amenity"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 18v-7m16 7v-5H4m3-4h5a3 3 0 0 1 3 3v1H7V9z"/></svg><span>Bed</span></div>
                                    @elseif ($amenity === 'room_service')
                                        <div class="room-amenity"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18M5 12v6m14-6v6M7 9l5-5 5 5"/></svg><span>Room Service</span></div>
                                    @elseif ($amenity === 'breakfast')
                                        <div class="room-amenity"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h10v7a5 5 0 0 1-5 5H10a5 5 0 0 1-5-5V8zm10 2h2a3 3 0 0 1 0 6h-3"/></svg><span>Breakfast</span></div>
                                    @endif
                                @endforeach
                            </div>

                            <div class="room-option__actions">
                                <a class="room-option__button" href="{{ route('booking.create', ['room' => \Illuminate\Support\Str::slug($room['name'])]) }}">Book Now</a>
                                <strong class="room-option__price">{{ $room['price'] }}</strong>
                            </div>
                        </div>
                        <figure class="room-option__photo">
                            <img src="{{ asset($room['image'] ?? $rooms['image']) }}" alt="{{ $room['image_alt'] ?? $rooms['image_alt'] }}" width="1200" height="800">
                        </figure>
                    </article>
            @endforeach
        </div>
    </section>
@endsection
