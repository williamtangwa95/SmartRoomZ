<table border="1">
    <tr style="background:firebrick; color:white;">
        <th colspan="13">STATE HOOD LODGE</th>
    </tr>
    <tr style="background:firebrick; color:white;">
        <th colspan="13">TODAY IN HOUSE GUESTS</th>
    </tr>
    <tr>
        <th>SN</th>
        <th>Name</th>
        <th>Country</th>
        <th>Phone</th>
        <th>Room</th>
        <th>Check In</th>
        <th>Check Out</th>
        <th>Days</th>
        <th>Total</th>
        <th>Advance</th>
        <th>Remain</th>
        <th colspan="2">Signature</th>
    </tr>
    @foreach($bookings as $booking)
        @php
            $guest = $booking->guest;
            $payment = $booking->payment;
            $advSum = $payment ? (float) $payment->advances->sum(fn ($a) => (float) $a->adv_Amount) : 0;
            $remain = max(0, (float) $booking->totalprice - $advSum);
            $currency = $guest?->currency ?? 'TZS.';
        @endphp
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $guest?->full_name }}</td>
            <td>{{ $guest?->country }}</td>
            <td>{{ $guest?->phone }}</td>
            <td>{{ $booking->room?->roomnumber }}</td>
            <td>{{ $booking->checkindate }}</td>
            <td>{{ $booking->checkoutdate }}</td>
            <td>{{ $booking->bookingdays }}</td>
            <td>{{ $currency }}{{ number_format((float) $booking->totalprice) }}</td>
            <td>{{ number_format($advSum) }}</td>
            <td>{{ number_format($remain) }}</td>
            <td colspan="2"></td>
        </tr>
    @endforeach
</table>
<br>
<table border="1">
    <tr style="background:firebrick; color:white;">
        <th colspan="2">Printed on:</th>
        <th>{{ $printDate }}</th>
    </tr>
    <tr style="background:firebrick; color:white;">
        <th colspan="2">Printed by:</th>
        <th>{{ $staff?->full_name }}</th>
    </tr>
    <tr style="background:firebrick; color:white;">
        <th colspan="2">Position:</th>
        <th>{{ $staff?->position }}</th>
    </tr>
</table>
