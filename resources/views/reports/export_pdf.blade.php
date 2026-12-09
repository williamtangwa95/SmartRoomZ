<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }} - SmartRoomZ System</title>
    <style>
        body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; font-size: 10px; color: #1e293b; }
        .header { border-bottom: 2px solid #991b1b; padding-bottom: 10px; margin-bottom: 14px; }
        .header h2 { margin: 0 0 4px; color: #991b1b; font-size: 16px; text-transform: uppercase; }
        .header .sub { margin: 0 0 4px; font-size: 11px; font-weight: bold; color: #0f172a; }
        .header .meta { margin: 0; font-size: 9.5px; color: #475569; }
        table.kpi-strip { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 14px; }
        table.kpi-strip td { background: #f8fafc; border: 1px solid #cbd5e1; padding: 7px 10px; width: 25%; }
        .kpi-k { font-size: 8.5px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .kpi-v { font-size: 13px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        table.data th { background: #991b1b; color: #ffffff; font-weight: bold; font-size: 9px; text-transform: uppercase; }
        table.data tbody tr:nth-child(even) { background: #f8fafc; }
        table.data tfoot th { background: #f1f5f9; color: #0f172a; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer { margin-top: 16px; font-size: 9.5px; color: #334155; border-top: 1px solid #cbd5e1; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $hotel?->name ?? 'State Hood Lodge' }} — {{ $report['title'] }}</h2>
        <div class="sub">{{ $report['periodLabel'] }} ({{ $periodMeta['startDate'] }} to {{ $periodMeta['endDate'] }})</div>
        <div class="meta">
            {{ $hotel?->address }} | Phone: {{ $hotel?->phone }} | Email: {{ $hotel?->email }}
        </div>
    </div>

    <table class="kpi-strip">
        <tr>
            @foreach($report['kpis'] as $kpi)
                <td>
                    <div class="kpi-k">{{ $kpi['label'] }}</div>
                    <div class="kpi-v">{{ $kpi['value'] }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    <table class="data">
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
                        <td class="text-center">{{ $row['sn'] }}</td>
                        <td>{{ $row['booking_id'] }}</td>
                        <td>{{ $row['guest'] }}</td>
                        <td>{{ $row['phone'] }}</td>
                        <td>{{ $row['room'] }}</td>
                        <td>{{ $row['check_in'] }}</td>
                        <td>{{ $row['check_out'] }}</td>
                        <td class="text-center">{{ $row['days'] }}</td>
                        <td>{{ $row['booking_status'] }}</td>
                        <td>{{ $row['payment_status'] }}</td>
                        <td class="text-right">{{ $row['currency'] }} {{ number_format($row['amount']) }}</td>
                        <td class="text-right">{{ $row['refund'] > 0 ? $row['currency'].' '.number_format($row['refund']) : '—' }}</td>
                    </tr>
                @elseif($report['type'] === 'payments')
                    <tr>
                        <td class="text-center">{{ $row['sn'] }}</td>
                        <td>{{ $row['payment_id'] }}</td>
                        <td>{{ $row['guest'] }}</td>
                        <td>{{ $row['room'] }}</td>
                        <td>{{ $row['stay_period'] }} ({{ $row['days'] }} {{ $row['days'] === 1 ? 'Night' : 'Nights' }})</td>
                        <td>{{ $row['date'] }}</td>
                        <td>{{ $row['method'] }}</td>
                        <td>{{ $row['status'] }}</td>
                        <td>{{ $row['staff'] }}</td>
                        <td class="text-right">{{ number_format($row['bill']) }}</td>
                        <td class="text-right">{{ number_format($row['paid']) }}</td>
                        <td class="text-right">{{ number_format($row['remain']) }}</td>
                    </tr>
                @elseif($report['type'] === 'handovers')
                    <tr>
                        <td class="text-center">{{ $row['sn'] }}</td>
                        <td>{{ $row['handover_no'] }}</td>
                        <td>{{ $row['staff'] }}</td>
                        <td>{{ $row['position'] }}</td>
                        <td>{{ $row['received_date'] }}</td>
                        <td>{{ $row['comments'] }}</td>
                        <td>{{ $row['status'] }}</td>
                        <td class="text-right">{{ number_format($row['amount']) }}</td>
                    </tr>
                @elseif($report['type'] === 'expenses')
                    <tr>
                        <td class="text-center">{{ $row['sn'] }}</td>
                        <td>{{ $row['date'] }}</td>
                        <td>{{ $row['title'] }}</td>
                        <td>{{ $row['category'] }}</td>
                        <td>{{ $row['method'] }}</td>
                        <td>{{ $row['reference'] }}</td>
                        <td>{{ $row['staff'] }}</td>
                        <td>{{ $row['notes'] }}</td>
                        <td class="text-right">{{ number_format($row['amount']) }}</td>
                    </tr>
                @else
                    <tr>
                        <td class="text-center">{{ $row['sn'] }}</td>
                        <td>{{ $row['roomnumber'] }}</td>
                        <td>{{ $row['category'] }}</td>
                        <td>{{ $row['status'] }}</td>
                        <td class="text-right">{{ number_format($row['local_rate']) }}</td>
                        <td class="text-center">{{ $row['bookings_count'] }}</td>
                        <td class="text-center">{{ $row['nights'] }}</td>
                        <td class="text-center">{{ $row['utilization'] }}%</td>
                        <td class="text-right">{{ number_format($row['revenue']) }}</td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="{{ count($report['columns']) }}" class="text-center">No records found for this report period.</td>
                </tr>
            @endforelse
        </tbody>
        @if(!empty($report['rows']))
            <tfoot>
                @if($report['type'] === 'bookings')
                    <tr>
                        <th colspan="7" class="text-right">TOTAL</th>
                        <th class="text-center">{{ $report['totals']['days'] }}</th>
                        <th colspan="2"></th>
                        <th class="text-right">{{ number_format($report['totals']['amount']) }}</th>
                        <th class="text-right">{{ number_format($report['totals']['refund']) }}</th>
                    </tr>
                @elseif($report['type'] === 'payments')
                    <tr>
                        <th colspan="9" class="text-right">TOTAL</th>
                        <th class="text-right">{{ number_format($report['totals']['bill']) }}</th>
                        <th class="text-right">{{ number_format($report['totals']['paid']) }}</th>
                        <th class="text-right">{{ number_format($report['totals']['remain']) }}</th>
                    </tr>
                @elseif($report['type'] === 'handovers')
                    <tr>
                        <th colspan="7" class="text-right">TOTAL</th>
                        <th class="text-right">{{ number_format($report['totals']['amount']) }}</th>
                    </tr>
                @elseif($report['type'] === 'expenses')
                    <tr>
                        <th colspan="8" class="text-right">TOTAL</th>
                        <th class="text-right">{{ number_format($report['totals']['amount']) }}</th>
                    </tr>
                @else
                    <tr>
                        <th colspan="5" class="text-right">TOTAL</th>
                        <th class="text-center">{{ $report['totals']['bookings'] }}</th>
                        <th class="text-center">{{ $report['totals']['nights'] }}</th>
                        <th></th>
                        <th class="text-right">{{ number_format($report['totals']['revenue']) }}</th>
                    </tr>
                @endif
            </tfoot>
        @endif
    </table>

    @if($report['type'] === 'bookings' && !empty($report['rows']))
        <table style="width: 340px; margin-left: auto; margin-top: 12px; border-collapse: collapse; font-size: 9px;">
            <thead>
                <tr>
                    <th colspan="2" style="background: #1e293b; color: #ffffff; text-align: center; padding: 5px 8px; border: 1px solid #1e293b;">BOOKING CASH SUMMARY</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="padding: 4px 8px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: right;">Sum of Paid</td>
                    <td style="padding: 4px 8px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: right; font-weight: bold;">Tsh. {{ number_format((float) ($report['totals']['paid'] ?? 0)) }}</td>
                </tr>
                <tr>
                    <td style="padding: 4px 8px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: right;">Sum of Refund</td>
                    <td style="padding: 4px 8px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: right; font-weight: bold;">Tsh. {{ number_format((float) ($report['totals']['refund'] ?? 0)) }}</td>
                </tr>
                <tr>
                    <td style="padding: 4px 8px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: right;">Sum of Cancelled</td>
                    <td style="padding: 4px 8px; border: 1px solid #cbd5e1; background: #f8fafc; text-align: right; font-weight: bold;">Tsh. {{ number_format((float) ($report['totals']['cancelled'] ?? 0)) }}</td>
                </tr>
                <tr>
                    <td style="padding: 5px 8px; border: 1px solid #10b981; background: #d1fae5; color: #065f46; text-align: right; font-weight: bold;">Net Cash Amount Paid (Paid - Refund)</td>
                    <td style="padding: 5px 8px; border: 1px solid #10b981; background: #d1fae5; color: #065f46; text-align: right; font-weight: bold;">Tsh. {{ number_format((float) ($report['totals']['net_cash_paid'] ?? 0)) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="footer">
        <strong>Generated By:</strong> {{ $staff?->full_name }} ({{ $staff?->role?->rolename ?? $staff?->position }}) &nbsp;|&nbsp;
        <strong>Generated On:</strong> {{ $printedAt }} &nbsp;|&nbsp;
        SmartRoomZ System &copy; {{ date('Y') }}
    </div>
</body>
</html>
