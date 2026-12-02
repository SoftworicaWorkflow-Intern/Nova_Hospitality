<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StandalonePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_is_available_with_core_sections(): void
    {
        $response = $this->get('/about');

        $response
            ->assertOk()
            ->assertSeeText('Our story')
            ->assertSeeText('What we believe')
            ->assertSeeText('Warmth')
            ->assertSeeText('Comfort')
            ->assertSeeText('Community')
            ->assertSeeText('Visit Nova');
    }

    public function test_gallery_page_is_available_and_shows_all_gallery_images(): void
    {
        $response = $this->get(route('pages.gallery'));

        $response
            ->assertOk()
            ->assertSeeText('Explore Our')
            ->assertSeeText('These illustrative photographs')
            ->assertSee('data-gallery-image', false)
            ->assertSee('image-preview', false)
            ->assertDontSee('Kaski, Nepal');

        self::assertSame(12, preg_match_all('/<button class="gallery-item/', (string) $response->getContent()));
    }
}
