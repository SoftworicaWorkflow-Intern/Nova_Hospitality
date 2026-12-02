@extends('layouts.admin')

@section('title', 'Dashboard — Nova Hospitality')
@section('admin-context', 'Dashboard')

@section('content')
    <div class="admin-page-heading admin-dashboard-heading">
        <div>
            <p class="admin-eyebrow">Nova Hospitality</p>
            <h1>Dashboard</h1>
            <p class="admin-description">A quick overview of your website content and guest enquiries.</p>
        </div>
    </div>

    @if (session('success'))
        <p class="admin-notice" role="status">{{ session('success') }}</p>
    @endif

    <section class="admin-stats" aria-label="Website overview">
        <a class="admin-stat" href="{{ route('admin.content.edit', ['section' => 'rooms']) }}#rooms-fields">
            <span class="admin-stat__label">Room categories</span>
            <strong>{{ $roomCount }}</strong>
            <span class="admin-stat__meta">Manage room details <span aria-hidden="true">↗</span></span>
        </a>
        <a class="admin-stat" href="{{ route('admin.content.edit', ['section' => 'gallery']) }}#gallery-fields">
            <span class="admin-stat__label">Gallery images</span>
            <strong>{{ $galleryCount }}</strong>
            <span class="admin-stat__meta">Manage gallery <span aria-hidden="true">↗</span></span>
        </a>
        <a class="admin-stat" href="{{ route('admin.contacts.index') }}">
            <span class="admin-stat__label">Guest messages</span>
            <strong>{{ $messageCount }}</strong>
            <span class="admin-stat__meta">{{ $unreadMessages }} unread <span aria-hidden="true">↗</span></span>
        </a>
        <a class="admin-stat" href="{{ route('admin.bookings.index') }}">
            <span class="admin-stat__label">Booking requests</span>
            <strong>{{ $bookingCount }}</strong>
            <span class="admin-stat__meta">View bookings <span aria-hidden="true">↗</span></span>
        </a>
    </section>

    <section class="admin-dashboard-charts" id="booking-charts" aria-label="Booking and guest enquiry charts">
        <article class="admin-chart-card">
            <div class="admin-card-heading">
                <div>
                    <p class="admin-eyebrow">Last six months</p>
                    <h2>Bookings and enquiries</h2>
                </div>
                <div class="admin-chart-legend" aria-hidden="true">
                    <span><i class="admin-chart-legend__booking"></i>Bookings</span>
                    <span><i class="admin-chart-legend__enquiry"></i>Enquiries</span>
                </div>
            </div>
            @if ($hasMonthlyActivity)
                <div class="admin-monthly-chart">
                    @foreach ($monthlyActivity as $month)
                        <div class="admin-monthly-chart__month" role="img" aria-label="{{ $month['label'] }}: {{ $month['bookings'] }} booking{{ $month['bookings'] === 1 ? '' : 's' }}, {{ $month['enquiries'] }} enquir{{ $month['enquiries'] === 1 ? 'y' : 'ies' }}">
                            <div class="admin-monthly-chart__bars" aria-hidden="true">
                                <span class="admin-monthly-chart__bar admin-monthly-chart__bar--booking" style="height: {{ $month['bookings_height'] }}%"></span>
                                <span class="admin-monthly-chart__bar admin-monthly-chart__bar--enquiry" style="height: {{ $month['enquiries_height'] }}%"></span>
                            </div>
                            <span class="admin-monthly-chart__label">{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="admin-chart-empty">No booking or enquiry activity in the last six months.</p>
            @endif
        </article>

        <article class="admin-chart-card">
            <div class="admin-card-heading">
                <div>
                    <p class="admin-eyebrow">Room popularity</p>
                    <h2>Bookings by room</h2>
                </div>
            </div>
            @if ($bookingCount > 0)
                <div class="admin-room-demand">
                    @foreach ($roomDemand as $room)
                        <div class="admin-room-demand__item" role="group" aria-label="{{ $room['name'] }}: {{ $room['bookings'] }} booking{{ $room['bookings'] === 1 ? '' : 's' }}">
                            <div class="admin-room-demand__heading">
                                <span>{{ $room['name'] }}</span>
                                <strong>{{ $room['bookings'] }}</strong>
                            </div>
                            <div class="admin-room-demand__track" role="meter" aria-label="{{ $room['name'] }} bookings" aria-valuemin="0" aria-valuemax="{{ $maxRoomBookings }}" aria-valuenow="{{ $room['bookings'] }}">
                                <span style="width: {{ $room['width'] }}%"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="admin-chart-empty">Room demand will appear after the first booking request.</p>
            @endif
        </article>
    </section>

    <section class="admin-card admin-dashboard-messages" aria-labelledby="latest-messages-title">
        <div class="admin-card-heading">
            <div>
                <p class="admin-eyebrow">Inbox</p>
                <h2 id="latest-messages-title">Recent messages</h2>
            </div>
            <a class="admin-text-link" href="{{ route('admin.contacts.index') }}">Open inbox <span aria-hidden="true">→</span></a>
        </div>
        @forelse ($latestMessages as $message)
            <a class="admin-message-row" href="{{ route('admin.contacts.index') }}">
                <span class="admin-message-row__status {{ $message->read_at ? '' : 'is-unread' }}" aria-hidden="true"></span>
                <span class="admin-message-row__body">
                    <strong>{{ $message->subject }}</strong>
                    <small>{{ $message->name }} · {{ $message->created_at->format('M j, Y · g:i a') }}</small>
                </span>
                <span class="admin-message-row__arrow" aria-hidden="true">↗</span>
            </a>
        @empty
            <p class="admin-empty">No messages yet. New website enquiries will appear here.</p>
        @endforelse
    </section>
@endsection
