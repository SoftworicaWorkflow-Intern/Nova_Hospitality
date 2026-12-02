@extends('layouts.admin')

@section('title', 'Settings — Nova Hospitality')
@section('admin-context', 'Settings')

@section('content')
    <div class="admin-page-heading admin-settings-heading">
        <div>
            <p class="admin-eyebrow">Security</p>
            <h1>Settings</h1>
            <p class="admin-description">Update the password for your administrator account.</p>
        </div>
    </div>

    @if (session('success'))
        <p class="admin-notice" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <div class="admin-notice admin-notice--error" role="alert">Please review the highlighted fields and try again.</div>
    @endif

    <section class="admin-card admin-settings-card" aria-labelledby="password-title">
        <div class="admin-card-heading">
            <div>
                <p class="admin-eyebrow">Administrator account</p>
                <h2 id="password-title">Change password</h2>
            </div>
        </div>
        <form class="admin-form admin-settings-form" method="POST" action="{{ route('admin.settings.password.update') }}">
            @csrf
            @method('PUT')
            <div class="admin-field">
                <label for="current-password">Current password</label>
                <div class="admin-password-field">
                    <input id="current-password" name="current_password" type="password" autocomplete="current-password" required @error('current_password') aria-invalid="true" @enderror>
                    <button class="admin-password-toggle" type="button" aria-controls="current-password" aria-expanded="false" aria-label="View current password" data-password-toggle>
                        <svg class="admin-password-toggle__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true" data-password-toggle-icon>
                            <path d="M2.5 12s3.5-5 9.5-5 9.5 5 9.5 5-3.5 5-9.5 5-9.5-5-9.5-5Z" />
                            <circle cx="12" cy="12" r="2.5" />
                            <path class="admin-password-toggle__slash" d="M4 20 20 4" />
                        </svg>
                    </button>
                </div>
                @error('current_password')<span class="admin-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-field">
                <label for="new-password">New password</label>
                <div class="admin-password-field">
                    <input id="new-password" name="password" type="password" autocomplete="new-password" minlength="12" required @error('password') aria-invalid="true" @enderror>
                    <button class="admin-password-toggle" type="button" aria-controls="new-password" aria-expanded="false" aria-label="View new password" data-password-toggle>
                        <svg class="admin-password-toggle__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true" data-password-toggle-icon>
                            <path d="M2.5 12s3.5-5 9.5-5 9.5 5 9.5 5-3.5 5-9.5 5-9.5-5-9.5-5Z" />
                            <circle cx="12" cy="12" r="2.5" />
                            <path class="admin-password-toggle__slash" d="M4 20 20 4" />
                        </svg>
                    </button>
                </div>
                <small>Use at least 12 characters.</small>
                @error('password')<span class="admin-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-field">
                <label for="password-confirmation">Confirm new password</label>
                <div class="admin-password-field">
                    <input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
                    <button class="admin-password-toggle" type="button" aria-controls="password-confirmation" aria-expanded="false" aria-label="View confirmation password" data-password-toggle>
                        <svg class="admin-password-toggle__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true" data-password-toggle-icon>
                            <path d="M2.5 12s3.5-5 9.5-5 9.5 5 9.5 5-3.5 5-9.5 5-9.5-5-9.5-5Z" />
                            <circle cx="12" cy="12" r="2.5" />
                            <path class="admin-password-toggle__slash" d="M4 20 20 4" />
                        </svg>
                    </button>
                </div>
            </div>
            <div class="admin-save-row"><button class="admin-button" type="submit">Update password</button></div>
        </form>
    </section>
@endsection
