<?php

namespace Tests\Feature;

use App\Models\WebsitePreview;
use Database\Seeders\WebsiteDemosSeeder;
use Database\Seeders\WebsitePreviewSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteDemosSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_website_demos_are_published_with_screenshots_and_static_demo_links(): void
    {
        Storage::fake('public');
        foreach (config('website-demos') as $demo) {
            WebsitePreview::query()->create([
                'title' => $demo['legacy_title'],
                'category' => 'Website demo',
                'image_path' => 'website-previews/demos/'.$demo['filename'],
                'is_published' => true,
                'sort_order' => $demo['sort_order'],
            ]);
        }

        $this->seed(WebsitePreviewSeeder::class);
        $this->seed(WebsiteDemosSeeder::class);

        $demos = WebsitePreview::query()->where('category', 'Website demo')->orderBy('sort_order')->get();
        $this->assertCount(13, $demos);
        $this->assertSame(13, WebsitePreview::query()->count());
        foreach (config('website-preview-concepts') as $concept) {
            $this->assertDatabaseMissing('website_previews', ['title' => $concept['title']]);
            $this->assertDatabaseMissing('website_previews', ['title' => $concept['previous_title']]);
            $this->assertDatabaseMissing('website_previews', ['title' => $concept['legacy_title']]);
        }

        foreach (config('website-demos') as $slug => $demo) {
            $preview = $demos->firstWhere('title', $demo['title']);
            $this->assertNotNull($preview);
            $this->assertDatabaseMissing('website_previews', ['title' => $demo['legacy_title']]);
            $this->assertTrue($preview->is_published);
            $this->assertSame(url('website-demos/'.$slug.'.html'), $preview->preview_url);
            $this->assertStringContainsString('not a client project', $preview->description);
            $this->assertSame('website-previews/demos/'.$demo['filename'], $preview->image_path);
            Storage::disk('public')->assertExists($preview->image_path);

            $html = file_get_contents(public_path('website-demos/'.$slug.'.html'));
            $this->assertNotFalse($html);
            $this->assertStringContainsString('<title>'.$demo['title'], $html);
            if (in_array($slug, ['agency', 'bicycle', 'cafe', 'event', 'interior', 'shop', 'software', 'studio'], true)) {
                $this->assertStringContainsString('data-whatsapp-demo', $html);
                $this->assertStringContainsString('contact-examples.js', $html);
                $this->assertStringNotContainsString('wa.me/', $html);
            }
            if (in_array($slug, ['bicycle', 'cafe', 'event', 'studio'], true)) {
                $this->assertStringContainsString('https://maps.google.com/maps?q=Portland%2C%20Oregon&amp;output=embed', $html);
                $this->assertStringContainsString('Example map only', $html);
            }
            preg_match_all('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $html, $emails);
            $this->assertSame([], array_diff(array_unique($emails[0]), ['support@omgcomputer.my']));
        }
        $demoIndex = file_get_contents(public_path('website-demos/index.html'));
        $this->assertStringContainsString('<h2>Café landing page</h2>', $demoIndex);
        $this->assertStringContainsString('<h2>PDF document creator</h2>', $demoIndex);

        $firstDemo = $demos->firstOrFail();
        $inspectionDemo = $demos->firstWhere('title', 'OMG Site Inspection');
        $inspectionHtml = file_get_contents(public_path('website-demos/site-inspection.html'));
        $this->assertNotFalse($inspectionHtml);
        $this->assertStringContainsString('Upload site photos', $inspectionHtml);
        $this->assertStringContainsString('URL.createObjectURL', $inspectionHtml);
        $this->assertStringContainsString('not uploaded or saved', $inspectionHtml);
        $this->assertStringContainsString('href="site-inspection.html"', file_get_contents(public_path('website-demos/index.html')));
        $this->assertNotNull($inspectionDemo);

        $pdfDemo = $demos->firstWhere('title', 'OMG PDF Creator');
        $pdfHtml = file_get_contents(public_path('website-demos/pdf-creator.html'));
        $this->assertNotFalse($pdfHtml);
        $this->assertStringContainsString('<title>OMG PDF Creator - PDF document creator demo</title>', $pdfHtml);
        $this->assertStringContainsString('id="document-title"', $pdfHtml);
        $this->assertStringContainsString('id="document-preview"', $pdfHtml);
        $this->assertStringContainsString('window.print()', $pdfHtml);
        $this->assertStringContainsString('@media print', $pdfHtml);
        $this->assertStringContainsString('not uploaded or saved', $pdfHtml);
        $this->assertStringContainsString('href="pdf-creator.html"', file_get_contents(public_path('website-demos/index.html')));
        $this->assertNotNull($pdfDemo);

        $studioHtml = file_get_contents(public_path('website-demos/studio.html'));
        $this->assertNotFalse($studioHtml);
        $this->assertStringContainsString('<title>OMG Recording Studio — Recording studio</title>', $studioHtml);
        $this->assertStringContainsString('OMG STUDIO', $studioHtml);
        $this->assertStringNotContainsString('Room Tone', $studioHtml);

        $dashboardDemo = $demos->firstWhere('title', 'OMG Business Dashboard');
        $dashboardHtml = file_get_contents(public_path('website-demos/analytics-dashboard.html'));
        $this->assertNotFalse($dashboardHtml);
        $this->assertStringContainsString('id="revenue-value"', $dashboardHtml);
        $this->assertStringContainsString('id="revenue-line"', $dashboardHtml);
        $this->assertStringContainsString('data-range="30d"', $dashboardHtml);
        $this->assertStringContainsString('Sample data only', $dashboardHtml);
        $this->assertStringNotContainsString('<button class="button" type="button">View all</button>', $dashboardHtml);
        $this->assertStringNotContainsString('<button class="button" type="button">All orders</button>', $dashboardHtml);
        $this->assertStringContainsString('href="analytics-dashboard.html"', file_get_contents(public_path('website-demos/index.html')));
        $this->assertNotNull($dashboardDemo);
        $this->get(route('website-previews.index'))
            ->assertOk()
            ->assertSee($firstDemo->title)
            ->assertSee($inspectionDemo->title)
            ->assertSee($inspectionDemo->preview_url, false)
            ->assertSee($pdfDemo->title)
            ->assertSee($pdfDemo->preview_url, false)
            ->assertSee($dashboardDemo->title)
            ->assertSee($dashboardDemo->preview_url, false)
            ->assertSee('Interactive demo')
            ->assertSee('View demo')
            ->assertSee('support@omgcomputer.my')
            ->assertSee('data-portfolio-lightbox', false)
            ->assertSee(str_replace('/', '\\/', Storage::disk('public')->url($firstDemo->image_path)), false)
            ->assertSee($firstDemo->preview_url, false);

        $this->seed(WebsiteDemosSeeder::class);
        $this->assertSame(13, WebsitePreview::query()->where('category', 'Website demo')->count());
    }
}