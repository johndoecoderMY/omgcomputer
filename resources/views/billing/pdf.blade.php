<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><style>
body{font-family:dejavusans,sans-serif;color:#202b36;font-size:10pt}h1{font-size:22pt;margin:0;color:#145b73}.muted{color:#687782}.top{border-bottom:2px solid #145b73;padding-bottom:14px;margin-bottom:22px}.right{text-align:right}.brand-logo{width:145px;height:auto;max-height:60px;object-fit:contain}.items{width:100%;border-collapse:collapse;margin-top:24px}.items th{background:#edf3f5;text-align:left}.items th,.items td{padding:9px;border-bottom:1px solid #d9e1e5}.totals{width:42%;margin:18px 0 0 auto;border-collapse:collapse}.totals td{padding:5px}.grand{font-weight:bold;border-top:1px solid #80919a}.note{margin-top:25px;padding:12px;background:#f3f6f7}.status-badge{display:inline-block;padding:3px 8px;border-radius:4px;color:#fff;font-size:9pt;font-weight:bold}.project-quotation-terms{margin-top:24px;padding:14px;background:#f3f6f7}.project-quotation-terms h2{font-size:13pt;margin:0 0 12px;color:#145b73}.project-quotation-terms dt{font-weight:bold;margin-top:9px}.project-quotation-terms dd{margin:3px 0 8px}.project-quotation-terms p{margin-top:10px}.project-quotation-terms ul,.project-quotation-terms ol{margin:4px 0;padding-left:22px}.project-quotation-terms li{margin:2px 0}.client-signoff{margin-top:24px;padding:14px;border:1px solid #bac8d0}.client-signoff h2{font-size:13pt;margin:0 0 10px;color:#145b73}.signature-line{margin-top:26px;border-top:1px solid #637984;padding-top:5px}
</style></head>
<body>
    <table width="100%" class="top table-bordered"><tr><td width="45%">@if ($logoData)<img class="brand-logo" src="data:image/png;base64,{{ $logoData }}" alt="OMG Computer">@else<strong>OMG Computer</strong>@endif<br><strong>{{ $companyProfile->legal_name ?: 'OMG Computer' }}</strong>@if ($companyProfile->address)<br>{!! nl2br(e($companyProfile->address)) !!}@endif @if ($companyProfile->phone)<br>{{ $companyProfile->phone }}@endif @if ($companyProfile->email)<br>{{ $companyProfile->email }}@endif @if ($companyProfile->website_url)<br>{{ $companyProfile->website_url }}@endif</td><td><h1>{{ __('billing.pdf.'.$document->type) }}</h1><div class="muted">{{ $document->number }}</div></td><td class="right">{{ $document->issue_date->locale(app()->getLocale())->translatedFormat('F j, Y') }}</td></tr>
        @if ($companyProfile->ssm_registration_number || $companyProfile->tax_identification_number || $companyProfile->sst_registration_number)
            <tr><td colspan="3" class="muted">
                @if ($companyProfile->ssm_registration_number){{ __('billing.pdf.ssm_registration') }} {{ $companyProfile->ssm_registration_number }} @endif
                @if ($companyProfile->tax_identification_number){{ __('billing.pdf.tax_identification') }} {{ $companyProfile->tax_identification_number }} @endif
                @if ($companyProfile->sst_registration_number){{ __('billing.pdf.sst_registration') }} {{ $companyProfile->sst_registration_number }}@endif
            </td></tr>
        @endif
    </table>
    <table width="100%" class="table-bordered"><tr><td width="55%"><div class="muted">{{ __('billing.pdf.bill_to') }}</div><strong>{{ $document->customer_name }}</strong><br>{{ $document->customer_email }}<br>{{ $document->customer_phone }}<br>{!! nl2br(e($document->customer_address)) !!}</td><td class="right"><div class="muted">{{ __('billing.pdf.due_date') }}</div>{{ $document->due_date?->locale(app()->getLocale())->translatedFormat('F j, Y') ?? __('billing.pdf.on_receipt') }}<br><div class="muted" style="margin-top:8px">{{ __('billing.pdf.status') }}</div><span class="status-badge" style="background-color:{{ \App\Support\StatusBadge::pdfColor($document->status) }}">{{ __('billing.pdf.status_'.$document->status) }}</span></td></tr></table>
    <table class="items table-bordered"><thead><tr><th>{{ __('billing.pdf.description') }}</th><th class="right">{{ __('billing.pdf.quantity') }}</th><th class="right">{{ __('billing.pdf.unit_price') }}</th><th class="right">{{ __('billing.pdf.amount') }}</th><th class="right">{{ __('billing.pdf.item_discount') }}</th></tr></thead><tbody>@foreach ($document->items as $item)<tr><td>{{ $item->description }}</td><td class="right">{{ $item->quantity }}</td><td class="right">RM {{ number_format($item->unit_price, 2) }}</td><td class="right">RM {{ number_format($item->line_total, 2) }}</td><td class="right">{{ (float) $item->discount_amount > 0 ? '- RM '.number_format($item->discount_amount, 2) : '—' }}</td></tr>@endforeach</tbody></table>
    <table class="totals table-bordered"><tr><td>{{ __('billing.pdf.subtotal') }}</td><td class="right">RM {{ number_format($document->subtotal, 2) }}</td></tr>@if ($document->items->sum('discount_amount') > 0)<tr><td>{{ __('billing.pdf.item_discount') }}</td><td class="right">- RM {{ number_format($document->items->sum('discount_amount'), 2) }}</td></tr>@endif @if ((float) $document->discount_amount > 0)<tr><td>{{ __('billing.pdf.discount') }}</td><td class="right">- RM {{ number_format($document->discount_amount, 2) }}</td></tr>@endif @if ((float) $document->tax_amount > 0)<tr><td>{{ __('billing.pdf.tax_rate', ['rate' => number_format($document->tax_rate, 2)]) }}</td><td class="right">RM {{ number_format($document->tax_amount, 2) }}</td></tr>@endif<tr class="grand"><td>{{ __('billing.pdf.total') }}</td><td class="right">RM {{ number_format($document->total, 2) }}</td></tr>@if ($document->type === 'invoice')<tr><td>{{ __('billing.pdf.paid') }}</td><td class="right">RM {{ number_format($document->paid_amount, 2) }}</td></tr><tr><td>{{ __('billing.pdf.balance') }}</td><td class="right">RM {{ number_format($document->balance, 2) }}</td></tr>@endif</table>
    @if ($document->notes)<div class="note"><strong>{{ __('billing.pdf.notes') }}</strong><br>{!! nl2br(e($document->notes)) !!}</div>@endif
    @if ($document->requires_client_signoff || $document->client_signoff_name)
        <section class="client-signoff">
            <h2>Client sign-off</h2>
            @if ($document->client_signoff_name)
                <p>Approved by <strong>{{ $document->client_signoff_name }}</strong>
                    @if ($document->client_signoff_at) on {{ $document->client_signoff_at->locale(app()->getLocale())->translatedFormat('F j, Y g:i A') }}@endif.
                </p>
            @else
                <p>Client approval is required before this quotation can be accepted.</p>
                <div class="signature-line">Authorized representative name and signature</div>
                <div class="signature-line">Date</div>
            @endif
            <p class="muted">Online approvals record the entered name and response time; they are not certified digital signatures.</p>
        </section>
    @endif
    @if ($document->type === 'quotation' && $document->project_id)
        @include('billing._project-quotation-terms', ['document' => $document])
    @endif
</body></html>