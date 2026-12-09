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
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #f1f5f9;
            color: #0f172a;
            font-family: 'Nunito', Arial, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .shell { max-width: 1120px; margin: 0 auto; padding: 20px 14px 36px; }
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }
        .btn-bar { display: flex; flex-wrap: wrap; gap: 8px; }
        .p-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            cursor: pointer;
        }
        .p-btn-primary { background: #c81e2b; border-color: #c81e2b; color: #ffffff; }
        .sheet {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }
        .sheet-head {
            background: #1e293b;
            color: #ffffff;
            padding: 24px 28px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }
        .sheet-head h1 { margin: 0 0 4px; font-size: 1.4rem; font-weight: 800; color: #ffffff; }
        .sheet-head .meta { font-size: 0.84rem; color: rgba(255, 255, 255, 0.85); }
        .sheet-body { padding: 22px 26px; }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        .kpi-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
        }
        .kpi-box .k { font-size: 0.72rem; text-transform: uppercase; color: #64748b; font-weight: 800; }
        .kpi-box .v { font-size: 1.15rem; font-weight: 800; color: #0f172a; margin-top: 3px; }
        .table-wrap { width: 100%; overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 10px; }
        table { width: 100%; border-collapse: collapse; min-width: 680px; font-size: 0.84rem; }
        th, td { padding: 9px 11px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        thead th { background: #f8fafc; color: #475569; font-size: 0.74rem; text-transform: uppercase; font-weight: 800; }
        tfoot th { background: #f1f5f9; font-weight: 800; }
        .num { text-align: right; white-space: nowrap; }
        .ctr { text-align: center; }
        .sheet-foot {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 14px 26px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
            font-size: 0.8rem;
            color: #475569;
        }
        @media (max-width: 767.98px) {
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sheet-body, .sheet-head, .sheet-foot { padding: 16px; }
        }
        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            body { background: #ffffff; }
            .shell { padding: 0; max-width: 100%; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; border-radius: 4px; }
            .kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)) !important; }
            .table-wrap { overflow: visible; }
        }
    </style>
</head>
<body>
<div class="shell">
    <div class="toolbar">
        <div style="font-weight: 700; color: #475569;">
            <i class="la la-print"></i> Print Preview — {{ $report['title'] }}
        </div>
        <div class="btn-bar">
            <a href="{{ route('reports.index', request()->except('format')) }}" class="p-btn">
                <i class="la la-arrow-left"></i> Back to Reports
            </a>
            <button type="button" class="p-btn p-btn-primary" onclick="window.print()">
                <i class="la la-print"></i> Print Now
            </button>
        </div>
    </div>

    <div class="sheet">
        <div class="sheet-head">
            <div>
                <h1>{{ $hotel?->name ?? 'State Hood Lodge' }} — {{ $report['title'] }}</h1>
                <div class="meta">{{ $report['periodLabel'] }} ({{ $periodMeta['startDate'] }} to {{ $periodMeta['endDate'] }})</div>
            </div>
            <img src="{{ asset('images/logo.png') }}" alt="Logo" style="height: 52px; background: #fff; padding: 4px; border-radius: 8px;">
        </div>

        <div class="sheet-body">
            <div class="kpi-grid">
                @foreach($report['kpis'] as $kpi)
                    <div class="kpi-box">
                        <div class="k">{{ $kpi['label'] }}</div>
                        <div class="v">{{ $kpi['value'] }}</div>
                    </div>
                @endforeach
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            @foreach($report['columns'] as $col)
                                <th>{{ $col }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['rows'] as $row)
                            @if($report['type'] === 'bookings')
                                <tr>
                                    <td class="ctr">{{ $row['sn'] }}</td>
                                    <td><strong>{{ $row['booking_id'] }}</strong></td>
                                    <td>{{ $row['guest'] }}</td>
                                    <td>{{ $row['phone'] }}</td>
                                    <td>{{ $row['room'] }}</td>
                                    <td>{{ $row['check_in'] }}</td>
                                    <td>{{ $row['check_out'] }}</td>
                                    <td class="ctr">{{ $row['days'] }}</td>
                                    <td>{{ $row['booking_status'] }}</td>
                                    <td>{{ $row['payment_status'] }}</td>
                                    <td class="num"><strong>{{ $row['currency'] }} {{ number_format($row['amount']) }}</strong></td>
                                    <td class="num">{{ $row['refund'] > 0 ? $row['currency'].' '.number_format($row['refund']) : '—' }}</td>
                                </tr>
                            @elseif($report['type'] === 'payments')
                                <tr>
                                    <td class="ctr">{{ $row['sn'] }}</td>
                                    <td><strong>{{ $row['payment_id'] }}</strong></td>
                                    <td>{{ $row['guest'] }}</td>
                                    <td>{{ $row['room'] }}</td>
                                    <td>{{ $row['stay_period'] }} <small>({{ $row['days'] }} {{ $row['days'] === 1 ? 'Night' : 'Nights' }})</small></td>
                                    <td>{{ $row['date'] }}</td>
                                    <td>{{ $row['method'] }}</td>
                                    <td>{{ $row['status'] }}</td>
                                    <td>{{ $row['staff'] }}</td>
                                    <td class="num">{{ number_format($row['bill']) }}</td>
                                    <td class="num"><strong>{{ number_format($row['paid']) }}</strong></td>
                                    <td class="num">{{ number_format($row['remain']) }}</td>
                                </tr>
                            @elseif($report['type'] === 'handovers')
                                <tr>
                                    <td class="ctr">{{ $row['sn'] }}</td>
                                    <td><strong>{{ $row['handover_no'] }}</strong></td>
                                    <td>{{ $row['staff'] }}</td>
                                    <td>{{ $row['position'] }}</td>
                                    <td>{{ $row['received_date'] }}</td>
                                    <td>{{ $row['comments'] }}</td>
                                    <td>{{ $row['status'] }}</td>
                                    <td class="num"><strong>{{ number_format($row['amount']) }}</strong></td>
                                </tr>
                            @elseif($report['type'] === 'expenses')
                                <tr>
                                    <td class="ctr">{{ $row['sn'] }}</td>
                                    <td>{{ $row['date'] }}</td>
                                    <td><strong>{{ $row['title'] }}</strong></td>
                                    <td>{{ $row['category'] }}</td>
                                    <td>{{ $row['method'] }}</td>
                                    <td>{{ $row['reference'] }}</td>
                                    <td>{{ $row['staff'] }}</td>
                                    <td>{{ $row['notes'] }}</td>
                                    <td class="num"><strong>{{ number_format($row['amount']) }}</strong></td>
                                </tr>
                            @else
                                <tr>
                                    <td class="ctr">{{ $row['sn'] }}</td>
                                    <td><strong>{{ $row['roomnumber'] }}</strong></td>
                                    <td>{{ $row['category'] }}</td>
                                    <td>{{ $row['status'] }}</td>
                                    <td class="num">{{ number_format($row['local_rate']) }}</td>
                                    <td class="ctr">{{ $row['bookings_count'] }}</td>
                                    <td class="ctr">{{ $row['nights'] }}</td>
                                    <td class="ctr">{{ $row['utilization'] }}%</td>
                                    <td class="num"><strong>{{ number_format($row['revenue']) }}</strong></td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="{{ count($report['columns']) }}" class="ctr">No records found for this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(!empty($report['rows']))
                        <tfoot>
                            @if($report['type'] === 'bookings')
                                <tr>
                                    <th colspan="7" class="num">TOTAL</th>
                                    <th class="ctr">{{ $report['totals']['days'] }}</th>
                                    <th colspan="2"></th>
                                    <th class="num">{{ number_format($report['totals']['amount']) }}</th>
                                    <th class="num">{{ number_format($report['totals']['refund']) }}</th>
                                </tr>
                            @elseif($report['type'] === 'payments')
                                <tr>
                                    <th colspan="9" class="num">TOTAL</th>
                                    <th class="num">{{ number_format($report['totals']['bill']) }}</th>
                                    <th class="num">{{ number_format($report['totals']['paid']) }}</th>
                                    <th class="num">{{ number_format($report['totals']['remain']) }}</th>
                                </tr>
                            @elseif($report['type'] === 'handovers')
                                <tr>
                                    <th colspan="7" class="num">TOTAL</th>
                                    <th class="num">{{ number_format($report['totals']['amount']) }}</th>
                                </tr>
                            @elseif($report['type'] === 'expenses')
                                <tr>
                                    <th colspan="8" class="num">TOTAL</th>
                                    <th class="num">{{ number_format($report['totals']['amount']) }}</th>
                                </tr>
                            @else
                                <tr>
                                    <th colspan="5" class="num">TOTAL</th>
                                    <th class="ctr">{{ $report['totals']['bookings'] }}</th>
                                    <th class="ctr">{{ $report['totals']['nights'] }}</th>
                                    <th></th>
                                    <th class="num">{{ number_format($report['totals']['revenue']) }}</th>
                                </tr>
                            @endif
                        </tfoot>
                    @endif
                </table>
            </div>

            @if($report['type'] === 'bookings' && !empty($report['rows']))
                <div style="display: flex; justify-content: flex-end; margin-top: 14px;">
                    <table style="width: 360px; border-collapse: collapse; font-size: 12px;">
                        <thead>
                            <tr>
                                <th colspan="2" style="background: #1e293b; color: #ffffff; text-align: center; padding: 7px 10px; border: 1px solid #1e293b;">BOOKING CASH SUMMARY</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="padding: 6px 10px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: right;">Sum of Paid</td>
                                <td style="padding: 6px 10px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: right; font-weight: 700;">Tsh. {{ number_format((float) ($report['totals']['paid'] ?? 0)) }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 6px 10px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: right;">Sum of Refund</td>
                                <td style="padding: 6px 10px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: right; font-weight: 700;">Tsh. {{ number_format((float) ($report['totals']['refund'] ?? 0)) }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 6px 10px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: right;">Sum of Cancelled</td>
                                <td style="padding: 6px 10px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: right; font-weight: 700;">Tsh. {{ number_format((float) ($report['totals']['cancelled'] ?? 0)) }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 7px 10px; border: 1px solid #10b981; background: #d1fae5; color: #065f46; text-align: right; font-weight: 700;">Net Cash Amount Paid (Paid - Refund)</td>
                                <td style="padding: 7px 10px; border: 1px solid #10b981; background: #d1fae5; color: #065f46; text-align: right; font-weight: 700;">Tsh. {{ number_format((float) ($report['totals']['net_cash_paid'] ?? 0)) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="sheet-foot">
            <div>Generated By: <strong>{{ $staff?->full_name }}</strong> ({{ $staff?->role?->rolename ?? $staff?->position }})</div>
            <div>Generated On: <strong>{{ $printedAt }}</strong> &bull; SmartRoomZ System &copy; {{ date('Y') }}</div>
        </div>
    </div>
</div>
</body>
</html>
