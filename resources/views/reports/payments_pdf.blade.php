<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>General Payment Report</title>
    <style>
        body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; font-size: 10px; color: #222; }
        .header { border-bottom: 2px solid #B22222; padding-bottom: 8px; margin-bottom: 14px; }
        .header h2 { margin: 0 0 4px; color: #B22222; font-size: 15px; }
        .header p { margin: 0; font-size: 10px; color: #444; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #666; padding: 4px 5px; text-align: left; }
        th { background: #B22222; color: #fff; font-weight: bold; font-size: 9.5px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .footer { margin-top: 16px; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>STATE HOOD LODGE GENERAL PAYMENT REPORT</h2>
        <p><strong>{{ $hotel?->name ?? 'State Hood Lodge' }}</strong> | Phone: {{ $hotel?->phone }} | Email: {{ $hotel?->email }} | {{ $hotel?->address }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>SN</th>
                <th>Guest</th>
                <th>Country</th>
                <th>Phone</th>
                <th>Room</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th class="text-center">Days</th>
                <th>Progress</th>
                <th>Method</th>
                <th class="text-right">Total</th>
                <th class="text-right">Advance</th>
                <th class="text-right">Remain</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $payment)
                @php
                    $booking = $payment->booking;
                    $guest = $booking?->guest;
                    $totalAdvance = (float) $payment->advances->sum(fn ($a) => (float) $a->adv_Amount);
                    $totalRemain = max(0, (float) $payment->amount - $totalAdvance);
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $guest?->full_name }}</td>
                    <td>{{ $guest?->country }}</td>
                    <td>{{ $guest?->phone }}</td>
                    <td>{{ $booking?->room?->roomnumber }}</td>
                    <td>{{ $booking?->date_in }}</td>
                    <td>{{ $booking?->date_out }}</td>
                    <td class="text-center">{{ $booking?->bookingdays }}</td>
                    <td>{{ $payment->paymentstatus }}</td>
                    <td>{{ $payment->paymentMethod }}</td>
                    <td class="text-right">{{ number_format((float) $booking?->totalprice) }}</td>
                    <td class="text-right">{{ number_format($totalAdvance) }}</td>
                    <td class="text-right">{{ number_format($totalRemain) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="text-center">No payment records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p><strong>Printed By:</strong> {{ $staffName }}<br>
        <strong>Printed On:</strong> {{ $printedAt }}</p>
    </div>
</body>
</html>
