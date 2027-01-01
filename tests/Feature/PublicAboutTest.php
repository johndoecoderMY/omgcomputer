<?php

namespace Tests\Feature;

use Database\Seeders\CompanyProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicAboutTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_is_guest_accessible_and_shows_company_information(): void
    {
        $this->seed(CompanyProfileSeeder::class);

        $this->assertGuest();
        $this->assertSame(url('/about'), route('about'));

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('<title>About OMG Computer in Kampar, Perak | OMG Computer</title>', false)
            ->assertSee('<link rel="canonical" href="'.route('about').'">', false)
            ->assertSee('Technology should make life easier.')
            ->assertSee('Clear advice')
            ->assertSee('Your approval first')
            ->assertSee('Computer repair & upgrades')
            ->assertSee('<h2 class="h4 text-1000 mt-2 mb-2">OMG Empire</h2>', false)
            ->assertSee('SSM registration no.')
            ->assertSee('OMG Computer is owned by OMG Empire.')
            ->assertSee('202603286108')
            ->assertSee('Business address')
            ->assertSee('2237 Jalan Seksyen 2/7')
            ->assertSee('Taman Bandar Barat')
            ->assertSee('Kampar, Perak')
            ->assertSee('mailto:support@omgcomputer.my', false)
            ->assertDontSee('Message us on WhatsApp')
            ->assertSee('WhatsApp us')
            ->assertDontSee('Contact OMG Computer')
            ->assertSee(asset('assets/img/omg/hero-technician-768.webp'), false)
            ->assertSee(route('bookings.create'), false)
            ->assertSee(route('shop.public'), false)
            ->assertDontSee('<li class="nav-item"><a class="nav-link px-lg-2 text-center text-lg-start" href="'.route('about').'">About us</a></li>', false)
            ->assertSee('href="'.route('about').'"', false);
    }
}
