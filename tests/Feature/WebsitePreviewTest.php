<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebsitePreview;
use Database\Seeders\PlannerRoleSeeder;
use Database\Seeders\WebsitePreviewSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsitePreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_concept_seeder_publishes_demo_previews_and_copies_images_idempotently(): void
    {
        Storage::fake('public');
        foreach (config('website-preview-concepts') as $slug => $concept) {
            WebsitePreview::query()->create([
                'title' => $concept['previous_title'],
                'image_path' => 'website-previews/demo/previous-'.$slug.'.svg',
                'is_published' => true,
                'sort_order' => $concept['sort_order'],
            ]);
        }

        $this->seed(WebsitePreviewSeeder::class);

        $previews = WebsitePreview::query()->orderBy('sort_order')->get();
        $this->assertCount(3, $previews);
        $this->assertSame(
            collect(config('website-preview-concepts'))->pluck('title')->all(),
            $previews->pluck('title')->all(),
        );

        foreach ($previews as $preview) {
            $this->assertTrue($preview->is_published);
            $this->assertNotNull($preview->preview_url);
            $this->assertStringContainsString('/website-previews/concepts/', $preview->preview_url);
            $this->assertSame('Concept demo', $preview->category);
            $this->assertStringContainsString('not a client project', $preview->description);
            Storage::disk('public')->assertExists($preview->image_path);
            $this->assertCount(2, $preview->gallery_images);
            foreach ($preview->gallery_images as $galleryImage) {
                Storage::disk('public')->assertExists($galleryImage);
            }
        }

        $this->seed(WebsitePreviewSeeder::class);
        $this->assertDatabaseCount('website_previews', 3);
        foreach (config('website-preview-concepts') as $concept) {
            $this->assertDatabaseMissing('website_previews', ['title' => $concept['previous_title']]);
        }

        $this->get(route('website-previews.index'))
            ->assertOk()
            ->assertSee(config('website-preview-concepts.landing-page.title'))
            ->assertSee(config('website-preview-concepts.dashboard.title'))
            ->assertSee(str_replace('&', '&amp;', config('website-preview-concepts.pos-catalogue.title')), false)
            ->assertSee('See what your website could')
            ->assertSee('class="portfolio-breadcrumb"', false)
            ->assertSee('Back to OMG Computer')
            ->assertSee('portfolio-mosaic')
            ->assertSee('data-portfolio-filter="all"', false)
            ->assertSee('data-portfolio-filter="landing-pages"', false)
            ->assertSee('data-portfolio-filter="dashboard"', false)
            ->assertSee('data-portfolio-filter="pos"', false)
            ->assertSee('data-portfolio-category="landing-pages"', false)
            ->assertSee('data-portfolio-category="dashboard"', false)
            ->assertSee('data-portfolio-category="pos"', false)
            ->assertSee('No previews in this category yet.')
            ->assertSee('#0b1727', false)
            ->assertSee('#ff7849', false)
            ->assertSee('Explore website previews')
            ->assertSee('View concept')
            ->assertSee('data-lightbox-preview', false)
            ->assertSee('data-preview-url="'.route('website-previews.concepts.show', 'landing-page').'"', false)
            ->assertSee('Make one for me')
            ->assertSee('Ready for the next step?')
            ->assertSee('Discuss a website project')
            ->assertSee('Tell us what your website needs to do')
            ->assertSee('Let’s create your website.')
            ->assertSee('mailto:support@omgcomputer.my', false)
            ->assertSee('https://wa.me/60104224350', false)
            ->assertSee('Message us on WhatsApp')
            ->assertSee('not completed client projects')
            ->assertSee('<meta name="description" content="Explore responsive website demos for cafes, shops, events, and more.', false)
            ->assertSee('<meta name="robots" content="index,follow">', false)
            ->assertSee('<link rel="canonical" href="'.route('website-previews.index').'">', false);

        $this->withSession(['public_locale' => 'ms'])
            ->get(route('website-previews.index'))
            ->assertOk()
            ->assertSee('Lihat potensi laman web yang boleh anda miliki.')
            ->assertSee('Terokai pratonton laman web');
        $this->withSession(['public_locale' => 'zh_CN'])
            ->get(route('website-previews.concepts.show', 'dashboard'))
            ->assertOk()
            ->assertSee('收入概览')
            ->assertSee('渠道销售额')
            ->assertSee('最近 30 天');
    }

    public function test_website_preview_contact_section_does_not_offer_service_booking(): void
    {
        Storage::fake('public');
        $this->seed(WebsitePreviewSeeder::class);
        $content = $this->get(route('website-previews.index'))
            ->assertOk()
            ->getContent();

        preg_match('/<section class="portfolio-contact\b.*?<\/section>/s', $content, $matches);

        $this->assertNotEmpty($matches);
        $this->assertStringNotContainsString(route('bookings.create'), $matches[0]);
        $this->assertStringContainsString('mailto:support@omgcomputer.my', $matches[0]);
        $this->assertStringContainsString('https://wa.me/60104224350', $matches[0]);
        $this->assertStringNotContainsString('Book a service', $matches[0]);
    }

    public function test_preview_filters_categorize_dashboard_and_pos_previews(): void
    {
        Storage::fake('public');
        foreach ([
            ['title' => 'Office workspace', 'category' => 'Business tools', 'description' => 'A dashboard for team operations.', 'filter' => 'dashboard'],
            ['title' => 'Counter checkout', 'category' => 'Retail tools', 'description' => 'A point-of-sale checkout experience.', 'filter' => 'pos'],
            ['title' => 'Cafe website', 'category' => 'Website demo', 'description' => 'A landing page for a local cafe.', 'filter' => 'landing-pages'],
        ] as $index => $data) {
            WebsitePreview::query()->create([
                'title' => $data['title'],
                'category' => $data['category'],
                'description' => $data['description'],
                'image_path' => "website-previews/filter-{$index}.jpg",
                'is_published' => true,
                'sort_order' => $index,
            ]);
        }

        $response = $this->get(route('website-previews.index'))->assertOk();
        foreach (['dashboard', 'pos', 'landing-pages'] as $filter) {
            $response->assertSee('data-portfolio-category="'.$filter.'"', false);
        }
    }

    public function test_each_seeded_concept_renders_a_bootstrap_page_with_three_images(): void
    {
        Storage::fake('public');
        $this->seed(WebsitePreviewSeeder::class);

        foreach (config('website-preview-concepts') as $slug => $concept) {
            $this->assertStringStartsWith('OMG ', $concept['brand']);
            $preview = WebsitePreview::query()->where('title', $concept['title'])->firstOrFail();
            $response = $this->get(route('website-previews.concepts.show', $slug))
                ->assertOk()
                ->assertSee($concept['brand'])
                ->assertSee('class="concept-demo-toolbar sticky-top', false)
                ->assertSee('Back to demos')
                ->assertSee('href="'.route('website-previews.index').'"', false)
                ->assertSee('data-bs-target="#conceptNavigation"', false)
                ->assertSee('href="#about"', false)
                ->assertSee('href="#gallery"', false)
                ->assertSee('Bootstrap-based')
                ->assertSee('class="container', false)
                ->assertSee('class="navbar', false)
                ->assertSee('class="row', false)
                ->assertSee(' card h-100', false);
            $content = $response->getContent();
            $disclaimerPosition = strpos($content, 'This is an illustrative design concept, not a real business website.');
            $conceptContentPosition = strpos($content, '<div id="concept-top">');
            $this->assertNotFalse($disclaimerPosition);
            $this->assertNotFalse($conceptContentPosition);
            $this->assertLessThan($conceptContentPosition, $disclaimerPosition);

            if ($slug === 'dashboard') {
                $response->assertSee('Revenue overview')
                    ->assertSee('aria-label="Revenue trend line chart"', false)
                    ->assertSee('Sales by channel')
                    ->assertSee('Last 30 days')
                    ->assertDontSee('class="btn btn-light border rounded-3"', false);
            } elseif ($slug === 'landing-page') {
                $response->assertSee('<meta name="robots" content="index,follow">', false);
            } elseif ($slug === 'pos-catalogue') {
                $response->assertSee('Current sale')
                    ->assertSee('All products')
                    ->assertSee('No payment is processed')
                    ->assertDontSee('disabled', false)
                    ->assertDontSee('aria-label="Add ', false);
            } else {
                $response->assertSee('Turn good ideas into great work.');
            }

            foreach ([$preview->image_path, ...$preview->gallery_images] as $image) {
                $response->assertSee(Storage::disk('public')->url($image), false);
            }
        }
    }

    public function test_seeder_replaces_the_three_legacy_concepts_without_creating_duplicates(): void
    {
        Storage::fake('public');
        foreach (['Cafe website', 'Business services website', 'Online store'] as $index => $legacyTitle) {
            WebsitePreview::query()->create([
                'title' => 'Demo concept: '.$legacyTitle,
                'image_path' => "website-previews/demo/legacy-{$index}.jpg",
                'is_published' => true,
                'sort_order' => $index + 1,
            ]);
        }

        $this->seed(WebsitePreviewSeeder::class);

        $this->assertDatabaseCount('website_previews', 3);
        foreach (config('website-preview-concepts') as $concept) {
            $this->assertDatabaseHas('website_previews', ['title' => $concept['title']]);
        }
        $this->assertDatabaseMissing('website_previews', ['title' => 'Demo concept: Cafe website']);
    }

    public function test_admin_can_publish_a_website_preview_to_the_public_portfolio(): void
    {
        Storage::fake('public');
        $admin = $this->adminUser();

        $this->actingAs($admin)->post(route('development.website-previews.store'), [
            'title' => 'Local cafe website',
            'category' => 'Hospitality',
            'description' => 'A responsive website concept for a neighborhood cafe.',
            'preview_url' => 'https://cafe.example.test',
            'sort_order' => 1,
            'is_published' => '1',
            'image' => UploadedFile::fake()->image('cafe.png', 1200, 750),
            'gallery_images' => [
                UploadedFile::fake()->image('cafe-detail-1.png', 900, 600),
                UploadedFile::fake()->image('cafe-detail-2.png', 900, 600),
            ],
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('development.website-previews.manage'));

        $preview = WebsitePreview::query()->firstOrFail();
        Storage::disk('public')->assertExists($preview->image_path);
        $this->assertCount(2, $preview->gallery_images);
        foreach ($preview->gallery_images as $galleryImage) {
            Storage::disk('public')->assertExists($galleryImage);
        }
        $this->assertTrue($preview->is_published);

        $this->get(route('website-previews.index'))
            ->assertOk()
            ->assertSee('Website previews')
            ->assertSee('Local cafe website')
            ->assertSee('A responsive website concept')
            ->assertSee('https://cafe.example.test')
            ->assertSee('data-portfolio-lightbox', false)
            ->assertSee('data-preview-url="https://cafe.example.test"', false)
            ->assertSee(str_replace('/', '\\/', Storage::disk('public')->url($preview->gallery_images[0])), false)
            ->assertSee('Request a website');

        $this->get(route('development.website-previews.manage'))
            ->assertOk()
            ->assertSee('Local cafe website')
            ->assertSee('Published');
    }

    public function test_public_page_hides_drafts_and_admin_can_edit_and_remove_previews(): void
    {
        Storage::fake('public');
        $image = UploadedFile::fake()->image('preview.png');
        $imagePath = $image->store('website-previews', 'public');
        $preview = WebsitePreview::query()->create([
            'title' => 'Unpublished mockup',
            'image_path' => $imagePath,
            'is_published' => false,
            'sort_order' => 0,
        ]);
        $this->get(route('website-previews.index'))
            ->assertOk()
            ->assertDontSee('Unpublished mockup');

        $admin = $this->adminUser();
        $this->actingAs($admin)->put(route('development.website-previews.update', $preview), [
            'title' => 'Published mockup',
            'category' => 'Landing page',
            'description' => 'Updated portfolio item.',
            'preview_url' => '',
            'sort_order' => 2,
            'is_published' => '1',
        ])->assertSessionHasNoErrors();

        $this->get(route('website-previews.index'))
            ->assertOk()
            ->assertSee('Published mockup')
            ->assertSee('Updated portfolio item.');

        $this->delete(route('development.website-previews.destroy', $preview))
            ->assertRedirect(route('development.website-previews.manage'));
        $this->assertDatabaseMissing('website_previews', ['id' => $preview->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    public function test_gallery_images_can_be_added_removed_and_deleted_with_the_preview(): void
    {
        Storage::fake('public');
        $mainImage = UploadedFile::fake()->image('main.png');
        $firstGalleryImage = UploadedFile::fake()->image('first.png');
        $secondGalleryImage = UploadedFile::fake()->image('second.png');
        $mainPath = $mainImage->store('website-previews', 'public');
        $firstPath = $firstGalleryImage->store('website-previews', 'public');
        $preview = WebsitePreview::query()->create([
            'title' => 'Gallery preview',
            'image_path' => $mainPath,
            'gallery_images' => [$firstPath],
            'is_published' => true,
            'sort_order' => 1,
        ]);
        $admin = $this->adminUser();

        $this->actingAs($admin)->put(route('development.website-previews.update', $preview), [
            'title' => $preview->title,
            'sort_order' => $preview->sort_order,
            'remove_gallery_images' => [$firstPath],
            'gallery_images' => [$secondGalleryImage],
        ])->assertSessionHasNoErrors();

        $preview->refresh();
        $this->assertCount(1, $preview->gallery_images);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($preview->gallery_images[0]);
        Storage::disk('public')->assertExists($mainPath);

        $this->delete(route('development.website-previews.destroy', $preview))
            ->assertRedirect(route('development.website-previews.manage'));
        Storage::disk('public')->assertMissing($mainPath);
        Storage::disk('public')->assertMissing($preview->gallery_images[0]);
    }

    public function test_only_admins_can_manage_website_previews(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $member = User::factory()->create();
        $member->assignRole('member');

        $this->actingAs($member)->get(route('development.website-previews.manage'))
            ->assertForbidden();
    }

    private function adminUser(): User
    {
        $this->seed(PlannerRoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }
}
