@php
    $conceptStatement = trim((string) ($project->proposed_solution ?: $proposalText ?: $project->description));
    $conceptStatement = \Illuminate\Support\Str::limit(
        $conceptStatement ?: 'A focused website experience shaped around the project goals.',
        190,
    );
    $conceptModules = $project->modules->take(4);
    $conceptCards = $conceptModules->take(3)->map(fn ($module): array => [
        'title' => $module->name,
        'detail' => $module->features->isNotEmpty()
            ? $module->features->take(2)->pluck('name')->implode(' · ')
            : ($module->description ?: 'Project module'),
    ]);
    if ($conceptCards->isEmpty()) {
        $conceptCards = $project->requirements->take(3)->map(fn ($requirement): array => [
            'title' => $requirement->code ?: 'Project requirement',
            'detail' => $requirement->requirement,
        ]);
    }
    if ($conceptCards->isEmpty()) {
        $conceptCards = collect([
            ['title' => 'Services', 'detail' => 'Example content area · confirm during design'],
            ['title' => 'About', 'detail' => 'Example content area · confirm during design'],
            ['title' => 'Contact', 'detail' => 'Example content area · confirm during design'],
        ]);
    }
@endphp
<div class="website-concept-preview" style="margin:14pt 0;padding:10pt;border:1px solid #cbd5df;background:#f4f7fa;">
    <p style="margin:0 0 7pt;font-size:8pt;color:#627487;text-transform:uppercase;letter-spacing:1px;">
        Website concept preview · illustrative HTML mockup, not a final design
    </p>
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;background:#fff;border:1px solid #d5dee7;">
        <tr>
            <td style="padding:10pt 12pt;background:#10283f;color:#fff;font-size:11pt;font-weight:bold;">
                {{ $project->name }}
            </td>
            <td align="right" style="padding:10pt 12pt;background:#10283f;color:#dbe8f3;font-size:8pt;">
                @foreach ($conceptModules as $module)
                    {{ $module->name }}{{ $loop->last ? '' : ' &nbsp; · &nbsp; ' }}
                @endforeach
                @if ($conceptModules->isEmpty())
                    Services &nbsp; · &nbsp; About &nbsp; · &nbsp; Contact
                @endif
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding:25pt 18pt;background:#e8f1f8;">
                <p style="margin:0 0 5pt;color:#147d92;font-size:8pt;text-transform:uppercase;letter-spacing:1px;">Proposed website</p>
                <h3 style="margin:0 0 8pt;color:#10283f;font-size:19pt;">{{ $project->name }}</h3>
                <p style="max-width:460pt;margin:0 0 13pt;color:#40566a;font-size:10pt;">{{ $conceptStatement }}</p>
                <span style="display:inline-block;padding:7pt 12pt;background:#147d92;color:#fff;font-size:8pt;font-weight:bold;">Explore the website</span>
                <span style="display:inline-block;margin-left:6pt;padding:7pt 12pt;border:1px solid #147d92;color:#147d92;font-size:8pt;">Contact</span>
            </td>
        </tr>
        <tr>
            @foreach ($conceptCards as $card)
                <td width="{{ 100 / $conceptCards->count() }}%" style="padding:11pt 9pt;border-top:1px solid #d5dee7;{{ $loop->first ? '' : 'border-left:1px solid #d5dee7;' }}">
                    <p style="margin:0 0 4pt;color:#10283f;font-size:9pt;font-weight:bold;">{{ $card['title'] }}</p>
                    <p style="margin:0;color:#627487;font-size:8pt;">{{ \Illuminate\Support\Str::limit($card['detail'], 90) }}</p>
                </td>
            @endforeach
        </tr>
        <tr>
            <td colspan="2" style="padding:6pt 10pt;background:#10283f;color:#dbe8f3;font-size:7pt;">
                {{ $project->name }} · Responsive page structure concept
            </td>
        </tr>
    </table>
    <p class="figure-caption">Figure {{ $chapterNumber ?? '—' }}.1 — Proposed website structure and primary navigation.</p>

    @if ($conceptModules->isNotEmpty())
        <p style="margin:14pt 0 4pt;color:#10283f;font-size:13pt;font-weight:bold;">Product screens</p>
        <p style="margin:0 0 8pt;color:#627487;font-size:8pt;">
            Illustrative screens only. Payment provider, rates, menu, and sample figures require client confirmation.
        </p>

        @foreach ($conceptModules as $index => $module)
            @php
                $moduleName = \Illuminate\Support\Str::lower($module->name);
                $screenKind = match (true) {
                    str_contains($moduleName, 'pos'), str_contains($moduleName, 'point of sale') => 'pos',
                    str_contains($moduleName, 'payment'), str_contains($moduleName, 'gateway') => 'payments',
                    str_contains($moduleName, 'management') => 'management',
                    str_contains($moduleName, 'dashboard'), str_contains($moduleName, 'analytics') => 'analytics',
                    default => 'module',
                };
            @endphp
            <div class="website-concept-screen" style="page-break-before:always;margin:0;padding:18pt 8pt 0;">
                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;background:#fff;border:1px solid #d5dee7;">
                    <tr>
                        <td style="padding:9pt 12pt;background:#10283f;color:#fff;font-size:9pt;font-weight:bold;">
                            {{ $project->name }}
                        </td>
                        <td align="right" style="padding:9pt 12pt;background:#10283f;color:#dbe8f3;font-size:8pt;">
                            {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }} / {{ str_pad((string) $conceptModules->count(), 2, '0', STR_PAD_LEFT) }}
                            &nbsp; · &nbsp; {{ $module->name }}
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="padding:12pt;background:#f4f7fa;">
                            <p style="margin:0 0 4pt;color:#147d92;font-size:7pt;text-transform:uppercase;letter-spacing:1px;">
                                {{ $screenKind === 'pos' ? 'Primary experience · cashier POS' : 'Product screen concept' }}
                            </p>
                            <h2 style="margin:0 0 4pt;color:#10283f;font-size:17pt;">{{ $module->name }}</h2>
                            <p style="margin:0 0 10pt;color:#627487;font-size:9pt;">{{ $module->description }}</p>

                            @if ($screenKind === 'pos')
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
                                    <tr>
                                        <td width="63%" style="padding:10pt;background:#fff;border:1px solid #d5dee7;vertical-align:top;">
                                            <table width="100%" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td style="padding:0 0 8pt;color:#10283f;font-size:10pt;font-weight:bold;">New order <span style="color:#627487;font-size:8pt;">· Table 04 · Dine-in</span></td>
                                                    <td align="right" style="padding:0 0 8pt;color:#147d92;font-size:8pt;">Dine-in &nbsp; Takeaway</td>
                                                </tr>
                                            </table>
                                            <table width="100%" cellpadding="0" cellspacing="4" style="border-collapse:separate;">
                                                <tr>
                                                    <td width="50%" style="padding:10pt;background:#f4f7fa;border:1px solid #e0e6ed;"><strong>Flat white</strong><br><span style="color:#627487;font-size:8pt;">Coffee · RM 12.00</span></td>
                                                    <td width="50%" style="padding:10pt;background:#f4f7fa;border:1px solid #e0e6ed;"><strong>Iced latte</strong><br><span style="color:#627487;font-size:8pt;">Coffee · RM 13.00</span></td>
                                                </tr>
                                                <tr>
                                                    <td width="50%" style="padding:10pt;background:#f4f7fa;border:1px solid #e0e6ed;"><strong>Matcha latte</strong><br><span style="color:#627487;font-size:8pt;">Tea · RM 14.00</span></td>
                                                    <td width="50%" style="padding:10pt;background:#f4f7fa;border:1px solid #e0e6ed;"><strong>Butter croissant</strong><br><span style="color:#627487;font-size:8pt;">Bakery · RM 9.00</span></td>
                                                </tr>
                                            </table>
                                            <p style="margin:8pt 0 0;color:#627487;font-size:8pt;">Category: Coffee &nbsp; Bakery &nbsp; Meals &nbsp; Add-ons</p>
                                        </td>
                                        <td width="37%" style="padding:10pt;background:#fff;border:1px solid #d5dee7;vertical-align:top;">
                                            <p style="margin:0 0 8pt;color:#10283f;font-size:10pt;font-weight:bold;">Current order</p>
                                            <table width="100%" cellpadding="0" cellspacing="0">
                                                <tr><td style="padding:5pt 0;border-bottom:1px solid #e0e6ed;">Flat white × 1</td><td align="right" style="padding:5pt 0;border-bottom:1px solid #e0e6ed;">RM 12.00</td></tr>
                                                <tr><td style="padding:5pt 0;border-bottom:1px solid #e0e6ed;">Croissant × 1</td><td align="right" style="padding:5pt 0;border-bottom:1px solid #e0e6ed;">RM 9.00</td></tr>
                                                <tr><td style="padding:5pt 0;color:#627487;">Subtotal</td><td align="right" style="padding:5pt 0;color:#627487;">RM 21.00</td></tr>
                                                <tr><td style="padding:7pt 0;color:#10283f;font-size:12pt;font-weight:bold;">Total</td><td align="right" style="padding:7pt 0;color:#10283f;font-size:12pt;font-weight:bold;">RM 21.00</td></tr>
                                            </table>
                                            <div style="margin-top:7pt;padding:9pt;background:#147d92;color:#fff;text-align:center;font-size:9pt;font-weight:bold;">Proceed to payment</div>
                                            <p style="margin:7pt 0 0;color:#627487;font-size:7pt;">Sample order values for layout illustration.</p>
                                        </td>
                                    </tr>
                                </table>
                            @elseif ($screenKind === 'payments')
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;background:#fff;border:1px solid #d5dee7;">
                                    <tr><td colspan="2" style="padding:12pt;background:#10283f;color:#fff;font-size:10pt;font-weight:bold;">Payment for Order #1048 <span style="float:right;color:#c5d8e8;font-size:8pt;">Awaiting provider confirmation</span></td></tr>
                                    <tr>
                                        <td width="58%" style="padding:14pt;vertical-align:top;">
                                            <p style="margin:0 0 5pt;color:#627487;font-size:8pt;">Amount due</p>
                                            <p style="margin:0 0 13pt;color:#10283f;font-size:22pt;font-weight:bold;">RM 21.00</p>
                                            <p style="margin:0 0 7pt;color:#10283f;font-size:9pt;font-weight:bold;">Choose payment method</p>
                                            <table width="100%" cellpadding="0" cellspacing="0">
                                                <tr><td style="padding:9pt;border:1px solid #147d92;color:#10283f;">Card <span style="float:right;color:#147d92;">Select</span></td></tr>
                                                <tr><td style="padding:9pt;border:1px solid #d5dee7;">FPX online banking</td></tr>
                                                <tr><td style="padding:9pt;border:1px solid #d5dee7;">E-wallet / QR</td></tr>
                                            </table>
                                        </td>
                                        <td width="42%" style="padding:14pt;background:#f4f7fa;vertical-align:top;">
                                            <p style="margin:0 0 8pt;color:#10283f;font-size:9pt;font-weight:bold;">Safe provider hand-off</p>
                                            <p style="margin:0 0 10pt;color:#627487;font-size:8pt;">The selected gateway hosts sensitive payment entry. The cafe POS stores the transaction reference and result—not card numbers or security codes.</p>
                                            <div style="padding:9pt;border:1px solid #d5dee7;background:#fff;color:#627487;font-size:8pt;">Provider status<br><strong style="color:#10283f;">Waiting for confirmation</strong></div>
                                            <p style="margin:9pt 0 0;color:#147d92;font-size:8pt;font-weight:bold;">Receipt is issued after confirmed payment.</p>
                                        </td>
                                    </tr>
                                </table>
                            @elseif ($screenKind === 'management')
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;background:#fff;border:1px solid #d5dee7;">
                                    <tr><td colspan="3" style="padding:10pt 12pt;background:#10283f;color:#fff;font-size:10pt;font-weight:bold;">Cafe management <span style="float:right;color:#dbe8f3;font-size:8pt;">Menu · Staff · Stock · Activity</span></td></tr>
                                    <tr><th style="padding:8pt;">Menu item</th><th style="padding:8pt;">Category</th><th style="padding:8pt;">Price / availability</th></tr>
                                    <tr><td style="padding:9pt;">Flat white</td><td style="padding:9pt;">Coffee</td><td style="padding:9pt;">RM 12.00 · Available</td></tr>
                                    <tr><td style="padding:9pt;">Matcha latte</td><td style="padding:9pt;">Tea</td><td style="padding:9pt;">RM 14.00 · Available</td></tr>
                                    <tr><td style="padding:9pt;">Butter croissant</td><td style="padding:9pt;">Bakery</td><td style="padding:9pt;">RM 9.00 · Low stock</td></tr>
                                </table>
                                <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:9pt;border-collapse:collapse;">
                                    <tr>
                                        <td width="33%" style="padding:9pt;border:1px solid #d5dee7;background:#f4f7fa;"><strong>Owner</strong><br><span style="color:#627487;font-size:8pt;">Reports and configuration</span></td>
                                        <td width="33%" style="padding:9pt;border:1px solid #d5dee7;background:#f4f7fa;"><strong>Manager</strong><br><span style="color:#627487;font-size:8pt;">Menu, staff, and approvals</span></td>
                                        <td width="34%" style="padding:9pt;border:1px solid #d5dee7;background:#f4f7fa;"><strong>Cashier / Kitchen</strong><br><span style="color:#627487;font-size:8pt;">Role-based daily work</span></td>
                                    </tr>
                                </table>
                            @elseif ($screenKind === 'analytics')
                                <table width="100%" cellpadding="0" cellspacing="5" style="border-collapse:separate;">
                                    <tr>
                                        <td width="25%" style="padding:10pt;background:#fff;border:1px solid #d5dee7;"><span style="color:#627487;font-size:8pt;">Sales today</span><br><strong style="color:#10283f;font-size:14pt;">RM 2,480</strong></td>
                                        <td width="25%" style="padding:10pt;background:#fff;border:1px solid #d5dee7;"><span style="color:#627487;font-size:8pt;">Orders</span><br><strong style="color:#10283f;font-size:14pt;">126</strong></td>
                                        <td width="25%" style="padding:10pt;background:#fff;border:1px solid #d5dee7;"><span style="color:#627487;font-size:8pt;">Average order</span><br><strong style="color:#10283f;font-size:14pt;">RM 19.68</strong></td>
                                        <td width="25%" style="padding:10pt;background:#fff;border:1px solid #d5dee7;"><span style="color:#627487;font-size:8pt;">To reconcile</span><br><strong style="color:#147d92;font-size:14pt;">3 payments</strong></td>
                                    </tr>
                                </table>
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;background:#fff;border:1px solid #d5dee7;">
                                    <tr><td colspan="7" style="padding:9pt 10pt;color:#10283f;font-size:9pt;font-weight:bold;">Illustrative sales trend · sample figures</td></tr>
                                    <tr>
                                        @foreach ([['Mon', 28], ['Tue', 40], ['Wed', 34], ['Thu', 57], ['Fri', 48], ['Sat', 72], ['Sun', 62]] as [$day, $height])
                                            <td width="14.28%" align="center" style="height:78pt;padding:5pt 3pt 0;vertical-align:bottom;">
                                                <div style="height:{{ $height }}pt;background:#147d92;">&nbsp;</div>
                                            </td>
                                        @endforeach
                                    </tr>
                                    <tr>
                                        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day)
                                            <td align="center" style="padding:4pt;color:#627487;font-size:7pt;">{{ $day }}</td>
                                        @endforeach
                                    </tr>
                                </table>
                                <p class="figure-caption">Figure {{ $chapterNumber ?? '—' }}.{{ $conceptModules->count() + 2 }} — Illustrative weekly sales trend using sample figures.</p>
                                <p style="margin:8pt 0 0;color:#627487;font-size:8pt;">Review sales over time, compare payment methods, and identify best-selling menu items.</p>
                            @else
                                <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;background:#fff;border:1px solid #d5dee7;">
                                    <tr><td style="padding:16pt;color:#10283f;font-size:11pt;font-weight:bold;">{{ $module->name }}</td></tr>
                                    <tr><td style="padding:12pt;color:#627487;">{{ $module->description }}</td></tr>
                                </table>
                            @endif

                            @if ($module->features->isNotEmpty())
                                <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:9pt;border-collapse:collapse;">
                                    <tr><td style="padding:7pt 9pt;background:#e8f1f8;color:#10283f;font-size:8pt;font-weight:bold;">What this screen covers</td></tr>
                                    @foreach ($module->features->take(4) as $feature)
                                        <tr><td style="padding:5pt 9pt;border-bottom:1px solid #d5dee7;color:#40566a;font-size:8pt;">&#8226; {{ $feature->name }} — {{ $feature->description }}</td></tr>
                                    @endforeach
                                </table>
                            @endif
                        </td>
                    </tr>
                </table>
                <p class="figure-caption">Figure {{ $chapterNumber ?? '—' }}.{{ $index + 2 }} — {{ $module->name }} screen concept.</p>
            </div>
        @endforeach
    @endif
</div>
