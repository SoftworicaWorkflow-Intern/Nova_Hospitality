@extends('layouts.admin')

@section('title', 'Settings — Nova Hospitality')
@section('admin-context', 'Settings')

@section('content')
    <div class="admin-page-heading admin-settings-heading">
        <div>
            <p class="admin-eyebrow">Workspace preferences</p>
            <h1>Settings</h1>
            <p class="admin-description">Manage your website, brand, guest experience, and administrator account from one place.</p>
        </div>
    </div>

    @if (session('success'))
        <p class="admin-notice admin-settings-notice" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <div class="admin-notice admin-notice--error admin-settings-notice" role="alert">
            Please review the highlighted settings and try again.
        </div>
    @endif

    <div class="admin-settings-layout">
        <aside class="admin-settings-sidebar" aria-label="Settings sections">
            <p class="admin-settings-sidebar__label">Configuration</p>
            <nav class="admin-settings-nav" aria-label="Settings navigation">
                @foreach ($sections as $sectionKey => $section)
                    <a href="{{ route('admin.settings.edit', ['section' => $sectionKey]) }}"
                        @class(['is-active' => $activeSection === $sectionKey])
                        @if ($activeSection === $sectionKey) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="{{ $section['icon'] }}" />
                        </svg>
                        <span>{{ $section['title'] }}</span>
                        <span class="admin-settings-nav__arrow" aria-hidden="true">›</span>
                    </a>
                @endforeach
                <span class="admin-settings-nav__divider" aria-hidden="true"></span>
                <a href="{{ route('admin.settings.edit', ['section' => 'security']) }}"
                    @class(['is-active' => $activeSection === 'security'])
                    @if ($activeSection === 'security') aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3 19 6v5c0 4.4-2.8 7.7-7 10-4.2-2.3-7-5.6-7-10V6l7-3Z" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                    <span>Security</span>
                    <span class="admin-settings-nav__arrow" aria-hidden="true">›</span>
                </a>
            </nav>
            <div class="admin-settings-sidebar__note">
                <span aria-hidden="true">i</span>
                <p>Changes are saved to your website settings and take effect immediately.</p>
            </div>
        </aside>

        <div class="admin-settings-content">
            @if ($activeSection === 'security')
                <section class="admin-card admin-settings-card" aria-labelledby="password-title">
                    <div class="admin-settings-card__heading">
                        <span class="admin-settings-card__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3 19 6v5c0 4.4-2.8 7.7-7 10-4.2-2.3-7-5.6-7-10V6l7-3Z" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                        </span>
                        <div>
                            <p class="admin-eyebrow">Administrator account</p>
                            <h2 id="password-title">Change password</h2>
                            <p>Choose a unique password with at least 12 characters.</p>
                        </div>
                    </div>
                    <form class="admin-form admin-settings-form admin-settings-password-form" method="POST" action="{{ route('admin.settings.password.update') }}">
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
                        <div class="admin-save-row"><button class="admin-button" type="submit">Update password <span aria-hidden="true">→</span></button></div>
                    </form>
                </section>
            @else
                <section class="admin-card admin-settings-card" aria-labelledby="settings-title">
                    <div class="admin-settings-card__heading">
                        <span class="admin-settings-card__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="{{ $activeSettings['icon'] }}" />
                            </svg>
                        </span>
                        <div>
                            <p class="admin-eyebrow">Configuration</p>
                            <h2 id="settings-title">{{ $activeSettings['title'] }}</h2>
                            <p>{{ $activeSettings['description'] }}</p>
                        </div>
                    </div>

                    <form class="admin-form admin-settings-form" method="POST"
                        action="{{ route('admin.settings.section.update', ['section' => $activeSection]) }}"
                        enctype="multipart/form-data"
                        @if (in_array($activeSection, ['email', 'payment', 'system'], true)) data-settings-confirm="{{ $activeSection === 'system' ? 'Save system settings? Enabling maintenance mode will replace public pages with a maintenance notice.' : 'Save these '.strtolower($activeSettings['title']).'?' }}" @endif>
                        @csrf
                        @method('PUT')
                        <div class="admin-settings-fields">
                            @foreach ($activeSettings['fields'] as $field)
                                @php
                                    $key = $field['key'];
                                    $fieldId = 'setting-'.$key;
                                    $fieldName = 'settings['.$key.']';
                                    $value = old('settings.'.$key, $settings[$key] ?? '');
                                @endphp
                                <div @class(['admin-field', 'admin-field--wide' => in_array($field['type'], ['textarea', 'image', 'checkboxes'], true)])>
                                    <label for="{{ $fieldId }}">{{ $field['label'] }} @if ($field['required'])<span class="admin-required" aria-hidden="true">*</span>@endif</label>

                                    @if ($field['type'] === 'textarea')
                                        <textarea id="{{ $fieldId }}" name="{{ $fieldName }}" maxlength="{{ $field['max'] }}" @if ($field['required']) required @endif @error('settings.'.$key) aria-invalid="true" @enderror>{{ $value }}</textarea>
                                    @elseif ($field['type'] === 'select' || $field['type'] === 'toggle')
                                        <select id="{{ $fieldId }}" name="{{ $fieldName }}" @if ($field['required']) required @endif @error('settings.'.$key) aria-invalid="true" @enderror>
                                            @if ($field['type'] === 'toggle')
                                                <option value="1" @selected((string) $value === '1' || $value === true)>Enabled</option>
                                                <option value="0" @selected((string) $value === '0' || $value === false)>Disabled</option>
                                            @else
                                                @foreach ($field['options'] as $optionValue => $optionLabel)
                                                    <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                    @elseif ($field['type'] === 'checkboxes')
                                        @php($checkedValues = is_array($value) ? $value : [])
                                        <fieldset class="admin-settings-options" @error('settings.'.$key) aria-invalid="true" @enderror>
                                            <legend class="admin-visually-hidden">{{ $field['label'] }}</legend>
                                            @foreach ($field['options'] as $optionValue => $optionLabel)
                                                <label class="admin-settings-option">
                                                    <input type="checkbox" name="{{ $fieldName }}[]" value="{{ $optionValue }}" @checked(in_array($optionValue, $checkedValues, true))>
                                                    <span>{{ $optionLabel }}</span>
                                                </label>
                                            @endforeach
                                        </fieldset>
                                    @elseif ($field['type'] === 'image')
                                        @php
                                            $preview = $value
                                                ? (str_starts_with($value, 'http') ? $value : asset($value))
                                                : null;
                                        @endphp
                                        <div class="admin-settings-image">
                                            <div class="admin-settings-image__preview">
                                                @if ($preview)
                                                    <img src="{{ $preview }}" alt="Current {{ strtolower($field['label']) }}" data-settings-image-preview>
                                                @else
                                                    <span data-settings-image-placeholder>No image selected</span>
                                                @endif
                                            </div>
                                            <div class="admin-settings-image__input">
                                                <input id="{{ $fieldId }}" name="{{ $fieldName }}" type="file" accept="image/jpeg,image/png,image/webp" data-settings-image @error('settings.'.$key) aria-invalid="true" @enderror>
                                                <small>{{ $field['help'] }}</small>
                                            </div>
                                        </div>
                                    @elseif ($field['type'] === 'color')
                                        <div class="admin-settings-color">
                                            <input id="{{ $fieldId }}" name="{{ $fieldName }}" type="color" value="#{{ ltrim($value, '#') }}" @error('settings.'.$key) aria-invalid="true" @enderror>
                                            <span>{{ '#'.ltrim($value, '#') }}</span>
                                        </div>
                                    @else
                                        <input id="{{ $fieldId }}" name="{{ $fieldName }}" type="{{ $field['type'] }}" value="{{ $field['type'] === 'password' ? '' : $value }}" @if (isset($field['max']) && ! in_array($field['type'], ['password'], true)) maxlength="{{ $field['max'] }}" @endif @if ($field['type'] === 'number') min="{{ $field['min'] }}" max="{{ $field['max'] }}" @endif @if ($field['type'] === 'password') autocomplete="new-password" placeholder="{{ $settings[$key] ? 'Saved securely — leave blank to keep it' : 'Enter SMTP password' }}" @elseif (isset($field['pattern'])) pattern="{{ $field['pattern'] }}" @endif @if ($field['required']) required @endif @error('settings.'.$key) aria-invalid="true" @enderror>
                                    @endif

                                    @if (isset($field['help']))<small>{{ $field['help'] }}</small>@endif
                                    @error('settings.'.$key)<span class="admin-error">{{ $message }}</span>@enderror
                                    @if ($field['type'] === 'checkboxes')
                                        @error('settings.'.$key.'.*')<span class="admin-error">{{ $message }}</span>@enderror
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="admin-settings-form__footer">
                            <p><span aria-hidden="true">✓</span> Your changes are saved securely.</p>
                            <button class="admin-button" type="submit">Save changes <span aria-hidden="true">→</span></button>
                        </div>
                    </form>

                    @if ($activeSection === 'system')
                        <div class="admin-settings-danger-zone">
                            <div>
                                <strong>Clear application cache</strong>
                                <p>Remove cached application data. Your saved settings and content will not be deleted.</p>
                            </div>
                            <form method="POST" action="{{ route('admin.settings.cache.clear') }}" data-settings-confirm="Clear the application cache now?">
                                @csrf
                                <button class="admin-settings-secondary-button" type="submit">Clear cache</button>
                            </form>
                        </div>
                    @endif
                </section>
            @endif
        </div>
    </div>
@endsection
