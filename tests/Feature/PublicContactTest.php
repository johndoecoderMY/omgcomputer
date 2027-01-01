<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicContactTest extends TestCase
{
    public function test_tiktok_domain_verification_files_are_available(): void
    {
        $verificationFiles = [
            'tiktokUg58iFfp5SNCRf3yR2C8DWhUOBj3rkmp.txt' => 'Ug58iFfp5SNCRf3yR2C8DWhUOBj3rkmp',
            'tiktokmVnzM7KupD57ILZKDpP9XhBAjzBHtyOW.txt' => 'mVnzM7KupD57ILZKDpP9XhBAjzBHtyOW',
        ];

        foreach ($verificationFiles as $filename => $code) {
            $path = public_path($filename);

            $this->assertFileExists($path);
            $this->assertSame(
                'tiktok-developers-site-verification='.$code,
                trim((string) file_get_contents($path)),
            );
        }
    }

    public function test_robots_txt_allows_public_pages_and_points_to_the_sitemap(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertIsString($robots);
        $robots = str_replace("\r\n", "\n", $robots);
        $this->assertStringContainsString("User-agent: *\nDisallow: /\n\nUser-agent: Googlebot\nAllow: /\n", $robots);
        $this->assertStringContainsString('Disallow: /admin/', $robots);
        $this->assertStringContainsString('Disallow: /track-repair/', $robots);
        $this->assertStringContainsString('Disallow: /pay/invoice/', $robots);
        $this->assertStringContainsString('Disallow: /shared/', $robots);
        $this->assertStringNotContainsString('Disallow: /track-repair'."\n", $robots);
        $this->assertStringContainsString('Sitemap: https://omgcomputer.my/sitemap.xml', $robots);
    }

    public function test_homepage_is_always_indexable_and_other_public_pages_follow_the_global_setting(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="robots" content="index,follow">', false);

        config(['seo.indexing_enabled' => false]);

        $this->get(route('repairs.track.form'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false);
    }

    public function test_homepage_hero_prioritizes_booking_and_whatsapp(): void
    {
        $content = $this->get('/')
            ->assertOk()
            ->getContent();

        preg_match('/<section class="landing-hero\b.*?<\/section>/s', $content, $matches);

        $this->assertNotEmpty($matches);
        $hero = $matches[0];
        $this->assertStringContainsString('hero-primary-button btn', $hero);
        $this->assertStringContainsString('WhatsApp us', $hero);
        $this->assertStringContainsString('hero-secondary-links', $hero);
        $this->assertStringContainsString('href="'.route('shop.public').'"', $hero);
        $this->assertStringContainsString('href="'.route('repairs.track.form').'"', $hero);
        $this->assertStringNotContainsString('hero-shop-button', $hero);
        $this->assertStringNotContainsString('track-repair-button', $hero);
        $this->assertStringContainsString('hero-trust-indicators d-none d-sm-flex', $hero);
        $this->assertStringContainsString('Repairs, upgrades and custom websites with friendly local support.', $hero);
    }

    public function test_public_contact_section_shows_configured_email_as_a_mailto_link(): void
    {
        config(['mail.from.address' => 'support@omgcomputer.my']);

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Computer Repair &amp; Website Services in Kampar, Perak | OMG Computer</title>', false)
            ->assertSee('<meta name="description" content="Based in Kampar, Perak, OMG Computer provides computer repair, upgrades, custom PCs, and website design', false)
            ->assertSee('<link rel="canonical" href="'.url('/').'">', false)
            ->assertSee('<meta property="og:site_name" content="OMG Computer">', false)
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('"@type": "WebSite"', false)
            ->assertSee('"name": "OMG Computer"', false)
            ->assertSee('"alternateName": "omgcomputer.my"', false)
            ->assertSee('"@type": "Organization"', false)
            ->assertSee('"areaServed": "Kampar, Perak, Malaysia"', false)
            ->assertSee('"telephone": "+60104224350"', false)
            ->assertSee('support@omgcomputer.my')
            ->assertSee('mailto:support@omgcomputer.my', false)
            ->assertSee('Message us on WhatsApp')
            ->assertSee(route('bookings.create'), false)
            ->assertSee('Book a service')
            ->assertSee('Online bookings are for computer troubleshooting and FYP consultations.')
            ->assertSee('Discuss a website or online shop project')
            ->assertSee('Book and drop off')
            ->assertSee('Review the diagnosis and quote')
            ->assertSee('Collect your device')
            ->assertSee('We’ll confirm the diagnostic fee with you before booking or assessment.')
            ->assertSee('Warranty coverage and duration vary by repair and parts.')
            ->assertSee('Please back up important data before handing over your device.')
            ->assertSee('href="'.route('bookings.create').'" class="btn btn-primary rounded-pill px-4">Book a service</a>', false)
            ->assertSee(route('repairs.track.form'), false)
            ->assertSee('Track your repair')
            ->assertSee('Have your service number ready to check repair progress.');
    }

    public function test_meta_domain_verification_tag_is_included_when_configured(): void
    {
        config(['services.meta.domain_verification' => 'meta-verification-code']);

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="facebook-domain-verification" content="meta-verification-code">', false);
    }

    public function test_homepage_structured_data_is_valid_json_and_links_the_organization(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        $this->assertSame(
            1,
            preg_match('/<script type="application\/ld\+json">\s*(.*?)\s*<\/script>/s', (string) $response->getContent(), $matches),
        );

        $structuredData = json_decode($matches[1], true);

        $this->assertSame(JSON_ERROR_NONE, json_last_error());
        $this->assertSame('https://schema.org', $structuredData['@context']);
        $this->assertSame('WebSite', $structuredData['@graph'][0]['@type']);
        $this->assertSame($structuredData['@graph'][1]['@id'], $structuredData['@graph'][0]['publisher']['@id']);
        $this->assertSame('Organization', $structuredData['@graph'][1]['@type']);
    }

    public function test_public_contact_section_hides_default_placeholder_email(): void
    {
        config(['mail.from.address' => 'hello@example.com']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('mailto:hello@example.com', false);
    }

    public function test_homepage_uses_responsive_images_and_only_public_scripts(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('hero-technician-640.webp')
            ->assertSee('hero-technician-768.webp')
            ->assertSee('repair-board-work-480.webp')
            ->assertSee('repair-board-work-768.webp')
            ->assertSee('logoex2w-120.webp')
            ->assertSee('assets/css/local-fonts.css')
            ->assertDontSee('fonts.googleapis.com')
            ->assertDontSee('fonts.gstatic.com')
            ->assertSee('media="print" onload="this.media=\'all\'"', false)
            ->assertSee('vendors/popper/popper.min.js')
            ->assertSee('vendors/bootstrap/bootstrap.min.js')
            ->assertDontSee('custom-pc-builder-visual')
            ->assertDontSee('three-pc-scene')
            ->assertDontSee('vendors/echarts/echarts.min.js')
            ->assertDontSee('vendors/datatables.net/dataTables.min.js')
            ->assertDontSee('vendors/select2/select2.full.min.js');

        $content = $response->getContent();
        $headEnd = strpos($content, '</head>');
        $criticalStyles = strpos($content, '.landing-hero');
        $popperScript = strpos($content, 'vendors/popper/popper.min.js');
        $bootstrapScript = strpos($content, 'vendors/bootstrap/bootstrap.min.js');

        $this->assertNotFalse($headEnd);
        $this->assertNotFalse($criticalStyles);
        $this->assertLessThan($headEnd, $criticalStyles);
        $this->assertNotFalse($popperScript);
        $this->assertNotFalse($bootstrapScript);
        $this->assertLessThan($bootstrapScript, $popperScript);

        $this->assertFileExists(public_path('assets/img/omg/hero-technician-640.webp'));
        $this->assertFileExists(public_path('assets/img/omg/hero-technician-768.webp'));
        $this->assertFileExists(public_path('assets/img/omg/repair-board-work-480.webp'));
        $this->assertFileExists(public_path('assets/img/omg/repair-board-work-768.webp'));
        $this->assertFileExists(public_path('assets/img/omg/logoex2w-120.webp'));
        $this->assertFileExists(public_path('assets/css/local-fonts.css'));
        $this->assertFileExists(public_path('assets/fonts/open-sans-300-800-latin.woff2'));
        $this->assertFileExists(public_path('assets/fonts/poppins-400-latin.woff2'));
    }

    public function test_guest_navigation_stays_outside_the_scrolling_main_content(): void
    {
        $content = $this->get('/')->assertOk()->getContent();
        $navbarPosition = strpos($content, '<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top py-1">');
        $mainPosition = strpos($content, '<main class="main" id="top">');

        $this->assertNotFalse($navbarPosition);
        $this->assertNotFalse($mainPosition);
        $this->assertLessThan($mainPosition, $navbarPosition);
    }

    public function test_public_language_selector_persists_english_bahasa_melayu_and_mandarin(): void
    {
        $this->post(route('language.update'), ['locale' => 'ms'])
            ->assertRedirect('/')
            ->assertSessionHas('public_locale', 'ms');

        $this->get('/')
            ->assertOk()
            ->assertSee('<html data-bs-theme="light" lang="ms"', false)
            ->assertSee('Kedai')
            ->assertSee('Komputer bermasalah?')
            ->assertSee('Tempah perkhidmatan')
            ->assertSee('Bahasa Melayu');

        $this->post(route('language.update'), ['locale' => 'zh_CN'])
            ->assertRedirect('/')
            ->assertSessionHas('public_locale', 'zh_CN');

        $this->get('/')
            ->assertOk()
            ->assertSee('<html data-bs-theme="light" lang="zh-CN"', false)
            ->assertSee('商店')
            ->assertSee('电脑出问题了？')
            ->assertSee('预约服务')
            ->assertSee('中文');

        $this->post(route('language.update'), ['locale' => 'en'])
            ->assertRedirect('/')
            ->assertSessionHas('public_locale', 'en');

        $this->get('/')
            ->assertOk()
            ->assertSee('<html data-bs-theme="light" lang="en"', false)
            ->assertSee('Computer trouble?')
            ->assertSee('Book a service')
            ->assertSee('id="guest-settings-menu"', false)
            ->assertSee('value="light"', false)
            ->assertSee('value="dark"', false)
            ->assertSee('assets/js/config.js', false)
            ->assertSee('assets/js/theme.js', false)
            ->assertSee("localStorage.setItem('theme', resolvedTheme)", false)
            ->assertSee("root.setAttribute('data-bs-theme', resolvedTheme)", false);
    }

    public function test_public_languages_cover_additional_guest_pages(): void
    {
        $this->withSession(['public_locale' => 'ms'])
            ->get(route('repairs.track.form'))
            ->assertOk()
            ->assertSee('Penjejakan pembaikan tetamu')
            ->assertSee('Masukkan nombor servis anda');

        $this->withSession(['public_locale' => 'ms'])
            ->get(route('privacy'))
            ->assertOk()
            ->assertSee('Polisi Privasi')
            ->assertSee('Maklumat yang kami kumpulkan');

        $this->withSession(['public_locale' => 'ms'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('<html data-bs-theme="light" lang="ms"', false)
            ->assertSee('Selamat kembali')
            ->assertSee('Log masuk untuk mengurus pembaikan, projek dan akaun anda.')
            ->assertSee('dropdown-toggle');

        $this->withSession(['public_locale' => 'zh_CN'])
            ->get(route('repairs.track.form'))
            ->assertOk()
            ->assertSee('访客维修进度查询')
            ->assertSee('请输入服务编号');

        $this->withSession(['public_locale' => 'zh_CN'])
            ->get(route('privacy'))
            ->assertOk()
            ->assertSee('隐私政策')
            ->assertSee('我们收集的信息');

        $this->withSession(['public_locale' => 'zh_CN'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('<html data-bs-theme="light" lang="zh-CN"', false)
            ->assertSee('欢迎回来')
            ->assertSee('登录以管理您的维修、项目和账户。');
    }

    public function test_public_custom_pc_builder_routes_are_disabled(): void
    {
        $this->get('/custom-pc-builder')
            ->assertNotFound();

        $this->get('/custom-pc')
            ->assertNotFound();
    }

    public function test_guest_pages_show_back_link_without_breadcrumb_except_welcome_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('aria-label="Breadcrumb"', false)
            ->assertDontSee('Back to OMG Computer');

        $this->get(route('privacy'))
            ->assertOk()
            ->assertDontSee('aria-label="Breadcrumb"', false)
            ->assertSee('bi bi-arrow-left me-2', false)
            ->assertSee('Back to OMG Computer')
            ->assertSee('href="'.url('/').'"', false);

        $this->get(route('repairs.track.form'))
            ->assertOk()
            ->assertDontSee('aria-label="Breadcrumb"', false)
            ->assertSee('Back to OMG Computer');
    }

    public function test_public_policies_match_current_site_flows_and_use_compact_spacing(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('booking requests, messages, and information about your device')
            ->assertSee('Online shop checkout is handled through CHiP')
            ->assertSee('Devices and customer data')
            ->assertSee('We access files only when needed for the requested work and with your permission.')
            ->assertSee('data deletion instructions')
            ->assertSee(asset('assets/img/icons/shield.png'), false)
            ->assertDontSee('computer-repair-placeholder.svg')
            ->assertSee('py-3 py-lg-4')
            ->assertSee('pb-3 pb-lg-4')
            ->assertSee('p-3 p-lg-4');

        $this->get(route('refund-policy'))
            ->assertOk()
            ->assertSee('A booking request is subject to confirmation')
            ->assertSee('does not limit rights or remedies')
            ->assertSee('website contact section')
            ->assertSee(asset('assets/img/icons/docs.png'), false)
            ->assertSee('py-3 py-lg-4')
            ->assertSee('pb-3 pb-lg-4');

        $this->get(route('shipping-policy'))
            ->assertOk()
            ->assertSee('does not calculate a delivery charge')
            ->assertSee('optional delivery address')
            ->assertSee('does not remove any rights')
            ->assertSee(asset('assets/img/website-preview-concepts/store-packaging.svg'), false)
            ->assertDontSee('computer-repair-placeholder.svg')
            ->assertSee('py-3 py-lg-4')
            ->assertSee('pb-3 pb-lg-4');

        $this->get(route('terms'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index,follow">', false)
            ->assertSee('A booking is a request')
            ->assertSee('Online shop payments are processed through CHiP')
            ->assertSee('Website previews are examples of design work')
            ->assertSee(asset('assets/img/icons/docs.png'), false)
            ->assertSee('py-3 py-lg-4')
            ->assertSee('pb-3 pb-lg-4');
    }

    public function test_policy_hero_images_fit_inside_their_panels(): void
    {
        foreach ([
            route('privacy'),
            route('refund-policy'),
            route('shipping-policy'),
            route('terms'),
            route('data-deletion.instructions'),
        ] as $policyUrl) {
            $this->get($policyUrl)
                ->assertOk()
                ->assertSee('style="height: 220px; object-fit: contain;"', false)
                ->assertDontSee('object-fit-cover', false);
        }
    }

    public function test_refund_policy_covers_projects_and_computer_orders_in_all_public_languages(): void
    {
        $this->get(route('refund-policy'))
            ->assertOk()
            ->assertSee('Ready-built and custom-built computers')
            ->assertSee('ready-built PCs, custom-built PCs assembled to an agreed specification')
            ->assertSee('custom-built or configured computers')
            ->assertSee('a PC that will not power on or start')
            ->assertSee('RAM or another component that fails testing')
            ->assertSee('valid reasons to ask us to assess')
            ->assertSee('Website and other project work')
            ->assertSee('project-specific cancellation terms');

        $this->withSession(['public_locale' => 'ms'])
            ->get(route('refund-policy'))
            ->assertOk()
            ->assertSee('Komputer siap bina dan komputer binaan tersuai')
            ->assertSee('Laman web dan kerja projek lain')
            ->assertSee('RAM atau komponen lain yang gagal ujian')
            ->assertSee('berubah fikiran');

        $this->withSession(['public_locale' => 'zh_CN'])
            ->get(route('refund-policy'))
            ->assertOk()
            ->assertSee('整机电脑与定制组装电脑')
            ->assertSee('网站及其他项目工作')
            ->assertSee('内存或其他组件未通过测试')
            ->assertSee('改变主意');
    }

    public function test_privacy_and_shipping_policies_disclose_onestop_and_local_company_car_delivery(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('we use OneStop')
            ->assertSee('by company car')
            ->assertSee('Effective date: December 5, 2026.');

        $this->get(route('shipping-policy'))
            ->assertOk()
            ->assertSee('OneStop courier')
            ->assertSee('within approximately 7 km')
            ->assertSee('company car')
            ->assertSee('Live courier updates are not shown on this website')
            ->assertSee('Return shipping')
            ->assertSee('who is responsible for any return-shipping charge')
            ->assertSee(route('refund-policy'), false);

        $this->get(route('refund-policy'))
            ->assertOk()
            ->assertSee('For an approved return that needs shipping, we use OneStop');

        $this->withSession(['public_locale' => 'ms'])
            ->get(route('shipping-policy'))
            ->assertOk()
            ->assertSee('kereta syarikat')
            ->assertSee('kurier OneStop')
            ->assertSee('Penghantaran pemulangan');

        $this->withSession(['public_locale' => 'ms'])
            ->get(route('privacy'))
            ->assertOk()
            ->assertSee('menggunakan OneStop')
            ->assertSee('kereta syarikat');

        $this->withSession(['public_locale' => 'zh_CN'])
            ->get(route('shipping-policy'))
            ->assertOk()
            ->assertSee('公司车辆配送')
            ->assertSee('OneStop 快递')
            ->assertSee('退货运输');

        $this->withSession(['public_locale' => 'zh_CN'])
            ->get(route('privacy'))
            ->assertOk()
            ->assertSee('我们使用 OneStop')
            ->assertSee('公司车辆的本地配送');
    }

    public function test_booking_and_repair_tracking_links_are_in_the_computer_support_section(): void
    {
        $content = $this->get('/')->assertOk()->getContent();
        $servicesSectionStart = strpos($content, 'id="services"');
        $computerSectionStart = strpos($content, 'id="how-it-works"');
        $contactSectionStart = strpos($content, 'id="contact"');
        $faqSectionStart = strpos($content, 'id="faq"');
        $aboutSectionStart = strpos($content, 'id="about"');
        $websiteSectionStart = strpos($content, 'id="website-pricing"');
        $bookingLinkPosition = strpos($content, route('bookings.create'), $computerSectionStart);
        $trackingLinkPosition = strpos($content, route('repairs.track.form'), $computerSectionStart);

        $this->assertNotFalse($servicesSectionStart);
        $this->assertNotFalse($computerSectionStart);
        $this->assertNotFalse($contactSectionStart);
        $this->assertNotFalse($faqSectionStart);
        $this->assertNotFalse($aboutSectionStart);
        $this->assertNotFalse($websiteSectionStart);
        $this->assertNotFalse($bookingLinkPosition);
        $this->assertNotFalse($trackingLinkPosition);
        $this->assertLessThan($computerSectionStart, $servicesSectionStart);
        $this->assertLessThan($websiteSectionStart, $computerSectionStart);
        $this->assertLessThan($faqSectionStart, $websiteSectionStart);
        $this->assertLessThan($contactSectionStart, $faqSectionStart);
        $this->assertLessThan($aboutSectionStart, $computerSectionStart);
        $this->assertLessThan($bookingLinkPosition, $computerSectionStart);
        $this->assertLessThan($trackingLinkPosition, $computerSectionStart);
    }
}
