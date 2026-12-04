<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartRoomZ System</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/smartroomz-logo.svg') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Nunito:400,600,700,800">
    <link rel="stylesheet" href="{{ asset('assets/css/ready.css') }}">
    <style>
        :root {
            --shl-crimson: #c81e2b;
            --shl-crimson-dark: #991b1b;
            --shl-ink: #0f172a;
            --shl-text: #334155;
            --shl-muted: #64748b;
            --shl-border: #e2e8f0;
            --shl-surface: #f1f5f9;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            background: var(--shl-surface);
            color: var(--shl-ink);
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .invoice-shell {
            max-width: 880px;
            margin: 0 auto;
            padding: 24px 16px 40px;
        }

        /* Action Toolbar (screen only) */
        .invoice-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 16px;
        }

        .toolbar-meta {
            font-size: 0.88rem;
            color: var(--shl-muted);
            font-weight: 600;
        }

        .toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .inv-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }

        .inv-btn:hover {
            transform: translateY(-1px);
            text-decoration: none;
        }

        .inv-btn-primary {
            background: var(--shl-crimson);
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(200, 30, 43, 0.25);
        }

        .inv-btn-primary:hover {
            background: var(--shl-crimson-dark);
        }

        .inv-btn-ghost {
            background: #ffffff;
            color: var(--shl-text) !important;
            border-color: var(--shl-border);
        }

        .inv-btn-ghost:hover {
            background: #f8fafc;
        }

        /* Main Invoice Sheet */
        .invoice-card {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid var(--shl-border);
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }

        /* Executive Brand Header */
        .invoice-header {
            background: #1e293b;
            color: #ffffff;
            padding: 28px 32px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
        }

        .brand-block {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            flex: 1 1 300px;
        }

        .brand-logo {
            width: 72px;
            height: 72px;
            border-radius: 12px;
            object-fit: cover;
            background: #ffffff;
            padding: 4px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22);
            flex-shrink: 0;
        }

        .brand-name {
            font-size: 1.35rem;
            font-weight: 800;
            margin: 0 0 2px;
            letter-spacing: 0.02em;
            color: #ffffff;
        }

        .brand-reg {
            font-size: 0.74rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #fecaca;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .brand-contact {
            font-size: 0.82rem;
            color: rgba(255, 255, 255, 0.84);
            line-height: 1.45;
        }

        .invoice-title-block {
            text-align: right;
            flex: 0 0 auto;
        }

        .invoice-word {
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: 0.14em;
            margin: 0;
            line-height: 1.1;
            color: #ffffff;
        }

        .invoice-number {
            font-size: 0.95rem;
            font-weight: 700;
            color: #fecaca;
            margin-top: 4px;
        }

        .invoice-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 10px;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .invoice-status-badge.paid {
            background: #dcfce7;
            color: #166534;
        }

        .invoice-status-badge.advance {
            background: #dbeafe;
            color: #1e40af;
        }

        .invoice-status-badge.unpaid {
            background: #fef3c7;
            color: #92400e;
        }

        /* Body */
        .invoice-body {
            padding: 28px 32px;
        }

        /* Billed To & Stay Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 26px;
        }

        .info-box {
            background: #f8fafc;
            border: 1px solid var(--shl-border);
            border-radius: 10px;
            padding: 16px 18px;
        }

        .info-box-title {
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--shl-muted);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .guest-name-lg {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--shl-ink);
            margin-bottom: 6px;
        }

        .info-line {
            font-size: 0.84rem;
            color: var(--shl-text);
            margin-bottom: 3px;
            word-break: break-word;
        }

        .meta-kv {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 0.84rem;
            padding: 4px 0;
            border-bottom: 1px dashed #e2e8f0;
        }

        .meta-kv:last-child {
            border-bottom: none;
        }

        .meta-k {
            color: var(--shl-muted);
            font-weight: 600;
        }

        .meta-v {
            color: var(--shl-ink);
            font-weight: 700;
            text-align: right;
        }

        /* Charges Table */
        .section-heading {
            font-size: 0.78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--shl-muted);
            margin: 0 0 10px;
        }

        .table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 1px solid var(--shl-border);
            border-radius: 10px;
            margin-bottom: 24px;
        }

        table.inv-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 520px;
        }

        table.inv-table thead th {
            background: #f8fafc;
            color: var(--shl-muted);
            font-size: 0.74rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 11px 14px;
            text-align: left;
            border-bottom: 1px solid var(--shl-border);
        }

        table.inv-table tbody td {
            padding: 14px;
            font-size: 0.88rem;
            color: var(--shl-ink);
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
        }

        table.inv-table tbody tr:last-child td {
            border-bottom: none;
        }

        table.inv-table .num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        table.inv-table .center {
            text-align: center;
        }

        .item-title {
            font-weight: 800;
            color: var(--shl-ink);
            margin-bottom: 2px;
        }

        .item-sub {
            font-size: 0.78rem;
            color: var(--shl-muted);
        }

        /* Bottom Summary Grid */
        .summary-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(0, 0.9fr);
            gap: 20px;
            align-items: start;
        }

        .notes-box {
            background: #f8fafc;
            border: 1px solid var(--shl-border);
            border-radius: 10px;
            padding: 15px 18px;
        }

        .tx-list {
            list-style: none;
            margin: 8px 0 0;
            padding: 0;
        }

        .tx-item {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 0.82rem;
            padding: 6px 0;
            border-bottom: 1px dashed #e2e8f0;
        }

        .tx-item:last-child {
            border-bottom: none;
        }

        .totals-box {
            border: 1px solid var(--shl-border);
            border-radius: 10px;
            overflow: hidden;
            background: #ffffff;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 16px;
            font-size: 0.88rem;
            border-bottom: 1px solid #f1f5f9;
            font-variant-numeric: tabular-nums;
        }

        .total-row .t-label {
            color: var(--shl-muted);
            font-weight: 700;
        }

        .total-row .t-val {
            font-weight: 800;
            color: var(--shl-ink);
        }

        .total-row.paid-row .t-val {
            color: #047857;
        }

        .total-row.balance-row {
            background: #fef2f2;
            border-bottom: none;
            padding: 13px 16px;
        }

        .total-row.balance-row.settled {
            background: #ecfdf5;
        }

        .total-row.balance-row .t-label {
            color: var(--shl-ink);
            font-size: 0.92rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .total-row.balance-row .t-val {
            font-size: 1.12rem;
            color: var(--shl-crimson-dark);
        }

        .total-row.balance-row.settled .t-val {
            color: #047857;
        }

        /* Footer */
        .invoice-footer {
            background: #f8fafc;
            border-top: 1px solid var(--shl-border);
            padding: 18px 32px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            font-size: 0.78rem;
            color: var(--shl-muted);
        }

        .footer-contact {
            text-align: center;
            width: 100%;
            padding-bottom: 10px;
            margin-bottom: 8px;
            border-bottom: 1px solid var(--shl-border);
            color: var(--shl-text);
            font-weight: 600;
        }

        /* Responsive: Small & Medium Devices */
        @media (max-width: 767.98px) {
            .invoice-shell {
                padding: 14px 10px 28px;
            }

            .invoice-header {
                padding: 20px 18px;
            }

            .invoice-title-block {
                text-align: left;
                width: 100%;
                padding-top: 10px;
                border-top: 1px solid rgba(255, 255, 255, 0.16);
            }

            .invoice-body {
                padding: 20px 18px;
            }

            .info-grid,
            .summary-grid {
                grid-template-columns: 1fr;
            }

            .invoice-footer {
                padding: 16px 18px;
            }

            .toolbar-actions {
                width: 100%;
            }

            .toolbar-actions .inv-btn {
                flex: 1 1 auto;
                justify-content: center;
            }
        }

        /* Print Media */
        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            html, body {
                background: #ffffff;
            }

            .invoice-shell {
                padding: 0;
                max-width: 100%;
            }

            .invoice-toolbar {
                display: none !important;
            }

            .invoice-card {
                box-shadow: none;
                border: 1px solid #cbd5e1;
                border-radius: 6px;
            }

            .info-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }

            .summary-grid {
                grid-template-columns: minmax(0, 1.2fr) minmax(0, 0.9fr) !important;
            }

            .table-scroll {
                overflow: visible;
            }
        }
    </style>
