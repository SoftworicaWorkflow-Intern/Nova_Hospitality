<?php

namespace Tests\Feature;

use App\Models\HomepageContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_require_authentication(): void
    {
        $this->get(route('admin.content.edit'))
            ->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-password-toggle', false)
            ->assertSee('admin-password-toggle__icon', false);
    }

    public function test_rooms_and_gallery_have_separate_editors(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->get(route('admin.content.edit'))
            ->assertOk()
            ->assertDontSee('Section 03')
            ->assertSee('id="rooms-fields"', false)
            ->assertSee('data-room-list', false)
            ->assertSee('data-room-dialog', false)
            ->assertSee('data-save-rooms', false)
            ->assertDontSee('data-section-editor-dialog', false)
            ->assertSee('Add New Room')
            ->assertSee('admin-native-file-input', false)
            ->assertSee('Save Rooms')
            ->assertDontSee('type="submit">Save Rooms</button>', false)
            ->assertSee('Open a room to edit its details, or add a new room.')
            ->assertSee('Room 1')
            ->assertSee('Suite Room')
            ->assertSee('admin-room-card__edit', false)
            ->assertSee('data-room-name-select', false)
            ->assertSee('Other (custom name)')
            ->assertSee('data-room-name-custom', false)
            ->assertSee('Capacity')
            ->assertSee('Bed type')
            ->assertSee('data-add-room', false)
            ->assertSee('type="submit" data-save-room-item', false)
            ->assertSeeInOrder(['Save changes', 'Remove room'])
            ->assertSee('data-room-dialog', false)
            ->assertSee('data-room-dialog-form', false)
            ->assertSee('Add a room')
            ->assertSee('save to add it to the Rooms page')
            ->assertDontSee('type="submit">Add room</button>', false)
            ->assertSee('Included amenities')
            ->assertSee('Remove room')
            ->assertSee('data-room-dropzone', false)
            ->assertSee('admin-image-upload--room', false)
            ->assertSee('data-room-file', false)
            ->assertSee('Drop a photo here, or browse to select one.')
            ->assertSee('Browse photo')
            ->assertDontSee('Page heading, notice and feature photo')
            ->assertDontSee('Room label')
            ->assertDontSee('Services and amenities')
            ->assertDontSee('Availability')
            ->assertDontSee('Section 05')
            ->assertDontSee('Gallery heading and supporting text');

        $this->actingAs($admin)
            ->get(route('admin.content.edit', ['section' => 'gallery']))
            ->assertOk()
            ->assertDontSee('Section 05')
            ->assertSee('data-gallery-list', false)
            ->assertSee('data-gallery-item', false)
            ->assertSee('data-add-gallery', false)
            ->assertDontSee('data-save-gallery-changes', false)
            ->assertSee('data-remove-gallery-image', false)
            ->assertSee('Delete image')
            ->assertSee('Deleting an image saves immediately. At least 6 images must remain.')
            ->assertDontSee('data-save-room-item', false)
            ->assertSee('data-gallery-dialog', false)
            ->assertSee('data-save-gallery', false)
            ->assertSee('Add gallery image')
            ->assertSee('Save Gallery')
            ->assertSee('admin-native-file-input', false)
            ->assertSee('Gallery heading and supporting text')
            ->assertSee('Image 1')
            ->assertSee('admin-image-upload--gallery', false)
            ->assertSee('Drop a photo here, or browse to select one.')
            ->assertSee('Browse photo')
            ->assertSee('Caption')
            ->assertSee('Image description')
            ->assertSee('Photo credit (optional)')
            ->assertSee('Credit link (optional)')
            ->assertDontSee('Section 03')
            ->assertDontSee('Room inventory');
    }

    public function test_regular_users_cannot_sign_in_to_the_admin_panel(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->post(route('admin.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($user)
            ->get(route('admin.content.edit'))
            ->assertForbidden();
    }

    public function test_admin_can_update_rooms_and_gallery_without_changing_other_sections(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $existingContent = config('homepage');
        $existingContent['hero']['title_first'] = 'Previously saved hero copy';
        $existingContent['about']['intro'] = 'Previously saved about copy';
        $existingContent['experience']['intro'] = 'Previously saved experience copy';
        $existingContent['contact']['intro'] = 'Previously saved contact copy';
        $existingRecord = new HomepageContent;
        $existingRecord->id = 1;
        $existingRecord->content = $existingContent;
        $existingRecord->save();

        $payload = $this->editorPayload();
        $payload['section'] = 'rooms';
        $payload['rooms']['types'][0]['image_upload'] = $this->fakePng();
        $payload['rooms']['types'][0]['price'] = 'NPR 2,500 (test)';
        $payload['rooms']['types'][] = [
            'name' => 'Junior Suite',
            'description' => 'A newly added room that appears on the homepage.',
            'price' => 'NPR 8,000',
            'capacity' => '2 guests',
            'bed_type' => 'King bed',
            'amenities' => ['wifi', 'bed'],
            'image_alt' => 'Junior Suite room',
            'image_upload' => $this->fakePng(),
        ];

        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->put(route('admin.content.update'), $payload)
            ->assertRedirect(route('admin.content.edit', ['section' => 'rooms']))
            ->assertSessionHas('success');

        $savedContent = HomepageContent::query()->firstOrFail()->content;

        self::assertSame('Previously saved hero copy', $savedContent['hero']['title_first']);
        self::assertSame('Previously saved about copy', $savedContent['about']['intro']);
        self::assertSame('Previously saved experience copy', $savedContent['experience']['intro']);
        self::assertSame('Previously saved contact copy', $savedContent['contact']['intro']);
        self::assertSame('NPR 2,500 (test)', $savedContent['rooms']['types'][0]['price']);
        self::assertSame('Junior Suite', $savedContent['rooms']['types'][4]['name']);
        self::assertSame($existingContent['rooms']['title_first'], $savedContent['rooms']['title_first']);
        self::assertArrayNotHasKey('label', $savedContent['rooms']['types'][0]);
        self::assertArrayNotHasKey('services', $savedContent['rooms']['types'][0]);
        self::assertArrayNotHasKey('availability', $savedContent['rooms']['types'][0]);
        self::assertSame('Kaski, Nepal', $savedContent['gallery']['images'][0]['caption']);
        self::assertSame($existingContent['rooms']['image'], $savedContent['rooms']['image']);
        self::assertStringStartsWith('storage/homepage/', $savedContent['rooms']['types'][0]['image']);
        Storage::disk('public')->assertExists(substr($savedContent['rooms']['types'][0]['image'], strlen('storage/')));

        $this->get(route('rooms.index'))
            ->assertOk()
            ->assertSee('NPR 2,500 (test)')
            ->assertSee('Junior Suite')
            ->assertSee('NPR 8,000')
            ->assertSee('A newly added room that appears on the homepage.')
            ->assertSee('Junior Suite room');
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Previously saved hero copy')
            ->assertSee('Junior Suite')
            ->assertSee('NPR 8,000')
            ->assertSee('A newly added room that appears on the homepage.')
            ->assertDontSee('Kaski, Nepal');
    }

    public function test_admin_can_remove_a_room_and_its_unused_uploaded_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $existingContent = config('homepage');
        $removedImagePath = 'storage/homepage/room-removed.png';
        $retainedImagePath = 'storage/homepage/room-retained.png';
        $existingContent['rooms']['types'][0]['image'] = $removedImagePath;
        $existingContent['rooms']['types'][1]['image'] = $retainedImagePath;
        Storage::disk('public')->put('homepage/room-removed.png', 'removed image');
        Storage::disk('public')->put('homepage/room-retained.png', 'retained image');

        $record = new HomepageContent;
        $record->id = 1;
        $record->content = $existingContent;
        $record->save();

        $payload = $this->editorPayload();
        $payload['section'] = 'rooms';
        foreach ($payload['rooms']['types'] as $index => $room) {
            $payload['rooms']['types'][$index]['current_image'] = $existingContent['rooms']['types'][$index]['image'];
        }
        array_splice($payload['rooms']['types'], 0, 1);

        $this->actingAs($admin)
            ->put(route('admin.content.update'), $payload)
            ->assertRedirect(route('admin.content.edit', ['section' => 'rooms']))
            ->assertSessionHas('success', 'Rooms updated.');

        $savedRooms = HomepageContent::query()->findOrFail(1)->content['rooms']['types'];
        self::assertCount(count($existingContent['rooms']['types']) - 1, $savedRooms);
        self::assertSame($retainedImagePath, $savedRooms[0]['image']);
        self::assertSame($existingContent['rooms']['types'][1]['name'], $savedRooms[0]['name']);
        Storage::disk('public')->assertMissing('homepage/room-removed.png');
        Storage::disk('public')->assertExists('homepage/room-retained.png');
    }

    public function test_admin_can_update_gallery_without_changing_rooms(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $existingContent = config('homepage');
        $existingRecord = new HomepageContent;
        $existingRecord->id = 1;
        $existingRecord->content = $existingContent;
        $existingRecord->save();

        $payload = $this->galleryPayload();
        $payload['gallery']['images'][0]['caption'] = 'A refreshed gallery caption';
        $payload['gallery']['images'][0]['alt'] = 'Updated gallery image description';
        $payload['gallery']['images'][0]['credit'] = 'Nova Hospitality';
        $payload['gallery']['images'][0]['credit_url'] = 'https://example.com/credits';
        $payload['gallery']['images'][0]['image_upload'] = $this->fakePng();

        $this->actingAs($admin)
            ->put(route('admin.content.update'), $payload)
            ->assertRedirect(route('admin.content.edit', ['section' => 'gallery']))
            ->assertSessionHas('success', 'Gallery updated.');

        $savedContent = HomepageContent::query()->firstOrFail()->content;

        self::assertSame($existingContent['rooms']['types'][0]['price'], $savedContent['rooms']['types'][0]['price']);
        self::assertSame('A refreshed gallery caption', $savedContent['gallery']['images'][0]['caption']);
        self::assertSame('Updated gallery image description', $savedContent['gallery']['images'][0]['alt']);
        self::assertSame('Nova Hospitality', $savedContent['gallery']['images'][0]['credit']);
        self::assertSame('https://example.com/credits', $savedContent['gallery']['images'][0]['credit_url']);
        self::assertStringStartsWith('storage/homepage/', $savedContent['gallery']['images'][0]['image']);
        Storage::disk('public')->assertExists(substr($savedContent['gallery']['images'][0]['image'], strlen('storage/')));
    }

    public function test_admin_can_delete_a_gallery_image_and_its_stored_file(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $existingContent = config('homepage');
        $removedImagePath = 'storage/homepage/gallery-removed.png';
        $retainedImagePath = 'storage/homepage/gallery-retained.png';
        Storage::disk('public')->put('homepage/gallery-removed.png', 'removed image');
        Storage::disk('public')->put('homepage/gallery-retained.png', 'retained image');
        $existingContent['gallery']['images'][0]['image'] = $removedImagePath;
        $existingContent['gallery']['images'][1]['image'] = $retainedImagePath;

        $record = new HomepageContent;
        $record->id = 1;
        $record->content = $existingContent;
        $record->save();

        $payload = $this->galleryPayload();
        $payload['gallery']['images'][0]['current_image'] = $removedImagePath;
        $payload['gallery']['images'][1]['current_image'] = $retainedImagePath;
        array_splice($payload['gallery']['images'], 0, 1);

        $this->actingAs($admin)
            ->put(route('admin.content.update'), $payload)
            ->assertRedirect(route('admin.content.edit', ['section' => 'gallery']))
            ->assertSessionHas('success', 'Gallery updated.');

        $savedImages = HomepageContent::query()->findOrFail(1)->content['gallery']['images'];
        self::assertCount(count($existingContent['gallery']['images']) - 1, $savedImages);
        self::assertSame($existingContent['gallery']['images'][1]['caption'], $savedImages[0]['caption']);
        self::assertSame($retainedImagePath, $savedImages[0]['image']);
        Storage::disk('public')->assertMissing('homepage/gallery-removed.png');
        Storage::disk('public')->assertExists('homepage/gallery-retained.png');
    }

    public function test_gallery_update_rejects_an_image_path_outside_the_existing_gallery(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $existingContent = config('homepage');
        $record = new HomepageContent;
        $record->id = 1;
        $record->content = $existingContent;
        $record->save();
        $payload = $this->galleryPayload();
        $payload['gallery']['images'][0]['current_image'] = 'storage/homepage/not-in-gallery.png';
        $editorUrl = route('admin.content.edit', ['section' => 'gallery']);

        $this->actingAs($admin)
            ->from($editorUrl)
            ->put(route('admin.content.update'), $payload)
            ->assertRedirect($editorUrl)
            ->assertSessionHasErrors('gallery.images.0.current_image');

        self::assertSame($existingContent, HomepageContent::query()->findOrFail(1)->content);
    }

    public function test_gallery_cannot_be_saved_with_fewer_than_six_images(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $payload = $this->galleryPayload();
        $payload['gallery']['images'] = array_slice($payload['gallery']['images'], 0, 5);
        $editorUrl = route('admin.content.edit', ['section' => 'gallery']);

        $this->actingAs($admin)
            ->from($editorUrl)
            ->put(route('admin.content.update'), $payload)
            ->assertRedirect($editorUrl)
            ->assertSessionHasErrors('gallery.images');

        $this->assertDatabaseCount('homepage_contents', 0);
    }

    public function test_admin_can_add_gallery_images_up_to_the_limit_of_eighteen(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $payload = $this->galleryPayload();

        for ($index = count($payload['gallery']['images']); $index < 18; $index++) {
            $payload['gallery']['images'][] = [
                'caption' => "New gallery caption $index",
                'alt' => "New gallery image $index",
                'credit' => '',
                'credit_url' => '',
                'image_upload' => $this->fakePng(),
            ];
        }

        $this->actingAs($admin)
            ->put(route('admin.content.update'), $payload)
            ->assertRedirect(route('admin.content.edit', ['section' => 'gallery']))
            ->assertSessionHas('success', 'Gallery updated.');

        $savedImages = HomepageContent::query()->firstOrFail()->content['gallery']['images'];
        self::assertCount(18, $savedImages);
        self::assertSame('New gallery caption 17', $savedImages[17]['caption']);
        self::assertSame('New gallery image 17', $savedImages[17]['alt']);
        Storage::disk('public')->assertExists(substr($savedImages[17]['image'], strlen('storage/')));
    }

    public function test_gallery_rejects_more_than_eighteen_images(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $payload = $this->galleryPayload();

        for ($index = count($payload['gallery']['images']); $index < 19; $index++) {
            $payload['gallery']['images'][] = [
                'caption' => "New gallery caption $index",
                'alt' => "New gallery image $index",
                'image_upload' => $this->fakePng(),
            ];
        }

        $editorUrl = route('admin.content.edit', ['section' => 'gallery']);
        $this->actingAs($admin)
            ->from($editorUrl)
            ->put(route('admin.content.update'), $payload)
            ->assertRedirect($editorUrl)
            ->assertSessionHasErrors('gallery.images');

        $this->assertDatabaseCount('homepage_contents', 0);
    }

    public function test_new_gallery_images_require_a_photo(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $payload = $this->galleryPayload();
        $payload['gallery']['images'][] = [
            'caption' => 'Gallery image with no photo',
            'alt' => 'Gallery image with no photo',
        ];
        $editorUrl = route('admin.content.edit', ['section' => 'gallery']);

        $this->followingRedirects()
            ->actingAs($admin)
            ->from($editorUrl)
            ->put(route('admin.content.update'), $payload)
            ->assertOk()
            ->assertSee('Gallery image with no photo')
            ->assertSee('A gallery image is required.')
            ->assertSee('class="admin-error">A gallery image is required.</span>', false);

        $this->assertDatabaseCount('homepage_contents', 0);
    }

    public function test_new_gallery_images_require_a_caption(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $payload = $this->galleryPayload();
        $payload['gallery']['images'][] = [
            'alt' => 'Accessible image description',
            'image_upload' => $this->fakePng(),
        ];
        $editorUrl = route('admin.content.edit', ['section' => 'gallery']);

        $this->actingAs($admin)
            ->from($editorUrl)
            ->put(route('admin.content.update'), $payload)
            ->assertRedirect($editorUrl)
            ->assertSessionHasErrors('gallery.images.12.caption');

        $this->assertDatabaseCount('homepage_contents', 0);
    }

    public function test_admin_content_validation_rejects_non_image_uploads(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $payload = $this->editorPayload();
        $payload['rooms']['types'][0]['image_upload'] = UploadedFile::fake()->create('notes.txt', 2, 'text/plain');

        $this->actingAs($admin)
            ->from(route('admin.content.edit'))
            ->put(route('admin.content.update'), $payload)
            ->assertRedirect(route('admin.content.edit'))
            ->assertSessionHasErrors('rooms.types.0.image_upload');

        $this->assertDatabaseCount('homepage_contents', 0);
    }

    public function test_room_without_photo_remains_visible_with_its_validation_error(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $payload = $this->editorPayload();
        $payload['rooms']['types'][] = [
            'name' => 'New Garden Suite',
            'description' => 'A newly added garden suite.',
            'price' => 'NPR 9,000',
            'capacity' => '2 guests',
            'bed_type' => 'King bed',
            'amenities' => [],
            'image_alt' => 'New Garden Suite room',
        ];
        $editorUrl = route('admin.content.edit', ['section' => 'rooms']);

        $this->followingRedirects()
            ->actingAs($admin)
            ->from($editorUrl)
            ->put(route('admin.content.update'), $payload)
            ->assertOk()
            ->assertSee('New Garden Suite')
            ->assertSee('Please review the highlighted fields and try again.')
            ->assertSee('A room image is required.')
            ->assertSee('class="admin-error">A room image is required.</span>', false)
            ->assertSee('Required for new rooms.');
    }

    private function editorPayload(): array
    {
        $content = config('homepage');

        return [
            'rooms' => [
                'types' => array_map(static fn (array $room): array => [
                    'name' => $room['name'],
                    'description' => $room['description'],
                    'price' => $room['price'],
                    'capacity' => $room['capacity'],
                    'bed_type' => $room['bed_type'],
                    'amenities' => $room['amenities'] ?? [],
                    'image_alt' => $room['image_alt'],
                ], $content['rooms']['types']),
            ],
        ];
    }

    private function galleryPayload(): array
    {
        $content = config('homepage');

        return [
            'section' => 'gallery',
            'gallery' => [
                'title_first' => $content['gallery']['title_first'],
                'title_second' => $content['gallery']['title_second'],
                'intro' => $content['gallery']['intro'],
                'images' => array_map(static fn (array $image): array => [
                    'current_image' => $image['image'],
                    'caption' => $image['caption'],
                    'alt' => $image['alt'],
                    'credit' => $image['credit'],
                    'credit_url' => $image['credit_url'],
                ], $content['gallery']['images']),
            ],
        ];
    }

    private function fakePng(): UploadedFile
    {
        $image = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lSYAAAAASUVORK5CYII=',
            true,
        );

        self::assertIsString($image);

        return UploadedFile::fake()->createWithContent('hero.png', $image);
    }
}
