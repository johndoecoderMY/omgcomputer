<?php

namespace Tests\Feature;

use App\Mail\BillingReceiptMail;
use App\Mail\InvoiceMail;
use App\Mail\QuotationMail;
use App\Models\BillingDocument;
use App\Models\BillingPayment;
use App\Models\BillingPaymentAttempt;
use App\Models\Booking;
use App\Models\ChipSetting;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\InventoryPart;
use App\Models\ProductService;
use App\Models\Project;
use App\Models\RepairTicket;
use App\Models\User;
use App\Notifications\BillingDocumentAvailableNotification;
use App\Notifications\WorkspaceNotification;
use App\Services\BeamsPushNotifier;
use App\Services\ChipCollect;
use Database\Seeders\PlannerRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class BillingInventoryReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_billing_filters_are_available_from_desktop_button_and_mobile_floating_button(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->get(route('billing.index'))
            ->assertOk()
            ->assertSee('d-none d-lg-inline-flex')
            ->assertSee('billing-filter-fab')
            ->assertSee('data-bs-target="#billing-filters-modal"', false)
            ->assertSee('id="billing-filters-modal"', false)
            ->assertSee('name="type"', false)
            ->assertSee('name="status"', false);
    }

    public function test_payment_receipts_are_listed_and_only_visible_to_the_invoice_customer(): void
    {
        $this->get(route('billing.receipts.index'))->assertRedirect(route('login'));

        $admin = $this->adminUser();
        $customer = User::factory()->create(['email' => 'receipt-customer@example.test']);
        $customer->assignRole('customer');
        $otherCustomer = User::factory()->create(['email' => 'other-customer@example.test']);
        $otherCustomer->assignRole('customer');

        $document = BillingDocument::query()->create([
            'number' => 'INV-RECEIPT-001',
            'type' => 'invoice',
            'status' => 'paid',
            'customer_name' => 'Receipt customer',
            'customer_email' => $customer->email,
            'issue_date' => now()->toDateString(),
            'subtotal' => 80,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total' => 80,
            'paid_amount' => 80,
        ]);
        $payment = $document->payments()->create([
            'user_id' => $admin->id,
            'amount' => 80,
            'method' => 'cash',
            'reference' => 'COUNTER-001',
            'paid_at' => now(),
        ]);
        $otherDocument = BillingDocument::query()->create([
            'number' => 'INV-RECEIPT-002',
            'type' => 'invoice',
            'status' => 'paid',
            'customer_name' => 'Other customer',
            'customer_email' => $otherCustomer->email,
            'issue_date' => now()->toDateString(),
            'subtotal' => 40,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total' => 40,
            'paid_amount' => 40,
        ]);
        $otherPayment = $otherDocument->payments()->create([
            'user_id' => $admin->id,
            'amount' => 40,
            'method' => 'bank_transfer',
            'reference' => 'BANK-002',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('billing.receipts.index'))
            ->assertOk()
            ->assertSee('Payment receipts')
            ->assertSee($payment->receipt_number)
            ->assertSee('Receipt customer')
            ->assertSee(route('billing.receipts.pdf', $payment), false);
        $this->actingAs($admin)
            ->get(route('billing.receipts.pdf', $payment))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($customer)
            ->get(route('billing.receipts.index'))
            ->assertOk()
            ->assertSee($payment->receipt_number)
            ->assertDontSee($otherPayment->receipt_number)
            ->assertDontSee('Other customer');
        $this->actingAs($customer)
            ->get(route('billing.receipts.pdf', $payment))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($otherCustomer)
            ->get(route('billing.receipts.pdf', $payment))
            ->assertNotFound();
    }

    public function test_staff_payment_emails_a_pdf_receipt_and_keeps_it_printable(): void
    {
        Mail::fake();
        $admin = $this->adminUser();
        $document = $this->createIssuedInvoice(Project::query()->create(['name' => 'Receipt email project']), 42);

        $this->actingAs($admin)
            ->post(route('billing.documents.payments.store', $document), [
                'amount' => 42,
                'method' => 'bank_transfer',
                'paid_at' => now()->toDateString(),
                'receipt_locale' => 'ms',
            ])
            ->assertRedirect(route('billing.documents.show', $document))
            ->assertSessionHas('success', 'Payment recorded and the receipt was emailed to the customer.');

        Mail::assertSent(
            BillingReceiptMail::class,
            fn (BillingReceiptMail $mail): bool => $mail->hasTo($document->customer_email)
                && $mail->locale === 'ms'
                && str_contains($mail->render(), 'Pembayaran anda disahkan'),
        );
        $payment = $document->payments()->firstOrFail();
        $this->assertNotNull($payment->receipt_emailed_at);
        $this->actingAs($admin)
            ->get(route('billing.receipts.pdf', $payment))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_staff_can_split_an_invoice_payment_across_cash_duitnow_and_spaylater(): void
    {
        Notification::fake();
        $admin = $this->adminUser();
        $notifiedAdmin = User::factory()->create(['email' => 'billing-notifications@omgcomputer.my']);
        $notifiedAdmin->assignRole('admin');
        $notifiedMember = User::factory()->create(['email' => 'billing-member@omgcomputer.my']);
        $notifiedMember->assignRole('member');
        $document = $this->createIssuedInvoice(Project::query()->create(['name' => 'Split payment project']), 1200);

        $this->actingAs($admin)->get(route('billing.documents.show', $document))
            ->assertOk()
            ->assertSee('DuitNow')
            ->assertSee('SPayLater')
            ->assertSee('name="payments[0][amount]"', false)
            ->assertSee('Add another payment method');

        $this->actingAs($admin)->post(route('billing.documents.payments.store', $document), [
            'payments' => [
                ['amount' => 500, 'method' => 'cash'],
                ['amount' => 701, 'method' => 'spaylater'],
            ],
            'paid_at' => now()->toDateString(),
            'receipt_delivery' => 'preview',
        ])->assertSessionHasErrors('payments');
        $this->assertSame(0, $document->payments()->count());
        $this->assertSame(1200.0, $document->fresh()->balance_due);

        $this->actingAs($admin)->post(route('billing.documents.payments.store', $document), [
            'payments' => [
                ['amount' => 500, 'method' => 'cash'],
                ['amount' => 300, 'method' => 'duitnow'],
                ['amount' => 400, 'method' => 'spaylater'],
            ],
            'paid_at' => now()->toDateString(),
            'receipt_delivery' => 'preview',
        ])->assertRedirect(route('billing.documents.show', $document))
            ->assertSessionHas('success', 'Payments recorded. Preview and send each receipt from payment history.');

        $this->assertSame('paid', $document->fresh()->status);
        $this->assertSame(1200.0, (float) $document->fresh()->paid_amount);
        $this->assertSame(
            [
                ['cash', 500.0],
                ['duitnow', 300.0],
                ['spaylater', 400.0],
            ],
            $document->payments()->orderBy('id')->get(['method', 'amount'])
                ->map(fn (BillingPayment $payment): array => [$payment->method, (float) $payment->amount])
                ->all(),
        );
        Notification::assertSentTo(
            $notifiedAdmin,
            WorkspaceNotification::class,
            fn (WorkspaceNotification $notification): bool => $notification->title === 'Invoice paid'
                && str_contains($notification->message, 'RM 1,200.00')
                && str_contains($notification->message, 'Cash, DuitNow, SPayLater')
                && in_array('mail', $notification->via($notifiedAdmin), true),
        );
        Notification::assertSentTo(
            $notifiedMember,
            WorkspaceNotification::class,
            fn (WorkspaceNotification $notification): bool => $notification->title === 'Invoice paid',
        );
    }

    public function test_staff_can_send_and_preview_invoice_in_selected_language(): void
    {
        Mail::fake();
        $staff = $this->adminUser();
        $document = $this->createIssuedInvoice(
            Project::query()->create(['name' => 'Localized invoice project']),
            125,
        );

        $this->actingAs($staff)->get(route('billing.documents.show', $document))
            ->assertOk()
            ->assertSee('Email invoice')
            ->assertSee('English')
            ->assertSee('Bahasa Melayu')
            ->assertSee('Mandarin')
            ->assertSee(route('billing.documents.email-preview', $document), false)
            ->assertSee('name="receipt_locale"', false);
        $this->actingAs($staff)->get(route('billing.documents.email-preview', [
            'document' => $document,
            'locale' => 'ms',
        ]))->assertOk()
            ->assertSee('lang="ms"', false)
            ->assertSee('Invois anda sedia');
        $this->actingAs($staff)->get(route('billing.documents.pdf', [
            'document' => $document,
            'locale' => 'zh_CN',
        ]))->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($staff)->from(route('billing.documents.show', $document))
            ->post(route('billing.documents.send', $document), [
            'email' => 'alternate-invoice@example.test',
            'locale' => 'zh_CN',
        ])->assertRedirect(route('billing.documents.show', $document))
            ->assertSessionHas('success', 'Invoice '.$document->number.' was emailed to alternate-invoice@example.test.');

        Mail::assertSent(
            InvoiceMail::class,
            fn (InvoiceMail $mail): bool => $mail->hasTo('alternate-invoice@example.test')
                && $mail->locale === 'zh_CN'
                && str_contains($mail->render(), '您的发票已准备好'),
        );
        $this->assertSame('issued', $document->fresh()->status);
    }

    public function test_invoice_email_is_not_reported_as_sent_when_only_log_mailer_is_configured(): void
    {
        Mail::fake();
        $staff = $this->adminUser();
        $document = $this->createIssuedInvoice(
            Project::query()->create(['name' => 'Invoice email configuration project']),
            125,
        );
        config(['mail.default' => 'log']);

        $this->actingAs($staff)->get(route('billing.documents.show', $document))
            ->assertOk()
            ->assertSee('Outgoing email is not configured')
            ->assertSee(route('email.settings'), false);

        $this->actingAs($staff)->from(route('billing.documents.show', $document))
            ->post(route('billing.documents.send', $document), [
                'email' => 'invoice-customer@example.test',
                'locale' => 'en',
            ])->assertRedirect(route('billing.documents.show', $document))
            ->assertSessionHas(
                'error',
                'Invoice email could not be sent. Check the outgoing SMTP settings in Email Server Settings and try again.',
            );

        Mail::assertNothingSent();
    }

    public function test_staff_can_send_and_preview_quotation_in_selected_language(): void
    {
        Mail::fake();
        $staff = $this->adminUser();
        $document = $this->createDraftQuotation(
            Project::query()->create(['name' => 'Localized quotation project']),
            'quotation-language@example.test',
        );

        $this->actingAs($staff)->get(route('billing.documents.email-preview', [
            'document' => $document,
            'locale' => 'zh_CN',
        ]))->assertOk()
            ->assertSee('lang="zh-CN"', false)
            ->assertSee('您的报价单已准备好')
            ->assertSee('aria-disabled="true"', false);

        $this->actingAs($staff)->from(route('billing.documents.show', $document))
            ->post(route('billing.documents.send', $document), [
            'email' => $document->customer_email,
            'locale' => 'ms',
        ])->assertRedirect(route('billing.documents.show', $document))
            ->assertSessionHas('success');

        Mail::assertSent(
            QuotationMail::class,
            fn (QuotationMail $mail): bool => $mail->hasTo($document->customer_email)
                && $mail->locale === 'ms'
                && str_contains($mail->render(), 'Sebut harga anda sedia'),
        );
        $this->assertSame('sent', $document->fresh()->status);
    }

    public function test_whatsapp_quotation_link_is_guest_accessible_and_expires(): void
    {
        Mail::fake();
        $staff = $this->adminUser();
        $document = $this->createDraftQuotation(
            Project::query()->create(['name' => 'Guest quotation project']),
            'guest-quotation@example.test',
        );
        $document->update(['status' => 'sent']);

        $response = $this->actingAs($staff)->get(route('billing.documents.show', $document))->assertOk();
        preg_match('/data-whatsapp-message-en="([^"]+)"/', $response->getContent(), $messageMatch);
        $message = html_entity_decode($messageMatch[1] ?? '', ENT_QUOTES | ENT_HTML5);
        preg_match('/https?:\/\/\S+/', $message, $urlMatch);
        $guestUrl = $urlMatch[0] ?? '';
        preg_match('/To accept this quotation, open: (https?:\/\/\S+)/', $message, $acceptMatch);
        preg_match('/To reject this quotation, open: (https?:\/\/\S+)/', $message, $rejectMatch);
        $acceptUrl = $acceptMatch[1] ?? '';
        $rejectUrl = $rejectMatch[1] ?? '';

        $this->assertStringContainsString('/shared/billing/'.$document->id.'/pdf?', $guestUrl);
        $this->assertSame('/shared/billing/'.$document->id.'/pdf', parse_url($guestUrl, PHP_URL_PATH));
        $this->assertSame('/quotations/'.$document->id.'/respond/accepted', parse_url($acceptUrl, PHP_URL_PATH));
        $this->assertSame('/quotations/'.$document->id.'/respond/rejected', parse_url($rejectUrl, PHP_URL_PATH));
        $this->assertStringContainsString('signature=', $acceptUrl);
        $this->assertStringContainsString('signature=', $rejectUrl);
        auth()->logout();

        $this->get($guestUrl)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('cache-control', 'no-store, private')
            ->assertHeader('referrer-policy', 'no-referrer');
        $this->get($acceptUrl)
            ->assertOk()
            ->assertSee('Quotation accepted')
            ->assertSee('Invoice INV-'.substr($document->number, 4).' was created and emailed to you.');
        $invoice = $document->fresh();
        $this->assertSame('invoice', $invoice->type);
        $this->assertSame('issued', $invoice->status);
        Mail::assertSent(
            InvoiceMail::class,
            fn (InvoiceMail $mail): bool => $mail->hasTo($invoice->customer_email)
                && $mail->document->number === $invoice->number,
        );

        $rejectedDocument = $this->createDraftQuotation(
            Project::query()->create(['name' => 'WhatsApp rejection project']),
            'reject-quotation@example.test',
        );
        $rejectedDocument->update(['status' => 'sent']);
        $rejectedResponse = $this->actingAs($staff)->get(route('billing.documents.show', $rejectedDocument))->assertOk();
        preg_match('/data-whatsapp-message-en="([^"]+)"/', $rejectedResponse->getContent(), $rejectedMessageMatch);
        $rejectedMessage = html_entity_decode($rejectedMessageMatch[1] ?? '', ENT_QUOTES | ENT_HTML5);
        preg_match('/To reject this quotation, open: (https?:\/\/\S+)/', $rejectedMessage, $rejectedUrlMatch);
        $this->assertNotEmpty($rejectedUrlMatch[1] ?? null);
        auth()->logout();
        $this->get($rejectedUrlMatch[1])->assertOk()->assertSee('Quotation rejected');
        $this->assertSame('rejected', $rejectedDocument->fresh()->status);

        $expiredUrl = URL::temporarySignedRoute(
            'billing.guest.documents.pdf',
            now()->subMinute(),
            ['document' => $document, 'locale' => 'en'],
        );
        $this->get($expiredUrl)->assertForbidden();
    }

    public function test_invoice_email_and_whatsapp_share_the_same_guest_payment_link(): void
    {
        Mail::fake();
        ChipSetting::setTestMode(true);
        config([
            'services.chip.test_secret_key' => 'test-secret',
            'services.chip.test_brand_id' => 'test-brand',
        ]);
        $admin = $this->adminUser();
        $document = $this->createIssuedInvoice(
            Project::query()->create(['name' => 'Invoice payment link sharing']),
            85,
        );

        $this->actingAs($admin)->get(route('billing.documents.email-preview', [
            'document' => $document,
            'locale' => 'ms',
        ]))->assertOk()
            ->assertSee('Pautan pembayaran peribadi 7 hari akan disertakan apabila e-mel ini dihantar.');

        $this->actingAs($admin)->from(route('billing.documents.show', $document))
            ->post(route('billing.documents.send', $document), [
            'email' => $document->customer_email,
            'locale' => 'ms',
        ])->assertRedirect(route('billing.documents.show', $document));

        $document->refresh();
        $token = $document->guest_payment_token_encrypted;
        $this->assertNotEmpty($token);
        $this->assertSame(hash('sha256', $token), $document->guest_payment_token_hash);
        $this->assertNotSame($token, $document->getRawOriginal('guest_payment_token_encrypted'));
        $paymentUrl = route('billing.guest.invoice', [
            'document' => $document,
            'token' => $token,
            'locale' => 'ms',
        ]);
        $this->get($paymentUrl)->assertOk()->assertSee($document->number);
        Mail::assertSent(
            InvoiceMail::class,
            fn (InvoiceMail $mail): bool => $mail->hasTo($document->customer_email)
                && $mail->paymentUrl === $paymentUrl
                && str_contains($mail->render(), $paymentUrl)
                && str_contains($mail->render(), 'Bayar dengan selamat dalam talian'),
        );

        $this->actingAs($admin)->postJson(route('billing.guest-payment-link', $document), [
            'locale' => 'ms',
        ])->assertOk()->assertJsonPath('url', $paymentUrl);

        $this->actingAs($admin)->get(route('billing.documents.show', $document))
            ->assertOk()
            ->assertSee(route('billing.guest-payment-link', $document), false)
            ->assertSee('__GUEST_PAYMENT_URL__')
            ->assertSee('Pay the outstanding balance securely here:')
            ->assertSee('Pautan pembayaran peribadi 7 hari akan dijana apabila anda membuka draf WhatsApp ini.');
    }

    public function test_whatsapp_invoice_and_receipt_links_work_for_guests_without_an_account(): void
    {
        $staff = $this->adminUser();
        $document = $this->createIssuedInvoice(
            Project::query()->create(['name' => 'Guest invoice project']),
            90,
            customerEmail: 'guest-invoice@example.test',
        );
        $document->update(['customer_phone' => '0123456789']);
        $payment = $document->payments()->create([
            'user_id' => $staff->id,
            'amount' => 25,
            'method' => 'cash',
            'paid_at' => now(),
        ]);

        $invoiceResponse = $this->actingAs($staff)->get(route('billing.documents.show', $document))
            ->assertOk()
            ->assertSee('Share PDF attachment')
            ->assertSee('Download PDF to attach');
        preg_match('/data-whatsapp-message-en="([^"]+)"/', $invoiceResponse->getContent(), $invoiceMessageMatch);
        $invoiceMessage = html_entity_decode($invoiceMessageMatch[1] ?? '', ENT_QUOTES | ENT_HTML5);
        preg_match('/https?:\/\/\S+/', $invoiceMessage, $invoiceUrlMatch);
        $invoiceUrl = $invoiceUrlMatch[0] ?? '';

        $this->assertStringContainsString('/shared/billing/'.$document->id.'/pdf?', $invoiceUrl);
        auth()->logout();
        $this->get($invoiceUrl)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($staff)->get(route('billing.documents.pdf', [
            'document' => $document,
            'download' => 1,
        ]))->assertHeader('content-disposition', 'attachment; filename="'.strtolower($document->number).'.pdf"');

        $receiptResponse = $this->actingAs($staff)->get(route('billing.receipts.index'))
            ->assertOk()
            ->assertSee('Share PDF attachment')
            ->assertSee('Download PDF to attach');
        preg_match('/data-whatsapp-message-en="([^"]+)"/', $receiptResponse->getContent(), $receiptMessageMatch);
        $receiptMessage = html_entity_decode($receiptMessageMatch[1] ?? '', ENT_QUOTES | ENT_HTML5);
        preg_match('/https?:\/\/\S+/', $receiptMessage, $receiptUrlMatch);
        $receiptUrl = $receiptUrlMatch[0] ?? '';

        $this->assertStringContainsString('/shared/receipts/'.$payment->id.'/pdf?', $receiptUrl);
        auth()->logout();
        $this->get($receiptUrl)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($staff)->get(route('billing.receipts.pdf', [
            'payment' => $payment,
            'download' => 1,
        ]))->assertHeader('content-disposition', 'attachment; filename="'.strtolower($payment->receipt_number).'.pdf"');
    }

    public function test_staff_can_resend_a_receipt_with_a_selected_language(): void
    {
        Mail::fake();
        $staff = $this->adminUser();
        $document = $this->createIssuedInvoice(
            Project::query()->create(['name' => 'Localized receipt project']),
            75,
            customerEmail: 'receipt-language@example.test',
        );
        $payment = $document->payments()->create([
            'user_id' => $staff->id,
            'amount' => 75,
            'method' => 'cash',
            'paid_at' => now(),
            'receipt_emailed_at' => now(),
        ]);

        $this->actingAs($staff)->get(route('billing.receipts.index'))
            ->assertOk()
            ->assertSee('Resend email')
            ->assertSee(route('billing.receipts.email-preview', $payment), false);
        $this->actingAs($staff)->get(route('billing.receipts.email-preview', [
            'payment' => $payment,
            'locale' => 'zh_CN',
        ]))->assertOk()
            ->assertSee('lang="zh-CN"', false)
            ->assertSee('您的付款已确认');

        $this->actingAs($staff)->post(route('billing.receipts.send', $payment), [
            'email' => 'receipt-copy@example.test',
            'locale' => 'zh_CN',
        ])->assertRedirect()
            ->assertSessionHas('success', 'Receipt '.$payment->receipt_number.' was emailed to receipt-copy@example.test.');

        Mail::assertSent(
            BillingReceiptMail::class,
            fn (BillingReceiptMail $mail): bool => $mail->hasTo('receipt-copy@example.test')
                && $mail->locale === 'zh_CN'
                && str_contains($mail->render(), '您的付款已确认'),
        );
    }

    public function test_receipt_email_preview_and_pdf_include_items_and_keep_payment_amount_distinct(): void
    {
        $staff = $this->adminUser();
        $document = $this->createIssuedInvoice(
            Project::query()->create(['name' => 'Itemized receipt project']),
            75,
        );
        $document->items()->create([
            'description' => 'Laptop setup',
            'quantity' => 1,
            'unit_price' => 50,
            'line_total' => 50,
        ]);
        $document->items()->create([
            'description' => 'RAM upgrade',
            'quantity' => 1,
            'unit_price' => 25,
            'line_total' => 25,
        ]);
        $payment = $document->payments()->create([
            'user_id' => $staff->id,
            'amount' => 20,
            'method' => 'cash',
            'paid_at' => now(),
        ]);

        $this->actingAs($staff)->get(route('billing.receipts.email-preview', $payment))
            ->assertOk()
            ->assertSee('Laptop setup')
            ->assertSee('RAM upgrade')
            ->assertSee('RM 50.00')
            ->assertSee('RM 25.00')
            ->assertSee('RM 75.00')
            ->assertSee('RM 20.00');

        $this->get(route('billing.receipts.pdf', $payment))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $receiptHtml = view('billing.receipt-pdf', [
            'payment' => $payment->load('document.items'),
            'companyProfile' => \App\Models\CompanyProfile::current(),
            'logoData' => null,
        ])->render();
        $this->assertStringContainsString('Laptop setup', $receiptHtml);
        $this->assertStringContainsString('RAM upgrade', $receiptHtml);
        $this->assertStringContainsString('RM 75.00', $receiptHtml);
        $this->assertStringContainsString('RM 20.00', $receiptHtml);
    }

    public function test_staff_can_record_payment_and_preview_receipt_before_sending(): void
    {
        Mail::fake();
        $staff = $this->adminUser();
        $document = $this->createIssuedInvoice(
            Project::query()->create(['name' => 'Preview receipt project']),
            55,
            customerEmail: 'preview-receipt@example.test',
        );

        $this->actingAs($staff)->post(route('billing.documents.payments.store', $document), [
            'amount' => 55,
            'method' => 'cash',
            'paid_at' => now()->toDateString(),
            'receipt_locale' => 'ms',
            'receipt_delivery' => 'preview',
        ])->assertRedirect(route('billing.documents.show', $document))
            ->assertSessionHas('success', 'Payment recorded. Preview and send the receipt from payment history.');

        $payment = $document->payments()->firstOrFail();
        $this->assertNull($payment->receipt_emailed_at);
        Mail::assertNothingSent();

        $this->actingAs($staff)->get(route('billing.receipts.email-preview', [
            'payment' => $payment,
            'locale' => 'ms',
        ]))->assertOk()
            ->assertSee('Pembayaran anda disahkan');

        $this->actingAs($staff)->post(route('billing.receipts.send', $payment), [
            'email' => $document->customer_email,
            'locale' => 'ms',
        ])->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(
            BillingReceiptMail::class,
            fn (BillingReceiptMail $mail): bool => $mail->locale === 'ms'
                && str_contains($mail->render(), 'Pembayaran anda disahkan'),
        );
    }

    public function test_project_inventory_search_returns_a_limited_result_set(): void
    {
        $admin = $this->adminUser();
        $project = Project::query()->create(['name' => 'Inventory search project']);

        $firstPart = null;
        foreach (range(1, 25) as $index) {
            $part = $this->createPart($admin, 3);
            $part->update(['name' => 'Searchable part '.str_pad((string) $index, 2, '0', STR_PAD_LEFT)]);
            $firstPart ??= $part;
        }

        $this->actingAs($admin)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee(route('projects.parts.search', $project), false)
            ->assertSee('Type at least 2 characters to search inventory')
            ->assertDontSee('Searchable part 25');

        $this->actingAs($admin)
            ->get(route('billing.create', ['type' => 'quotation', 'project_id' => $project->id]))
            ->assertOk()
            ->assertSee(route('billing.parts.search'), false)
            ->assertDontSee('Searchable part 25');

        $this->actingAs($admin)
            ->get(route('billing.create', ['type' => 'invoice', 'project_id' => $project->id]))
            ->assertRedirect(route('billing.create', ['project_id' => $project->id, 'type' => 'quotation']));

        $this->actingAs($admin)
            ->getJson(route('projects.parts.search', $project).'?q=Searchable')
            ->assertOk()
            ->assertJsonCount(20, 'results')
            ->assertJsonPath('results.0.text', 'Searchable part 01 · '.$firstPart->sku.' · stock 3')
            ->assertJsonStructure(['results' => [['id', 'text', 'selling_price', 'cost_price']]]);

        $this->actingAs($admin)
            ->getJson(route('billing.parts.search').'?q=Searchable')
            ->assertOk()
            ->assertJsonCount(20, 'results')
            ->assertJsonStructure(['results' => [['id', 'text', 'name', 'price']]]);
    }

    public function test_billing_create_lists_laptop_services_separately(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get(route('billing.create'))
            ->assertOk()
            ->assertSee('Laptop repair')
            ->assertSee('Laptop diagnosis')
            ->assertSee('Laptop screen replacement')
            ->assertSee('Laptop format')
            ->assertSee('Upgrade RAM')
            ->assertSee('Laptop cleaning');
    }

    public function test_billing_issue_date_defaults_to_malaysia_local_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 23:16:14', 'UTC'));

        try {
            Mail::fake();
            $admin = $this->adminUser();

            $this->actingAs($admin)
                ->get(route('billing.create', ['type' => 'quotation']))
                ->assertOk()
                ->assertSee('value="2026-11-21"', false);

            $data = $this->documentData('quotation', null, 1);
            $data['customer_email'] = 'local-date@example.test';
            unset($data['issued_at']);

            $this->actingAs($admin)
                ->post(route('billing.store'), $data)
                ->assertSessionHasNoErrors();

            $this->assertSame(
                '2026-11-21',
                BillingDocument::query()->firstOrFail()->issue_date->format('Y-m-d'),
            );

            $document = BillingDocument::query()->firstOrFail();
            $this->actingAs($admin)
                ->from(route('billing.documents.show', $document))
                ->post(route('billing.documents.send', $document), [
                    'email' => $document->customer_email,
                    'locale' => 'en',
                ])
                ->assertRedirect(route('billing.documents.show', $document))
                ->assertSessionHas('success');

            Mail::assertSent(
                QuotationMail::class,
                fn (QuotationMail $mail): bool => $mail->hasTo($document->customer_email)
                    && str_contains($mail->render(), '21 Nov 2026'),
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_billing_search_includes_catalog_services_and_manual_line_option(): void
    {
        $admin = $this->adminUser();
        ProductService::query()->create([
            'id' => 'screen-replacement-service',
            'category' => 'repair',
            'name' => 'Screen replacement service',
            'scope' => 'Replace a damaged screen.',
            'audience' => 'Computer owners',
            'price' => 'Quoted',
            'billing_price' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->getJson(route('billing.parts.search').'?q=Screen%20replacement')
            ->assertOk()
            ->assertJsonPath('results.0.id', 'service:screen-replacement-service')
            ->assertJsonPath('results.0.name', 'Screen replacement service')
            ->assertJsonPath('results.0.price', '0.00');

        $this->actingAs($admin)
            ->getJson(route('billing.parts.search').'?q=Custom%20line')
            ->assertOk()
            ->assertJsonPath('results.0.id', 'custom:manual')
            ->assertJsonPath('results.0.name', '');

        $this->actingAs($admin)
            ->get(route('billing.create', ['type' => 'quotation']))
            ->assertOk()
            ->assertSee('Custom line')
            ->assertSee('Service or item description')
            ->assertSee('Screen replacement service');
    }

    public function test_new_billing_documents_use_the_configured_tax_rate(): void
    {
        config(['billing.tax_rate' => 6]);
        $user = $this->adminUser();

        $this->actingAs($user)
            ->get(route('billing.create', ['type' => 'invoice']))
            ->assertRedirect(route('billing.create', ['type' => 'quotation']));
        $this->actingAs($user)
            ->get(route('billing.create', ['type' => 'quotation']))
            ->assertOk()
            ->assertSee('value="6.00"', false);

        $data = $this->documentData('quotation', null, 1);
        $data['tax_rate'] = config('billing.tax_rate');
        $this->actingAs($user)->post(route('billing.store'), $data);

        $document = BillingDocument::query()->firstOrFail();
        $this->assertSame(6.0, (float) $document->tax_rate);
        $this->assertSame(0.6, (float) $document->tax_amount);
        $this->assertSame(10.6, (float) $document->total);
    }

    public function test_quotation_discount_is_applied_before_tax_and_carries_to_invoice_and_receipt(): void
    {
        Mail::fake();
        $user = $this->adminUser();
        $data = $this->documentData('quotation', null, 2);
        $data['customer_email'] = 'discount-customer@example.test';
        $data['tax_rate'] = 6;
        $data['discount_amount'] = 5;
        $data['items'][0]['discount_amount'] = 3;

        $this->actingAs($user)->get(route('shop.custom-pc-builder'))
            ->assertOk()
            ->assertSee('name="discount_amount"', false)
            ->assertSee('Discount applied');
        $this->actingAs($user)->get(route('billing.create', ['type' => 'quotation']))
            ->assertOk()
            ->assertSee('name="discount_amount"', false)
            ->assertSee('name="items[0][discount_amount]"', false)
            ->assertSee('Applied in addition to line discounts, before tax.');
        $this->actingAs($user)->post(route('billing.store'), $data)->assertSessionHasNoErrors();
        $document = BillingDocument::query()->firstOrFail();
        $this->assertSame(20.0, (float) $document->subtotal);
        $this->assertSame(5.0, (float) $document->discount_amount);
        $this->assertSame(3.0, (float) $document->items()->firstOrFail()->discount_amount);
        $this->assertSame(0.72, (float) $document->tax_amount);
        $this->assertSame(12.72, (float) $document->total);

        $this->actingAs($user)->get(route('billing.documents.show', $document))
            ->assertOk()
            ->assertSee('Discount')
            ->assertSee('Line discount')
            ->assertSee('- RM 3.00')
            ->assertSee('- RM 5.00');
        $this->actingAs($user)->get(route('billing.documents.pdf', $document))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $data['issue_date'] = now()->toDateString();
        $data['discount_amount'] = 3;
        $data['items'][0]['discount_amount'] = 2;
        $this->actingAs($user)->put(route('billing.documents.update', $document), $data)
            ->assertRedirect(route('billing.documents.show', $document));
        $document->refresh();
        $this->assertSame(3.0, (float) $document->discount_amount);
        $this->assertSame(2.0, (float) $document->items()->firstOrFail()->discount_amount);
        $this->assertSame(0.9, (float) $document->tax_amount);
        $this->assertSame(15.9, (float) $document->total);

        $this->actingAs($user)->post(route('billing.documents.quotation-status', $document), ['status' => 'accepted']);
        $document->refresh();
        $this->assertSame('invoice', $document->type);
        $this->assertSame(3.0, (float) $document->discount_amount);
        $this->assertSame(15.9, (float) $document->total);
        $this->actingAs($user)->get(route('billing.documents.pdf', $document))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $document->guest_payment_link_expires_at = now()->addDay();
        $guestInvoiceHtml = view('billing.guest-invoice', [
            'document' => $document,
            'chipEnabled' => false,
            'hasValidCustomerEmail' => true,
        ])->render();
        $this->assertStringContainsString('Discount', $guestInvoiceHtml);
        $this->assertStringContainsString('Line discount', $guestInvoiceHtml);
        $this->assertStringContainsString('- RM 2.00', $guestInvoiceHtml);
        $this->assertStringContainsString('- RM 3.00', $guestInvoiceHtml);

        $this->actingAs($user)->post(route('billing.documents.payments.store', $document), [
            'amount' => 15.9,
            'method' => 'cash',
            'paid_at' => now()->toDateString(),
        ])->assertRedirect(route('billing.documents.show', $document));
        $payment = $document->payments()->firstOrFail();
        Mail::assertSent(
            BillingReceiptMail::class,
            fn (BillingReceiptMail $mail): bool => $mail->hasTo('discount-customer@example.test')
                && str_contains($mail->render(), 'Line discount')
                && str_contains($mail->render(), '- RM 2.00')
                && str_contains($mail->render(), '- RM 3.00'),
        );

        $this->actingAs($user)->get(route('billing.receipts.pdf', $payment))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $receiptHtml = view('billing.receipt-pdf', [
            'payment' => $payment->load('document'),
            'companyProfile' => \App\Models\CompanyProfile::current(),
            'logoData' => null,
        ])->render();
        $this->assertStringContainsString('Discount', $receiptHtml);
        $this->assertStringContainsString('Line discount', $receiptHtml);
        $this->assertStringContainsString('- RM 2.00', $receiptHtml);
        $this->assertStringContainsString('RM 3.00', $receiptHtml);
        $this->assertStringContainsString('RM 15.90', $receiptHtml);
    }

    public function test_billing_discount_cannot_exceed_document_subtotal(): void
    {
        $user = $this->adminUser();
        $data = $this->documentData('quotation', null, 1);
        $data['discount_amount'] = 10.01;

        $this->actingAs($user)->from(route('billing.create', ['type' => 'quotation']))
            ->post(route('billing.store'), $data)
            ->assertRedirect(route('billing.create', ['type' => 'quotation']))
            ->assertSessionHasErrors('discount_amount');
        $this->assertSame(0, BillingDocument::query()->count());
    }

    public function test_line_discount_cannot_exceed_its_line_total_or_make_combined_discounts_exceed_subtotal(): void
    {
        $user = $this->adminUser();
        $data = $this->documentData('quotation', null, 1);
        $data['items'][0]['discount_amount'] = 10.01;

        $this->actingAs($user)->from(route('billing.create', ['type' => 'quotation']))
            ->post(route('billing.store'), $data)
            ->assertRedirect(route('billing.create', ['type' => 'quotation']))
            ->assertSessionHasErrors('items.0.discount_amount');
        $this->assertSame(0, BillingDocument::query()->count());

        $data['items'][0]['discount_amount'] = 4;
        $data['discount_amount'] = 6.01;
        $this->actingAs($user)->from(route('billing.create', ['type' => 'quotation']))
            ->post(route('billing.store'), $data)
            ->assertRedirect(route('billing.create', ['type' => 'quotation']))
            ->assertSessionHasErrors('discount_amount');
        $this->assertSame(0, BillingDocument::query()->count());
    }

    public function test_accepting_a_quotation_automatically_creates_and_emails_an_invoice(): void
    {
        Mail::fake();
        $staff = $this->adminUser();
        $project = Project::query()->create(['name' => 'Acceptance email project']);
        $document = $this->createIssuedInvoice(
            $project,
            125,
            'quotation',
            'accepted-customer@example.test',
            'Accepted customer',
            'draft',
        );

        $this->actingAs($staff)
            ->post(route('billing.documents.quotation-status', $document), ['status' => 'sent'])
            ->assertRedirect(route('billing.documents.show', $document));
        $this->assertSame('awaiting_approval', $project->fresh()->planning_status);

        $this->actingAs($staff)
            ->post(route('billing.documents.quotation-status', $document), ['status' => 'accepted'])
            ->assertRedirect(route('billing.documents.show', $document))
            ->assertSessionHas('success', 'Invoice INV-'.substr($document->number, 4).' was created and emailed to accepted-customer@example.test.');

        $invoice = $document->fresh();
        $this->assertSame('invoice', $invoice->type);
        $this->assertSame('issued', $invoice->status);
        $this->assertSame('approved', $project->fresh()->planning_status);
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'summary' => 'Project status updated after quotation '.$document->number,
        ]);
        Mail::assertSent(
            InvoiceMail::class,
            fn (InvoiceMail $mail): bool => $mail->hasTo('accepted-customer@example.test')
                && $mail->document->number === $invoice->number,
        );

        $this->actingAs($staff)->get(route('billing.documents.show', $document))
            ->assertOk()
            ->assertDontSee('Email acceptance')
            ->assertSee('WhatsApp preview');
        Mail::assertSentCount(1);
    }

    public function test_signed_customer_acceptance_automatically_creates_and_emails_an_invoice(): void
    {
        Mail::fake();
        $this->seed(PlannerRoleSeeder::class);
        $project = Project::query()->create(['name' => 'Signed acceptance project']);
        $document = $this->createIssuedInvoice(
            $project,
            75,
            'quotation',
            'signed-customer@example.test',
            'Signed customer',
            'sent',
        );
        $url = \Illuminate\Support\Facades\URL::signedRoute('billing.quotations.respond', [
            'document' => $document,
            'status' => 'accepted',
        ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('Quotation accepted')
            ->assertSee('Invoice INV-'.substr($document->number, 4).' was created and emailed to you.');

        $invoice = $document->fresh();
        $this->assertSame('invoice', $invoice->type);
        $this->assertSame('issued', $invoice->status);
        $this->assertSame('approved', $project->fresh()->planning_status);
        Mail::assertSent(
            InvoiceMail::class,
            fn (InvoiceMail $mail): bool => $mail->hasTo($invoice->customer_email),
        );
    }

    public function test_signed_quotation_requires_client_confirmation_and_records_the_signatory(): void
    {
        Mail::fake();
        $this->seed(PlannerRoleSeeder::class);
        $project = Project::query()->create(['name' => 'Signed B2B quotation project']);
        $quotation = $this->createIssuedInvoice(
            $project,
            125,
            'quotation',
            'b2b-customer@example.test',
            'B2B customer',
            'sent',
        );
        $quotation->update(['requires_client_signoff' => true]);
        $url = \Illuminate\Support\Facades\URL::signedRoute('billing.quotations.respond', [
            'document' => $quotation,
            'status' => 'accepted',
        ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('Client sign-off required')
            ->assertSee('Authorized signatory name');
        $this->assertDatabaseHas('billing_documents', [
            'id' => $quotation->id,
            'status' => 'sent',
        ]);

        $this->post($url, [
            'signer_name' => 'Jordan Lee',
            'acceptance_confirmed' => '1',
        ])->assertOk()
            ->assertSee('Quotation accepted')
            ->assertSee('Jordan Lee');

        $invoice = $quotation->fresh();
        $this->assertSame('invoice', $invoice->type);
        $this->assertSame('Jordan Lee', $invoice->client_signoff_name);
        $this->assertNotNull($invoice->client_signoff_at);
        $this->assertNull($invoice->client_signoff_user_id);
    }

    public function test_customer_acceptance_from_their_account_automatically_creates_and_emails_an_invoice(): void
    {
        Mail::fake();
        Notification::fake();
        $this->seed(PlannerRoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $member = User::factory()->create();
        $member->assignRole('member');
        $customer = User::factory()->create(['email' => 'account-customer@example.test']);
        $customer->assignRole('customer');
        $project = Project::query()->create([
            'name' => 'Account acceptance project',
            'customer_user_id' => $customer->id,
        ]);
        $document = $this->createIssuedInvoice(
            $project,
            55,
            'quotation',
            $customer->email,
            'Account customer',
            'sent',
        );

        $this->actingAs($customer)
            ->post(route('billing.documents.quotation-status', $document), ['status' => 'accepted'])
            ->assertRedirect(route('billing.documents.show', $document))
            ->assertSessionHas('success', 'Invoice INV-'.substr($document->number, 4).' was created and emailed to account-customer@example.test.');

        $invoice = $document->fresh();
        $this->assertSame('invoice', $invoice->type);
        $this->assertSame('issued', $invoice->status);
        Notification::assertSentTo(
            $admin,
            WorkspaceNotification::class,
            fn (WorkspaceNotification $notification): bool => $notification->title === 'Quotation accepted'
                && str_contains($notification->message, 'was accepted')
                && str_contains($notification->message, $invoice->number),
        );
        Notification::assertSentTo(
            $member,
            WorkspaceNotification::class,
            fn (WorkspaceNotification $notification): bool => $notification->title === 'Quotation accepted'
                && str_contains($notification->message, $invoice->number),
        );
        Notification::assertSentTo(
            $customer,
            BillingDocumentAvailableNotification::class,
            fn (BillingDocumentAvailableNotification $notification): bool => $notification->document->is($invoice)
                && $notification->toArray($customer)['title'] === 'Invoice '.$invoice->number,
        );
        $this->actingAs($customer)
            ->get(route('billing.documents.show', $invoice))
            ->assertOk()
            ->assertSee($invoice->number);
        Mail::assertSent(
            InvoiceMail::class,
            fn (InvoiceMail $mail): bool => $mail->hasTo($customer->email),
        );
    }

    public function test_sent_quotation_notifies_only_the_matching_registered_customer(): void
    {
        Notification::fake();
        $this->seed(PlannerRoleSeeder::class);
        config([
            'services.beams.enabled' => true,
            'services.beams.instance_id' => 'test-instance',
            'services.beams.secret_key' => 'test-secret-key-with-at-least-32-bytes',
        ]);
        $staff = $this->adminUser();
        $customer = User::factory()->create(['email' => 'quotation-account@example.test']);
        $customer->assignRole('customer');
        $customer->forceFill(['notification_preferences' => ['push' => true]])->save();
        $otherCustomer = User::factory()->create(['email' => 'different-account@example.test']);
        $otherCustomer->assignRole('customer');
        $project = Project::query()->create([
            'name' => 'Quotation notification project',
            'customer_user_id' => $customer->id,
        ]);
        $quotation = $this->createDraftQuotation($project, $customer->email);
        Notification::assertNothingSent();

        $this->actingAs($staff)
            ->post(route('billing.documents.quotation-status', $quotation), ['status' => 'sent'])
            ->assertRedirect(route('billing.documents.show', $quotation))
            ->assertSessionHas('success', 'Quotation marked as sent and added to the customer panel.');

        Notification::assertSentTo(
            $customer,
            BillingDocumentAvailableNotification::class,
            fn (BillingDocumentAvailableNotification $notification): bool => $notification->document->is($quotation)
                && $notification->toArray($customer)['title'] === 'Quotation '.$quotation->number,
        );
        Notification::assertNotSentTo($otherCustomer, BillingDocumentAvailableNotification::class);
        $this->assertContains(
            BeamsPushNotifier::class,
            (new BillingDocumentAvailableNotification($quotation))->via($customer),
        );
        $this->actingAs($customer)
            ->get(route('billing.documents.show', $quotation))
            ->assertOk()
            ->assertSee($quotation->number);
    }

    public function test_accepting_a_quotation_issues_an_invoice_and_deducts_linked_stock(): void
    {
        Mail::fake();
        $user = $this->adminUser();
        $part = $this->createPart($user, 5);

        $data = $this->documentData('quotation', $part, 2);
        $data['customer_email'] = 'stock-invoice@example.test';
        $this->actingAs($user)->post(route('billing.store'), $data);
        $document = BillingDocument::query()->firstOrFail();
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $document), ['status' => 'sent']);
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $document), ['status' => 'accepted']);
        $document->refresh();

        $this->assertSame('invoice', $document->type);
        $this->assertSame('issued', $document->status);
        $this->assertSame(3, $part->fresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'inventory_part_id' => $part->id,
            'type' => 'used',
            'quantity_change' => -2,
            'quantity_after' => 3,
            'reference' => $document->number,
        ]);
        $this->assertSame(20.0, (float) $document->total);
        Mail::assertSent(
            InvoiceMail::class,
            fn (InvoiceMail $mail): bool => $mail->hasTo('stock-invoice@example.test'),
        );
        $this->actingAs($user)->get(route('billing.index'))
            ->assertOk()
            ->assertSee('data-datatable', false);
        $this->actingAs($user)->getJson(route('billing.datatable', [
            'draw' => 1,
            'start' => 0,
            'length' => 25,
            'search' => ['value' => $document->number],
        ]))->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.status_label', '<span class="badge text-bg-info">Issued</span>')
            ->assertSee($document->number)
            ->assertSee('RM 20.00');
    }

    public function test_failed_invoice_stock_deduction_rolls_back_the_document_and_stock_changes(): void
    {
        Mail::fake();
        $user = $this->adminUser();
        $part = $this->createPart($user, 1);
        $this->actingAs($user)->post(route('billing.store'), $this->documentData('quotation', $part, 2));
        $document = BillingDocument::query()->firstOrFail();
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $document), ['status' => 'sent']);
        $response = $this->actingAs($user)
            ->from(route('billing.documents.show', $document))
            ->post(route('billing.documents.quotation-status', $document), ['status' => 'accepted']);

        $response->assertRedirect(route('billing.documents.show', $document))
            ->assertSessionHasErrors('quantity');
        $this->assertSame('quotation', $document->fresh()->type);
        $this->assertSame('sent', $document->fresh()->status);
        $this->assertSame(1, $part->fresh()->stock_quantity);
        $this->assertDatabaseCount('inventory_movements', 0);
        Mail::assertNothingSent();
    }

    public function test_quote_conversion_deducts_stock_and_payments_update_invoice_balance(): void
    {
        Mail::fake();
        $user = $this->adminUser();
        $part = $this->createPart($user, 5);
        $this->actingAs($user)->post(route('billing.store'), $this->documentData('quote', $part, 2));
        $quote = BillingDocument::query()->firstOrFail();
        $this->actingAs($user)->get(route('billing.documents.show', $quote))
            ->assertOk()
            ->assertSee('Send quotation')
            ->assertDontSee('Convert to invoice')
            ->assertDontSee('Payment history')
            ->assertDontSee('Record full payment');
        $this->actingAs($user)->getJson(route('billing.datatable', [
            'draw' => 1,
            'start' => 0,
            'length' => 25,
            'search' => ['value' => $quote->number],
        ]))->assertOk()
            ->assertJsonPath('data.0.paid_amount', '—')
            ->assertJsonPath('data.0.balance', '—');

        $this->actingAs($user)->post(route('billing.documents.convert', $quote))
            ->assertUnprocessable();
        $this->assertSame('draft', $quote->fresh()->status);

        $this->actingAs($user)->post(route('billing.documents.quotation-status', $quote), ['status' => 'sent'])
            ->assertRedirect(route('billing.documents.show', $quote));
        $this->assertSame('sent', $quote->fresh()->status);
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $quote), ['status' => 'rejected'])
            ->assertRedirect(route('billing.documents.show', $quote));
        $this->assertSame('rejected', $quote->fresh()->status);
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $quote), ['status' => 'accepted'])
            ->assertUnprocessable();
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $quote), ['status' => 'sent'])
            ->assertRedirect(route('billing.documents.show', $quote));
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $quote), ['status' => 'accepted'])
            ->assertRedirect(route('billing.documents.show', $quote));
        $quote->refresh();
        $this->assertSame('invoice', $quote->type);
        $this->assertSame('issued', $quote->status);
        Mail::assertNothingSent();

        $paymentData = [
            'amount' => 20,
            'method' => 'cash',
            'received_at' => now()->toDateString(),
        ];
        $invoicePage = $this->actingAs($user)->get(route('billing.documents.show', $quote))
            ->assertOk()
            ->assertSee('Record payment')
            ->assertSee('Payment history')
            ->assertSee('The remaining balance stays due.')
            ->assertDontSee('Partial payments are not currently supported.');
        $this->assertSame(2, substr_count($invoicePage->getContent(), 'class="col-lg-6"'));
        $documentHtml = new \DOMDocument;
        @$documentHtml->loadHTML($invoicePage->getContent());
        $paymentHistoryHeader = (new \DOMXPath($documentHtml))->query(
            '//*[contains(concat(" ", normalize-space(@class), " "), " container-fluid ")]'
            .'//*[contains(concat(" ", normalize-space(@class), " "), " card-header ") and contains(normalize-space(.), "Payment history")]',
        );
        $this->assertSame(1, $paymentHistoryHeader->length);
        $this->assertSame(3, $part->fresh()->stock_quantity);

        $paymentData['amount'] = 10;
        $this->actingAs($user)->post(route('billing.documents.payments.store', $quote), $paymentData)
            ->assertRedirect(route('billing.documents.show', $quote));
        $this->assertSame('partial', $quote->fresh()->status);
        $this->assertSame(10.0, $quote->fresh()->balance_due);
        $this->assertSame(1, $quote->payments()->count());

        $paymentData['amount'] = 10.01;
        $this->actingAs($user)->post(route('billing.documents.payments.store', $quote), $paymentData)
            ->assertSessionHasErrors('amount');
        $this->assertSame('partial', $quote->fresh()->status);
        $this->assertSame(10.0, $quote->fresh()->balance_due);

        $paymentData['amount'] = 10;
        $this->actingAs($user)->post(route('billing.documents.payments.store', $quote), $paymentData)
            ->assertRedirect(route('billing.documents.show', $quote));
        $this->assertSame('paid', $quote->fresh()->status);
        $this->assertSame(0.0, $quote->fresh()->balance_due);
        $this->assertSame(2, $quote->payments()->count());
        $this->assertSame(1, InventoryMovement::query()->where('type', 'used')->count());
        $payment = $quote->payments()->firstOrFail();
        $this->actingAs($user)->get(route('billing.documents.show', $quote))
            ->assertOk()
            ->assertSee($payment->receipt_number)
            ->assertSee(route('billing.receipts.pdf', $payment), false);
        $this->actingAs($user)->get(route('billing.receipts.index'))
            ->assertOk()
            ->assertSee($payment->receipt_number);
    }

    public function test_staff_can_record_external_acceptance_of_draft_quotation_and_email_invoice(): void
    {
        Mail::fake();
        $staff = $this->adminUser();
        $data = $this->documentData('quotation', null, 1);
        $data['customer_email'] = 'external-acceptance@example.test';
        $this->actingAs($staff)->post(route('billing.store'), $data);
        $quotation = BillingDocument::query()->firstOrFail();

        $this->actingAs($staff)->get(route('billing.documents.show', $quotation))
            ->assertOk()
            ->assertSee('Sending this quotation through the website is optional.')
            ->assertSee('Record customer accepted');

        $this->actingAs($staff)->post(route('billing.documents.quotation-status', $quotation), [
            'status' => 'accepted',
        ])->assertRedirect(route('billing.documents.show', $quotation))
            ->assertSessionHas('success', 'Invoice INV-'.substr($quotation->number, 4).' was created and emailed to external-acceptance@example.test.');

        $invoice = $quotation->fresh();
        $this->assertSame('invoice', $invoice->type);
        $this->assertSame('issued', $invoice->status);
        Mail::assertSent(
            InvoiceMail::class,
            fn (InvoiceMail $mail): bool => $mail->hasTo('external-acceptance@example.test'),
        );
    }

    public function test_customer_can_start_chip_checkout_for_their_invoice(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        config([
            'services.chip.secret_key' => 'live-secret',
            'services.chip.test_secret_key' => 'test-secret',
            'services.chip.brand_id' => 'live-brand',
            'services.chip.test_brand_id' => 'test-brand',
            'services.chip.test_mode' => false,
            'services.chip.live_enabled' => false,
            'services.chip.enabled' => true,
        ]);
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/' => Http::response([
                'id' => 'chip-purchase-123',
                'checkout_url' => 'https://gate.chip-in.asia/checkout/123',
            ], 201),
        ]);

        $customer = User::factory()->create(['email' => 'invoice-customer@example.test']);
        $customer->assignRole('customer');
        $project = Project::query()->create(['name' => 'Customer project']);
        $firstCustomer = Customer::query()->create([
            'project_id' => $project->id,
            'name' => 'Invoice customer',
            'email' => 'invoice-customer@example.test',
        ]);
        $document = $this->createIssuedInvoice($project, 125.50);

        $this->actingAs($customer)->get(route('billing.documents.show', $document))
            ->assertOk()
            ->assertSee('id="chip-payment-amount"', false)
            ->assertSee('Choose any amount up to the balance.')
            ->assertSee('DuitNow');

        $this->actingAs($customer)
            ->from(route('billing.documents.show', $document))
            ->post(route('billing.chip.checkout', $document), ['amount' => 125.51])
            ->assertSessionHasErrors('amount');

        $this->actingAs($customer)
            ->post(route('billing.chip.checkout', $document), ['amount' => 25.50])
            ->assertRedirect('https://gate.chip-in.asia/checkout/123');
        $this->actingAs($customer)
            ->post(route('billing.documents.payments.store', $document), [
                'amount' => 125.50,
                'method' => 'cash',
                'paid_at' => now()->toDateString(),
            ])
            ->assertForbidden();

        $attempt = BillingPaymentAttempt::query()->firstOrFail();
        $this->assertSame('pending', $attempt->status);
        $this->assertSame('chip-purchase-123', $attempt->provider_purchase_id);
        $this->assertTrue($attempt->chip_test_mode);
        $this->assertSame(25.50, (float) $attempt->amount);
        $this->assertSame(0.0, (float) $document->fresh()->paid_amount);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://gate.chip-in.asia/api/v1/purchases/'
            && str_contains($request->header('Authorization')[0] ?? '', 'test-secret')
            && $request['client']['full_name'] === $document->customer_name
            && $request['purchase']['currency'] === 'MYR'
            && $request['brand_id'] === 'test-brand'
            && $request['purchase']['products'][0]['price'] === 2550
            && str_starts_with($request['reference'], $document->number.'-')
            && $request['success_callback'] === route('webhooks.chip.collect', $attempt->uuid));
    }

    public function test_staff_can_start_chip_checkout_for_a_counter_invoice(): void
    {
        $staff = $this->adminUser();
        ChipSetting::setTestMode(true);
        config([
            'services.chip.test_secret_key' => 'test-secret',
            'services.chip.test_brand_id' => 'test-brand',
            'services.chip.enabled' => true,
        ]);
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/' => Http::response([
                'id' => 'chip-counter-purchase',
                'checkout_url' => 'https://gate.chip-in.asia/checkout/counter',
            ], 201),
        ]);
        $document = $this->createIssuedInvoice(Project::query()->create(['name' => 'Counter payment']), 75);

        $this->actingAs($staff)
            ->get(route('billing.documents.show', $document))
            ->assertOk()
            ->assertSee('Take payment at the counter with CHIP')
            ->assertSee('id="counter-chip-payment-amount"', false)
            ->assertSee('Share a guest payment link');

        $this->actingAs($staff)
            ->post(route('billing.chip.counter', $document), ['amount' => 25])
            ->assertRedirect('https://gate.chip-in.asia/checkout/counter');

        $attempt = BillingPaymentAttempt::query()->firstOrFail();
        $this->assertSame($staff->id, $attempt->user_id);
        $this->assertSame($document->id, $attempt->billing_document_id);
        $this->assertSame(25.0, (float) $attempt->amount);
        $this->assertSame('pending', $attempt->status);
    }

    public function test_guest_invoice_link_can_checkout_without_an_account_and_confirm_payment(): void
    {
        Mail::fake();
        $admin = $this->adminUser();
        ChipSetting::setTestMode(true);
        config([
            'services.chip.test_secret_key' => 'test-secret',
            'services.chip.test_brand_id' => 'test-brand',
            'services.chip.enabled' => true,
        ]);
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/' => Http::response([
                'id' => 'chip-guest-purchase',
                'checkout_url' => 'https://gate.chip-in.asia/checkout/guest',
            ], 201),
            'gate.chip-in.asia/api/v1/purchases/chip-guest-purchase/' => Http::response([
                'id' => 'chip-guest-purchase',
                'status' => 'paid',
            ]),
        ]);
        $document = $this->createIssuedInvoice(Project::query()->create(['name' => 'Guest payment']), 85);

        $linkResponse = $this->actingAs($admin)->post(route('billing.guest-payment-link', $document));
        $linkResponse->assertRedirect(route('billing.documents.show', $document));
        $paymentUrl = $linkResponse->getSession()->get('guest_payment_url');
        $token = basename((string) parse_url($paymentUrl, PHP_URL_PATH));

        $this->get($paymentUrl)
            ->assertOk()
            ->assertSee($document->number)
            ->assertSee('Secure invoice payment')
            ->assertSee('Payment amount (RM)')
            ->assertDontSee($document->customer_email);
        $this->post(route('billing.guest.chip.checkout', [$document, $token]), ['amount' => 35])
            ->assertRedirect('https://gate.chip-in.asia/checkout/guest');

        $attempt = BillingPaymentAttempt::query()->firstOrFail();
        $this->assertNull($attempt->user_id);
        $this->assertSame('pending', $attempt->status);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://gate.chip-in.asia/api/v1/purchases/'
            && $request['client']['full_name'] === $document->customer_name
            && $request['success_redirect'] === route('billing.guest.chip.return', $attempt->uuid)
            && $request['success_callback'] === route('webhooks.chip.collect', $attempt->uuid));

        $this->get(route('billing.guest.chip.return', $attempt->uuid))
            ->assertOk()
            ->assertSee('Payment confirmed');
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame(35.0, (float) $document->fresh()->paid_amount);
        $this->assertSame('partial', $document->fresh()->status);
        $this->assertDatabaseCount('billing_payments', 1);
        Mail::assertSent(
            BillingReceiptMail::class,
            fn (BillingReceiptMail $mail): bool => $mail->hasTo($document->customer_email),
        );
        $this->assertNotNull($document->payments()->firstOrFail()->receipt_emailed_at);
    }

    public function test_guest_invoice_links_expire_and_replacements_revoke_previous_links(): void
    {
        $admin = $this->adminUser();
        ChipSetting::setTestMode(true);
        config([
            'services.chip.test_secret_key' => 'test-secret',
            'services.chip.test_brand_id' => 'test-brand',
        ]);
        $document = $this->createIssuedInvoice(Project::query()->create(['name' => 'Expiring guest payment']), 30);

        $firstLinkResponse = $this->actingAs($admin)->post(route('billing.guest-payment-link', $document));
        $firstUrl = $firstLinkResponse->getSession()->get('guest_payment_url');
        $firstToken = basename((string) parse_url($firstUrl, PHP_URL_PATH));
        $document->refresh();
        $this->assertSame(hash('sha256', $firstToken), $document->guest_payment_token_hash);
        $this->assertTrue($document->guest_payment_link_expires_at->isFuture());
        $this->get(route('billing.guest.invoice', [$document, str_repeat('x', 64)]))->assertNotFound();

        $secondLinkResponse = $this->post(route('billing.guest-payment-link', $document));
        $secondUrl = $secondLinkResponse->getSession()->get('guest_payment_url');
        $secondToken = basename((string) parse_url($secondUrl, PHP_URL_PATH));
        $this->assertNotSame($firstToken, $secondToken);
        $this->get($firstUrl)->assertNotFound();
        $this->get($secondUrl)->assertOk();

        $document->update(['guest_payment_link_expires_at' => now()->subMinute()]);
        $this->get($secondUrl)->assertNotFound();
    }

    public function test_customer_account_can_view_billing_documents_for_a_directly_linked_project(): void
    {
        $this->seed(PlannerRoleSeeder::class);
        $customer = User::factory()->create(['email' => 'invoice-customer@example.test']);
        $customer->assignRole('customer');
        $project = Project::query()->create([
            'name' => 'Directly linked project',
            'customer_user_id' => $customer->id,
        ]);
        $document = $this->createIssuedInvoice($project, 75);
        $quotation = $this->createIssuedInvoice($project, 120, 'quotation');
        $draftQuotation = $this->createDraftQuotation($project, $customer->email);
        $secondCustomerUser = User::factory()->create(['email' => 'second-customer@example.test']);
        $secondCustomerUser->assignRole('customer');
        $secondCustomerProfile = Customer::query()->create([
            'project_id' => $project->id,
            'name' => 'Second customer',
            'email' => $secondCustomerUser->email,
        ]);
        $secondCustomerDocument = $this->createIssuedInvoice(
            $project,
            90,
            'invoice',
            $secondCustomerProfile->email,
            'Second customer',
        );
        $otherCustomer = User::factory()->create(['email' => 'other-invoice-customer@example.test']);
        $otherCustomer->assignRole('customer');
        $otherProject = Project::query()->create([
            'name' => 'Another customer project',
            'customer_user_id' => $otherCustomer->id,
        ]);
        $otherDocument = $this->createIssuedInvoice($otherProject, 200);
        $unlinkedProject = Project::query()->create(['name' => 'Unlinked project']);
        $unlinkedDocument = $this->createIssuedInvoice($unlinkedProject, 300);
        $customerTicketDocument = $this->createTicketInvoice($customer, 'RT-CUSTOMER-001', 50);
        $otherTicketDocument = $this->createTicketInvoice($otherCustomer, 'RT-OTHER-001', 60);

        $this->actingAs($customer)
            ->get(route('billing.index'))
            ->assertOk()
            ->assertSee('data-datatable', false)
            ->assertSee('My bills & payments')
            ->assertDontSee('All document types');
        $this->actingAs($customer)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertDontSee($draftQuotation->number)
            ->assertDontSee($secondCustomerDocument->number);
        $this->actingAs($customer)
            ->getJson(route('billing.datatable', [
                'draw' => 1,
                'start' => 0,
                'length' => 25,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 3)
            ->assertJsonPath('recordsFiltered', 3)
            ->assertSee($document->number)
            ->assertSee($quotation->number)
            ->assertSee($customerTicketDocument->number)
            ->assertDontSee($draftQuotation->number)
            ->assertDontSee($secondCustomerDocument->number)
            ->assertDontSee($otherDocument->number)
            ->assertDontSee($unlinkedDocument->number)
            ->assertDontSee($otherTicketDocument->number);

        $this->get(route('billing.documents.show', $document))
            ->assertOk()
            ->assertSee($document->number);
        $this->get(route('billing.documents.show', $quotation))
            ->assertOk()
            ->assertSee($quotation->number);
        $this->get(route('billing.documents.show', $draftQuotation))->assertNotFound();
        $this->get(route('billing.documents.pdf', $draftQuotation))->assertNotFound();
        $this->get(route('billing.documents.show', $customerTicketDocument))
            ->assertOk()
            ->assertSee($customerTicketDocument->number);
        $this->get(route('billing.documents.show', $secondCustomerDocument))->assertNotFound();
        $this->get(route('billing.documents.pdf', $secondCustomerDocument))->assertNotFound();
        $this->get(route('billing.documents.show', $otherDocument))->assertNotFound();
        $this->get(route('billing.documents.show', $unlinkedDocument))->assertNotFound();
        $this->get(route('billing.documents.show', $otherTicketDocument))->assertNotFound();

        $this->actingAs($secondCustomerUser)
            ->getJson(route('billing.datatable', [
                'draw' => 1,
                'start' => 0,
                'length' => 25,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertSee($secondCustomerDocument->number)
            ->assertDontSee($document->number)
            ->assertDontSee($quotation->number);
        $this->assertSame('sent', $quotation->status);
        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee($secondCustomerDocument->number)
            ->assertDontSee($document->number)
            ->assertDontSee($quotation->number);
    }

    public function test_customer_project_billing_lists_sent_quotations_and_invoices_but_not_drafts(): void
    {
        Mail::fake();
        $this->seed(PlannerRoleSeeder::class);
        $customer = User::factory()->create(['email' => 'billing-portal@example.test']);
        $customer->assignRole('customer');
        $project = Project::query()->create([
            'name' => 'Customer billing portal project',
            'customer_user_id' => $customer->id,
        ]);
        $invoice = $this->createIssuedInvoice($project, 90, 'invoice', $customer->email);
        $quotation = $this->createIssuedInvoice($project, 110, 'quotation', $customer->email);
        $draft = $this->createDraftQuotation($project, $customer->email);
        $hiddenProject = Project::query()->create(['name' => 'Hidden billing project']);
        $this->createIssuedInvoice($hiddenProject, 200, 'invoice', $customer->email);
        $paidInvoice = $this->createIssuedInvoice($project, 45, 'invoice', $customer->email, status: 'paid');
        $paidInvoice->update(['paid_amount' => $paidInvoice->total]);

        $this->actingAs($customer)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee($invoice->number)
            ->assertSee($quotation->number)
            ->assertDontSee($draft->number);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bills & payments')
            ->assertSee('open invoices')
            ->assertSee('aria-label="Bills and payments, 1 open invoice"', false)
            ->assertSee('href="'.route('billing.index').'"', false);
        $this->actingAs($customer)
            ->post(route('billing.documents.quotation-status', $quotation), ['status' => 'accepted'])
            ->assertRedirect(route('billing.documents.show', $quotation));
        $this->assertSame('invoice', $quotation->fresh()->type);
        $this->assertSame('issued', $quotation->fresh()->status);
        $this->assertStringStartsWith('INV-', $quotation->fresh()->number);
        Mail::assertSent(InvoiceMail::class);
    }

    public function test_invoice_show_links_related_documents_and_customer_records(): void
    {
        $admin = $this->adminUser();
        $account = User::factory()->create(['email' => 'history-customer@example.test']);
        $account->assignRole('customer');
        $project = Project::query()->create([
            'name' => 'Invoice history project',
            'customer_user_id' => $account->id,
        ]);
        $customerRecord = Customer::query()->create([
            'project_id' => $project->id,
            'name' => 'History customer',
            'email' => $account->email,
        ]);
        $ticket = RepairTicket::query()->create([
            'ticket_number' => 'TKT-HISTORY-001',
            'customer_id' => $customerRecord->id,
            'project_id' => $project->id,
            'issue_description' => 'Invoice history test repair.',
            'status' => 'new',
            'priority' => 'normal',
            'received_at' => now(),
        ]);
        $booking = Booking::query()->create([
            'reference' => 'BK-HISTORY-001',
            'customer_id' => $customerRecord->id,
            'repair_ticket_id' => $ticket->id,
            'customer_name' => $customerRecord->name,
            'customer_email' => $customerRecord->email,
            'service_id' => 'repair',
            'service_name' => 'Computer repair',
            'starts_at' => now()->addDay(),
            'duration_minutes' => 60,
            'status' => 'confirmed',
        ]);
        $invoice = $this->createIssuedInvoice($project, 120, customerEmail: $account->email, customerName: $customerRecord->name);
        $invoice->update(['repair_ticket_id' => $ticket->id, 'project_id' => null]);
        $quotation = $this->createIssuedInvoice($project, 120, 'quotation', $account->email, $customerRecord->name);
        $draft = $this->createDraftQuotation($project, $account->email);

        $this->actingAs($admin)->get(route('billing.documents.show', $invoice))
            ->assertOk()
            ->assertSee(route('projects.show', $project), false)
            ->assertSee(route('tickets.show', $ticket), false)
            ->assertSee(route('bookings.show', $booking), false)
            ->assertSee(route('customers.show', $customerRecord), false)
            ->assertSee(route('members.show', $account), false)
            ->assertSee('fw-semibold text-primary', false)
            ->assertSee(route('billing.documents.show', $quotation), false)
            ->assertSee($quotation->number)
            ->assertSee($invoice->number)
            ->assertDontSee($draft->number)
            ->assertSee('Quotation & invoice history');
    }

    public function test_chip_callback_records_payment_idempotently_after_signature_and_status_verification(): void
    {
        Mail::fake();
        Notification::fake();
        $this->seed(PlannerRoleSeeder::class);
        ChipSetting::setTestMode(true);
        $notifiedAdmin = User::factory()->create(['email' => 'billing-notifications@omgcomputer.my']);
        $notifiedAdmin->assignRole('admin');
        $project = Project::query()->create(['name' => 'Callback project']);
        $document = $this->createIssuedInvoice($project, 40);
        $attempt = BillingPaymentAttempt::query()->create([
            'uuid' => (string) Str::uuid(),
            'billing_document_id' => $document->id,
            'amount' => 15,
            'provider_purchase_id' => 'chip-purchase-456',
            'chip_test_mode' => true,
            'status' => 'pending',
        ]);
        $body = json_encode(['id' => 'chip-purchase-456'], JSON_THROW_ON_ERROR);
        $this->mock(ChipCollect::class, function ($mock) use ($body): void {
            $mock->shouldReceive('verifyCallback')->twice()->with($body, 'valid-signature', true)->andReturnTrue();
            $mock->shouldReceive('purchase')->twice()->with('chip-purchase-456', true)->andReturn([
                'id' => 'chip-purchase-456',
                'status' => 'paid',
            ]);
        });
        $callback = fn () => $this->call(
            'POST',
            route('webhooks.chip.collect', $attempt->uuid),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => 'valid-signature'],
            $body,
        );

        $callback()->assertOk();
        $callback()->assertOk();

        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame('partial', $document->fresh()->status);
        $this->assertSame(15.0, (float) $document->fresh()->paid_amount);
        $this->assertSame(25.0, $document->fresh()->balance);
        $this->assertDatabaseCount('billing_payments', 1);
        Mail::assertSentCount(1);
        $firstPaymentNotifications = Notification::sent($notifiedAdmin, WorkspaceNotification::class);
        $this->assertCount(1, $firstPaymentNotifications);
        $this->assertSame('Invoice payment received', $firstPaymentNotifications->first()->title);

        $secondAttempt = BillingPaymentAttempt::query()->create([
            'uuid' => (string) Str::uuid(),
            'billing_document_id' => $document->id,
            'amount' => 25,
            'provider_purchase_id' => 'chip-purchase-789',
            'chip_test_mode' => true,
            'status' => 'pending',
        ]);
        $secondBody = json_encode(['id' => 'chip-purchase-789'], JSON_THROW_ON_ERROR);
        $this->mock(ChipCollect::class, function ($mock) use ($secondBody): void {
            $mock->shouldReceive('verifyCallback')->twice()->with($secondBody, 'valid-signature', true)->andReturnTrue();
            $mock->shouldReceive('purchase')->twice()->with('chip-purchase-789', true)->andReturn([
                'id' => 'chip-purchase-789',
                'status' => 'paid',
            ]);
        });
        $secondCallback = fn () => $this->call(
            'POST',
            route('webhooks.chip.collect', $secondAttempt->uuid),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => 'valid-signature'],
            $secondBody,
        );

        $secondCallback()->assertOk();
        $secondCallback()->assertOk();

        $this->assertSame('paid', $secondAttempt->fresh()->status);
        $this->assertSame('paid', $document->fresh()->status);
        $this->assertSame(40.0, (float) $document->fresh()->paid_amount);
        $this->assertSame(0.0, $document->fresh()->balance);
        $this->assertDatabaseCount('billing_payments', 2);
        Mail::assertSentCount(2);
        $this->assertCount(2, Notification::sent($notifiedAdmin, WorkspaceNotification::class));
    }

    public function test_chip_callback_rejects_invalid_signatures(): void
    {
        $attempt = BillingPaymentAttempt::query()->create([
            'uuid' => (string) Str::uuid(),
            'billing_document_id' => $this->createIssuedInvoice(Project::query()->create(['name' => 'Invalid callback']), 20)->id,
            'amount' => 20,
            'provider_purchase_id' => 'chip-purchase-invalid',
            'status' => 'pending',
        ]);
        $this->mock(ChipCollect::class, function ($mock): void {
            $mock->shouldReceive('verifyCallback')->once()->andReturnFalse();
            $mock->shouldNotReceive('purchase');
        });

        $this->postJson(route('webhooks.chip.collect', $attempt->uuid), ['id' => 'chip-purchase-invalid'])
            ->assertUnauthorized();
    }

    public function test_project_can_have_customer_visible_invoices_and_quotations(): void
    {
        Mail::fake();
        $admin = $this->adminUser();
        $project = Project::query()->create(['name' => 'Website redesign']);
        Customer::query()->create([
            'project_id' => $project->id,
            'name' => 'Project customer',
            'email' => 'project-customer@example.test',
        ]);

        $this->actingAs($admin)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Project billing and quotations')
            ->assertSee('Create quotation')
            ->assertDontSee('Create invoice');

        $this->get(route('billing.create', ['type' => 'invoice', 'project_id' => $project->id]))
            ->assertRedirect(route('billing.create', ['project_id' => $project->id, 'type' => 'quotation']));
        $this->get(route('billing.create', ['type' => 'quotation', 'project_id' => $project->id]))
            ->assertOk()
            ->assertSee('Website redesign')
            ->assertSee('Project customer')
            ->assertSee('Project scope and terms')
            ->assertSee('name="included_revision_rounds"', false)
            ->assertSee('name="project_due_date"', false)
            ->assertSee('name="payment_terms"', false);

        foreach (range(1, 2) as $quoteNumber) {
            $documentData = [
                'type' => 'quotation',
                'project_id' => $project->id,
                'customer_name' => 'Project customer',
                'customer_email' => 'project-customer@example.test',
                'issue_date' => now()->toDateString(),
                'tax_rate' => 0,
                'items' => [[
                    'description' => 'Project work',
                    'quantity' => 1,
                    'unit_price' => 250,
                ]],
                'project_scope' => 'Five responsive pages with a contact form.',
                'included_revision_rounds' => 3,
                'project_due_date' => now()->addMonth()->toDateString(),
                'payment_terms' => 'Full payment before work begins.',
            ];
            $this->post(route('billing.store'), $documentData)->assertRedirect();
        }
        $quotation = BillingDocument::query()->where('type', 'quotation')->orderBy('id')->firstOrFail();
        $acceptedQuote = BillingDocument::query()->where('type', 'quotation')->orderByDesc('id')->firstOrFail();
        $this->actingAs($admin)->post(route('billing.documents.quotation-status', $acceptedQuote), ['status' => 'sent']);
        $this->actingAs($admin)->post(route('billing.documents.quotation-status', $acceptedQuote), ['status' => 'accepted']);
        $this->actingAs($admin)->post(route('billing.documents.quotation-status', $quotation), ['status' => 'sent']);
        $this->assertSame('Five responsive pages with a contact form.', $quotation->project_scope);
        $this->assertSame(3, $quotation->included_revision_rounds);
        $this->assertSame('Full payment before work begins.', $quotation->payment_terms);
        $this->actingAs($admin)->get(route('billing.documents.show', $quotation))
            ->assertOk()
            ->assertSee('href="'.route('customers.show', Customer::query()->where('email', 'project-customer@example.test')->firstOrFail()).'"', false)
            ->assertSee('Five responsive pages with a contact form.')
            ->assertSee('Up to 3 revision rounds are included.')
            ->assertSee('Full payment before work begins.')
            ->assertSee('Hosting, domain registration, third-party services, and ongoing maintenance are excluded');

        $customer = User::factory()->create(['email' => 'PROJECT-CUSTOMER@example.test']);
        $customer->assignRole('customer');
        $this->actingAs($customer)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Project billing and quotations')
            ->assertSee('QUO-')
            ->assertSee('INV-')
            ->assertDontSee('Create invoice')
            ->assertDontSee('Create quotation');

        $documents = BillingDocument::query()->where('project_id', $project->id)->get();
        $this->assertCount(2, $documents);
        $this->assertTrue($documents->every(fn (BillingDocument $document): bool => $document->project_id === $project->id));
        foreach ($documents as $document) {
            $this->get(route('billing.documents.show', $document))->assertOk();
            $this->get(route('billing.documents.pdf', $document))->assertOk();
        }

        $otherCustomer = User::factory()->create(['email' => 'other-customer@example.test']);
        $otherCustomer->assignRole('customer');
        foreach ($documents as $document) {
            $this->actingAs($otherCustomer)->get(route('billing.documents.show', $document))->assertNotFound();
        }
    }

    public function test_project_quotation_modal_returns_to_the_project_after_ajax_save(): void
    {
        $admin = $this->adminUser();
        $project = Project::query()->create(['name' => 'Modal quotation project']);
        $this->actingAs($admin);

        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee(
                'href="'.e(route('billing.create', [
                    'type' => 'quotation',
                    'project_id' => $project->id,
                ])).'"',
                false,
            )
            ->assertSee('data-project-ajax-modal', false);

        $this->get(route('billing.create', ['type' => 'quotation', 'project_id' => $project->id]))
            ->assertOk()
            ->assertDontSee('name="modal_return_to_project"', false);
        $this->get(
            route('billing.create', ['type' => 'quotation', 'project_id' => $project->id]),
            ['X-Requested-With' => 'XMLHttpRequest'],
        )
            ->assertOk()
            ->assertSee('name="modal_return_to_project" value="1"', false);

        $this->post(route('billing.store'), [
            'type' => 'quotation',
            'project_id' => $project->id,
            'modal_return_to_project' => '1',
            'customer_name' => 'Modal quotation customer',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 0,
            'items' => [[
                'description' => 'Project setup',
                'quantity' => 1,
                'unit_price' => 500,
            ]],
        ])->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('billing_documents', [
            'project_id' => $project->id,
            'type' => 'quotation',
            'status' => 'draft',
            'customer_name' => 'Modal quotation customer',
        ]);
        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Project billing and quotations')
            ->assertSee('QUO-');
    }

    public function test_project_quotation_terms_are_saved_and_included_in_customer_view_and_pdf(): void
    {
        $admin = $this->adminUser();
        $project = Project::query()->create(['name' => 'Website quotation terms']);

        $this->actingAs($admin)
            ->get(route('billing.create', ['type' => 'quotation', 'project_id' => $project->id]))
            ->assertOk()
            ->assertSee('Project scope and terms')
            ->assertSee('Project proposal')
            ->assertSee('name="project_proposal"', false)
            ->assertSee('data-project-scope-command="insertUnorderedList"', false)
            ->assertSee('Revision rounds included (maximum 3)')
            ->assertSee('Target completion date')
            ->assertSee('Payment schedule')
            ->assertSee('payment_milestones[0][due_date]', false)
            ->assertSee('payment_milestones[0][payment_method]', false)
            ->assertSee('Choose later')
            ->assertSee('Cash')
            ->assertSee('Bank transfer')
            ->assertSee('Build a milestone schedule')
            ->assertSee('Use custom wording')
            ->assertSee('Accepted payment methods')
            ->assertSee('Maintenance and support fee')
            ->assertSee('Optional paid maintenance')
            ->assertSee('Maintenance fee (RM)')
            ->assertSee('Quotation wording')
            ->assertSee('project_payment_methods[]', false);

        $this->post(route('billing.store'), [
            'type' => 'quotation',
            'project_id' => $project->id,
            'customer_name' => 'Website customer',
            'customer_email' => 'website-customer@example.test',
            'issue_date' => now()->toDateString(),
            'project_proposal' => 'A responsive website that improves mobile enquiries and makes services easier to find.',
            'project_scope' => '<ul><li>Five responsive pages</li><li>A contact form</li></ul><script>alert(1)</script>',
            'included_revision_rounds' => 3,
            'project_due_date' => now()->addMonth()->toDateString(),
            'payment_terms' => "Payment schedule:\nDeposit: 40%, due Dec 10, 2026, via Cash\nBalance: 60%, due Dec 31, 2026, via Bank transfer.",
            'project_payment_methods' => ['duitnow'],
            'payment_milestones' => [
                ['stage' => 'Deposit', 'amount' => 40, 'amount_type' => 'percent', 'due_date' => '2026-12-10', 'payment_method' => 'cash'],
                ['stage' => 'Balance', 'amount' => 60, 'amount_type' => 'percent', 'due_date' => '2026-12-31', 'payment_method' => 'bank_transfer'],
            ],
            'project_maintenance_terms' => 'RM120 per month for updates and monitoring; server recovery quoted separately.',
            'tax_rate' => 0,
            'items' => [[
                'description' => 'Website design and development',
                'quantity' => 1,
                'unit_price' => 2500,
            ]],
        ])->assertRedirect();

        $quotation = BillingDocument::query()->where('type', 'quotation')->firstOrFail();
        $this->assertSame('<ul><li>Five responsive pages</li><li>A contact form</li></ul>', $quotation->project_scope);
        $this->actingAs($admin)
            ->get(route('billing.documents.show', $quotation))
            ->assertOk()
            ->assertSee('A responsive website that improves mobile enquiries and makes services easier to find.')
            ->assertSee('Website concept preview')
            ->assertSee('illustrative HTML mockup, not a final design')
            ->assertSee('<ul><li>Five responsive pages</li><li>A contact form</li></ul>', false)
            ->assertDontSee('alert(1)')
            ->assertSee('Up to 3 revision rounds are included.')
            ->assertSee('Deposit: 40%, due Dec 10, 2026, via Cash')
            ->assertSee('Balance: 60%, due Dec 31, 2026, via Bank transfer.')
            ->assertSee('via Cash')
            ->assertSee('<br />', false)
            ->assertSee('DuitNow, Cash, Bank transfer')
            ->assertSee('RM120 per month for updates and monitoring; server recovery quoted separately.')
            ->assertSee('Outages or data loss caused by client/third-party changes')
            ->assertSee('Hosting, domain registration, third-party services, and ongoing maintenance are excluded');

        $this->get(route('billing.documents.pdf', $quotation))->assertOk();

        $this->put(route('billing.documents.update', $quotation), [
            'type' => 'quotation',
            'customer_name' => 'Website customer',
            'customer_email' => 'website-customer@example.test',
            'issue_date' => now()->toDateString(),
            'project_proposal' => 'A refreshed site with a streamlined enquiry journey.',
            'project_scope' => 'Five responsive pages, a contact form, and basic SEO.',
            'included_revision_rounds' => 2,
            'project_due_date' => now()->addMonths(2)->toDateString(),
            'payment_terms' => '50% deposit and 50% before launch.',
            'project_payment_methods' => ['card'],
            'project_maintenance_terms' => 'RM150 per month for security updates.',
            'tax_rate' => 0,
            'items' => [[
                'description' => 'Website design and development',
                'quantity' => 1,
                'unit_price' => 2500,
            ]],
        ])->assertSessionHasNoErrors();

        $quotation->refresh();
        $this->assertSame(2, $quotation->included_revision_rounds);
        $this->assertSame('A refreshed site with a streamlined enquiry journey.', $quotation->project_proposal);
        $this->assertSame('Five responsive pages, a contact form, and basic SEO.', $quotation->project_scope);
        $this->assertSame('50% deposit and 50% before launch.', $quotation->payment_terms);
        $this->assertSame(['card'], $quotation->project_payment_methods);
        $this->assertSame('RM150 per month for security updates.', $quotation->project_maintenance_terms);
    }

    public function test_project_quotation_rejects_more_than_three_revision_rounds(): void
    {
        $admin = $this->adminUser();
        $project = Project::query()->create(['name' => 'Revision limit project']);

        $this->actingAs($admin)->from(route('billing.create', [
            'type' => 'quotation',
            'project_id' => $project->id,
        ]))->post(route('billing.store'), [
            'type' => 'quotation',
            'project_id' => $project->id,
            'customer_name' => 'Project customer',
            'issue_date' => now()->toDateString(),
            'included_revision_rounds' => 4,
            'tax_rate' => 0,
            'items' => [[
                'description' => 'Website project',
                'quantity' => 1,
                'unit_price' => 100,
            ]],
        ])->assertSessionHasErrors('included_revision_rounds');

        $this->assertDatabaseCount('billing_documents', 0);
    }

    public function test_project_billing_form_can_choose_which_linked_customer_receives_the_quotation(): void
    {
        $admin = $this->adminUser();
        $project = Project::query()->create(['name' => 'Multi-customer project']);
        $firstCustomer = Customer::query()->create([
            'project_id' => $project->id,
            'name' => 'First project customer',
            'email' => 'first-project-customer@example.test',
            'phone' => '0123456789',
            'address' => 'First customer address',
        ]);
        $secondCustomer = Customer::query()->create([
            'project_id' => $project->id,
            'name' => 'Second project customer',
            'email' => 'second-project-customer@example.test',
            'phone' => '0198765432',
            'address' => 'Second customer address',
        ]);

        $this->actingAs($admin)
            ->get(route('billing.create', ['type' => 'quotation', 'project_id' => $project->id]))
            ->assertOk()
            ->assertSee('Customer recipient from this project')
            ->assertSee('value="customer:'.$firstCustomer->id.'"', false)
            ->assertSee('value="customer:'.$secondCustomer->id.'"', false)
            ->assertSee('data-email="second-project-customer@example.test"', false)
            ->assertSee('data-phone="0198765432"', false)
            ->assertSee('data-address="Second customer address"', false)
            ->assertSee('document.getElementById(\'customer_email\').value = option.dataset.email', false);
    }

    public function test_business_plan_services_can_be_quoted_and_billed_without_stock_deduction(): void
    {
        $user = $this->adminUser();
        $item = [
            'product_id' => 'laptop-cleaning',
            'quantity' => 1,
            'unit_price' => null,
        ];
        $data = [
            'type' => 'quotation',
            'customer_name' => 'Customer Example',
            'tax_rate' => 0,
            'items' => [$item],
        ];

        $this->actingAs($user)->post(route('billing.store'), $data)
            ->assertRedirect();
        $quotation = BillingDocument::query()->firstOrFail();
        $this->assertSame('quotation', $quotation->type);
        $this->assertSame('draft', $quotation->status);
        $this->assertSame(60.0, (float) $quotation->total);
        $this->assertSame('Laptop cleaning', $quotation->items()->firstOrFail()->description);

        $data['type'] = 'invoice';
        $this->actingAs($user)->post(route('billing.store'), $data)
            ->assertSessionHasErrors('type');
        $this->assertSame(1, BillingDocument::query()->count());
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $quotation), ['status' => 'sent']);
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $quotation), ['status' => 'accepted']);
        $invoice = $quotation->fresh();
        $this->assertSame('invoice', $invoice->type);
        $this->assertSame('issued', $invoice->status);
        $this->assertSame(60.0, (float) $invoice->total);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_draft_quotation_can_be_edited_without_issuing_or_deducting_stock(): void
    {
        $user = $this->adminUser();
        $this->actingAs($user)->post(route('billing.store'), $this->documentData('quotation', null, 1));
        $quotation = BillingDocument::query()->firstOrFail();

        $this->get(route('billing.documents.edit', $quotation))
            ->assertOk()
            ->assertSee('Edit draft')
            ->assertSee('Cleaning service');

        $this->put(route('billing.documents.update', $quotation), [
            'type' => 'quotation',
            'customer_name' => 'Updated Customer',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 0,
            'items' => [[
                'product_id' => 'laptop-cleaning',
                'description' => 'Laptop cleaning',
                'quantity' => 2,
                'unit_price' => 60,
            ]],
        ])->assertRedirect(route('billing.documents.show', $quotation));

        $quotation->refresh();
        $this->assertSame('draft', $quotation->status);
        $this->assertSame('Updated Customer', $quotation->customer_name);
        $this->assertSame(120.0, (float) $quotation->total);
        $this->assertSame('Laptop cleaning', $quotation->items()->firstOrFail()->description);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_rejected_quotation_can_be_edited_and_returns_to_draft_until_resent(): void
    {
        $user = $this->adminUser();
        $this->actingAs($user)->post(route('billing.store'), $this->documentData('quotation', null, 1));
        $quotation = BillingDocument::query()->firstOrFail();
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $quotation), ['status' => 'sent']);
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $quotation), ['status' => 'rejected']);

        $this->get(route('billing.documents.show', $quotation))
            ->assertOk()
            ->assertSee('Edit rejected quotation');
        $this->get(route('billing.documents.edit', $quotation))
            ->assertOk()
            ->assertSee('Edit rejected quotation')
            ->assertSee('Save revised quotation as draft');

        $this->put(route('billing.documents.update', $quotation), [
            'type' => 'quotation',
            'customer_name' => 'Revised Customer',
            'issue_date' => now()->toDateString(),
            'tax_rate' => 0,
            'items' => [[
                'description' => 'Revised service',
                'quantity' => 2,
                'unit_price' => 75,
            ]],
        ])->assertRedirect(route('billing.documents.show', $quotation))
            ->assertSessionHas('success', 'Rejected quotation updated and returned to draft. Mark it as sent when ready.');

        $quotation->refresh();
        $this->assertSame('draft', $quotation->status);
        $this->assertSame('Revised Customer', $quotation->customer_name);
        $this->assertSame(150.0, (float) $quotation->total);
        $this->assertSame('Revised service', $quotation->items()->firstOrFail()->description);
        $this->actingAs($user)->get(route('billing.documents.show', $quotation))
            ->assertOk()
            ->assertSee('Send quotation')
            ->assertDontSee('Convert to invoice');
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_invoice_pdf_and_date_filtered_reports_are_available(): void
    {
        Mail::fake();
        $user = $this->adminUser();
        $data = $this->documentData('quotation', null, 1);
        $data['customer_name'] = '=HYPERLINK("https://example.test","open")';
        $this->actingAs($user)->post(route('billing.store'), $data);
        $document = BillingDocument::query()->firstOrFail();
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $document), ['status' => 'sent']);
        $this->actingAs($user)->post(route('billing.documents.quotation-status', $document), ['status' => 'accepted']);
        $document->refresh();
        $period = [
            'from' => now()->startOfMonth()->toDateString(),
            'to' => now()->endOfMonth()->toDateString(),
        ];

        $this->actingAs($user)->get(route('billing.documents.pdf', $document))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF', false);
        $this->actingAs($user)->get(route('reports.index', $period))
            ->assertOk()
            ->assertViewHas('invoiceCount', 1)
            ->assertViewHas('billed', 10.0);

        $export = $this->actingAs($user)->get(route('reports.export', $period));
        $export->assertOk()->assertDownload();
        $this->assertStringContainsString('Invoice,Customer,Issued,Status', $export->streamedContent());
        $this->assertStringContainsString("'=HYPERLINK", $export->streamedContent());
    }

    public function test_inventory_opening_and_manual_movements_are_logged_and_low_stock_is_filterable(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)->post(route('inventory.store'), [
            'sku' => 'SSD-001',
            'name' => 'Solid state drive',
            'opening_stock' => 2,
            'reorder_level' => 2,
            'unit_cost' => 80,
            'sale_price' => 100,
        ])->assertRedirect(route('inventory.parts'));

        $part = InventoryPart::query()->firstOrFail();
        $this->assertDatabaseHas('inventory_movements', [
            'inventory_part_id' => $part->id,
            'type' => 'received',
            'quantity_change' => 2,
            'quantity_after' => 2,
        ]);

        $this->actingAs($user)->post(route('inventory.movements.store', $part), [
            'type' => 'used',
            'quantity' => 1,
            'note' => 'Test usage',
        ])->assertRedirect(route('inventory.movements'));

        $this->assertSame(1, $part->fresh()->stock_quantity);
        $this->actingAs($user)->get(route('inventory.parts', ['low_stock' => 1]))
            ->assertOk()
            ->assertSee('data-datatable', false);
        $this->actingAs($user)->getJson(route('inventory.parts.datatable', [
            'low_stock' => 1,
            'draw' => 1,
            'start' => 0,
            'length' => 25,
        ]))->assertOk()->assertJsonPath('data.0.name', 'Solid state drive');
    }

    public function test_inventory_overview_parts_and_movements_are_separate_pages(): void
    {
        $user = $this->adminUser();
        $this->actingAs($user)->get(route('inventory.index'))
            ->assertOk()->assertSee('Inventory overview')->assertSee('Recent stock movements');
        $this->actingAs($user)->get(route('inventory.parts'))
            ->assertOk()->assertSee('Parts')->assertDontSee('Recent stock movements');
        $this->actingAs($user)->get(route('inventory.movements'))
            ->assertOk()->assertSee('Stock movements')->assertSee('data-datatable', false);
        $this->actingAs($user)->getJson(route('inventory.movements.datatable', [
            'draw' => 1,
            'start' => 0,
            'length' => 25,
        ]))->assertOk()->assertJsonPath('recordsTotal', 0);
    }

    private function createIssuedInvoice(
        Project $project,
        float $total,
        string $type = 'invoice',
        string $customerEmail = 'invoice-customer@example.test',
        string $customerName = 'Invoice customer',
        ?string $status = null,
    ): BillingDocument {
        return BillingDocument::query()->create([
            'number' => ($type === 'quotation' ? 'QUO-' : 'INV-').strtoupper(uniqid()),
            'type' => $type,
            'status' => $status ?? ($type === 'quotation' ? 'sent' : 'issued'),
            'project_id' => $project->id,
            'customer_name' => $customerName,
            'customer_email' => $customerEmail,
            'issue_date' => now()->toDateString(),
            'subtotal' => $total,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total' => $total,
            'paid_amount' => 0,
        ]);
    }

    private function createDraftQuotation(Project $project, string $customerEmail): BillingDocument
    {
        return $this->createIssuedInvoice($project, 30, 'quotation', $customerEmail, 'Invoice customer', 'draft');
    }

    private function createTicketInvoice(User $customer, string $ticketNumber, float $total): BillingDocument
    {
        $customerRecord = Customer::query()->create([
            'name' => $customer->name,
            'email' => $customer->email,
        ]);
        $ticket = RepairTicket::query()->create([
            'ticket_number' => $ticketNumber,
            'customer_id' => $customerRecord->id,
            'issue_description' => 'Repair billing test.',
            'status' => 'new',
            'priority' => 'normal',
            'received_at' => now(),
        ]);

        return BillingDocument::query()->create([
            'number' => 'INV-'.strtoupper(uniqid()),
            'type' => 'invoice',
            'status' => 'issued',
            'repair_ticket_id' => $ticket->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'issue_date' => now()->toDateString(),
            'subtotal' => $total,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'total' => $total,
            'paid_amount' => 0,
        ]);
    }

    private function createPart(User $user, int $stock): InventoryPart
    {
        return InventoryPart::query()->create([
            'user_id' => $user->id,
            'sku' => 'PART-'.uniqid(),
            'name' => 'Test SSD',
            'stock_quantity' => $stock,
            'reorder_level' => 1,
            'unit_cost' => 5,
            'sale_price' => 10,
            'is_active' => true,
        ]);
    }

    private function adminUser(): User
    {
        $this->seed(PlannerRoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function documentData(string $type, ?InventoryPart $part, int $quantity): array
    {
        return [
            'type' => $type,
            'customer_name' => 'Customer Example',
            'issued_at' => now()->toDateString(),
            'tax_rate' => 0,
            'items' => [[
                'inventory_part_id' => $part?->id,
                'description' => $part?->name ?? 'Cleaning service',
                'quantity' => $quantity,
                'unit_price' => 10,
            ]],
        ];
    }
}
