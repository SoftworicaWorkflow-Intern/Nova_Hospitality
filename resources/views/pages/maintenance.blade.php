@extends('layouts.app')

@section('title', 'Maintenance — Nova Hospitality')

@section('content')
    <section class="maintenance-page" aria-labelledby="maintenance-title">
        <p class="eyebrow"><span></span> A brief pause</p>
        <h1 id="maintenance-title">We’ll be <em>right back.</em></h1>
        <p>Our website is being updated. Please check back soon or contact our team directly.</p>
        <a href="mailto:{{ $siteSettings['contact_email'] ?? 'sagarshrestha813@gmail.com' }}">
            {{ $siteSettings['contact_email'] ?? 'sagarshrestha813@gmail.com' }}
        </a>
    </section>
@endsection
