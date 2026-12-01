<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Barcode') }} - {{ $product->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+128&family=Hind+Siliguri:wght@600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Hind Siliguri', sans-serif;
            margin: 20px;
            background: #f8fafc;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
        }
        .controls {
            margin-bottom: 20px;
            padding: 10px;
            background: white;
            border-radius: 8px;
            text-align: center;
        }
        .btn {
            background: #059669;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }
        .sheet {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .sticker {
            border: 1px dashed #cbd5e1;
            padding: 10px;
            text-align: center;
            border-radius: 6px;
        }
        .shop-name {
            font-size: 11px;
            font-weight: bold;
            color: #475569;
        }
        .product-name {
            font-size: 12px;
            font-weight: bold;
            margin: 4px 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .barcode {
            font-family: 'Libre Barcode 128', cursive;
            font-size: 40px;
            line-height: 1;
            margin: 4px 0;
        }
        .code-num {
            font-family: monospace;
            font-size: 11px;
            color: #334155;
            letter-spacing: 1px;
        }
        .price {
            font-size: 13px;
            font-weight: bold;
            color: #059669;
            margin-top: 2px;
        }
        @media print {
            .controls { display: none; }
            body { background: white; margin: 0; }
            .sheet { box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="controls">
            <button class="btn" onclick="window.print()">🖨️ {{ __('Print') }} ({{ __('Barcode') }})</button>
        </div>

        <div class="sheet">
            @for($i = 0; $i < 12; $i++)
                <div class="sticker">
                    <div class="shop-name">{{ auth()->user()->business->name }}</div>
                    <div class="product-name" title="{{ $product->name }}">{{ $product->name }}</div>
                    <div class="barcode">{{ $product->barcode }}</div>
                    <div class="code-num">{{ $product->barcode }}</div>
                    <div class="price">{{ __('Selling Price') }}: ৳ {{ number_format($product->selling_price, 2) }}</div>
                </div>
            @endfor
        </div>
    </div>
</body>
</html>
