<?php

use App\Http\Controllers\AdminAccessController;
use App\Http\Controllers\AdminBackupController;
use App\Http\Controllers\AdminMaintenanceController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\BeamsAuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingTimeSlotController;
use App\Http\Controllers\BusinessExpenseController;
use App\Http\Controllers\ChipPaymentController;
use App\Http\Controllers\CompanyProfileController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerMessageTemplateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DevelopmentController;
use App\Http\Controllers\DramaScriptController;
use App\Http\Controllers\EmailMailboxController;
use App\Http\Controllers\EmailServerSettingsController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\FlowChartController;
use App\Http\Controllers\IntegrationTestController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MarketplaceShopController;
use App\Http\Controllers\MetaAdsController;
use App\Http\Controllers\MetaContentController;
use App\Http\Controllers\MetaDataDeletionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectEnhancementController;
use App\Http\Controllers\ProjectEventController;
use App\Http\Controllers\ProjectExportController;
use App\Http\Controllers\ProjectLogoController;
use App\Http\Controllers\ProjectPlanningController;
use App\Http\Controllers\ProjectTechnologyController;
use App\Http\Controllers\RepairTicketController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SocialMediaController;
use App\Http\Controllers\StaffPresenceController;
use App\Http\Controllers\StaffPwaController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\WebsitePreviewController;
use App\Http\Controllers\WhatsAppInboxController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Middleware\SetPublicLocale;
use App\Models\InventoryPart;
use App\Models\WebsitePreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/', fn () => view('welcome'))->middleware(SetPublicLocale::class);
Route::post('/language', function (Request $request) {
    $validated = $request->validate([
        'locale' => ['required', Rule::in(['en', 'ms', 'zh_CN'])],
    ]);

    $request->session()->put('public_locale', $validated['locale']);

    return redirect()->back();
})->name('language.update');
Route::get('/website-previews', [WebsitePreviewController::class, 'index'])
    ->middleware(SetPublicLocale::class)
    ->name('website-previews.index');
Route::get('/website-previews/concepts/{concept}', [WebsitePreviewController::class, 'concept'])
    ->whereIn('concept', ['landing-page', 'dashboard', 'pos-catalogue'])
    ->middleware(SetPublicLocale::class)
    ->name('website-previews.concepts.show');
Route::get('/track-repair', [RepairTicketController::class, 'trackingForm'])
    ->middleware(SetPublicLocale::class)
    ->name('repairs.track.form');
Route::get('/track-repair/photos/{attachment}', [RepairTicketController::class, 'trackingPhoto'])
    ->middleware(SetPublicLocale::class)
    ->middleware('signed')
    ->name('repairs.track.photo');
Route::get('/track-repair/{ticketNumber}', [RepairTicketController::class, 'trackByNumber'])
    ->where('ticketNumber', '[^/]{1,64}')
    ->middleware(SetPublicLocale::class)
    ->middleware('throttle:repair-tracking')
    ->name('repairs.track.show');
Route::post('/track-repair/{ticketNumber}/billing-code', [RepairTicketController::class, 'sendBillingVerificationCode'])
    ->where('ticketNumber', '[^/]{1,64}')
    ->middleware(SetPublicLocale::class)
    ->middleware('throttle:repair-billing-code-send')
    ->name('repairs.track.billing-code');
Route::post('/track-repair/{ticketNumber}/billing-code/verify', [RepairTicketController::class, 'verifyBillingCode'])
    ->where('ticketNumber', '[^/]{1,64}')
    ->middleware(SetPublicLocale::class)
    ->middleware('throttle:repair-billing-code-verify')
    ->name('repairs.track.billing-code.verify');
Route::post('/track-repair', [RepairTicketController::class, 'track'])
    ->middleware(SetPublicLocale::class)
    ->middleware('throttle:repair-tracking-lookup')
    ->name('repairs.track');
Route::get('/sitemap.xml', function () {
    $urls = collect([
        ['loc' => url('/')],
        ['loc' => route('terms')],
        ['loc' => route('website-previews.index')],
        ['loc' => route('about')],
        ['loc' => route('bookings.create')],
        ['loc' => route('data-deletion.instructions')],
        ['loc' => route('privacy')],
        ['loc' => route('refund-policy')],
        ['loc' => route('shipping-policy')],
    ]);

    $indexingEnabled = config('seo.indexing_enabled');
    if ($indexingEnabled) {
        $urls = $urls->merge([
            ['loc' => route('repairs.track.form')],
            ['loc' => route('shop.public')],
        ]);
    }

    $concepts = config('website-preview-concepts', []);
    $publishedConceptTitles = WebsitePreview::query()
        ->whereIn('title', collect($concepts)->pluck('title'))
        ->where('is_published', true)
        ->pluck('title')
        ->all();

    foreach ($concepts as $slug => $concept) {
        if (in_array($concept['title'], $publishedConceptTitles, true)
            && ($indexingEnabled || $slug === 'landing-page')) {
            $urls->push(['loc' => route('website-previews.concepts.show', $slug)]);
        }
    }

    if ($indexingEnabled) {
        InventoryPart::query()
            ->where('is_for_sale', true)
            ->where('stock_quantity', '>', 0)
            ->orderBy('id')
            ->get(['id', 'updated_at'])
            ->each(fn (InventoryPart $product) => $urls->push([
                'loc' => route('shop.public.products.show', $product),
                'lastmod' => $product->updated_at,
            ]));
    }

    return response()->view('sitemap', ['urls' => $urls], 200, [
        'Content-Type' => 'application/xml; charset=UTF-8',
    ]);
})->name('sitemap');
Route::view('/about', 'pages.about')
    ->middleware(SetPublicLocale::class)
    ->name('about');
Route::redirect('/help', '/#help')->name('help');
Route::redirect('/contact', '/#contact')->name('contact');
Route::view('/privacy', 'pages.privacy')->middleware(SetPublicLocale::class)->name('privacy');
Route::view('/refund-policy', 'pages.refund-policy')->middleware(SetPublicLocale::class)->name('refund-policy');
Route::view('/shipping-policy', 'pages.shipping-policy')->middleware(SetPublicLocale::class)->name('shipping-policy');
Route::view('/data-deletion', 'pages.data-deletion')->middleware(SetPublicLocale::class)->name('data-deletion.instructions');
Route::post('/webhooks/meta/data-deletion', [MetaDataDeletionController::class, 'callback'])
    ->middleware('throttle:30,1')
    ->name('data-deletion.callback');
Route::get('/data-deletion/status/{confirmationCode}', [MetaDataDeletionController::class, 'status'])
    ->where('confirmationCode', '[A-Za-z0-9]{48}')
    ->middleware(SetPublicLocale::class)
    ->name('data-deletion.status');
