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
        <dt>Payment preference</dt>
        <dd>{{ $booking->payment_method }}</dd>
    </div>
</dl>
