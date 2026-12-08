@extends('layouts.admin')

@section('title', 'Bookings — Nova Hospitality')
@section('admin-context', 'Bookings')

@section('content')
    <div class="mb-7 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="mb-2 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.16em] text-emerald-700">
                <span class="size-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                {{ $bookings->total() }} total requests
            </p>
            <h1 class="text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">Booking requests</h1>
            <p class="mt-2 text-sm text-slate-500">Bookings submitted through the website, newest first.</p>
        </div>
    </div>

    @if (session('success'))
        <p class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ session('error') }}</p>
    @endif

    <section class="mb-7 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Booking statistics">
        @foreach ($bookingStats as $stat)
            <article
                @class([
                    'group relative overflow-hidden rounded-2xl border bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md',
                    'border-slate-200 hover:border-slate-300' => $stat['label'] === 'Total bookings',
                    'border-amber-200 hover:border-amber-300' => $stat['label'] === 'Pending',
                    'border-emerald-200 hover:border-emerald-300' => $stat['label'] === 'Confirmed',
                    'border-rose-200 hover:border-rose-300' => $stat['label'] === 'Cancelled',
                ])
                aria-label="{{ $stat['label'] }}: {{ $stat['count'] }}"
            >
                <span
                    @class([
                        'absolute inset-x-0 top-0 h-1',
                        'bg-slate-400' => $stat['label'] === 'Total bookings',
                        'bg-amber-400' => $stat['label'] === 'Pending',
                        'bg-emerald-500' => $stat['label'] === 'Confirmed',
                        'bg-rose-400' => $stat['label'] === 'Cancelled',
                    ])
                    aria-hidden="true"
                ></span>
                <div class="flex items-center justify-between gap-4">
                    <span class="text-sm font-medium text-slate-600">{{ $stat['label'] }}</span>
                    <span
                        @class([
                            'flex size-10 items-center justify-center rounded-xl',
                            'bg-slate-100 text-slate-600' => $stat['label'] === 'Total bookings',
                            'bg-amber-50 text-amber-700' => $stat['label'] === 'Pending',
                            'bg-emerald-50 text-emerald-700' => $stat['label'] === 'Confirmed',
                            'bg-rose-50 text-rose-700' => $stat['label'] === 'Cancelled',
                        ])
                        aria-hidden="true"
                    >
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3.5" y="5" width="17" height="15.5" rx="2"></rect>
                            <path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17M8 13h3M8 16h6"></path>
                        </svg>
                    </span>
                </div>
                <strong class="mt-5 block text-3xl font-semibold tabular-nums tracking-tight text-slate-950">{{ $stat['count'] }}</strong>
            </article>
        @endforeach
    </section>

    <section class="space-y-4" aria-label="Booking requests">
        @forelse ($bookings as $booking)
            <article class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-md sm:p-6" aria-label="Booking {{ $booking->reference }}">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="mb-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500">
                            <span class="font-mono font-semibold tracking-wide text-slate-700">Reference {{ $booking->reference }}</span>
                            <span class="text-slate-300" aria-hidden="true">·</span>
                            <time datetime="{{ $booking->created_at->toIso8601String() }}">Submitted {{ $booking->created_at->format('M j, Y · g:i a') }}</time>
                        </div>
                        <h2 class="text-lg font-semibold leading-6 tracking-tight text-slate-950">{{ $booking->name }}</h2>
                        <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1.5 text-sm">
                            <a class="break-all text-slate-600 underline-offset-4 transition hover:text-emerald-700 hover:underline" href="mailto:{{ $booking->email }}">{{ $booking->email }}</a>
                            <a class="text-slate-600 underline-offset-4 transition hover:text-emerald-700 hover:underline" href="tel:{{ preg_replace('/[^0-9+]/', '', $booking->phone) }}">{{ $booking->phone }}</a>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center justify-between gap-4 sm:flex-col sm:items-end sm:gap-2">
                        <span
                            @class([
                                'inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset',
                                'bg-amber-50 text-amber-800 ring-amber-200' => $booking->status === \App\Models\Booking::STATUS_PENDING,
                                'bg-emerald-50 text-emerald-800 ring-emerald-200' => $booking->status === \App\Models\Booking::STATUS_CONFIRMED,
                                'bg-rose-50 text-rose-800 ring-rose-200' => $booking->status === \App\Models\Booking::STATUS_CANCELLED,
                            ])
                        >
                            <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
                            {{ ucfirst(str_replace('_', ' ', $booking->status)) }}
                        </span>
                        <strong class="text-lg font-semibold tabular-nums text-slate-950">Rs {{ number_format($booking->total_price) }}</strong>
                    </div>
                </div>

                <details class="admin-booking__disclosure mt-4 border-t border-slate-100 pt-3">
                    <summary class="inline-flex min-h-9 cursor-pointer list-none items-center gap-2 rounded-lg px-3 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                        View details
                    </summary>
                    @include('admin.partials.booking-details', ['booking' => $booking])
                </details>

                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                    @if ($booking->status === \App\Models\Booking::STATUS_PENDING)
                        <form class="m-0" method="POST" action="{{ route('admin.bookings.confirm', $booking) }}">
                            @csrf
                            @method('PATCH')
                            <button class="inline-flex min-h-9 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-800 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700" type="submit">Confirm</button>
                        </form>
                        <form class="m-0" method="POST" action="{{ route('admin.bookings.reject', $booking) }}">
                            @csrf
                            @method('PATCH')
                            <button class="inline-flex min-h-9 items-center justify-center rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-semibold text-rose-700 shadow-sm transition hover:border-rose-300 hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700" type="submit">Reject</button>
                        </form>
                    @elseif ($booking->status === \App\Models\Booking::STATUS_CONFIRMED)
                        <form class="m-0" method="POST" action="{{ route('admin.bookings.cancel', $booking) }}">
                            @csrf
                            @method('PATCH')
                            <button class="inline-flex min-h-9 items-center justify-center rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-semibold text-rose-700 shadow-sm transition hover:border-rose-300 hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700" type="submit">Cancel</button>
                        </form>
                    @endif
                    <a class="inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700" href="{{ route('admin.bookings.edit', $booking) }}">Edit</a>
                    <a class="inline-flex min-h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700" href="{{ route('admin.bookings.print', $booking) }}">Print</a>
                    <form
                        class="m-0"
                        method="POST"
                        action="{{ route('admin.bookings.destroy', $booking) }}"
                        data-booking-delete
                        data-booking-reference="{{ $booking->reference }}"
                    >
                        @csrf
                        @method('DELETE')
                        <button class="inline-flex min-h-9 items-center justify-center rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-semibold text-rose-700 shadow-sm transition hover:border-rose-300 hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700" type="submit">Delete</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="grid justify-items-center rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <span class="grid size-12 place-items-center rounded-2xl bg-emerald-50 text-xl text-emerald-700" aria-hidden="true">▦</span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">No bookings yet</h2>
                <p class="mt-1 max-w-sm text-sm leading-6 text-slate-500">Guest bookings submitted through the website will appear here.</p>
            </div>
        @endforelse
        @if ($bookings->hasPages())
            <div class="mt-4 border-t border-slate-200 pt-5">{{ $bookings->links() }}</div>
        @endif
    </section>

@endsection