Route::redirect('/toc', '/terms')->middleware(SetPublicLocale::class)->name('toc');
Route::view('/terms', 'pages.toc')->middleware(SetPublicLocale::class)->name('terms');
Route::redirect('/faq', '/#faq')->name('faq');
Route::redirect('/qna', '/#faq')->name('qna');
Route::redirect('/qa', '/#faq')->name('qa');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'password.changed', 'verified'])
    ->name('dashboard');
Route::get('/beams/auth', BeamsAuthController::class)
    ->middleware(['auth', 'password.changed', 'verified', 'throttle:60,1'])
    ->name('beams.auth');

Route::get('/staff.webmanifest', [StaffPwaController::class, 'manifest'])->name('staff-pwa.manifest');

Route::middleware(['auth', 'password.changed', 'verified', 'role:admin|member'])->group(function (): void {
    Route::get('/staff-service-worker.js', [StaffPwaController::class, 'serviceWorker'])->name('staff-pwa.service-worker');
    Route::post('/staff/presence', [StaffPresenceController::class, 'update'])
        ->middleware('throttle:30,1')
        ->name('staff.presence.update');
    Route::view('/generate-qr-with-logo', 'pages.generate-qr-with-logo')->name('tools.qr-logo');
    Route::view('/qr-generator', 'pages.generate-qr-with-logo')->name('tools.qr-generator');
    Route::get('/reports/teams', [ReportsController::class, 'teams'])->name('reports.teams');
});

Route::get('/error-pages/{code}', function (string $code) {
    abort_unless(in_array($code, ['403', '404', '419', '429', '500', '503'], true), 404);

    return response()->view("errors.{$code}");
})->middleware(['auth', 'password.changed', 'verified', 'not-customer'])->name('error-pages.preview');

Route::prefix('book')->name('bookings.')->middleware(SetPublicLocale::class)->controller(BookingController::class)->group(function (): void {
    Route::get('/', 'create')->name('create');
    Route::get('/events', 'events')->name('events');
    Route::get('/availability', 'availability')->name('availability');
    Route::post('/reverse-geocode', 'reverseGeocode')->middleware('throttle:10,1')->name('reverse-geocode');
    Route::post('/', 'store')->name('store');
    Route::get('/confirmation/{reference}', 'confirmation')->name('confirmation');
});

Route::get('/marketplaces/callback/{platform}', [MarketplaceShopController::class, 'callback'])
    ->name('marketplace-shops.callback');
Route::get('/webhooks/meta/whatsapp', [WhatsAppWebhookController::class, 'verify'])
    ->name('webhooks.whatsapp.verify');
Route::post('/webhooks/meta/whatsapp', [WhatsAppWebhookController::class, 'receive'])
    ->name('webhooks.whatsapp.receive');
Route::post('/webhooks/chip/collect/{attempt:uuid}', [ChipPaymentController::class, 'callback'])
    ->name('webhooks.chip.collect');
Route::get('/pay/invoice/{document}/{token}', [ChipPaymentController::class, 'guestInvoice'])
    ->whereNumber('document')
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware(SetPublicLocale::class)
    ->middleware('throttle:30,1')
    ->name('billing.guest.invoice');
Route::post('/pay/invoice/{document}/{token}/chip', [ChipPaymentController::class, 'guestCheckout'])
    ->whereNumber('document')
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:8,1')
    ->name('billing.guest.chip.checkout');
Route::get('/pay/invoice/payment/{attempt:uuid}', [ChipPaymentController::class, 'guestReturn'])
    ->middleware(SetPublicLocale::class)
    ->middleware('throttle:30,1')
    ->name('billing.guest.chip.return');
Route::post('/webhooks/chip/shop/{uuid}', [ShopController::class, 'chipCallback'])
    ->name('webhooks.chip.shop');

Route::get('/quotations/{document}/respond/{status}', [BillingController::class, 'respondToQuotationFromEmail'])
    ->middleware('signed')
    ->middleware(SetPublicLocale::class)
    ->name('billing.quotations.respond');
Route::post('/quotations/{document}/respond/{status}', [BillingController::class, 'submitQuotationResponseFromEmail'])
    ->middleware('signed')
    ->middleware(SetPublicLocale::class)
    ->name('billing.quotations.respond.submit');
Route::get('/shared/billing/{document}/pdf', [BillingController::class, 'guestDocumentPdf'])
    ->middleware('signed')
    ->middleware('throttle:30,1')
    ->name('billing.guest.documents.pdf');
Route::get('/shared/receipts/{payment}/pdf', [BillingController::class, 'guestReceiptPdf'])
    ->middleware('signed')
    ->middleware('throttle:30,1')
    ->name('billing.guest.receipts.pdf');

Route::middleware([SetPublicLocale::class, 'shop.maintenance'])->controller(ShopController::class)->group(function (): void {
    Route::get('/shop', 'publicProductsGrid')->name('shop.public');
    Route::get('/shop/item/{product}', 'publicProductDetails')->name('shop.public.products.show');
});
Route::redirect('/shop/preview/products/grid', '/shop')->name('shop.legacy-preview.grid');
Route::redirect('/shop/preview/products', '/shop')->name('shop.legacy-preview.list');
Route::redirect('/shop/preview/products/{product}', '/shop')->name('shop.legacy-preview.product');

