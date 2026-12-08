<?php

namespace Tests\Feature;

use App\Models\InventoryPart;
use App\Models\WebsitePreview;
use Database\Seeders\WebsitePreviewSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicSitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_lists_public_pages_and_only_available_products(): void
    {
        Storage::fake('public');
        $this->seed(WebsitePreviewSeeder::class);
        config(['seo.indexing_enabled' => true]);

        $availableProduct = InventoryPart::query()->create([
            'name' => 'Available product',
            'sku' => 'PUBLIC-SEO-01',
            'type' => 'other',
            'selling_price' => 10,
            'stock_quantity' => 1,
            'is_for_sale' => true,
        ]);
        $hiddenProduct = InventoryPart::query()->create([
            'name' => 'Hidden product',
            'sku' => 'HIDDEN-SEO-01',
            'type' => 'other',
            'selling_price' => 10,
            'stock_quantity' => 1,
            'is_for_sale' => false,
        ]);
        $outOfStockProduct = InventoryPart::query()->create([
            'name' => 'Out of stock product',
            'sku' => 'OUT-SEO-01',
            'type' => 'other',
            'selling_price' => 10,
            'stock_quantity' => 0,
            'is_for_sale' => true,
        ]);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('content-type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false)
            ->assertSee('<loc>'.url('/').'</loc>', false)
            ->assertSee('<loc>'.route('about').'</loc>', false)
            ->assertSee('<loc>'.route('bookings.create').'</loc>', false)
            ->assertSee('<loc>'.route('repairs.track.form').'</loc>', false)
            ->assertSee('<loc>'.route('shop.public').'</loc>', false)
            ->assertSee('<loc>'.route('website-previews.index').'</loc>', false)
            ->assertSee('<loc>'.route('data-deletion.instructions').'</loc>', false)
            ->assertSee('<loc>'.route('privacy').'</loc>', false)
            ->assertSee('<loc>'.route('refund-policy').'</loc>', false)
            ->assertSee('<loc>'.route('shipping-policy').'</loc>', false)
            ->assertSee('<loc>'.route('terms').'</loc>', false)
            ->assertDontSee('<loc>'.route('toc').'</loc>', false)
            ->assertSee(route('website-previews.concepts.show', 'landing-page'), false)
            ->assertSee(route('shop.public.products.show', $availableProduct), false)
            ->assertDontSee(route('shop.public.products.show', $hiddenProduct), false)
            ->assertDontSee(route('shop.public.products.show', $outOfStockProduct), false);
    }

    public function test_sitemap_excludes_unpublished_concept_pages(): void
    {
        Storage::fake('public');
        $this->seed(WebsitePreviewSeeder::class);
        $dashboard = WebsitePreview::query()
            ->where('title', config('website-preview-concepts.dashboard.title'))
            ->firstOrFail();
        $dashboard->update(['is_published' => false]);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertSee(route('website-previews.concepts.show', 'landing-page'), false)
            ->assertDontSee(route('website-previews.concepts.show', 'dashboard'), false);
    }

    public function test_indexable_sitemap_pages_have_self_canonicals_and_unique_descriptions(): void
    {
        Storage::fake('public');
        $this->seed(WebsitePreviewSeeder::class);
        config(['services.shop.maintenance' => false]);
        config(['seo.indexing_enabled' => true]);

        $product = InventoryPart::query()->create([
            'name' => 'SEO product',
            'sku' => 'PUBLIC-SEO-TAGS',
            'type' => 'other',
            'selling_price' => 10,
            'stock_quantity' => 1,
            'is_for_sale' => true,
        ]);
        $urls = [
            url('/'),
            route('about'),
            route('bookings.create'),
            route('repairs.track.form'),
            route('shop.public'),
            route('website-previews.index'),
            route('data-deletion.instructions'),
            route('privacy'),
            route('refund-policy'),
            route('shipping-policy'),
            route('terms'),
            route('shop.public.products.show', $product),
        ];
        foreach (array_keys(config('website-preview-concepts')) as $slug) {
            $urls[] = route('website-previews.concepts.show', $slug);
        }
        $descriptions = [];
        $titles = [];

        foreach ($urls as $url) {
            $response = $this->get($url)
                ->assertOk()
                ->assertSee('<meta name="robots" content="index,follow">', false)
                ->assertSee('<link rel="canonical" href="'.$url.'">', false)
                ->assertSee('<meta property="og:url" content="'.$url.'">', false);

            $this->assertMatchesRegularExpression('/<title>[^<]+<\\/title>/', $response->getContent());
            $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]+">/', $response->getContent());
            preg_match('/<title>([^<]+)<\\/title>/', $response->getContent(), $titleMatches);
            preg_match('/<meta name="description" content="([^"]+)">/', $response->getContent(), $matches);
            $titles[] = $titleMatches[1];
            $descriptions[] = $matches[1];
        }

        $this->assertCount(count($urls), array_unique($titles));
        $this->assertCount(count($urls), array_unique($descriptions));
        $this->get(route('toc'))->assertRedirect(route('terms'));
    }

    public function test_requested_pages_remain_indexable_when_global_indexing_is_disabled(): void
    {
        Storage::fake('public');
        $this->seed(WebsitePreviewSeeder::class);
        config(['seo.indexing_enabled' => false]);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertSee('<loc>'.url('/').'</loc>', false)
            ->assertSee('<loc>'.route('terms').'</loc>', false)
            ->assertSee('<loc>'.route('website-previews.index').'</loc>', false)
            ->assertSee('<loc>'.route('website-previews.concepts.show', 'landing-page').'</loc>', false)
            ->assertSee('<loc>'.route('about').'</loc>', false)
            ->assertSee('<loc>'.route('bookings.create').'</loc>', false)
            ->assertSee('<loc>'.route('data-deletion.instructions').'</loc>', false)
            ->assertSee('<loc>'.route('privacy').'</loc>', false)
            ->assertSee('<loc>'.route('refund-policy').'</loc>', false)
            ->assertSee('<loc>'.route('shipping-policy').'</loc>', false)
            ->assertDontSee('<loc>'.route('repairs.track.form').'</loc>', false)
            ->assertDontSee('<loc>'.route('shop.public').'</loc>', false)
            ->assertDontSee('<loc>'.route('website-previews.concepts.show', 'dashboard').'</loc>', false);

        foreach ([
            route('about'),
            route('bookings.create'),
            route('data-deletion.instructions'),
            route('privacy'),
            route('refund-policy'),
            route('shipping-policy'),
            route('terms'),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<meta name="robots" content="index,follow">', false);
        }

        $this->get(route('website-previews.index'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index,follow">', false)
            ->assertSee('<link rel="canonical" href="'.route('website-previews.index').'">', false);
        $this->get(route('website-previews.concepts.show', 'landing-page'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index,follow">', false);
        $this->get(route('website-previews.concepts.show', 'dashboard'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false);
        $this->get(route('website-previews.concepts.show', 'pos-catalogue'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false);
    }
}
