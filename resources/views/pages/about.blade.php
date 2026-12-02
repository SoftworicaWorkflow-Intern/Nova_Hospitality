@extends('layouts.app')

@section('title', 'About — Nova Hospitality')

@section('content')
    <section class="about-page" aria-labelledby="about-page-title">
        <div class="about-page__hero">
            <div class="about-page__intro reveal">
                <p class="eyebrow"><span></span> Our story</p>
                <h1 id="about-page-title">{{ $about['title_first'] }} <em>{{ $about['title_second'] }}</em></h1>
                <p>{{ $about['intro'] }}</p>
            </div>
            <figure class="about-page__photo reveal">
                <img src="{{ asset($about['image']) }}" alt="{{ $about['image_alt'] }}" width="1200" height="800">
                <figcaption>
                    <span>Illustrative photo · not a Nova property</span>
                    @if (filled($about['credit'] ?? null))
                        @if (filled($about['credit_url'] ?? null))
                            <a href="{{ $about['credit_url'] }}" target="_blank" rel="noopener noreferrer">{{ $about['credit'] }}</a>
                        @else
                            <span>{{ $about['credit'] }}</span>
                        @endif
                    @endif
                </figcaption>
            </figure>
        </div>

        <section class="about-page__values section-pad" aria-labelledby="values-title">
            <div class="section-heading reveal">
                <div>
                    <p class="eyebrow"><span></span> What we believe</p>
                    <h2 id="values-title">Simple hospitality.<br><em>Genuinely felt.</em></h2>
                </div>
                <p>{{ $about['description'] }} Nova Hospitality is being shaped around local warmth, honest service, and the small details that make every stay comfortable.</p>
            </div>
            <div class="about-values-grid">
                <article class="about-value reveal">
                    <span>01</span>
                    <h3>Warmth</h3>
                    <p>A sincere welcome and thoughtful attention should make every guest feel seen and at ease.</p>
                </article>
                <article class="about-value reveal">
                    <span>02</span>
                    <h3>Comfort</h3>
                    <p>Restful spaces, clear information, and useful amenities make a stay feel effortless.</p>
                </article>
                <article class="about-value reveal">
                    <span>03</span>
                    <h3>Community</h3>
                    <p>We want Nova to belong to Kawasoti and offer a warm connection to the place and people around it.</p>
                </article>
            </div>
        </section>

        <section class="about-page__cta" aria-labelledby="about-cta-title">
            <div>
                <p class="eyebrow eyebrow--light"><span></span> Visit Nova</p>
                <h2 id="about-cta-title">Come for a stay.<br><em>Feel at home.</em></h2>
            </div>
            <x-button href="{{ route('rooms.index') }}">Explore our rooms <span aria-hidden="true">↗</span></x-button>
        </section>
    </section>
@endsection