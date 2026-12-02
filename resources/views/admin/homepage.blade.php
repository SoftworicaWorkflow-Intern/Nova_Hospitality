@extends('layouts.admin')

@section('title', ucfirst($section).' — Nova Hospitality')
@section('admin-context', ucfirst($section))

@section('content')
    <div class="admin-page-heading">
        <div>
            <p class="admin-eyebrow">Website content</p>
            <h1>{{ ucfirst($section) }}</h1>
            <p class="admin-description">
                @if ($section === 'rooms')
                    Open a room to edit its details, or add a new room. Save changes to update the website.
                @else
                    Manage the photos and descriptions shown in the website gallery.
                @endif
            </p>
        </div>
    </div>

    @if (session('success'))
        <p class="admin-notice" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <div class="admin-notice admin-notice--error" role="alert">
            <p>Please review the highlighted fields and try again.</p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="admin-content-editor" class="admin-editor" method="POST" action="{{ route('admin.content.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="section" value="{{ $section }}">

        <div>
        @if ($section === 'rooms')
        <section class="admin-card admin-section" id="rooms-fields" aria-label="Rooms">
            <div class="admin-room-toolbar">
                <div>
                    <p class="admin-room-toolbar__eyebrow">Room inventory</p>
                    <p><strong><span data-room-count>{{ count($roomTypes) }}</span> <span data-room-count-label>room{{ count($roomTypes) === 1 ? '' : 's' }}</span></strong> in this form</p>
                </div>
                <button class="admin-button admin-button--add" type="button" data-add-room aria-label="Add new room"><span aria-hidden="true">＋</span> Add New Room</button>
            </div>

            <div data-room-list>
            @php($roomNameOptions = ['Suite Room', 'Deluxe Room', 'Twin Room', 'Family Room'])
            @foreach ($roomTypes as $index => $room)
                <details class="admin-subsection admin-compact-details admin-compact-details--item admin-room-card" data-room-item @if ($errors->any()) open @endif>
                    <summary class="admin-compact-details__summary admin-room-card__summary">
                        <img class="admin-room-card__thumb" @if (filled($room['image'])) src="{{ asset($room['image']) }}" @endif alt="" loading="lazy" data-room-preview>
                        <span class="admin-room-card__title">
                            <small>Room {{ $index + 1 }} · {{ filled($room['label'] ?? null) ? $room['label'] : 'Room category' }}</small>
                            <strong data-room-summary-name>{{ $room['name'] }}</strong>
                        </span>
                        <span class="admin-room-card__rate" data-room-summary-price>{{ $room['price'] }}</span>
                        <span class="admin-room-card__edit">Edit <span aria-hidden="true">›</span></span>
                    </summary>
                    <div class="admin-fields admin-room-card__fields">
                        <div class="admin-field">
                            <label for="room-{{ $index }}-name-select">Room name</label>
                            @php($selectedRoomType = old("rooms.types.$index.name", $room['name']))
                            @php($isCustomRoomName = ! in_array($selectedRoomType, $roomNameOptions, true))
                            <select id="room-{{ $index }}-name-select" data-room-name-select required>
                                <option value="" disabled @selected(! $selectedRoomType)>Choose a room name</option>
                                @foreach ($roomNameOptions as $roomName)
                                    <option value="{{ $roomName }}" @selected($selectedRoomType === $roomName)>{{ $roomName }}</option>
                                @endforeach
                                <option value="other" @selected($isCustomRoomName)>Other (custom name)</option>
                            </select>
                            <input type="hidden" id="room-{{ $index }}-name" name="rooms[types][{{ $index }}][name]" value="{{ $selectedRoomType }}" data-room-name-value>
                            <div class="admin-room-name-custom" data-room-name-custom-wrap @if (! $isCustomRoomName) hidden @endif>
                                <label for="room-{{ $index }}-name-custom">Custom room name</label>
                                <input id="room-{{ $index }}-name-custom" value="{{ $isCustomRoomName ? $selectedRoomType : '' }}" maxlength="80" placeholder="Enter a room name" data-room-name-custom @required($isCustomRoomName)>
                            </div>
                            @error("rooms.types.$index.name")<span class="admin-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin-field">
                            <label for="room-{{ $index }}-price">Price or rate note</label>
                            <input id="room-{{ $index }}-price" name="rooms[types][{{ $index }}][price]" value="{{ old("rooms.types.$index.price", $room['price']) }}" maxlength="100" required>
                            @error("rooms.types.$index.price")<span class="admin-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin-field">
                            <label for="room-{{ $index }}-capacity">Capacity</label>
                            @php($selectedCapacity = old("rooms.types.$index.capacity", $room['capacity'] ?? ''))
                            <select id="room-{{ $index }}-capacity" name="rooms[types][{{ $index }}][capacity]" required>
                                @foreach (['1 guest', '2 guests', '3 guests', '4 guests', '5 guests', '6 guests'] as $capacity)
                                    <option value="{{ $capacity }}" @selected($selectedCapacity === $capacity)>{{ $capacity }}</option>
                                @endforeach
                            </select>
                            @error("rooms.types.$index.capacity")<span class="admin-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin-field">
                            <label for="room-{{ $index }}-bed-type">Bed type</label>
                            @php($selectedBedType = old("rooms.types.$index.bed_type", $room['bed_type'] ?? ''))
                            <input id="room-{{ $index }}-bed-type" name="rooms[types][{{ $index }}][bed_type]" value="{{ $selectedBedType }}" maxlength="80" required>
                            @error("rooms.types.$index.bed_type")<span class="admin-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin-field admin-field--wide">
                            <label for="room-{{ $index }}-description">Description</label>
                            <textarea id="room-{{ $index }}-description" name="rooms[types][{{ $index }}][description]" rows="2" maxlength="400" required>{{ old("rooms.types.$index.description", $room['description']) }}</textarea>
                            @error("rooms.types.$index.description")<span class="admin-error">{{ $message }}</span>@enderror
                        </div>
                        <fieldset class="admin-field admin-field--wide admin-amenities">
                            <legend>Included amenities</legend>
                            @foreach (['wifi' => 'Wifi', 'bed' => 'Bed', 'room_service' => 'Room service', 'breakfast' => 'Breakfast'] as $amenityValue => $amenityName)
                                <label>
                                    <input type="checkbox" name="rooms[types][{{ $index }}][amenities][]"
                                        value="{{ $amenityValue }}"
                                        @checked(in_array($amenityValue, old("rooms.types.$index.amenities", $room['amenities'] ?? []), true))>
                                    {{ $amenityName }}
                                </label>
                            @endforeach
                        </fieldset>
                        <div class="admin-image-upload admin-image-upload--room" data-room-dropzone>
                            <input type="hidden" name="rooms[types][{{ $index }}][current_image]" value="{{ old("rooms.types.$index.current_image", $room['image']) }}">
                            <span class="admin-room-drop-hint">Drop a photo here, or browse to select one.</span>
                            <input class="admin-native-file-input" id="room-{{ $index }}-image" name="rooms[types][{{ $index }}][image_upload]" type="file" accept="image/jpeg,image/png,image/webp" data-room-file @required(blank(old("rooms.types.$index.current_image", $room['image'])))>
                            <label class="admin-room-upload-button" for="room-{{ $index }}-image">Browse photo</label>
                            <small data-room-upload-status role="status">Required for new rooms. JPG, PNG, or WebP; maximum 5 MB.</small>
                            @error("rooms.types.$index.image_upload")<span class="admin-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin-field admin-field--wide">
                            <label for="room-{{ $index }}-image-alt">Image description</label>
                            <input id="room-{{ $index }}-image-alt" name="rooms[types][{{ $index }}][image_alt]" value="{{ old("rooms.types.$index.image_alt", $room['image_alt']) }}" maxlength="180" required>
                            @error("rooms.types.$index.image_alt")<span class="admin-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin-room-card__actions">
                            <button class="admin-button admin-button--small" type="submit" data-save-room-item>Save changes</button>
                            <button class="admin-remove-room" type="button" data-remove-room>Remove room</button>
                        </div>
                    </div>
                </details>
            @endforeach
            </div>
        </section>
        @else
        <section class="admin-card admin-section" id="gallery-fields" aria-label="Gallery">
            <div class="admin-room-toolbar admin-gallery-toolbar">
                <div>
                    <p class="admin-room-toolbar__eyebrow">Gallery collection</p>
                    <p><strong><span data-gallery-count>{{ count($galleryImages) }}</span> / 18 images</strong> in this gallery</p>
                    <small class="admin-gallery-minimum-note">Deleting an image saves immediately. At least 6 images must remain.</small>
                </div>
                <div class="admin-gallery-toolbar__actions">
                    <button class="admin-button admin-button--add" type="button" data-add-gallery @disabled(count($galleryImages) >= 18)>
                        <span aria-hidden="true">＋</span> Add gallery image
                    </button>
                </div>
            </div>
            <details class="admin-compact-details admin-compact-details--page" @if ($errors->any()) open @endif>
                <summary>Gallery heading and supporting text <span>Expand to edit</span></summary>
                <div class="admin-fields admin-compact-details__content">
                    <div class="admin-field">
                        <label for="gallery-title-first">Heading, first line</label>
                        <input id="gallery-title-first" name="gallery[title_first]" value="{{ old('gallery.title_first', $content['gallery']['title_first']) }}" maxlength="80" required>
                        @error('gallery.title_first')<span class="admin-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="admin-field">
                        <label for="gallery-title-second">Heading, second line</label>
                        <input id="gallery-title-second" name="gallery[title_second]" value="{{ old('gallery.title_second', $content['gallery']['title_second']) }}" maxlength="80" required>
                        @error('gallery.title_second')<span class="admin-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="admin-field admin-field--wide">
                        <label for="gallery-intro">Supporting text</label>
                        <textarea id="gallery-intro" name="gallery[intro]" rows="2" maxlength="300" required>{{ old('gallery.intro', $content['gallery']['intro']) }}</textarea>
                        @error('gallery.intro')<span class="admin-error">{{ $message }}</span>@enderror
                    </div>
                </div>
            </details>

            <div data-gallery-list>
                @foreach ($galleryImages as $index => $image)
                    <details class="admin-subsection admin-compact-details admin-compact-details--item admin-compact-details--gallery" data-gallery-item @if ($errors->any()) open @endif>
                        <summary class="admin-compact-details__summary">
                            <img class="admin-compact-details__thumb" @if (filled($image['image'])) src="{{ asset($image['image']) }}" @endif alt="" loading="lazy" data-gallery-thumb>
                            <span class="admin-compact-details__caption" data-gallery-summary-index>Image {{ $index + 1 }}</span>
                        </summary>
                        <div class="admin-fields">
                            <input type="hidden" name="gallery[images][{{ $index }}][current_image]" value="{{ $image['image'] }}">
                            <div class="admin-image-upload admin-image-upload--gallery" data-gallery-dropzone>
                                <span class="admin-room-drop-hint">Drop a photo here, or browse to select one.</span>
                                <input class="admin-native-file-input" id="gallery-{{ $index }}-image" name="gallery[images][{{ $index }}][image_upload]" type="file" accept="image/jpeg,image/png,image/webp" data-gallery-image-input @required(blank($image['image']))>
                                <label class="admin-room-upload-button" for="gallery-{{ $index }}-image">Browse photo</label>
                                <small data-gallery-upload-status role="status">Required for new images. JPG, PNG, or WebP; maximum 5 MB.</small>
                                @error("gallery.images.$index.image_upload")<span class="admin-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="admin-field">
                                <label for="gallery-{{ $index }}-caption">Caption</label>
                                <input id="gallery-{{ $index }}-caption" name="gallery[images][{{ $index }}][caption]" value="{{ old("gallery.images.$index.caption", $image['caption']) }}" maxlength="120" required>
                                @error("gallery.images.$index.caption")<span class="admin-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="admin-field">
                                <label for="gallery-{{ $index }}-alt">Image description</label>
                                <input id="gallery-{{ $index }}-alt" name="gallery[images][{{ $index }}][alt]" value="{{ old("gallery.images.$index.alt", $image['alt']) }}" maxlength="180" required>
                                @error("gallery.images.$index.alt")<span class="admin-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="admin-field">
                                <label for="gallery-{{ $index }}-credit">Photo credit (optional)</label>
                                <input id="gallery-{{ $index }}-credit" name="gallery[images][{{ $index }}][credit]" value="{{ old("gallery.images.$index.credit", $image['credit']) }}" maxlength="180">
                                @error("gallery.images.$index.credit")<span class="admin-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="admin-field">
                                <label for="gallery-{{ $index }}-credit-url">Credit link (optional)</label>
                                <input id="gallery-{{ $index }}-credit-url" name="gallery[images][{{ $index }}][credit_url]" type="url" value="{{ old("gallery.images.$index.credit_url", $image['credit_url']) }}" maxlength="2048">
                                @error("gallery.images.$index.credit_url")<span class="admin-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="admin-gallery-item__actions">
                                <button class="admin-remove-gallery-image" type="button" data-remove-gallery-image @disabled(count($galleryImages) <= 6)>Delete image</button>
                            </div>
                        </div>
                    </details>
                @endforeach
            </div>
        </section>
        @endif

        </div>
    </form>

    @if ($section === 'rooms')
        <dialog class="admin-logout-dialog admin-room-dialog" data-room-dialog aria-labelledby="admin-room-dialog-title" aria-describedby="admin-room-dialog-description">
            <form method="dialog" class="admin-logout-dialog__card admin-room-dialog__card" data-room-dialog-form>
                <div class="admin-room-dialog__heading">
                    <div>
                        <p class="admin-eyebrow">Room inventory</p>
                        <h2 id="admin-room-dialog-title">Add a room</h2>
                        <p id="admin-room-dialog-description">Fill in the room details and save to add it to the Rooms page.</p>
                    </div>
                    <button class="admin-room-dialog__close" type="button" aria-label="Close dialog" data-room-dialog-cancel>×</button>
                </div>
                <div class="admin-room-dialog__fields" data-room-dialog-fields></div>
                <div class="admin-room-dialog__actions">
                    <button class="admin-dialog-button admin-dialog-button--cancel" type="button" data-room-dialog-cancel>Cancel</button>
                    <button class="admin-button" type="button" data-save-rooms>Save Rooms</button>
                </div>
            </form>
        </dialog>
    @else
        <dialog class="admin-logout-dialog admin-room-dialog admin-gallery-dialog" data-gallery-dialog aria-labelledby="admin-gallery-dialog-title" aria-describedby="admin-gallery-dialog-description">
            <form method="dialog" class="admin-logout-dialog__card admin-room-dialog__card" data-gallery-dialog-form>
                <div class="admin-room-dialog__heading">
                    <div>
                        <p class="admin-eyebrow">Gallery collection</p>
                        <h2 id="admin-gallery-dialog-title">Add gallery image</h2>
                        <p id="admin-gallery-dialog-description">Choose a photo and add its caption and accessible image description. Photo credits are optional.</p>
                    </div>
                    <button class="admin-room-dialog__close" type="button" aria-label="Close dialog" data-gallery-dialog-cancel>×</button>
                </div>
                <div class="admin-room-dialog__fields admin-gallery-dialog__fields" data-gallery-dialog-fields></div>
                <div class="admin-room-dialog__actions">
                    <button class="admin-dialog-button admin-dialog-button--cancel" type="button" data-gallery-dialog-cancel>Cancel</button>
                    <button class="admin-button" type="button" data-save-gallery>Save Gallery</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection
