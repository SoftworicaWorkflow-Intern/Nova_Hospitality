<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\HomepageContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminContentController extends Controller
{
    public function edit(Request $request): View
    {
        $content = array_replace_recursive(
            config('homepage'),
            HomepageContent::query()->find(1)?->content ?? [],
        );
        $section = $request->query('section') === 'gallery' ? 'gallery' : 'rooms';
        $roomTypes = old('rooms.types');

        if (! is_array($roomTypes)) {
            $roomTypes = $content['rooms']['types'];
        }

        $roomDefaults = [
            'name' => '',
            'description' => '',
            'price' => '',
            'capacity' => '',
            'bed_type' => '',
            'amenities' => [],
            'image' => '',
            'image_alt' => '',
        ];

        foreach ($roomTypes as $index => $room) {
            $room = is_array($room) ? $room : [];
            $savedRoom = $content['rooms']['types'][$index] ?? [];
            $roomTypes[$index] = array_replace($roomDefaults, $savedRoom, $room);
        }

        $galleryImages = old('gallery.images');
        if (! is_array($galleryImages)) {
            $galleryImages = $content['gallery']['images'];
        }

        $galleryImageDefaults = [
            'image' => '',
            'caption' => '',
            'alt' => '',
            'credit' => '',
            'credit_url' => '',
        ];
        $galleryImagePaths = array_column($content['gallery']['images'], 'image');

        foreach ($galleryImages as $index => $image) {
            $image = is_array($image) ? $image : [];
            if (array_key_exists('current_image', $image)) {
                $currentImage = $image['current_image'];
                $image['image'] = is_string($currentImage) && in_array($currentImage, $galleryImagePaths, true)
                    ? $currentImage
                    : '';
                unset($image['current_image']);
            }
            $savedImage = $content['gallery']['images'][$index] ?? [];
            $galleryImages[$index] = array_replace($galleryImageDefaults, $savedImage, $image);
        }

        return view('admin.homepage', [
            'content' => $content,
            'section' => $section,
            'roomTypes' => $roomTypes,
            'galleryImages' => $galleryImages,
            'unreadMessages' => ContactMessage::query()->whereNull('read_at')->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $section = $request->input('section') === 'gallery' ? 'gallery' : 'rooms';
        $roomRules = [
            'rooms.types' => ['required', 'array', 'min:1'],
            'rooms.types.*.name' => ['required', 'string', 'max:80'],
            'rooms.types.*.description' => ['required', 'string', 'max:400'],
            'rooms.types.*.price' => ['required', 'string', 'max:100'],
            'rooms.types.*.capacity' => ['required', 'string', 'in:1 guest,2 guests,3 guests,4 guests,5 guests,6 guests'],
            'rooms.types.*.bed_type' => ['required', 'string', 'max:80'],
            'rooms.types.*.amenities' => ['nullable', 'array'],
            'rooms.types.*.amenities.*' => ['required', 'string', 'in:wifi,bed,room_service,breakfast'],
            'rooms.types.*.current_image' => ['nullable', 'string', 'max:2048'],
            'rooms.types.*.image_alt' => ['required', 'string', 'max:180'],
            'rooms.types.*.image_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
        $galleryRules = [
            'gallery.title_first' => ['required', 'string', 'max:80'],
            'gallery.title_second' => ['required', 'string', 'max:80'],
            'gallery.intro' => ['required', 'string', 'max:300'],
            'gallery.images' => ['required', 'array', 'between:6,18'],
            'gallery.images.*.current_image' => ['nullable', 'string', 'max:2048'],
            'gallery.images.*.caption' => ['required', 'string', 'max:120'],
            'gallery.images.*.alt' => ['required', 'string', 'max:180'],
            'gallery.images.*.credit' => ['nullable', 'string', 'max:180'],
            'gallery.images.*.credit_url' => ['nullable', 'url', 'max:2048'],
            'gallery.images.*.image_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
        $validated = $request->validate($section === 'gallery' ? $galleryRules : $roomRules);

        $record = HomepageContent::query()->find(1) ?? new HomepageContent;
        $current = array_replace_recursive(config('homepage'), $record->content ?? []);

        if ($section === 'rooms') {
            foreach ($validated['rooms']['types'] as $index => $room) {
                $currentImage = $room['current_image']
                    ?? ($current['rooms']['types'][$index]['image'] ?? null);

                if (! $currentImage && ! $request->hasFile("rooms.types.$index.image_upload")) {
                    throw ValidationException::withMessages([
                        "rooms.types.$index.image_upload" => 'A room image is required.',
                    ]);
                }
            }
        } else {
            $currentGalleryImages = $current['gallery']['images'] ?? [];
            $currentGalleryImagePaths = array_column($currentGalleryImages, 'image');

            foreach ($validated['gallery']['images'] as $index => $image) {
                $currentImage = array_key_exists('current_image', $image)
                    ? ($image['current_image'] ?? '')
                    : ($currentGalleryImages[$index]['image'] ?? '');

                if ($currentImage !== '' && ! in_array($currentImage, $currentGalleryImagePaths, true)) {
                    throw ValidationException::withMessages([
                        "gallery.images.$index.current_image" => 'The selected gallery image is invalid.',
                    ]);
                }

                if (! $currentImage && ! $request->hasFile("gallery.images.$index.image_upload")) {
                    throw ValidationException::withMessages([
                        "gallery.images.$index.image_upload" => 'A gallery image is required.',
                    ]);
                }
            }
        }

        if (! $record->exists) {
            $record->id = 1;
        }

        $replacedImages = [];
        $content = $current;
        if ($section === 'rooms') {
            $content['rooms']['types'] = [];

            foreach ($validated['rooms']['types'] as $index => $room) {
                $amenities = $room['amenities'] ?? [];

                $content['rooms']['types'][] = [
                    'name' => $room['name'],
                    'description' => $room['description'],
                    'price' => $room['price'],
                    'capacity' => $room['capacity'],
                    'bed_type' => $room['bed_type'],
                    'amenities' => array_values($amenities),
                    'image' => $this->storeImage(
                        $request->file("rooms.types.$index.image_upload"),
                        $room['current_image'] ?? ($current['rooms']['types'][$index]['image'] ?? ''),
                        $replacedImages,
                    ),
                    'image_alt' => $room['image_alt'],
                ];
            }

            $remainingRoomImages = array_column($content['rooms']['types'], 'image');
            foreach ($current['rooms']['types'] ?? [] as $currentRoom) {
                $previousImage = $currentRoom['image'] ?? '';

                if ($previousImage !== '' && ! in_array($previousImage, $remainingRoomImages, true)) {
                    $replacedImages[] = $previousImage;
                }
            }
        } else {
            $content['gallery'] = [
                'title_first' => $validated['gallery']['title_first'],
                'title_second' => $validated['gallery']['title_second'],
                'intro' => $validated['gallery']['intro'],
                'images' => [],
            ];

            foreach ($validated['gallery']['images'] as $index => $image) {
                $currentImage = array_key_exists('current_image', $image)
                    ? ($image['current_image'] ?? '')
                    : ($current['gallery']['images'][$index]['image'] ?? '');

                $content['gallery']['images'][] = [
                    'image' => $this->storeImage(
                        $request->file("gallery.images.$index.image_upload"),
                        $currentImage,
                        $replacedImages,
                    ),
                    'caption' => $image['caption'],
                    'alt' => $image['alt'],
                    'credit' => $image['credit'] ?? '',
                    'credit_url' => $image['credit_url'] ?? '',
                ];
            }

            $remainingGalleryImagePaths = array_column($content['gallery']['images'], 'image');
            foreach ($current['gallery']['images'] ?? [] as $galleryImage) {
                $previousImage = $galleryImage['image'] ?? '';
                if ($previousImage !== '' && ! in_array($previousImage, $remainingGalleryImagePaths, true)) {
                    $replacedImages[] = $previousImage;
                }
            }
        }
        $record->content = $content;
        $record->save();

        foreach (array_unique($replacedImages) as $image) {
            if (str_starts_with($image, 'storage/homepage/')) {
                Storage::disk('public')->delete(substr($image, strlen('storage/')));
            }
        }

        return redirect()
            ->route('admin.content.edit', ['section' => $section])
            ->with('success', ucfirst($section).' updated.');
    }

    /**
     * @param  list<string>  $replacedImages
     */
    private function storeImage(?UploadedFile $upload, string $currentPath, array &$replacedImages): string
    {
        if (! $upload) {
            return $currentPath;
        }

        $replacedImages[] = $currentPath;

        return 'storage/'.$upload->storePublicly('homepage', 'public');
    }
}