</head>
<body>
@php
    $guest = $booking->guest;
    $payment = $booking->payment;
    $advances = $payment?->advances ?? collect();
    $currency = $guest?->currency ?? 'TZS.';
    $roomRate = $booking->room_rate;
    $totalPrice = (float) $booking->totalprice;

    if ($balanceDue <= 0.01 && $totalPrice > 0) {
        $badgeClass = 'paid';
        $badgeText = 'Paid in Full';
    } elseif ($amountPaid > 0) {
        $badgeClass = 'advance';
        $badgeText = 'Partial Advance';
    } else {
        $badgeClass = 'unpaid';
        $badgeText = 'Payment Pending';
    }

    $roomLabel = ($booking->room && $booking->room->roomnumber !== 'Default')
        ? 'Room #'.$booking->room->roomnumber
        : 'Pending Assignment';
@endphp

<div class="invoice-shell">
    <!-- Top Screen Action Bar -->
    <div class="invoice-toolbar">
        <div class="toolbar-meta">
            <i class="la la-file-text-o"></i> Invoice #{{ str_pad((string) $booking->bookingID, 4, '0', STR_PAD_LEFT) }} &bull; {{ $hotel?->name ?? 'State Hood Lodge' }}
        </div>
        <div class="toolbar-actions">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('bookings.index') }}" class="inv-btn inv-btn-ghost">
                <i class="la la-arrow-left"></i> Back
            </a>
            <button type="button" class="inv-btn inv-btn-primary" onclick="window.print()">
                <i class="la la-print"></i> Print / Save PDF
            </button>
        </div>
    </div>

    <div class="invoice-card">
        <!-- Brand Header -->
        <header class="invoice-header">
            <div class="brand-block">
                <img class="brand-logo" src="{{ asset('images/logo.png') }}" alt="{{ $hotel?->name ?? 'State Hood Lodge' }} Logo">
                <div>
                    <h1 class="brand-name">{{ $hotel?->name ?? 'State Hood Lodge' }}</h1>
                    @if($hotel?->hotelRegNo)
                        <div class="brand-reg">{{ $hotel->hotelRegNo }}</div>
                    @endif
                    <div class="brand-contact">
                        {{ $hotel?->address }}<br>
                        {{ $hotel?->phone }} &bull; {{ $hotel?->email }}
                    </div>
                </div>
            </div>

            <div class="invoice-title-block">
                <div class="invoice-word">INVOICE</div>
                <div class="invoice-number">#INV-{{ str_pad((string) $booking->bookingID, 4, '0', STR_PAD_LEFT) }}</div>
                <div class="invoice-status-badge {{ $badgeClass }}">
                    <i class="la {{ $badgeClass === 'paid' ? 'la-check-circle' : 'la-clock-o' }}"></i>
                    {{ $badgeText }}
                </div>
            </div>
        </header>

        <!-- Body -->
        <div class="invoice-body">
            <!-- Billed To & Reservation Meta -->
            <div class="info-grid">
                <div class="info-box">
                    <div class="info-box-title"><i class="la la-user"></i> Billed To</div>
                    <div class="guest-name-lg">{{ $guest?->full_name }}</div>
                    <div class="info-line"><i class="la la-phone text-muted"></i> {{ $guest?->phone }}</div>
                    <div class="info-line"><i class="la la-envelope text-muted"></i> {{ $guest?->email }}</div>
                    <div class="info-line"><i class="la la-map-marker text-muted"></i> {{ $guest?->address }}, {{ $guest?->country }}</div>
                    <div class="info-line"><i class="la la-users text-muted"></i> {{ $guest?->adult_count ?? 1 }} Adult(s), {{ $guest?->children_count ?? 0 }} Child(ren)</div>
                </div>

                <div class="info-box">
                    <div class="info-box-title"><i class="la la-calendar"></i> Reservation Details</div>
                    <div class="meta-kv">
                        <span class="meta-k">Booking Date</span>
                        <span class="meta-v">{{ $guest?->guestDate }}</span>
                    </div>
                    <div class="meta-kv">
                        <span class="meta-k">Room</span>
                        <span class="meta-v">{{ $roomLabel }} ({{ $booking->room?->roomType?->name }})</span>
                    </div>
                    <div class="meta-kv">
                        <span class="meta-k">Check-In</span>
                        <span class="meta-v">{{ $booking->checkindate }}</span>
                    </div>
                    <div class="meta-kv">
                        <span class="meta-k">Check-Out</span>
                        <span class="meta-v">{{ $booking->checkoutdate }}</span>
                    </div>
                    <div class="meta-kv">
                        <span class="meta-k">Duration</span>
                        <span class="meta-v">{{ $booking->bookingdays }} {{ $booking->bookingdays == 1 ? 'Night' : 'Nights' }}</span>
                    </div>
                </div>
            </div>

            <!-- Itemized Charges -->
            <h2 class="section-heading">Accommodation Charges</h2>
            <div class="table-scroll">
                <table class="inv-table">
                    <thead>
                        <tr>
                            <th style="width: 48%;">Description</th>
                            <th class="num" style="width: 20%;">Rate / Night</th>
                            <th class="center" style="width: 12%;">Nights</th>
                            <th class="num" style="width: 20%;">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div class="item-title">{{ $booking->room?->roomType?->name }} Accommodation ({{ $roomLabel }})</div>
                                <div class="item-sub">
                                    Stay period: {{ $booking->date_in }} to {{ $booking->date_out }}
                                    @if($booking->room?->roomType?->description)
                                        &bull; {{ $booking->room->roomType->description }}
                                    @endif
                                </div>
                            </td>
                            <td class="num">{{ $currency }} {{ number_format($roomRate) }}</td>
                            <td class="center">{{ $booking->bookingdays }}</td>
                            <td class="num"><strong>{{ $currency }} {{ number_format($totalPrice) }}</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Payment Notes + Totals -->
            <div class="summary-grid">
                <div class="notes-box">
                    <div class="info-box-title"><i class="la la-credit-card"></i> Payment Information</div>
                    @if($advances->isNotEmpty())
                        <ul class="tx-list">
                            @foreach($advances as $adv)
                                <li class="tx-item">
                                    <span>
                                        <strong>{{ $adv->Adv_PayMethod }}</strong>
                                        <span style="color: var(--shl-muted);">({{ substr((string) $adv->Adv_Date, 0, 10) }})</span>
                                        @if($adv->Adv_Remarks)
                                            <br><small style="color: var(--shl-muted);">{{ $adv->Adv_Remarks }}</small>
                                        @endif
                                    </span>
                                    <span style="font-weight: 800; white-space: nowrap;">{{ $currency }} {{ number_format((float) $adv->adv_Amount) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="info-line">
                            Thank you for choosing <strong>{{ $hotel?->name ?? 'State Hood Lodge' }}</strong>.
                            Standard check-in is at <strong>{{ substr((string) ($hotel?->checkintime ?? '11:00'), 0, 5) }}</strong>
                            and check-out is at <strong>{{ substr((string) ($hotel?->checkouttime ?? '10:00'), 0, 5) }}</strong>.
                        </div>
                        <div class="info-line" style="margin-top: 6px; color: var(--shl-muted);">
                            Accepted methods: Cash, Bank Transfer, Mobile Money.
                        </div>
                    @endif
                </div>

                <div class="totals-box">
                    <div class="total-row">
                        <span class="t-label">Subtotal</span>
                        <span class="t-val">{{ $currency }} {{ number_format($totalPrice) }}</span>
                    </div>
                    <div class="total-row paid-row">
                        <span class="t-label">Amount Paid</span>
                        <span class="t-val">{{ $currency }} {{ number_format($amountPaid) }}</span>
                    </div>
                    <div class="total-row balance-row {{ $balanceDue <= 0.01 ? 'settled' : '' }}">
                        <span class="t-label">Balance Due</span>
                        <span class="t-val">{{ $currency }} {{ number_format($balanceDue) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="invoice-footer">
            <div class="footer-contact">
                Email: {{ $hotel?->email }} &nbsp;|&nbsp; Website: {{ $hotel?->website }} &nbsp;|&nbsp; Phone: {{ $hotel?->phone }}
            </div>
            <div>
                Printed on <strong>{{ $printedDate }}</strong> by <strong>{{ $staff?->full_name }}</strong>
            </div>
            <div>
                {{ $hotel?->name ?? 'State Hood Lodge' }} &copy; {{ date('Y') }}
            </div>
        </footer>
    </div>
</div>
</body>
</html>