Route::middleware(['auth', 'password.changed', 'verified', 'workspace.access'])->group(function (): void {
    Route::prefix('finance')->name('finance.')->middleware('role:admin')->controller(FinanceController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/accounts', 'storeAccount')->name('accounts.store');
        Route::patch('/accounts/{account}/toggle', 'toggleAccount')->name('accounts.toggle');
        Route::post('/transactions', 'storeTransaction')->name('transactions.store');
    });

    Route::view('/self-test', 'self-test.index')
        ->middleware('role:admin')
        ->name('self-test.index');
    Route::view('/customer/contact', 'customer.contact')->name('customer.contact');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/notifications', [ProfileController::class, 'updateNotificationPreferences'])
        ->name('profile.notifications.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/profile/activity', [ProfileController::class, 'activity'])->name('profile.activity');
    Route::get('/members/{member}', [ProfileController::class, 'showMember'])->name('members.show');
    Route::prefix('email')->name('email.')->group(function (): void {
        Route::get('/', [EmailMailboxController::class, 'index'])->name('inbox');
        Route::get('/poll', [EmailMailboxController::class, 'poll'])->name('poll');
        Route::post('/bulk-action', [EmailMailboxController::class, 'bulkAction'])->name('bulk-action');
        Route::get('/compose', [EmailMailboxController::class, 'compose'])->name('compose');
        Route::post('/send', [EmailMailboxController::class, 'send'])->name('send');
        Route::get('/{uid}', [EmailMailboxController::class, 'show'])->whereNumber('uid')->name('show');
        Route::post('/{uid}/actions/{action}', [EmailMailboxController::class, 'action'])
            ->whereNumber('uid')
            ->where('action', 'archive|delete|read|unread|flag|unflag')
            ->name('action');
        Route::get('/mailbox/settings', [EmailMailboxController::class, 'mailboxSettings'])->name('mailbox-settings');
        Route::put('/mailbox/settings', [EmailMailboxController::class, 'updateMailboxSettings'])->name('mailbox-settings.update');
        Route::post('/mailbox/settings/test', [EmailMailboxController::class, 'testMailboxConnection'])->name('mailbox-settings.test');
        Route::delete('/mailbox/settings', [EmailMailboxController::class, 'deleteMailboxSettings'])->name('mailbox-settings.delete');
    });
    Route::prefix('email')->name('email.')->middleware('role:admin')->group(function (): void {
        Route::get('/settings/server', [EmailServerSettingsController::class, 'edit'])->name('settings');
        Route::put('/settings/server', [EmailServerSettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-smtp', [EmailServerSettingsController::class, 'sendTest'])->name('settings.test-smtp');
        Route::post('/settings/test-imap', [EmailServerSettingsController::class, 'testImap'])->name('settings.test-imap');
    });
    Route::prefix('admin/company-profile')->name('admin.company-profile.')->controller(CompanyProfileController::class)->group(function (): void {
        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
    });
    Route::view('/admin/merchant-document-checklist', 'admin.merchant-document-checklist')
        ->middleware('role:admin')
        ->name('admin.merchant-document-checklist');
    Route::prefix('admin/access')->name('admin.access.')->middleware('role:admin')->controller(AdminAccessController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/roles', 'storeRole')->name('roles.store');
        Route::put('/roles/{role}', 'updateRole')->name('roles.update');
        Route::delete('/roles/{role}', 'destroyRole')->name('roles.destroy');
        Route::post('/permissions', 'storePermission')->name('permissions.store');
        Route::delete('/permissions/{permission}', 'destroyPermission')->name('permissions.destroy');
        Route::put('/users/{user}/roles', 'updateUserRoles')->name('users.roles.update');
    });
    Route::prefix('admin/users')->name('admin.users.')->controller(AdminUserController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/datatable', 'datatable')->name('datatable');
        Route::get('/customers', 'customers')->name('customers');
        Route::get('/customers/datatable', 'customersDatatable')->name('customers.datatable');
        Route::get('/customers/create', 'createCustomer')->name('customers.create');
        Route::post('/customers', 'storeCustomer')->name('customers.store');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/{user}/mailbox', 'createMailbox')->middleware(['role:admin', 'throttle:5,1'])->name('mailbox.create');
        Route::post('/{user}/password-reset', 'requestPasswordReset')->middleware(['role:admin', 'throttle:5,1'])->name('password-reset.request');
        Route::post('/{user}/mailbox-password-reset', 'resetMailboxPassword')->middleware(['role:admin', 'throttle:5,1'])->name('mailbox-password-reset');
        Route::get('/{user}/edit', 'edit')->name('edit');
        Route::put('/{user}/permissions', 'updatePermissions')->name('permissions.update');
        Route::put('/{user}', 'update')->name('update');
        Route::delete('/{user}', 'destroy')->name('destroy');
    });
    Route::prefix('admin/backups')->name('admin.backups.')->controller(AdminBackupController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/run', 'run')->name('run');
        Route::post('/export-tables', 'exportTables')->middleware('throttle:5,1')->name('export-tables');
        Route::get('/{disk}/{backup}/download', 'download')->name('download');
    });
    Route::prefix('admin/maintenance')->name('admin.maintenance.')->controller(AdminMaintenanceController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/migrate', 'migrate')->middleware('throttle:admin-maintenance-migrate')->name('migrate');
        Route::post('/seed', 'seedSelected')->middleware('throttle:5,1')->name('seed');
        Route::post('/migrate/fresh-seed', 'freshSeed')->middleware('throttle:3,1')->name('migrate.fresh-seed');
        Route::post('/optimize-clear', 'optimizeClear')->middleware('throttle:admin-maintenance-optimize-clear')->name('optimize-clear');
        Route::post('/storage-link', 'storageLink')->middleware('throttle:5,1')->name('storage-link');
        Route::post('/clear-repair-ticket-photos', 'clearRepairTicketPhotos')->middleware('throttle:3,1,clear-repair-ticket-photos')->name('clear-repair-ticket-photos');
        Route::post('/build-assets', 'buildAssets')->middleware('throttle:10,1')->name('build-assets');
        Route::post('/composer-install', 'installComposerDependencies')->middleware('throttle:2,1,composer-install')->name('composer-install');
        Route::post('/git-pull', 'gitPull')->middleware('throttle:10,1')->name('git-pull');
    });
    Route::prefix('attachments')->name('attachments.')->controller(AttachmentController::class)->group(function (): void {
        Route::get('/{attachment}/file', 'show')->name('show');
    });

    Route::prefix('bookings')->name('bookings.')->controller(BookingController::class)->group(function (): void {
        Route::get('/create', 'createAuthenticated')->middleware('role:customer')->name('account-create');
        Route::post('/create', 'storeAuthenticated')->middleware('role:customer')->name('account-store');
        Route::get('/calendar', 'calendar')->name('calendar');
        Route::get('/calendar/events', 'calendarEvents')->name('calendar.events');
        Route::get('/', 'index')->name('index');
        Route::get('/datatable', 'datatable')->name('datatable');
        Route::get('/{booking}', 'show')->name('show');
        Route::put('/{booking}', 'update')->name('update');
    });
    Route::prefix('booking/slots')->name('booking-time-slots.')->middleware('not-customer')->controller(BookingTimeSlotController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/datatable', 'datatable')->name('datatable');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{bookingTimeSlot}/delete', 'delete')->name('delete');
        Route::delete('/{bookingTimeSlot}', 'destroy')->name('destroy');
        Route::get('/{bookingTimeSlot}/edit', 'edit')->name('edit');
        Route::put('/{bookingTimeSlot}', 'update')->name('update');
        Route::get('/{bookingTimeSlot}', 'show')->name('show');
    });

    Route::prefix('customer-messages')->name('customer-messages.')->controller(CustomerMessageTemplateController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/datatable', 'datatable')->name('datatable');
        Route::get('/suggestions', 'suggestions')->name('suggestions');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{customerMessage}', 'show')->name('show');
        Route::get('/{customerMessage}/edit', 'edit')->name('edit');
        Route::put('/{customerMessage}', 'update')->name('update');
        Route::delete('/{customerMessage}', 'destroy')->name('destroy');
        Route::post('/{customerMessage}/attachments', [AttachmentController::class, 'storeMessageTemplate'])->name('attachments.store');
    });

    Route::prefix('customers')->name('customers.')->controller(CustomerController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/datatable', 'datatable')->name('datatable');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{customer}', 'show')->name('show');
        Route::get('/{customer}/edit', 'edit')->name('edit');
        Route::put('/{customer}', 'update')->name('update');
    });

    Route::prefix('tickets')->name('tickets.')->group(function (): void {
        Route::get('/', [RepairTicketController::class, 'index'])->name('index');
        Route::get('/datatable', [RepairTicketController::class, 'datatable'])->name('datatable');
        Route::get('/create', [RepairTicketController::class, 'create'])->name('create');
        Route::post('/customers', [CustomerController::class, 'quickStore'])->name('customers.store');
        Route::post('/', [RepairTicketController::class, 'store'])->name('store');
        Route::post('/{ticket}/customer', [RepairTicketController::class, 'createCustomerFromTicket'])->name('customer.store');
        Route::post('/{ticket}/attachments', [AttachmentController::class, 'storeTicket'])->name('attachments.store');
        Route::post('/{ticket}/steps', [RepairTicketController::class, 'storeUpdate'])->name('steps.store');
        Route::post('/{ticket}/steps/{update}/attachments', [AttachmentController::class, 'storeTicketUpdate'])->name('steps.attachments.store');
        Route::get('/{ticket}', [RepairTicketController::class, 'show'])->name('show');
        Route::put('/{ticket}', [RepairTicketController::class, 'update'])->name('update');
    });

    Route::prefix('products')->name('products.')->middleware('not-customer')->controller(ProductController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{product}/delete', 'delete')->name('delete');
        Route::delete('/{product}', 'destroy')->name('destroy');
        Route::get('/{product}/edit', 'edit')->name('edit');
        Route::put('/{product}', 'update')->name('update');
        Route::get('/{product}', 'show')->name('show');
    });

    Route::prefix('shop')->name('shop.')->middleware('not-customer')->controller(ShopController::class)->group(function (): void {
        Route::get('/products', 'products')->name('products.index');
        Route::get('/products/datatable', 'productsDatatable')->name('products.datatable');
        Route::get('/products/grid', 'productsGrid')->name('products.grid');
        Route::get('/products/upgrade-options', 'productUpgradeOptions')->name('products.upgrade-options');
        Route::get('/custom-pc-builder', 'customPcBuilder')->name('custom-pc-builder');
        Route::get('/custom-pc-builder/drafts', 'customPcBuilderDrafts')->name('custom-pc-builder.drafts.index');
        Route::post('/custom-pc-builder/drafts', 'storeCustomPcBuilderDraft')->name('custom-pc-builder.drafts.store');
        Route::get('/custom-pc-builder/drafts/{draft}/edit', 'editCustomPcBuilderDraft')->name('custom-pc-builder.drafts.edit');
        Route::post('/custom-pc-builder/drafts/{draft}', 'updateCustomPcBuilderDraft')->name('custom-pc-builder.drafts.update');
        Route::post('/custom-pc-builder/drafts/{draft}/list-in-shop', 'listCustomPcBuildInShop')->name('custom-pc-builder.drafts.list-in-shop');
        Route::delete('/custom-pc-builder/drafts/{draft}', 'destroyCustomPcBuilderDraft')->name('custom-pc-builder.drafts.destroy');
        Route::get('/custom-pc-builder/parts', 'customPcBuilderParts')->name('custom-pc-builder.parts');
        Route::get('/custom-pc-builder/components', 'customPcBuilderComponents')->name('custom-pc-builder.components');
        Route::post('/custom-pc-builder/components', 'storeCustomPcBuilderComponent')->name('custom-pc-builder.components.store');
        Route::put('/custom-pc-builder/components/{part}', 'updateCustomPcBuilderComponent')->name('custom-pc-builder.components.update');
        Route::delete('/custom-pc-builder/components/{part}', 'destroyCustomPcBuilderComponent')->name('custom-pc-builder.components.destroy');
        Route::post('/custom-pc-builder/components/{part}/supplier', 'storeCustomPcBuilderSupplier')->name('custom-pc-builder.components.supplier');
        Route::post('/custom-pc-builder/components/{part}/marketplace-link', 'storeCustomPcBuilderMarketplaceLink')->name('custom-pc-builder.components.marketplace-link');
        Route::get('/products/create', 'createProduct')->name('products.create');
        Route::post('/products', 'storeProduct')->name('products.store');
        Route::post('/products/{product}/stock', 'adjustProductStock')->name('products.stock');
        Route::get('/products/{product}/edit', 'editProduct')->name('products.edit');
        Route::put('/products/{product}', 'updateProduct')->name('products.update');
        Route::delete('/products/{product}', 'destroyProduct')->name('products.destroy');
        Route::get('/products/{product}', 'showProduct')->name('products.show');
        Route::get('/orders', 'orders')->name('orders.index');
        Route::get('/orders/datatable', 'ordersDatatable')->name('orders.datatable');
        Route::get('/orders/status-board', 'orderStatusBoard')->name('orders.status-board');
        Route::patch('/orders/{order}/tracking-number', 'updateOrderTrackingNumber')->name('orders.tracking-number');
        Route::get('/orders/{order}', 'showOrder')->name('orders.show');
        Route::patch('/orders/{order}/status', 'updateOrderStatus')->name('orders.status');
    });

    Route::get('/shop/chip-return/{uuid}', [ShopController::class, 'chipReturn'])->name('shop.chip.return');
    Route::middleware('role:customer')->controller(ShopController::class)->group(function (): void {
        Route::get('/panel/shop', 'publicProductsGrid')->middleware('shop.maintenance')->name('shop.panel');
        Route::get('/panel/shop/products/{product}', 'publicProductDetails')->middleware('shop.maintenance')->name('shop.panel.products.show');
    });
    Route::prefix('shop')->name('shop.')->middleware('role:customer')->controller(ShopController::class)->group(function (): void {
        Route::get('/products/{product}/purchase', 'beginProductPurchase')->middleware('shop.maintenance')->name('products.purchase');
        Route::get('/cart', 'cart')->middleware('shop.maintenance')->name('cart');
        Route::post('/cart/items/{product}', 'addToCart')->middleware('shop.maintenance')->name('cart.add');
        Route::put('/cart', 'updateCart')->middleware('shop.maintenance')->name('cart.update');
        Route::delete('/cart/items/{product}', 'removeFromCart')->middleware('shop.maintenance')->name('cart.remove');
        Route::get('/checkout', 'checkout')->middleware('shop.maintenance')->name('checkout');
        Route::post('/checkout', 'placeOrder')->middleware('shop.maintenance')->name('checkout.place');
        Route::get('/tracking', 'customerTracking')->name('tracking');
        Route::get('/my-orders', 'customerOrders')->name('my-orders.index');
        Route::get('/my-orders/{order}', 'customerOrder')->name('my-orders.show');
    });

    Route::prefix('billing')->name('billing.')->controller(BillingController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/datatable', 'datatable')->name('datatable');
        Route::get('/create', 'create')->name('create');
        Route::get('/inventory-parts/search', 'searchInventoryParts')->middleware('not-customer')->name('parts.search');
        Route::post('/', 'store')->name('store');
        Route::post('/{document}/chip-checkout', [ChipPaymentController::class, 'checkout'])->name('chip.checkout');
        Route::post('/{document}/counter-chip-checkout', [ChipPaymentController::class, 'counterCheckout'])
            ->middleware('not-customer')
            ->name('chip.counter');
        Route::post('/{document}/guest-payment-link', [ChipPaymentController::class, 'createGuestPaymentLink'])
            ->middleware('role:admin')
            ->name('guest-payment-link');
        Route::get('/chip-return/{attempt:uuid}', [ChipPaymentController::class, 'return'])->name('chip.return');
        Route::get('/{document}/edit', 'edit')->name('documents.edit');
        Route::put('/{document}', 'update')->name('documents.update');
        Route::post('/{document}/quotation-status', 'updateQuotationStatus')->name('documents.quotation-status');
        Route::get('/{document}/email-preview', 'previewDocumentEmail')->name('documents.email-preview');
        Route::post('/{document}/send', 'sendDocument')->name('documents.send');
        Route::get('/receipts', 'receipts')->name('receipts.index');
        Route::get('/receipts/{payment}/email-preview', 'previewReceiptEmail')->name('receipts.email-preview');
        Route::post('/receipts/{payment}/send', 'sendReceiptEmail')->name('receipts.send');
        Route::get('/receipts/{payment}/pdf', 'receiptPdf')->name('receipts.pdf');
        Route::get('/{document}', 'show')->name('documents.show');
        Route::post('/{document}/issue', 'issue')->name('documents.convert');
        Route::post('/{document}/payments', 'storePayment')->name('documents.payments.store');
        Route::post('/{document}/void', 'void')->name('documents.void');
        Route::get('/{document}/pdf', 'pdf')->name('documents.pdf');
    });

    Route::prefix('expenses')->name('expenses.')->middleware('not-customer')->controller(BusinessExpenseController::class)->group(function (): void {
        Route::get('/{category}/create', 'create')->whereIn('category', ['rental', 'bills', 'services'])->name('create');
        Route::post('/{category}', 'store')->whereIn('category', ['rental', 'bills', 'services'])->name('store');
        Route::get('/{category}/{expense}/edit', 'edit')->whereIn('category', ['rental', 'bills', 'services'])->name('edit');
        Route::put('/{category}/{expense}', 'update')->whereIn('category', ['rental', 'bills', 'services'])->name('update');
        Route::delete('/{category}/{expense}', 'destroy')->whereIn('category', ['rental', 'bills', 'services'])->name('destroy');
        Route::post('/{category}/{expense}/payments', 'storePayment')->whereIn('category', ['rental', 'bills', 'services'])->name('payments.store');
        Route::get('/{category}', 'index')->whereIn('category', ['rental', 'bills', 'services'])->name('index');
    });

    Route::prefix('inventory')->name('inventory.')->middleware('not-customer')->controller(InventoryController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/parts/datatable', 'partsDatatable')->name('parts.datatable');
        Route::get('/parts', 'parts')->name('parts');
        Route::get('/parts/create', 'create')->name('parts.create');
        Route::post('/parts', 'store')->name('parts.store');
        Route::get('/parts/{part}/delete', 'delete')->name('parts.delete');
        Route::delete('/parts/{part}', 'destroy')->name('parts.destroy');
        Route::get('/parts/{part}/edit', 'edit')->name('parts.edit');
        Route::put('/parts/{part}', 'update')->name('parts.update');
        Route::get('/parts/{part}', 'show')->name('parts.show');
        Route::get('/movements/datatable', 'movementsDatatable')->name('movements.datatable');
        Route::post('/', 'store')->name('store');
        Route::post('/{part}/movements', 'adjust')->name('movements.store');
        Route::get('/movements', 'movements')->name('movements');
    });
    Route::prefix('inventory/suppliers')->name('inventory.suppliers.')->middleware('not-customer')->controller(SupplierController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/datatable', 'datatable')->name('datatable');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{supplier}/delete', 'delete')->name('delete');
        Route::get('/{supplier}', 'show')->name('show');
        Route::get('/{supplier}/edit', 'edit')->name('edit');
        Route::put('/{supplier}', 'update')->name('update');
        Route::delete('/{supplier}', 'destroy')->name('destroy');
    });

    Route::prefix('teams')->name('teams.')->controller(TeamController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/datatable', 'datatable')->name('datatable');
        Route::post('/', 'store')->name('store');
        Route::get('/{team}/edit', 'edit')->name('edit');
        Route::put('/{team}', 'update')->name('update');
        Route::delete('/{team}', 'destroy')->name('destroy');
    });
    Route::prefix('departments')->name('departments.')->middleware('not-customer')->controller(DepartmentController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/datatable', 'datatable')->name('datatable');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{department}/delete', 'delete')->name('delete');
        Route::get('/{department}', 'show')->name('show');
        Route::get('/{department}/edit', 'edit')->name('edit');
        Route::put('/{department}', 'update')->name('update');
        Route::delete('/{department}', 'destroy')->name('destroy');
        Route::delete('/{department}', 'destroy')->name('destroy');
    });

    Route::prefix('reports')->name('reports.')->controller(ReportsController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/sales', 'sales')->name('sales');
        Route::get('/inventory', 'inventory')->name('inventory');
        Route::get('/marketing', 'marketing')->name('marketing');
        Route::post('/marketing/campaigns', 'storeCampaign')->name('marketing.store');
        Route::get('/export', 'export')->name('export');
    });
    Route::get('/marketing/tiktok', [ReportsController::class, 'tiktok'])
        ->middleware('not-customer')
        ->name('marketing.tiktok');
    Route::prefix('reports/integrations')->name('reports.integrations.')->middleware('role:admin')->controller(IntegrationTestController::class)->group(function (): void {
        Route::get('/notifications', 'notifications')->name('notifications');
        Route::post('/notifications/send', 'sendTestNotification')->name('notifications.send');
        Route::post('/email/send', 'sendTestEmail')->name('email.send');
        Route::get('/email-preview', 'emailPreview')->name('email.preview');
        Route::get('/cpanel', 'cpanel')->name('cpanel');
        Route::post('/cpanel/check', 'checkCpanel')->name('cpanel.check');
        Route::get('/whatsapp', 'whatsapp')->name('whatsapp');
        Route::post('/whatsapp/check', 'checkWhatsapp')->name('whatsapp.check');
        Route::get('/parcel-tracking', 'parcelTracking')->name('tracking');
        Route::post('/parcel-tracking', 'trackParcel')->name('tracking.lookup');
        Route::get('/chip', 'chip')->name('chip');
        Route::post('/chip/mode', 'updateChipMode')->name('chip.mode');
        Route::post('/chip/check', 'checkChip')->name('chip.check');
    });
    Route::prefix('reports/integrations/whatsapp')->name('reports.integrations.whatsapp.')->middleware('role:admin')->controller(WhatsAppInboxController::class)->group(function (): void {
        Route::get('/inbox', 'index')->name('inbox');
        Route::get('/inbox/poll', 'poll')->name('inbox.poll');
        Route::post('/inbox/messages', 'send')->name('inbox.send');
    });
    Route::prefix('marketplace-shops')->name('marketplace-shops.')->middleware('role:admin')->controller(MarketplaceShopController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{platform}/connect', 'connect')->name('connect');
        Route::post('/{marketplaceShop}/disconnect', 'disconnect')->name('disconnect');
        Route::post('/{marketplaceShop}/orders/import', 'importOrders')->name('orders.import');
    });
    Route::prefix('social-media')->name('social-media.')->middleware('role:admin')->controller(SocialMediaController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::put('/profiles', 'updateProfiles')->name('profiles.update');
        Route::put('/facebook/profile', 'updateFacebookProfile')->name('facebook.profile.update');
        Route::put('/facebook/picture', 'updateFacebookPicture')->name('facebook.picture.update');
        Route::get('/tiktok/connect', 'connectTikTok')->name('tiktok.connect');
        Route::get('/tiktok/callback', 'tiktokCallback')->name('tiktok.callback');
        Route::delete('/tiktok/connection', 'disconnectTikTok')->name('tiktok.disconnect');
        Route::get('/instagram/media/{mediaId}/comments', 'instagramMediaComments')
            ->whereNumber('mediaId')
            ->name('instagram.comments');
        Route::post('/instagram/media/{mediaId}/comments/{commentId}/reply', 'replyToInstagramComment')
            ->whereNumber('mediaId')
            ->whereNumber('commentId')
            ->name('instagram.comments.reply');
        Route::patch('/instagram/media/{mediaId}/comments/{commentId}/visibility', 'updateInstagramCommentVisibility')
            ->whereNumber('mediaId')
            ->whereNumber('commentId')
            ->name('instagram.comments.visibility');
        Route::delete('/instagram/media/{mediaId}/comments/{commentId}', 'deleteInstagramComment')
            ->whereNumber('mediaId')
            ->whereNumber('commentId')
            ->name('instagram.comments.delete');
    });
    Route::prefix('meta-content')->name('meta-content.')->middleware('not-customer')->controller(MetaContentController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{metaContentPost}/edit', 'edit')->name('edit');
        Route::put('/{metaContentPost}', 'update')->name('update');
        Route::post('/{metaContentPost}/publish', 'publish')->name('publish');
        Route::delete('/{metaContentPost}', 'destroy')->name('destroy');
    });
    Route::prefix('meta-ads')->name('meta-ads.')->middleware('role:admin')->controller(MetaAdsController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/connect', 'connect')->name('connect');
        Route::get('/callback', 'callback')->name('callback');
        Route::post('/account', 'selectAccount')->name('account.select');
        Route::delete('/connection', 'disconnect')->name('disconnect');
        Route::post('/campaigns', 'storeCampaign')->name('campaigns.store');
        Route::patch('/campaigns/{campaignId}', 'updateCampaign')->whereNumber('campaignId')->name('campaigns.update');
        Route::post('/page', 'selectPage')->name('page.select');
        Route::delete('/page', 'disconnectPage')->name('page.disconnect');
        Route::post('/page/posts', 'storePagePost')->name('page.posts.store');
        Route::get('/page/posts/{postId}/comments', 'pagePostComments')
            ->where('postId', '[0-9]+_[0-9]+')
            ->name('page.posts.comments');
        Route::post('/page/posts/{postId}/comments/{commentId}/reply', 'replyToPageComment')
            ->where('postId', '[0-9]+_[0-9]+')
            ->where('commentId', '[0-9]+(?:_[0-9]+)?')
            ->name('page.comments.reply');
        Route::delete('/page/posts/{postId}/comments/{commentId}', 'deletePageComment')
            ->where('postId', '[0-9]+_[0-9]+')
            ->where('commentId', '[0-9]+(?:_[0-9]+)?')
            ->name('page.comments.delete');
        Route::patch('/page/posts/{postId}', 'updatePagePost')
            ->where('postId', '[0-9]+_[0-9]+')
            ->name('page.posts.update');
        Route::delete('/page/posts/{postId}', 'deletePagePost')
            ->where('postId', '[0-9]+_[0-9]+')
            ->name('page.posts.delete');
    });

    Route::post('/events', [ProjectEventController::class, 'store'])->middleware('not-customer')->name('events.store');
    Route::delete('/events/{event}', [ProjectEventController::class, 'destroy'])->middleware('not-customer')->name('events.destroy');

    Route::get('/calendar', [ProjectEventController::class, 'index'])->middleware('not-customer')->name('calendar');
    Route::get('/calendar/events', [ProjectEventController::class, 'events'])->middleware('not-customer')->name('calendar.events');

    Route::prefix('projects')->name('projects.')->group(function (): void {
        Route::get('/datatable', [ProjectController::class, 'datatable'])->name('datatable');
        Route::get('/{project}/logo', [ProjectLogoController::class, 'show'])->name('logo');
        Route::get('/{project}/enhancements', [ProjectEnhancementController::class, 'show'])
            ->middleware('not-customer')->name('enhancements');
        Route::post('/{project}/enhancement/approvals', [ProjectEnhancementController::class, 'storeApproval'])
            ->middleware('not-customer')->name('enhancements.approvals.store');
        Route::patch('/{project}/enhancement/approvals/{approval}/respond', [ProjectEnhancementController::class, 'respondToApproval'])
            ->name('enhancements.approvals.respond');
        Route::get('/{project}/enhancement/approvals/{approval}/signature', [ProjectEnhancementController::class, 'showApprovalSignature'])
            ->name('enhancements.approvals.signature');
        Route::post('/{project}/enhancement/documents', [ProjectEnhancementController::class, 'storeDocument'])
            ->middleware('not-customer')->name('enhancements.documents.store');
        Route::get('/{project}/enhancement/documents/{document}/download', [ProjectEnhancementController::class, 'downloadDocument'])
            ->name('enhancements.documents.download');
        Route::post('/{project}/enhancement/checklists', [ProjectEnhancementController::class, 'storeChecklist'])
            ->middleware('not-customer')->name('enhancements.checklists.store');
        Route::post('/{project}/enhancement/handover/approval', [ProjectEnhancementController::class, 'requestHandoverApproval'])
            ->middleware('not-customer')->name('enhancements.handover.approval');
        Route::post('/{project}/enhancement/handover', [ProjectEnhancementController::class, 'startClientHandover'])
            ->middleware('not-customer')->name('enhancements.handover.start');
        Route::patch('/{project}/enhancement/checklists/items/{item}/toggle', [ProjectEnhancementController::class, 'toggleChecklistItem'])
            ->middleware('not-customer')->name('enhancements.checklists.toggle');
        Route::post('/{project}/enhancement/risks', [ProjectEnhancementController::class, 'storeRisk'])
            ->middleware('not-customer')->name('enhancements.risks.store');
        Route::patch('/{project}/enhancement/risks/{risk}', [ProjectEnhancementController::class, 'updateRisk'])
            ->middleware('not-customer')->name('enhancements.risks.update');
        Route::put('/{project}/enhancement/retention', [ProjectEnhancementController::class, 'updateRetention'])
            ->middleware('not-customer')->name('enhancements.retention.update');
        Route::post('/{project}/enhancement/time-entries', [ProjectEnhancementController::class, 'storeTimeEntry'])
            ->middleware('not-customer')->name('enhancements.time.store');
        Route::post('/{project}/enhancement/cost-entries', [ProjectEnhancementController::class, 'storeCostEntry'])
            ->middleware('not-customer')->name('enhancements.cost.store');
        Route::delete('/{project}/enhancement/cost-entries/{entry}', [ProjectEnhancementController::class, 'destroyCostEntry'])
            ->middleware('not-customer')->name('enhancements.cost.destroy');
        Route::post('/{project}/enhancement/templates/{template}/apply', [ProjectEnhancementController::class, 'applyTemplate'])
            ->middleware('not-customer')->name('enhancements.templates.apply');
        Route::post('/enhancement/templates', [ProjectEnhancementController::class, 'storeTemplate'])
            ->middleware('not-customer')->name('enhancements.templates.store');
        Route::post('/{project}/enhancement/feedback', [ProjectEnhancementController::class, 'storeFeedback'])
            ->name('enhancements.feedback.store');
        Route::post('/{project}/enhancement/revision-requests', [ProjectEnhancementController::class, 'storeRevisionRequest'])
            ->name('enhancements.revision-requests.store');
        Route::get('/{project}/enhancement/revision-requests/{revisionRequest}/attachments/{attachment}', [ProjectEnhancementController::class, 'showRevisionAttachment'])
            ->name('enhancements.revision-requests.attachments.show');
        Route::patch('/{project}/enhancement/revision-requests/{revisionRequest}', [ProjectEnhancementController::class, 'respondToRevisionRequest'])
            ->middleware('not-customer')->name('enhancements.revision-requests.respond');
        Route::middleware('not-customer')->group(function (): void {
            Route::get('/{project}/planning', [ProjectPlanningController::class, 'show'])->name('planning');
            Route::put('/{project}/planning/overview', [ProjectPlanningController::class, 'updateOverview'])->name('planning.overview.update');
            Route::post('/{project}/planning/requirements', [ProjectPlanningController::class, 'storeRequirement'])->name('planning.requirements.store');
            Route::put('/{project}/planning/requirements/{requirement}', [ProjectPlanningController::class, 'updateRequirement'])->name('planning.requirements.update');
            Route::delete('/{project}/planning/requirements/{requirement}', [ProjectPlanningController::class, 'destroyRequirement'])->name('planning.requirements.destroy');
            Route::post('/{project}/planning/modules', [ProjectPlanningController::class, 'storeModule'])->name('planning.modules.store');
            Route::put('/{project}/planning/modules/{module}', [ProjectPlanningController::class, 'updateModule'])->name('planning.modules.update');
            Route::delete('/{project}/planning/modules/{module}', [ProjectPlanningController::class, 'destroyModule'])->name('planning.modules.destroy');
            Route::post('/{project}/planning/modules/{module}/features', [ProjectPlanningController::class, 'storeFeature'])->name('planning.features.store');
            Route::put('/{project}/planning/modules/{module}/features/{feature}', [ProjectPlanningController::class, 'updateFeature'])->name('planning.features.update');
            Route::delete('/{project}/planning/modules/{module}/features/{feature}', [ProjectPlanningController::class, 'destroyFeature'])->name('planning.features.destroy');
            Route::post('/{project}/planning/milestones', [ProjectPlanningController::class, 'storeMilestone'])->name('planning.milestones.store');
            Route::put('/{project}/planning/milestones/{milestone}', [ProjectPlanningController::class, 'updateMilestone'])->name('planning.milestones.update');
            Route::delete('/{project}/planning/milestones/{milestone}', [ProjectPlanningController::class, 'destroyMilestone'])->name('planning.milestones.destroy');
            Route::post('/{project}/planning/quality-items', [ProjectPlanningController::class, 'storeQualityItem'])->name('planning.quality-items.store');
            Route::put('/{project}/planning/quality-items/{item}', [ProjectPlanningController::class, 'updateQualityItem'])->name('planning.quality-items.update');
            Route::delete('/{project}/planning/quality-items/{item}', [ProjectPlanningController::class, 'destroyQualityItem'])->name('planning.quality-items.destroy');
            Route::get('/{project}/calendar/events', [ProjectEventController::class, 'projectEvents'])->name('calendar.events');
            Route::get('/{project}/calendar', [ProjectEventController::class, 'projectIndex'])->name('calendar');
            Route::get('/create', [ProjectController::class, 'create'])->name('create');
            Route::get('/{project}/tasks', [TaskController::class, 'projectIndex'])->name('tasks.index');
            Route::get('/{project}/tasks/kanban', [TaskController::class, 'projectKanban'])->name('tasks.kanban');
            Route::get('/{project}/tasks/datatable', [TaskController::class, 'projectDatatable'])->name('tasks.datatable');
        });
        Route::get('/', [ProjectController::class, 'index'])->name('index');
        Route::get('/{project}', [ProjectController::class, 'show'])->name('show');
        Route::middleware('not-customer')->group(function (): void {
            Route::post('/{project}/attachments', [AttachmentController::class, 'storeProject'])->name('attachments.store');
            Route::patch('/{project}/attachments/{attachment}/caption', [AttachmentController::class, 'updateProjectCaption'])->name('attachments.caption');
            Route::post('/{project}/logo', [ProjectLogoController::class, 'store'])->name('logo.store');
            Route::delete('/{project}/logo', [ProjectLogoController::class, 'destroy'])->name('logo.destroy');
            Route::post('/{project}/export', [ProjectExportController::class, 'export'])->name('export');
            Route::post('/{project}/technology-stack', [ProjectTechnologyController::class, 'store'])->name('technology-stack.store');
            Route::put('/{project}/technology-stack/{technology}', [ProjectTechnologyController::class, 'update'])->name('technology-stack.update');
            Route::delete('/{project}/technology-stack/{technology}', [ProjectTechnologyController::class, 'destroy'])->name('technology-stack.destroy');
            Route::get('/{project}/flowcharts/datatable', [ProjectController::class, 'flowChartsDatatable'])->name('flowcharts.datatable');
            Route::get('/{project}/inventory-parts/search', [ProjectController::class, 'searchInventoryParts'])->name('parts.search');
            Route::post('/{project}/flowcharts/link', [ProjectController::class, 'linkFlowCharts'])->name('flowcharts.link');
            Route::post('/{project}/flowcharts/duplicate', [ProjectController::class, 'duplicateFlowCharts'])->name('flowcharts.duplicate');
            Route::delete('/{project}/flowcharts/{flowChart}', [ProjectController::class, 'destroyFlowChart'])->name('flowcharts.destroy');
            Route::post('/{project}/parts', [ProjectController::class, 'storeRecommendedPart'])->name('parts.store');
            Route::put('/{project}/parts/{part}', [ProjectController::class, 'updateRecommendedPart'])->name('parts.update');
            Route::delete('/{project}/parts/{part}', [ProjectController::class, 'destroyRecommendedPart'])->name('parts.destroy');
            Route::post('/{project}/estimate-items', [ProjectController::class, 'storeEstimateItem'])->name('estimate-items.store');
            Route::delete('/{project}/estimate-items/{item}', [ProjectController::class, 'destroyEstimateItem'])->name('estimate-items.destroy');
            Route::post('/{project}/events', [ProjectController::class, 'storeEvent'])->name('events.store');
            Route::delete('/{project}/events/{event}', [ProjectController::class, 'destroyEvent'])->name('events.destroy');
            Route::patch('/{project}/events/{event}/visibility', [ProjectController::class, 'updateEventVisibility'])->name('events.visibility');
            Route::post('/{project}/links', [ProjectController::class, 'storeLink'])->name('links.store');
            Route::put('/{project}/links/{link}', [ProjectController::class, 'updateLink'])->name('links.update');
            Route::delete('/{project}/links/{link}', [ProjectController::class, 'destroyLink'])->name('links.destroy');
            Route::post('/', [ProjectController::class, 'store'])->name('store');
            Route::get('/{project}/edit', [ProjectController::class, 'edit'])->name('edit');
            Route::put('/{project}', [ProjectController::class, 'update'])->name('update');
            Route::delete('/{project}', [ProjectController::class, 'destroy'])->name('destroy');
            Route::put('/{project}/flowcharts', [ProjectController::class, 'syncFlowCharts'])->name('flowcharts.sync');
            Route::get('/{project}/tasks/create', [TaskController::class, 'createForProject'])->name('tasks.create');
            Route::post('/{project}/tasks', [TaskController::class, 'storeForProject'])->name('tasks.store');
        });
    });

    Route::prefix('tasks')->name('tasks.')->controller(TaskController::class)->middleware('not-customer')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/kanban', 'kanban')->name('kanban');
        Route::get('/datatable', 'datatable')->name('datatable');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/{task}/attachments', [AttachmentController::class, 'storeTask'])->name('attachments.store');
        Route::patch('/{task}/attachments/{attachment}/caption', [AttachmentController::class, 'updateTaskAttachmentCaption'])->name('attachments.caption');
        Route::post('/{task}/subtasks', 'storeSubtask')->name('subtasks.store');
        Route::patch('/{task}/status', 'updateStatus')->name('update-status');
        Route::get('/{task}', 'show')->name('show');
        Route::get('/{task}/edit', 'edit')->name('edit');
        Route::put('/{task}', 'update')->name('update');
        Route::patch('/{task}', 'update');
        Route::delete('/{task}', 'destroy')->name('destroy');
    });

    Route::prefix('development')->name('development.')->group(function (): void {
        Route::get('/overview', [DevelopmentController::class, 'index'])->name('overview');
        Route::get('/plan', [DevelopmentController::class, 'plan'])->name('plan');
        Route::middleware('role:admin')->prefix('website-previews')->name('website-previews.')->controller(WebsitePreviewController::class)->group(function (): void {
            Route::get('/', 'manage')->name('manage');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{websitePreview}/edit', 'edit')->name('edit');
            Route::put('/{websitePreview}', 'update')->name('update');
            Route::delete('/{websitePreview}', 'destroy')->name('destroy');
        });
        Route::get('/website-package', [CompanyProfileController::class, 'websitePackage'])->name('website-package.edit')->middleware('role:admin');
        Route::put('/website-package', [CompanyProfileController::class, 'updateWebsitePackage'])->name('website-package.update')->middleware('role:admin');
        Route::get('/sops', [FlowChartController::class, 'sops'])->name('sops');
        Route::get('/sops/create', [FlowChartController::class, 'createSop'])->name('sops.create');
        Route::get('/sops/datatable', [FlowChartController::class, 'sopsDatatable'])->name('sops.datatable');
        Route::get('/flowcharts/datatable', [FlowChartController::class, 'datatable'])->name('flowcharts.datatable');
        Route::post('/flowcharts/{flowchart}/tasks', [FlowChartController::class, 'addStepsToTasks'])->name('flowcharts.tasks.store');
        Route::patch('/flowcharts/{flowchart}/layout', [FlowChartController::class, 'saveLayout'])->name('flowcharts.layout');
        Route::resource('flowcharts', FlowChartController::class);
    });
    Route::prefix('drama-content')->name('drama-content.')->controller(DramaScriptController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{dramaScript}/edit', 'edit')->name('edit');
        Route::put('/{dramaScript}', 'update')->name('update');
        Route::delete('/{dramaScript}', 'destroy')->name('destroy');
    });
});

require __DIR__.'/auth.php';
