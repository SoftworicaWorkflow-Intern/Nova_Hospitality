<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_rooms_page_discloses_draft_status_and_shows_four_proposed_categories(): void
    {
        $response = $this->get(route('rooms.index'));

        $response->assertOk()
            ->assertSee('class="site-header"', false)
            ->assertDontSee('site-header--home')
            ->assertSee('Room details, rates, services, and availability must be confirmed with Nova Hospitality.')
            ->assertSee('Suite Room')
            ->assertSee('Deluxe Room')
            ->assertSee('Twin Room')
            ->assertSee('Family Room')
            ->assertSee('Rs 3000/nett')
            ->assertSee('Rs 2500/nett')
            ->assertSee('Rs 2000/nett')
            ->assertSee('Book Now')
            ->assertSee('Wifi')
            ->assertSee('Breakfast')
            ->assertSee('images/suite-room.jpeg', false)
            ->assertSee('images/deluxe-room.webp', false)
            ->assertSee('images/twin-room.jpeg', false)
            ->assertSee('images/family-room.jpg', false)
            ->assertSee('Illustrative reference · not a Nova room');

        self::assertSame(4, preg_match_all('/<article class="room-option/', (string) $response->getContent()));
    }

    public function test_navigation_links_to_the_rooms_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('rooms.index').'"', false);
    }
}
