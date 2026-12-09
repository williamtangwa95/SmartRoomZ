<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Inhouse Report</title>
    <style>
        body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; font-size: 11px; color: #222; }
        .header { border-bottom: 2px solid #B22222; padding-bottom: 8px; margin-bottom: 14px; }
        .header h2 { margin: 0 0 4px; color: #B22222; font-size: 16px; }
        .header p { margin: 0; font-size: 10px; color: #444; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #666; padding: 5px 6px; text-align: left; }
        th { background: #B22222; color: #fff; font-weight: bold; font-size: 10px; }
        .text-center { text-align: center; }
        .footer { margin-top: 16px; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>STATE HOOD LODGE INHOUSE REPORT ({{ $reportDate }})</h2>
        <p><strong>{{ $hotel?->name ?? 'State Hood Lodge' }}</strong> | Phone: {{ $hotel?->phone }} | Email: {{ $hotel?->email }} | {{ $hotel?->address }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>SN</th>
                <th>Guest</th>
                <th>Gender</th>
                <th>Country</th>
                <th>Phone</th>
                <th>Room</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th class="text-center">Days</th>
                <th class="text-center">Adult</th>
                <th class="text-center">Child</th>
            </tr>
        </thead>
        <tbody>
            @forelse($bookings as $booking)
                @php $guest = $booking->guest; @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $guest?->full_name }}</td>
                    <td>{{ $guest?->gender }}</td>
                    <td>{{ $guest?->country }}</td>
                    <td>{{ $guest?->phone }}</td>
                    <td>{{ $booking->room?->roomnumber }}</td>
                    <td>{{ $booking->date_in }}</td>
                    <td>{{ $booking->date_out }}</td>
                    <td class="text-center">{{ $booking->bookingdays }}</td>
                    <td class="text-center">{{ $guest?->adult_count }}</td>
                    <td class="text-center">{{ $guest?->children_count }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center">No in-house guests found for today.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p><strong>Printed By:</strong> {{ $staffName }}<br>
        <strong>Printed On:</strong> {{ $printedAt }}<br><br>
        <strong>Signature:</strong> _______________________________</p>
    </div>
</body>
</html>
