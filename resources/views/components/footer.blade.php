@props(['siteSettings' => []])

@php
    $siteName = $siteSettings['site_name'] ?? config('app.name');
    $tagline = $siteSettings['tagline'] ?? 'Stay, Relax, Belong';
    $email = $siteSettings['contact_email'] ?? 'sagarshrestha813@gmail.com';
    $phone = $siteSettings['contact_phone'] ?? '9855016037';
    $phoneLink = preg_replace('/[^0-9+]/', '', $phone);
    $address = $siteSettings['contact_address'] ?? 'Kawasoti-7, Nawalparasi East, Nepal';
    $logo = $siteSettings['logo_path'] ?? 'images/nova-hospitality-logo.jpg';
@endphp

<footer class="site-footer">
    <div class="footer-main">
        <div class="footer-brand">
            <a class="brand" href="{{ route('home') }}" aria-label="Nova Hospitality home">
                <img src="{{ asset($logo) }}" alt="{{ $siteName }} — Stay, Relax, Belong" width="512" height="240" loading="lazy">
            </a>
            <p>Hospitality in {{ $address }}.</p>
        </div>
        <div class="footer-links">
            <h2>Explore</h2>
            <a href="{{ route('home') }}#about">About</a>
            <a href="{{ route('rooms.index') }}">Rooms</a>
            <a href="{{ route('home') }}#experience">Experience</a>
            <a href="{{ route('pages.gallery') }}">Gallery</a>
            <a href="{{ route('pages.contact') }}">Contact</a>
        </div>
        <div class="footer-contact">
            <h2>Get in touch</h2>
            <a href="tel:{{ $phoneLink }}">{{ $phone }}</a>
            <a href="mailto:{{ $email }}">{{ $email }}</a>
            <p>{{ $address }}</p>
        </div>
    </div>
    <div class="footer-bottom">
        <p>© {{ date('Y') }} {{ $siteName }}. All rights reserved.</p>
        <a href="{{ route('home') }}">{{ $tagline }} <span aria-hidden="true">↑</span></a>
    </div>
</footer>
