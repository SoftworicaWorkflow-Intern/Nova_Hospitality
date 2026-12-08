@extends('layouts.app')

@section('title', 'Contact — Nova Hospitality')

@section('content')
    @php
        $email = $siteSettings['contact_email'] ?? 'sagarshrestha813@gmail.com';
        $phone = $siteSettings['contact_phone'] ?? '9855016037';
        $phoneLink = preg_replace('/[^0-9+]/', '', $phone);
        $address = $siteSettings['contact_address'] ?? 'Kawasoti-7, Nawalparasi East';
    @endphp
    <section class="contact-page" aria-labelledby="contact-page-title">
        <div class="contact-page__heading">
            <p class="eyebrow"><span></span> Contact Nova Hospitality</p>
            <h1 id="contact-page-title">{{ $contact['title_first'] }} <em>{{ $contact['title_second'] }}</em></h1>
            <p>{{ $contact['intro'] }}</p>
        </div>

        <div class="contact-page__grid">
            <div class="contact-page__details">
                <article class="contact-card">
                    <span class="contact-card__label">Address</span>
                    <p>{{ $address }}</p>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($address) }}" target="_blank" rel="noopener noreferrer">Open in Google Maps <span aria-hidden="true">↗</span></a>
                </article>
                <article class="contact-card">
                    <span class="contact-card__label">Phone</span>
                    <a class="contact-card__primary" href="tel:{{ $phoneLink }}">{{ $phone }}</a>
                </article>
                <article class="contact-card">
                    <span class="contact-card__label">Email</span>
                    <a class="contact-card__primary" href="mailto:{{ $email }}">{{ $email }}</a>
                </article>
            </div>

            <div class="contact-page__form" id="contact-form">
                <form class="contact-form" method="POST" action="{{ route('contact.store') }}">
                    @csrf
                    <input type="hidden" name="return_to" value="contact">
                    @if (session('success'))
                        <p class="form-feedback form-feedback--success" role="status">{{ session('success') }}</p>
                    @endif
                    @if ($errors->any())
                        <div class="form-feedback form-feedback--error" role="alert">
                            Please check the highlighted fields and try again.
                        </div>
                    @endif
                    <div class="form-row">
                        <div class="form-field">
                            <label for="name">Your name</label>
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
                    <div class="form-field">
                        <label for="subject">Subject</label>
                        <input id="subject" name="subject" type="text" maxlength="160" value="{{ old('subject') }}" required @error('subject') aria-invalid="true" aria-describedby="subject-error" @enderror>
                        @error('subject')<span class="field-error" id="subject-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-field">
                        <label for="message">Your message</label>
                        <textarea id="message" name="message" rows="5" maxlength="5000" required @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
                        @error('message')<span class="field-error" id="message-error">{{ $message }}</span>@enderror
                    </div>
                    <x-button type="submit">Send message <span aria-hidden="true">↗</span></x-button>
                </form>
            </div>
        </div>

        <div class="contact-page__map">
            <iframe
                title="Map showing Kawasoti-7, Nawalparasi East"
                src="https://www.google.com/maps?q=Kawasoti-7%2C+Nawalparasi+East%2C+Nepal&output=embed"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen
            ></iframe>
        </div>
    </section>
@endsection