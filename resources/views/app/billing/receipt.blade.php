<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Receipt {{ $receiptNumber }} — {{ setting('brand.name') }}</title>
    <link rel="stylesheet" href="/poppins.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* ---- POS receipt ----
           A thermal-printer look: monospace, light paper, dashed separators and
           a torn bottom edge. The on-screen preview sits on the dark app
           background; the print stylesheet drops the chrome entirely. */

        :root {
            --pos-ink: #16181d;
            --pos-muted: #6b7280;
            --pos-line: #d7d5d0;
        }

        body {
            background: #080808;
        }

        .pos-sheet {
            width: 320px;
            margin: 2rem auto;
            background: #ffffff;
            color: var(--pos-ink);
            font-family: 'DejaVu Sans Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 12px;
            line-height: 1.5;
            padding: 18px 16px 22px;
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.55);
            /* Torn bottom edge, like a receipt torn off the roll. */
            -webkit-mask-image: linear-gradient(#000 0, #000 calc(100% - 8px), transparent 100%);
            mask-image: linear-gradient(#000 0, #000 calc(100% - 8px), transparent 100%);
            position: relative;
        }

        .pos-sheet::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 8px;
            background: repeating-linear-gradient(
                -45deg,
                #ffffff 0 6px,
                transparent 6px 12px
            );
        }

        .pos-center { text-align: center; }

        .pos-logo {
            width: 58px;
            height: 58px;
            object-fit: contain;
            margin: 0 auto 6px;
            display: block;
        }

        .pos-brand {
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .pos-tagline {
            font-size: 10px;
            color: var(--pos-muted);
            margin-top: 2px;
        }

        .pos-title {
            margin-top: 10px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.22em;
            text-transform: uppercase;
        }

        .pos-rule {
            border: 0;
            border-top: 1px dashed var(--pos-line);
            margin: 9px 0;
        }

        .pos-rule-solid {
            border: 0;
            border-top: 1px solid var(--pos-ink);
            margin: 9px 0;
        }

        .pos-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 3px;
        }

        .pos-row dt { color: var(--pos-muted); white-space: nowrap; }
        .pos-row dd { margin: 0; text-align: right; font-weight: 600; word-break: break-word; }

        .pos-item {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 4px;
        }

        .pos-item .name { flex: 1 1 auto; }
        .pos-item .amount { white-space: nowrap; font-weight: 600; }

        .pos-total {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 15px;
            font-weight: 700;
            margin-top: 4px;
        }

        .pos-stamp {
            display: inline-block;
            border: 2px solid #15803d;
            color: #15803d;
            border-radius: 4px;
            padding: 3px 10px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            transform: rotate(-2deg);
        }

        .pos-foot {
            font-size: 10px;
            color: var(--pos-muted);
            line-height: 1.45;
        }

        .pos-barcode {
            display: block;
            width: 100%;
            height: 46px;
            margin: 8px 0 3px;
        }

        .pos-actions {
            width: 320px;
            margin: 0 auto 2.5rem;
            display: flex;
            gap: 8px;
        }

        .pos-actions button,
        .pos-actions a {
            flex: 1;
            justify-content: center;
            cursor: pointer;
        }

        /* ---- print ----
           Only the receipt is printed; the app chrome disappears. */
        @media print {
            body { background: #ffffff; }
            .pos-actions { display: none !important; }
            .pos-sheet {
                width: 80mm;
                margin: 0;
                box-shadow: none;
                padding: 0;
                -webkit-mask-image: none;
                mask-image: none;
            }
            .pos-sheet::after { display: none; }
            .no-print { display: none !important; }
            @page { margin: 6mm; }
        }
    </style>
</head>
<body class="text-white">
    <div class="no-print mx-auto mt-6 px-4 text-center">
        <p class="text-xs text-white/45">
            This is your payment receipt. Use the button below to print or save it as a PDF.
        </p>
    </div>

    <div class="pos-sheet" id="receipt">
        {{-- Header --}}
        <div class="pos-center">
            @php
                // The configured logo is a dark-background wordmark, which is
                // unreadable on the white receipt paper. The mark-only asset
                // is used instead and the name is set as text below it.
                $brandLogo = null;
                $configured = (string) setting('brand.logo');
                $relative = ltrim(parse_url($configured, PHP_URL_PATH) ?: $configured, '/');

                foreach (['images/brand/logo-mark.svg', 'images/brand/logo-mark.png', $relative] as $candidate) {
                    if ($candidate !== '' && file_exists(public_path($candidate))) {
                        $brandLogo = asset($candidate);
                        break;
                    }
                }
            @endphp

            @if($brandLogo)
                <img src="{{ $brandLogo }}" alt="{{ setting('brand.name') }}" class="pos-logo">
            @endif
            <div class="pos-brand">{{ setting('brand.name') }}</div>
            @if(setting('brand.tagline'))
                <div class="pos-tagline">{{ setting('brand.tagline') }}</div>
            @endif
            <div class="pos-title">Payment Receipt</div>
        </div>

        <hr class="pos-rule">

        {{-- Meta --}}
        <dl style="margin: 0">
            <div class="pos-row">
                <dt>Receipt No.</dt>
                <dd>{{ $receiptNumber }}</dd>
            </div>
            <div class="pos-row">
                <dt>Date</dt>
                <dd>{{ $payment->created_at->format('d M Y, h:i A') }}</dd>
            </div>
            <div class="pos-row">
                <dt>Customer</dt>
                <dd>{{ $enrollment->user->name }}</dd>
            </div>
            <div class="pos-row">
                <dt>Email</dt>
                <dd>{{ $enrollment->user->email }}</dd>
            </div>
            <div class="pos-row">
                <dt>Payment ID</dt>
                <dd>#{{ $payment->id }}</dd>
            </div>
        </dl>

        <hr class="pos-rule">

        {{-- Items --}}
        <div class="pos-item">
            <span class="name">{{ $enrollment->course->title }}</span>
            <span class="amount">${{ number_format((float) $payment->amount, 2) }}</span>
        </div>
        <div class="pos-item">
            <span class="name" style="color: var(--pos-muted)">Course access</span>
            <span class="amount" style="color: var(--pos-muted)">Lifetime</span>
        </div>

        <hr class="pos-rule">

        {{-- Totals --}}
        <div class="pos-row">
            <dt>Subtotal</dt>
            <dd>${{ number_format((float) $payment->amount, 2) }}</dd>
        </div>
        <div class="pos-row">
            <dt>Tax</dt>
            <dd>$0.00</dd>
        </div>
        <div class="pos-total">
            <span>TOTAL</span>
            <span>${{ number_format((float) $payment->amount, 2) }} {{ strtoupper($enrollment->course->currency ?: 'USD') }}</span>
        </div>

        <hr class="pos-rule">

        {{-- Payment method --}}
        <dl style="margin: 0">
            <div class="pos-row">
                <dt>Method</dt>
                <dd>{{ ucfirst($payment->method ?: 'Manual') }}</dd>
            </div>
            @if($payment->trx_id)
                <div class="pos-row">
                    <dt>Transaction</dt>
                    <dd>{{ $payment->trx_id }}</dd>
                </div>
            @endif
            @if($payment->sender_number)
                <div class="pos-row">
                    <dt>Sender</dt>
                    <dd>{{ $payment->sender_number }}</dd>
                </div>
            @endif
            <div class="pos-row">
                <dt>Status</dt>
                <dd>PAID</dd>
            </div>
        </dl>

        <hr class="pos-rule">

        {{-- Barcode of the receipt number --}}
        <svg class="pos-barcode" viewBox="0 0 200 46" preserveAspectRatio="none" aria-hidden="true">
            @php
                // A deterministic pseudo-barcode derived from the receipt
                // number, so the same receipt always prints the same bars.
                $seed = crc32($receiptNumber);
                $bars = '';
                $x = 0;
                while ($x < 200) {
                    $seed = ($seed * 1103515245 + 12345) & 0x7fffffff;
                    $w = 1 + ($seed % 3);
                    if ($seed % 2 === 0) {
                        $bars .= '<rect x="'.$x.'" y="0" width="'.$w.'" height="46" fill="#16181d"/>';
                    }
                    $x += $w + 1 + ($seed % 2);
                }
            @endphp
            {!! $bars !!}
        </svg>
        <div class="pos-center pos-foot">{{ $receiptNumber }}</div>

        <hr class="pos-rule">

        <div class="pos-center" style="margin-bottom: 8px">
            <span class="pos-stamp">Paid</span>
        </div>

        <div class="pos-center pos-foot">
            Thank you for your purchase.<br>
            This receipt confirms payment for
            <strong>{{ $enrollment->course->title }}</strong>.<br>
            Keep it for your records.
        </div>
    </div>

    <div class="pos-actions no-print">
        <button type="button" onclick="window.print()" class="btn-gold !px-4 !py-2.5 text-xs">Print / Save PDF</button>
        <a href="{{ route('billing.index') }}" class="btn-ghost !px-4 !py-2.5 text-xs">Back to Billing</a>
    </div>
</body>
</html>
