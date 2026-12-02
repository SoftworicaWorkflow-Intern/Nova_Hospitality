@extends('layouts.admin')

@section('title', 'Admin sign in — Nova Hospitality')

@section('content')
    <section class="admin-card admin-login" aria-labelledby="admin-title">
        <p class="admin-eyebrow">Nova Hospitality</p>
        <h1 id="admin-title">Admin sign in</h1>
        <p class="admin-description">Sign in to manage website content, enquiries, and your administrator account.</p>

        <form class="admin-form" method="POST" action="{{ route('admin.login.store') }}">
            @csrf
            <div class="admin-field">
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus @error('email') aria-invalid="true" @enderror>
                @error('email')<span class="admin-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-field">
                <label for="password">Password</label>
                <div class="admin-password-field">
                    <input id="password" name="password" type="password" autocomplete="current-password" required @error('password') aria-invalid="true" @enderror>
                    <button class="admin-password-toggle" type="button" aria-controls="password" aria-expanded="false" aria-label="Show password" data-password-toggle>
                        <svg class="admin-password-toggle__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true" data-password-toggle-icon>
                            <path d="M2.5 12s3.5-5 9.5-5 9.5 5 9.5 5-3.5 5-9.5 5-9.5-5-9.5-5Z" />
                            <circle cx="12" cy="12" r="2.5" />
                            <path class="admin-password-toggle__slash" d="M4 20 20 4" />
                        </svg>
                    </button>
                </div>
                @error('password')<span class="admin-error">{{ $message }}</span>@enderror
            </div>
            <button class="admin-button" type="submit">Sign in</button>
        </form>
        <a class="admin-back-link" href="{{ route('home') }}">← Back to website</a>
    </section>
@endsection
