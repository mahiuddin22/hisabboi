<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Invoice') }} #{{ $sale->invoice_no }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        @page {
            size: 80mm auto;
            margin: 2mm 3mm 4mm 3mm;
        }

        body {
            font-family: 'Hind Siliguri', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: #000;
            background-color: #f1f5f9;
            font-size: 11px;
            line-height: 1.35;
            padding: 20px 10px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .receipt-wrapper {
            width: 74mm;
            max-width: 100%;
            margin: 0 auto;
            background: #ffffff;
            padding: 4mm 3mm;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border-radius: 6px;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .font-semibold { font-weight: 600; }

        .dashed-divider {
            border-top: 1px dashed #000;
            margin: 5px 0;
            width: 100%;
        }

        .double-divider {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 3px 0;
            margin: 5px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-table td {
            padding: 1.5px 0;
            vertical-align: top;
            font-size: 10.5px;
        }

        .items-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin: 4px 0;
        }

        .items-table th {
            padding: 4px 1px;
            font-weight: 700;
            font-size: 10.5px;
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
        }

        .items-table td {
            padding: 3px 1px;
            font-size: 10.5px;
            word-break: break-word;
            overflow-wrap: break-word;
        }

        .items-table tbody tr:not(:last-child) td {
            border-bottom: 1px dotted #e2e8f0;
        }

        .summary-table td {
            padding: 1.5px 0;
            font-size: 11px;
        }

        .total-row td {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 0;
        }

        .no-print-bar {
            width: 74mm;
            max-width: 100%;
            margin: 0 auto 12px auto;
            display: flex;
            gap: 8px;
        }

        .btn-print {
            flex: 1;
            background: #059669;
            color: #ffffff;
            padding: 8px 14px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 12px;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(5, 150, 105, 0.2);
        }

        .btn-print:hover {
            background: #047857;
        }

        .btn-close {
            background: #e2e8f0;
            color: #334155;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 12px;
            cursor: pointer;
        }

        .btn-close:hover {
            background: #cbd5e1;
        }

        @media print {
            @page {
                size: 80mm auto;
                margin: 2mm 3mm 4mm 3mm;
            }

            body {
                background: transparent !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }

            .receipt-wrapper {
                width: 100% !important;
                max-width: 72mm !important;
                margin: 0 auto !important;
                padding: 1mm 1mm !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                border: none !important;
            }

            .no-print {
                display: none !important;
            }

            .items-table tbody tr:not(:last-child) td {
                border-bottom: 1px dotted #888;
            }
        }
    </style>
</head>
<body>

    <!-- অন-স্ক্রিন প্রিন্ট ও ব্যাক অ্যাকশন বার -->
    <div class="no-print no-print-bar">
        <button class="btn-print" onclick="window.print()">
            🖨️ {{ __('Print Receipt') }}
        </button>
        <button class="btn-close" onclick="window.close()" title="{{ __('Close') }}">
            ✕
        </button>
    </div>

    <!-- মূল রসিদ কন্টেইনার -->
    <div class="receipt-wrapper">

        <!-- দোকান তথ্য ও হেডার -->
        <div class="text-center">
            <h2 style="font-size: 15px; font-weight: 700; line-height: 1.25; margin-bottom: 2px;">
                {{ $sale->business->name }}
            </h2>
            @if($sale->business->address)
                <p style="font-size: 10px; margin: 1px 0;">{{ $sale->business->address }}</p>
            @endif
            @if($sale->business->phone)
                <p style="font-size: 10px; margin: 1px 0;">{{ __('Phone') }}: {{ $sale->business->phone }}</p>
            @endif
        </div>

        <div class="dashed-divider"></div>

        <!-- ইনভয়েস ও ক্রেতার তথ্য -->
        <table class="meta-table">
            <tr>
                <td style="width: 55%;"><strong>{{ __('Invoice No') }}:</strong> {{ $sale->invoice_no }}</td>
                <td style="width: 45%; text-align: right;"><strong>{{ __('Date') }}:</strong> {{ $sale->date->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td><strong>{{ __('Customer') }}:</strong> {{ $sale->customer->name ?? __('Walk-in Customer') }}</td>
                <td style="text-align: right;"><strong>{{ __('Time') }}:</strong> {{ $sale->created_at->format('h:i A') }}</td>
            </tr>
            @if($sale->customer && $sale->customer->phone && $sale->customer->phone !== 'N/A')
                <tr>
                    <td colspan="2"><strong>{{ __('Phone') }}:</strong> {{ $sale->customer->phone }}</td>
                </tr>
            @endif
            <tr>
                <td colspan="2"><strong>{{ __('Billed By') }}:</strong> {{ $sale->user->name ?? 'Admin' }}</td>
            </tr>
        </table>

        <!-- আইটেম ও প্রোডাক্টের টেবিল -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 44%; text-align: left;">{{ __('Description') }}</th>
                    <th style="width: 16%; text-align: center;">{{ __('Qty') }}</th>
                    <th style="width: 18%; text-align: right;">{{ __('Price') }}</th>
                    <th style="width: 22%; text-align: right;">{{ __('Total') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $item)
                    <tr>
                        <td style="text-align: left; line-height: 1.25;">
                            {{ $item->product->name ?? 'Product' }}
                        </td>
                        <td style="text-align: center; vertical-align: top;">
                            {{ (float) $item->quantity }}
                        </td>
                        <td style="text-align: right; vertical-align: top;">
                            {{ number_format($item->unit_price, 0) }}
                        </td>
                        <td style="text-align: right; vertical-align: top; font-weight: 600;">
                            {{ number_format($item->subtotal, 0) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="dashed-divider"></div>

        <!-- বিলিং হিসাব ও সামারি -->
        <table class="summary-table">
            <tr>
                <td>{{ __('Subtotal') }}:</td>
                <td class="text-right font-semibold">
                    {{ $sale->business->currency }} {{ number_format($sale->subtotal, 2) }}
                </td>
            </tr>

            @if($sale->discount > 0)
                <tr>
                    <td>{{ __('Discount') }}:</td>
                    <td class="text-right font-semibold">
                        - {{ $sale->business->currency }} {{ number_format($sale->discount, 2) }}
                    </td>
                </tr>
            @endif

            <tr class="total-row">
                <td>{{ __('Grand Total') }}:</td>
                <td class="text-right">
                    {{ $sale->business->currency }} {{ number_format($sale->grand_total, 2) }}
                </td>
            </tr>

            <tr>
                <td style="padding-top: 3px;">{{ __('Paid Amount') }}:</td>
                <td class="text-right font-semibold" style="padding-top: 3px;">
                    {{ $sale->business->currency }} {{ number_format($sale->paid_amount, 2) }}
                </td>
            </tr>

            @if($sale->due_amount > 0)
                <tr style="color: #b91c1c; font-weight: bold;">
                    <td>{{ __('Due Amount') }}:</td>
                    <td class="text-right">
                        {{ $sale->business->currency }} {{ number_format($sale->due_amount, 2) }}
                    </td>
                </tr>
            @endif

            @if($sale->paid_amount > $sale->grand_total)
                <tr style="color: #047857; font-weight: 600;">
                    <td>{{ __('Change Amount') }}:</td>
                    <td class="text-right">
                        {{ $sale->business->currency }} {{ number_format($sale->paid_amount - $sale->grand_total, 2) }}
                    </td>
                </tr>
            @endif
        </table>

        <!-- কাস্টমার বকেয়া নোটিশ -->
        @if($sale->customer && $sale->customer->total_due > 0)
            <div style="margin-top: 5px; padding: 3px 5px; border: 1px dashed #b45309; background: #fffbeb; font-size: 10px; text-align: center; border-radius: 3px;">
                <strong>{{ __('Total Due') }}: {{ $sale->business->currency }} {{ number_format($sale->customer->total_due, 2) }}</strong>
            </div>
        @endif

        <div class="dashed-divider" style="margin-top: 6px;"></div>

        <!-- ফুটার বার্তা -->
        <div class="text-center" style="font-size: 9.5px; color: #333; margin-top: 4px;">
            <p style="margin: 1px 0; font-weight: 500;">
                {{ $sale->business->invoice_footer ?? 'আমাদের সাথে কেনাকাটা করার জন্য ধন্যবাদ!' }}
            </p>
            <p style="margin: 1px 0; font-size: 8.5px; color: #666;">Software by HisabBoi (হিসাববই)</p>
        </div>

    </div>

    <script>
        // রসিদ পেজ খুললে স্বয়ংক্রিয় প্রিন্ট ডায়ালগ ওপেন হবে
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 300);
        };
    </script>
</body>
</html>
