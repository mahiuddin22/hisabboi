<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Financial & Profit-Loss Report') }} ({{ $startDate }} - {{ $endDate }})</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        @page {
            size: A4 portrait;
            margin: 12mm 15mm;
        }

        body {
            font-family: 'Hind Siliguri', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: #1e293b;
            background: #f8fafc;
            font-size: 12px;
            line-height: 1.4;
            padding: 20px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .report-paper {
            max-width: 210mm;
            margin: 0 auto;
            background: #ffffff;
            padding: 15mm;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .header-section {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .shop-name {
            font-size: 22px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 2px;
        }

        .shop-info {
            font-size: 11px;
            color: #475569;
        }

        .report-title-badge {
            display: inline-block;
            background: #f1f5f9;
            color: #0f172a;
            padding: 4px 14px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 12px;
            margin-top: 8px;
            border: 1px solid #cbd5e1;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 16px;
            font-size: 11px;
            background: #f8fafc;
            padding: 10px 14px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }

        .summary-cards-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }

        .card {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px;
            background: #ffffff;
        }

        .card-label {
            font-size: 10px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 600;
        }

        .card-value {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 2px;
        }

        .card.profit {
            border-color: #86efac;
            background: #f0fdf4;
        }

        .card.profit .card-value {
            color: #15803d;
        }

        .card.loss {
            border-color: #fca5a5;
            background: #fef2f2;
        }

        .card.loss .card-value {
            color: #b91c1c;
        }

        .section-title {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            border-left: 3px solid #059669;
            padding-left: 8px;
            margin-bottom: 8px;
            margin-top: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-bottom: 16px;
        }

        th {
            background: #f1f5f9;
            color: #334155;
            font-weight: 700;
            text-align: left;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            font-size: 10.5px;
        }

        td {
            padding: 5px 8px;
            border: 1px solid #e2e8f0;
            color: #1e293b;
        }

        tr:nth-child(even) td {
            background: #f8fafc;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: 700; }

        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding-top: 20px;
            font-size: 11px;
            color: #475569;
        }

        .signature-line {
            width: 160px;
            border-top: 1px solid #94a3b8;
            text-align: center;
            padding-top: 4px;
        }

        .no-print-bar {
            max-width: 210mm;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-primary {
            background: #059669;
            color: white;
        }

        .btn-primary:hover {
            background: #047857;
        }

        .btn-close {
            background: #e2e8f0;
            color: #334155;
        }

        @media print {
            body {
                background: white !important;
                padding: 0 !important;
            }

            .report-paper {
                box-shadow: none !important;
                padding: 0 !important;
                max-width: 100% !important;
                border-radius: 0 !important;
            }

            .no-print {
                display: none !important;
            }

            table {
                page-break-inside: auto;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
        }
    </style>
</head>
<body>

    <!-- অন-স্ক্রিন প্রিন্ট বার -->
    <div class="no-print no-print-bar">
        <a href="{{ route('reports.index', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-close">
            ← {{ __('Back to Dashboard') ?? 'ড্যাশবোর্ডে ফিরুন' }}
        </a>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('reports.export', ['type' => 'sales', 'start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn" style="background: #0284c7; color: white;">
                📥 Excel / CSV
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                🖨️ {{ __('Print / Save as PDF') ?? 'প্রিন্ট বা PDF সংরক্ষণ করুন' }}
            </button>
        </div>
    </div>

    <!-- প্রিন্ট ডকুমেন্ট -->
    <div class="report-paper">

        <!-- দোকান ও হেডার -->
        <div class="header-section">
            <h1 class="shop-name">{{ $business->name ?? __('menu.app_name') }}</h1>
            <p class="shop-info">
                {{ $business->address ?? '' }} 
                @if($business->phone) &bull; মোবাইল: {{ $business->phone }} @endif
            </p>
            <div class="report-title-badge">
                আর্থিক বিক্রয় ও লাভ-ক্ষতি প্রতিবেদন
            </div>
        </div>

        <!-- মেটা ইনফরমেশন -->
        <div class="meta-grid">
            <div>
                <strong>রিপোর্ট সময়কাল:</strong> 
                {{ \Carbon\Carbon::parse($startDate)->format('d M, Y') }} হতে {{ \Carbon\Carbon::parse($endDate)->format('d M, Y') }}
            </div>
            <div class="text-right">
                <strong>প্রিন্টের তারিখ:</strong> {{ now()->format('d/m/Y, h:i A') }} &bull; 
                <strong>প্রস্তুতকারক:</strong> {{ auth()->user()->name }}
            </div>
        </div>

        <!-- আর্থিক সারসংক্ষেপ কার্ডসমূহ -->
        <div class="summary-cards-grid">
            <div class="card">
                <div class="card-label">মোট বিক্রয় আয়</div>
                <div class="card-value">{{ $business->currency }} {{ number_format($totalSales, 2) }}</div>
                <div style="font-size: 10px; color: #64748b; margin-top: 2px;">{{ $salesCount }} টি ইনভয়েস</div>
            </div>

            <div class="card">
                <div class="card-label">বিক্রিত পণ্যের ক্রয়মূল্য</div>
                <div class="card-value">{{ $business->currency }} {{ number_format($costOfGoods, 2) }}</div>
                <div style="font-size: 10px; color: #64748b; margin-top: 2px;">COGS</div>
            </div>

            <div class="card">
                <div class="card-label">দোকানের মোট খরচ</div>
                <div class="card-value" style="color: #e11d48;">{{ $business->currency }} {{ number_format($totalExpenses, 2) }}</div>
                <div style="font-size: 10px; color: #64748b; margin-top: 2px;">অপারেটিং খরচ</div>
            </div>

            <div class="card {{ $netProfit >= 0 ? 'profit' : 'loss' }}">
                <div class="card-label">আসল নিট লাভ / ক্ষতি</div>
                <div class="card-value">{{ $business->currency }} {{ number_format($netProfit, 2) }}</div>
                <div style="font-size: 10px; margin-top: 2px;">গ্রস লাভ: {{ $business->currency }} {{ number_format($grossProfit, 0) }}</div>
            </div>
        </div>

        <!-- ১. বিস্তারিত বিক্রয় চালান তালিকা -->
        <h3 class="section-title">১. বিক্রয় চালান ও ইনভয়েস তালিকা (সর্বশেষ ১০০টি)</h3>
        <table>
            <thead>
                <tr>
                    <th style="width: 15%;">ইনভয়েস নং</th>
                    <th style="width: 12%;">তারিখ</th>
                    <th style="width: 23%;">গ্রাহকের নাম</th>
                    <th style="width: 14%;" class="text-right">সর্বমোট বিল</th>
                    <th style="width: 12%;" class="text-right">পরিশোধিত</th>
                    <th style="width: 12%;" class="text-right">বাকি</th>
                    <th style="width: 12%;" class="text-center">মাধ্যম</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sales as $s)
                    <tr>
                        <td class="font-bold">{{ $s->invoice_no }}</td>
                        <td>{{ $s->date->format('d/m/Y') }}</td>
                        <td>{{ $s->customer->name ?? 'সাধারণ ক্রেতা' }}</td>
                        <td class="text-right font-bold">{{ number_format($s->grand_total, 2) }}</td>
                        <td class="text-right">{{ number_format($s->paid_amount, 2) }}</td>
                        <td class="text-right {{ $s->due_amount > 0 ? 'font-bold' : '' }}" style="{{ $s->due_amount > 0 ? 'color: #b91c1c;' : '' }}">
                            {{ number_format($s->due_amount, 2) }}
                        </td>
                        <td class="text-center font-bold" style="text-transform: uppercase;">{{ $s->payment_type }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 15px;">এই সময়কালে কোনো বিক্রয় তথ্য পাওয়া যায়নি।</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- ২. পণ্যভিত্তিক বিক্রয় ও লাভ তালিকা -->
        @if($productSales->count() > 0)
            <h3 class="section-title" style="margin-top: 24px;">২. পণ্যভিত্তিক বিক্রয় ও মুনাফা প্রতিবেদন</h3>
            <table>
                <thead>
                    <tr>
                        <th style="width: 35%;">পণ্যের নাম</th>
                        <th style="width: 20%;">ক্যাটাগরি</th>
                        <th style="width: 15%;" class="text-center">বিক্রিত পরিমাণ</th>
                        <th style="width: 15%;" class="text-right">মোট বিক্রয় (৳)</th>
                        <th style="width: 15%;" class="text-right">মোট লাভ (৳)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($productSales as $p)
                        <tr>
                            <td class="font-bold">{{ $p->name }}</td>
                            <td>{{ $p->category_name ?? '—' }}</td>
                            <td class="text-center font-semibold">{{ $p->total_qty }} {{ $p->unit }}</td>
                            <td class="text-right font-bold">{{ number_format($p->total_revenue, 2) }}</td>
                            <td class="text-right font-bold" style="color: #15803d;">{{ number_format($p->total_profit, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <!-- সিগনেচার সেকশন -->
        <div class="signature-section">
            <div class="signature-line">
                হিসাবরক্ষক / প্রস্তুতকারক
            </div>
            <div class="signature-line">
                স্বত্বাধিকারী / অনুমোদিত স্বাক্ষর
            </div>
        </div>

    </div>

    <script>
        // পেজ লোড হলে স্বয়ংক্রিয় প্রিন্ট ডায়ালগ ওপেন
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 400);
        };
    </script>
</body>
</html>
