<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $memo->ref_no }} - {{ $memo->title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111827; line-height: 1.5; }
        .header { border-bottom: 2px solid #d85a2a; padding-bottom: 12px; margin-bottom: 18px; }
        .company-name { font-size: 16px; font-weight: bold; color: #d85a2a; margin: 0; }
        .company-meta { font-size: 10px; color: #4b5563; margin-top: 4px; white-space: pre-line; }
        .memo-title { text-align: center; font-size: 20px; font-weight: bold; letter-spacing: 2px; margin: 18px 0 14px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta-table td { padding: 4px 0; vertical-align: top; }
        .meta-label { width: 110px; font-weight: bold; color: #374151; }
        .subject { margin: 14px 0; padding: 10px 0; border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb; }
        .subject-label { font-weight: bold; }
        .content { margin-top: 16px; font-size: 12px; }
        .content p { margin: 0 0 10px; }
        .content ul, .content ol { margin: 0 0 10px 20px; padding: 0; }
        .content h2, .content h3, .content h4 { margin: 12px 0 6px; }
        .signature { margin-top: 50px; }
        .signature-line { margin-top: 50px; border-top: 1px solid #111827; width: 220px; padding-top: 4px; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; font-size: 9px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="width:70%; vertical-align:top;">
                    <p class="company-name">{{ $company['name'] ?? config('app.name') }}</p>
                    <div class="company-meta">
                        {{ $company['reg_no'] ?? '' }}
                        @if(!empty($company['address']))
                            <br>{{ $company['address'] }}
                        @endif
                        @if(!empty($company['phone']) || !empty($company['email']))
                            <br>{{ $company['phone'] ?? '' }} @if(!empty($company['phone']) && !empty($company['email'])) | @endif {{ $company['email'] ?? '' }}
                        @endif
                        @if(!empty($company['website']))
                            <br>{{ $company['website'] }}
                        @endif
                    </div>
                </td>
                <td style="width:30%; vertical-align:top; text-align:right;">
                    @php $logo = $company['logo_path'] ?? public_path('images/layersoft-logo.png'); @endphp
                    @if(is_string($logo) && file_exists($logo))
                        <img src="{{ $logo }}" alt="Logo" style="height:48px;">
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="memo-title">MEMO</div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">{{ __('memos.ref_no') }}</td>
            <td>: {{ $memo->ref_no }}</td>
        </tr>
        <tr>
            <td class="meta-label">{{ __('memos.date') }}</td>
            <td>: {{ $memo->memo_date?->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="meta-label">{{ __('memos.to') }}</td>
            <td>: {{ $memo->to }}</td>
        </tr>
        <tr>
            <td class="meta-label">{{ __('memos.from') }}</td>
            <td>: {{ $memo->from }}</td>
        </tr>
    </table>

    <div class="subject">
        <span class="subject-label">{{ __('memos.subject') }}:</span> {{ $memo->title }}
    </div>

    <div class="content">
        {!! $memo->body !!}
    </div>

    <div class="signature">
        <div>{{ __('memos.signature') }}</div>
        <div class="signature-line">
            {{ $memo->from }}
        </div>
    </div>

    <div class="footer">
        {{ $memo->ref_no }} | {{ $company['name'] ?? '' }}
    </div>
</body>
</html>
