<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <title>{{ $document->full_number }}</title>
    <style>
        @page {
            margin: 18mm 15mm 18mm 15mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1F2937;
            line-height: 1.45;
        }
        .watermark {
            position: fixed;
            top: 38%;
            left: 12%;
            width: 76%;
            text-align: center;
            font-size: 72px;
            font-weight: bold;
            letter-spacing: 8px;
            opacity: 0.14;
            transform: rotate(-32deg);
            z-index: -1;
        }
        .watermark-void {
            color: #DC2626;
        }
        .watermark-superseded {
            color: #B45309;
            font-size: 52px;
        }
        .status-banner {
            padding: 6px 10px;
            margin-bottom: 12px;
            text-align: center;
            font-weight: bold;
            font-size: 11px;
            border-radius: 4px;
        }
        .status-banner-void {
            background-color: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FCA5A5;
        }
        .status-banner-superseded {
            background-color: #FEF3C7;
            color: #92400E;
            border: 1px solid #FCD34D;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
        }
        .company-name {
            font-size: 13px;
            font-weight: bold;
            color: #111827;
            margin-top: 6px;
        }
        .company-meta {
            font-size: 9px;
            color: #4B5563;
        }
        .doc-title {
            font-size: 20px;
            font-weight: bold;
            color: #CC2C4C;
            text-align: right;
            letter-spacing: 0.5px;
        }
        .doc-meta {
            text-align: right;
            margin-top: 6px;
            font-size: 9.5px;
        }
        .doc-meta strong {
            color: #111827;
        }
        .divider {
            border-top: 2px solid #CC2C4C;
            margin: 12px 0;
        }
        .section-label {
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #6B7280;
            margin-bottom: 3px;
        }
        .customer-box {
            margin-bottom: 12px;
        }
        .subject-box {
            margin-bottom: 12px;
            padding: 6px 8px;
            background-color: #F9FAFB;
            border-left: 3px solid #CC2C4C;
        }
        .items-table {
            margin-top: 6px;
            margin-bottom: 14px;
        }
        .items-table th {
            background-color: #2B2B2B;
            color: #FFFFFF;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 7px 6px;
            border: 1px solid #2B2B2B;
        }
        .items-table td {
            padding: 7px 6px;
            border: 1px solid #D1D5DB;
            vertical-align: top;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .totals-wrap {
            width: 45%;
            margin-left: auto;
            margin-bottom: 14px;
        }
        .totals-table td {
            padding: 4px 6px;
            font-size: 9.5px;
        }
        .totals-table .grand-total td {
            border-top: 2px solid #111827;
            border-bottom: 2px solid #111827;
            font-weight: bold;
            font-size: 11px;
            color: #CC2C4C;
            padding: 6px;
        }
        .info-block {
            margin-bottom: 10px;
            font-size: 9px;
            color: #374151;
        }
        .bank-box {
            background-color: #F9FAFB;
            border: 1px solid #E5E7EB;
            padding: 7px 10px;
            margin-bottom: 10px;
            font-size: 9px;
        }
        .signature-table {
            margin-top: 28px;
        }
        .signature-table td {
            width: 50%;
            vertical-align: top;
            padding-right: 16px;
        }
        .signature-line {
            margin-top: 42px;
            border-top: 1px solid #4B5563;
            width: 85%;
            padding-top: 4px;
            font-size: 9px;
            color: #4B5563;
        }
    </style>
</head>
<body>
    @if ($document->isVoid())
        <div class="watermark watermark-void">VOID</div>
        <div class="status-banner status-banner-void">
            VOID @if ($document->void_reason) — {{ $document->void_reason }} @endif
        </div>
    @elseif ($document->isSuperseded())
        <div class="watermark watermark-superseded">SUPERSEDED</div>
        <div class="status-banner status-banner-superseded">
            SUPERSEDED — VERSI TERDAHULU
        </div>
    @endif

    {{-- Header --}}
    <table class="header-table">
        <tr>
            <td style="width: 58%;">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="Logo" style="height: 40px;">
                @endif
                <div class="company-name">{{ $company['name'] ?? '' }}</div>
                <div class="company-meta">
                    @if (! empty($company['reg_no']))
                        <div>No. Pendaftaran: {{ $company['reg_no'] }}</div>
                    @endif
                    @if (! empty($company['address']))
                        <div>{!! nl2br(e($company['address'])) !!}</div>
                    @endif
                    <div>
                        @if (! empty($company['phone'])) Tel: {{ $company['phone'] }} @endif
                        @if (! empty($company['phone']) && ! empty($company['email'])) | @endif
                        @if (! empty($company['email'])) Emel: {{ $company['email'] }} @endif
                    </div>
                </div>
            </td>
            <td style="width: 42%;">
                <div class="doc-title">{{ $document->documentTitle() }}</div>
                <div class="doc-meta">
                    <div><strong>No.:</strong> {{ $document->full_number }}</div>
                    <div><strong>Tarikh / Date:</strong> {{ $document->doc_date->format('d/m/Y') }}</div>
                    @if ($document->doc_type === \App\Models\Document::TYPE_INV && $document->due_date)
                        <div><strong>Tarikh Akhir / Due Date:</strong> {{ $document->due_date->format('d/m/Y') }}</div>
                    @endif
                    @if ($document->doc_type === \App\Models\Document::TYPE_QUO && $document->valid_until)
                        <div><strong>Sah Sehingga / Valid Until:</strong> {{ $document->valid_until->format('d/m/Y') }}</div>
                    @endif
                    @if ($document->reference_no)
                        <div><strong>Rujukan / Ref:</strong> {{ $document->reference_no }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    {{-- Customer Info --}}
    <div class="customer-box">
        <div class="section-label">
            {{ $document->doc_type === \App\Models\Document::TYPE_DO ? 'Hantar Kepada / Deliver To' : 'Kepada / Bill To' }}
        </div>
        <div style="font-weight: bold; font-size: 11px;">{{ $document->customer->name }}</div>
        @if ($document->customer->reg_no)
            <div class="company-meta">No. Pendaftaran: {{ $document->customer->reg_no }}</div>
        @endif
        @if ($document->customer->address)
            <div>{!! nl2br(e($document->customer->address)) !!}</div>
        @endif
        @if ($document->customer->contact_person)
            <div>Attn: {{ $document->customer->contact_person }}</div>
        @endif
        @if ($document->customer->phone || $document->customer->email)
            <div class="company-meta">
                {{ implode(' | ', array_filter([$document->customer->phone, $document->customer->email])) }}
            </div>
        @endif
    </div>

    @if ($document->subject)
        <div class="subject-box">
            <strong>Perkara / Subject:</strong> {{ $document->subject }}
        </div>
    @endif

    {{-- Items Table --}}
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 6%;">#</th>
                @if ($document->hasPricing())
                    <th class="text-left" style="width: 46%;">Perihalan / Description</th>
                    <th class="text-right" style="width: 10%;">Kuantiti</th>
                    <th class="text-center" style="width: 10%;">Unit</th>
                    <th class="text-right" style="width: 14%;">Harga Unit ({{ $currency }})</th>
                    <th class="text-right" style="width: 14%;">Jumlah ({{ $currency }})</th>
                @else
                    <th class="text-left" style="width: 68%;">Perihalan / Description</th>
                    <th class="text-right" style="width: 13%;">Kuantiti</th>
                    <th class="text-center" style="width: 13%;">Unit</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($document->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{!! nl2br(e($item->description)) !!}</td>
                    <td class="text-right">{{ number_format((float) $item->quantity, 2) }}</td>
                    <td class="text-center">{{ $item->unit ?: '-' }}</td>
                    @if ($document->hasPricing())
                        <td class="text-right">{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="text-right">{{ number_format((float) $item->amount, 2) }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Totals (Hidden for DO) --}}
    @if ($document->hasPricing())
        <div class="totals-wrap">
            <table class="totals-table">
                <tr>
                    <td class="text-right">Subjumlah / Subtotal:</td>
                    <td class="text-right" style="width: 45%;">{{ $currency }} {{ number_format((float) $document->subtotal, 2) }}</td>
                </tr>
                @if ((float) $document->discount > 0)
                    <tr>
                        <td class="text-right">Diskaun / Discount:</td>
                        <td class="text-right">- {{ $currency }} {{ number_format((float) $document->discount, 2) }}</td>
                    </tr>
                @endif
                @if ((float) $document->tax_rate > 0 || (float) $document->tax_amount > 0)
                    <tr>
                        <td class="text-right">Cukai / Tax ({{ number_format((float) $document->tax_rate, 2) }}%):</td>
                        <td class="text-right">{{ $currency }} {{ number_format((float) $document->tax_amount, 2) }}</td>
                    </tr>
                @endif
                <tr class="grand-total">
                    <td class="text-right">JUMLAH / TOTAL:</td>
                    <td class="text-right">{{ $currency }} {{ number_format((float) $document->total, 2) }}</td>
                </tr>
            </table>
        </div>

        @if (! empty($company['bank']['account_no']))
            <div class="bank-box">
                <strong>Maklumat Bank / Bank Details:</strong>
                {{ $company['bank']['name'] ?? '' }}
                | {{ $company['bank']['account_name'] ?? '' }}
                | No. Akaun: <strong>{{ $company['bank']['account_no'] }}</strong>
            </div>
        @endif
    @endif

    @if ($document->notes)
        <div class="info-block">
            <div class="section-label">Nota / Notes</div>
            <div>{!! nl2br(e($document->notes)) !!}</div>
        </div>
    @endif

    @if ($document->terms)
        <div class="info-block">
            <div class="section-label">Terma &amp; Syarat / Terms &amp; Conditions</div>
            <div>{!! nl2br(e($document->terms)) !!}</div>
        </div>
    @endif

    {{-- Signatures --}}
    <table class="signature-table">
        <tr>
            <td>
                <div class="section-label">Disediakan oleh / Issued by</div>
                <div class="signature-line">
                    <strong>{{ $company['name'] ?? '' }}</strong><br>
                    Tandatangan Sah / Authorized Signature
                </div>
            </td>
            <td>
                @if ($document->doc_type === \App\Models\Document::TYPE_DO)
                    <div class="section-label">Diterima oleh / Received by</div>
                    <div class="signature-line">
                        Tandatangan &amp; Cop Syarikat / Signature &amp; Company Stamp<br>
                        Nama / Tarikh: ____________________________
                    </div>
                @else
                    <div class="section-label">Pengesahan Pelanggan / Customer Acknowledgement</div>
                    <div class="signature-line">
                        Nama, Cop Syarikat &amp; Tarikh / Name, Stamp &amp; Date
                    </div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
