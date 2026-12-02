@extends('layouts.app')

@section('content')
    <section class="hero" id="home" aria-labelledby="hero-title" data-hero-carousel>
        <div class="hero__slides" aria-hidden="true">
            @foreach ($content['hero']['images'] as $index => $heroImage)
                <div
                    class="hero__slide {{ $index === 0 ? 'is-active' : '' }}"
                    style="--hero-slide-image: url('{{ asset($heroImage) }}')"
                ></div>
            @endforeach
        </div>
        <div class="hero__content">
            <p class="eyebrow eyebrow--light"><span></span> Stay, Relax, Belong</p>
            <h1 id="hero-title">{{ $content['hero']['title_first'] }}<br><span>{{ $content['hero']['title_second'] }}</span></h1>
            <p class="hero__intro">{{ $content['hero']['intro'] }}</p>
            <div class="hero__actions">
                <x-button href="{{ route('pages.about') }}">Explore More <span aria-hidden="true">↗</span></x-button>
                <x-button href="#contact" variant="outline">Contact Us</x-button>
            </div>
        </div>
        <a class="hero__scroll" href="#about"><span></span> About Nova</a>
        <p class="hero__location">Kawasoti <span>·</span> Nepal</p>
        <p class="hero__photo-note">Illustrative photography · not a Nova property</p>
    </section>

    <section class="about section-pad" id="about" aria-labelledby="about-title">
        <div class="about__image reveal">
            <img src="{{ asset($content['about']['image']) }}" alt="{{ $content['about']['image_alt'] }}" width="1200" height="800" loading="lazy">
            <span class="image-note">Illustrative photo · not a Nova property</span>
        </div>
        <div class="about__copy reveal">
            <p class="eyebrow"><span></span> About Nova</p>
            <h2 id="about-title">{{ $content['about']['title_first'] }}<br><em>{{ $content['about']['title_second'] }}</em></h2>
            <p>{{ $content['about']['intro'] }}</p>
            <p>{{ $content['about']['description'] }}</p>
            <x-button href="{{ route('pages.about') }}" variant="text">See what matters to us <span aria-hidden="true">↗</span></x-button>
        </div>
    </section>

    <section class="rooms section-pad" id="rooms" aria-labelledby="rooms-title">
        <div class="rooms__copy reveal">
            <p class="eyebrow"><span></span> Rooms</p>
            <h2 id="rooms-title">{{ $content['rooms']['title_first'] }}<br><em>{{ $content['rooms']['title_second'] }}</em></h2>
            <p>{{ $content['rooms']['intro'] }}</p>
            <x-button href="{{ route('rooms.index') }}" variant="text">Explore room options <span aria-hidden="true">↗</span></x-button>
        </div>
        <div class="rooms__image reveal">
            <img src="{{ asset($content['rooms']['image']) }}" alt="{{ $content['rooms']['image_alt'] }}" width="1200" height="800" loading="lazy">
            <span class="image-note">Illustrative photo · not a Nova room</span>
        </div>
        <div class="rooms__list" aria-label="Room options">
            @foreach ($content['rooms']['types'] as $room)
                <article class="home-room-card reveal">
                    <a class="home-room-card__image" href="{{ route('rooms.index') }}" aria-label="Explore {{ $room['name'] }}">
                        <img src="{{ asset($room['image'] ?? $content['rooms']['image']) }}" alt="{{ $room['image_alt'] ?? $content['rooms']['image_alt'] }}" width="1200" height="800" loading="lazy">
                    </a>
                    <div class="home-room-card__content">
                        <div class="home-room-card__meta">
                            <span>Room</span>
                            <strong>{{ $room['price'] }}</strong>
                        </div>
                        <h3>{{ $room['name'] }}</h3>
                        <p>{{ $room['description'] }}</p>
                        <a class="home-room-card__link" href="{{ route('booking.create', ['room' => \Illuminate\Support\Str::slug($room['name'])]) }}">Book this room <span aria-hidden="true">↗</span></a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="experience section-pad" id="experience" aria-labelledby="experience-title">
        <div class="section-heading reveal">
            <div>
                <p class="eyebrow"><span></span> Our approach</p>
                <h2 id="experience-title">{{ $content['experience']['title_first'] }}<br><em>{{ $content['experience']['title_second'] }}</em></h2>
            </div>
            <p>{{ $content['experience']['intro'] }}</p>
        </div>
        <div class="experience-grid">
            @foreach ($content['experience']['services'] as $service)
                <article class="experience-card reveal">
                    <div class="experience-card__image">
                        <img src="{{ asset($service['image']) }}" alt="{{ $service['image_alt'] }}" width="1200" height="800" loading="lazy">
                    </div>
                    <div class="experience-card__copy">
                        <h3>{{ $service['title'] }}</h3>
                        <p>{{ $service['description'] }}</p>
                    </div>
                </article>
            @endforeach
        </div>
        <p class="image-disclaimer">These illustrative photographs do not depict Nova Hospitality properties.</p>
        <div class="gallery__actions">
            <x-button href="{{ route('pages.gallery') }}">View gallery <span aria-hidden="true">↗</span></x-button>
        </div>
        @if ($credits->isNotEmpty())
            <details class="image-credits">
                <summary>Photo credits</summary>
                <ul>
                    @foreach ($credits as $credit)
                        <li>
                            @if (filled($credit['credit_url']))
                                <a href="{{ $credit['credit_url'] }}" target="_blank" rel="noopener noreferrer">{{ $credit['credit'] }}</a>
                            @else
                                {{ $credit['credit'] }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </section>

    <section class="gallery section-pad" id="gallery" aria-labelledby="gallery-title">
        <div class="gallery__heading section-heading reveal">
            <div>
                <p class="eyebrow"><span></span> Spaces and surroundings</p>
                <h2 id="gallery-title">{{ $content['gallery']['title_first'] }}<br><em>{{ $content['gallery']['title_second'] }}</em></h2>
            </div>
            <p>{{ $content['gallery']['intro'] }}</p>
        </div>
        <div class="gallery-grid">
            @foreach ($content['gallery']['images'] as $image)
                <button class="gallery-item reveal" type="button" data-gallery-image="{{ asset($image['image']) }}" data-gallery-alt="{{ $image['alt'] }}">
                    <img src="{{ asset($image['image']) }}" alt="{{ $image['alt'] }}" width="1200" height="800" loading="lazy">
                </button>
            @endforeach
        </div>
        <p class="image-disclaimer">These illustrative photographs do not depict Nova Hospitality properties.</p>
    </section>

    <section class="contact section-pad" id="contact" aria-labelledby="contact-title">
        <div class="contact__intro reveal">
            <p class="eyebrow eyebrow--light"><span></span> Contact Nova Hospitality</p>
            <h2 id="contact-title">{{ $content['contact']['title_first'] }} <em>{{ $content['contact']['title_second'] }}</em></h2>
            <p>{{ $content['contact']['intro'] }}</p>
            <x-button href="{{ route('pages.contact') }}" variant="outline">Contact us <span aria-hidden="true">↗</span></x-button>
        </div>
    </section>

    <dialog class="image-preview" aria-label="Gallery image preview" data-image-preview>
        <button class="image-preview__close" type="button" aria-label="Close image preview" data-image-close>Close <span aria-hidden="true">×</span></button>
        <img alt="" data-preview-img>
    </dialog>
@endsection
