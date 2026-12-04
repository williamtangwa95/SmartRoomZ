@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
@php
    $guest = $booking->guest;
    $currency = $guest && $guest->isTanzanian() ? 'TZS' : 'USD';
    $currentRate = $booking->room_rate;
    $initials = strtoupper(
        mb_substr((string) $guest?->firstname, 0, 1) .
        mb_substr((string) $guest?->lastname, 0, 1)
    ) ?: 'G';
@endphp

<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-bed"></i>
                <span>Booking #{{ $booking->bookingID }}</span>
                <span>&bull;</span>
                <span>{{ $checked ? 'Step 2: Assign Room' : 'Step 1: Check Availability' }}</span>
            </div>
            <h1 class="dash-hero-title">Guest Confirmation</h1>
            <p class="dash-hero-sub">
                {{ $guest?->full_name }} &bull; {{ $booking->date_in }} &rarr; {{ $booking->date_out }} ({{ $booking->bookingdays }} {{ $booking->bookingdays == 1 ? 'Night' : 'Nights' }})
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" class="btn btn-hero-primary">
                <i class="la la-print"></i> Print Invoice
            </a>
            <a href="{{ route('bookings.index') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Pending Bookings
            </a>
        </div>
    </div>
</div>

<!-- 2-Column Confirmation Workspace -->
<div class="row">
    <!-- Left: Guest & Booking Overview -->
    <div class="col-12 col-lg-5 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title"><i class="la la-user text-primary mr-1"></i> Reservation Details</div>
                <span class="status-pill pending">{{ ucfirst($booking->bookingstatus) }}</span>
            </div>
            <div class="card-body">
                <div class="guest-profile-head">
                    <div class="guest-avatar-lg">{{ $initials }}</div>
                    <div>
                        <h5 class="mb-1 font-weight-bold text-dark">{{ $guest?->full_name }}</h5>
                        <div class="small text-muted">
                            {{ $guest?->phone }}
                            @if($guest?->email)
                                &bull; {{ $guest->email }}
                            @endif
                        </div>
                    </div>
                </div>

                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-calendar-check-o"></i> Check-In</div>
                        <div class="detail-value">{{ $booking->checkindate }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-calendar-times-o"></i> Check-Out</div>
                        <div class="detail-value">{{ $booking->checkoutdate }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-tag"></i> Requested Rate</div>
                        <div class="detail-value">{{ $booking->room?->roomType?->name }} ({{ $currency }}. {{ number_format($currentRate) }})</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-moon-o"></i> Duration</div>
                        <div class="detail-value">{{ $booking->bookingdays }} {{ $booking->bookingdays == 1 ? 'Night' : 'Nights' }}</div>
                    </div>
                    <div class="detail-item full-span">
                        <div class="detail-label"><i class="la la-money"></i> Current Total Amount</div>
                        <div class="detail-value font-weight-bold" style="font-size: 1.1rem; color: #c81e2b;">
                            {{ $currency }}. {{ number_format((float) $booking->totalprice) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right: Interactive Room Check & Confirmation Form -->
    <div class="col-12 col-lg-7 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">
                    <i class="la la-check-square-o text-danger mr-1"></i>
                    {{ $checked ? 'Assign Room & Confirm Booking' : 'Check Room Availability' }}
                </div>
                @if($checked)
                    <span class="status-pill confirm">{{ $availableRooms->count() }} Available</span>
                @else
                    <span class="status-pill advance">Step 1 of 2</span>
                @endif
            </div>
            <div class="card-body">
                @if(! $checked)
                    <form method="POST" action="{{ route('bookings.confirm.show', $booking) }}" class="shl-form">
                        @csrf
                        <div class="form-group">
                            <label for="newrate">Select or Upgrade Room Rate <span class="text-danger">*</span></label>
                            <select id="newrate" name="newrate" class="form-control" required>
                                @foreach($roomTypes as $rt)
                                    @php
                                        $rtPrice = ($guest && $guest->isTanzanian()) ? $rt->pricepernight : $rt->pricepernightForeigner;
                                    @endphp
                                    <option value="{{ $rt->roomtypeID }}" {{ (int) $booking->room?->roomtypeID === (int) $rt->roomtypeID ? 'selected' : '' }}>
                                        {{ $rt->name }} - {{ $currency }}. {{ number_format((float) $rtPrice) }} / night
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted mt-1">
                                If you change the room category here, the total booking price will automatically recalculate for {{ $booking->bookingdays }} night(s).
                            </small>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center pt-3 mt-3 border-top" style="gap: 0.6rem;">
                            <button type="button" id="cancelConfirmBtn" class="btn btn-sm btn-outline-danger">
                                <i class="la la-close"></i> Cancel Booking
                            </button>
                            <button type="submit" class="btn btn-shl-primary">
                                <i class="la la-bed"></i> Room Check
                            </button>
                        </div>
                    </form>
                    <form id="cancel-booking-form" method="POST" action="{{ route('bookings.cancel', $booking) }}" class="d-none">
                        @csrf
                    </form>
                @else
                    @php
                        $committedRate = ($guest && $guest->isTanzanian())
                            ? (float) $selectedRoomType?->pricepernight
                            : (float) $selectedRoomType?->pricepernightForeigner;
                        $recalculatedTotal = $committedRate * (int) $booking->bookingdays;
                    @endphp
                    <form method="POST" action="{{ route('bookings.confirm.store', $booking) }}" class="shl-form">
                        @csrf
                        <input type="hidden" name="newrate2" value="{{ $selectedRoomType?->roomtypeID }}">

                        <div class="row">
                            <div class="col-12 col-sm-6 form-group">
                                <label>Committed Rate</label>
                                <input type="text" class="form-control font-weight-bold" value="{{ $selectedRoomType?->name }} - {{ $currency }}. {{ number_format($committedRate) }}" readonly>
                            </div>
                            <div class="col-12 col-sm-6 form-group">
                                <label>Updated Total ({{ $booking->bookingdays }} Nights)</label>
                                <input type="text" class="form-control font-weight-bold text-danger" value="{{ $currency }}. {{ number_format($recalculatedTotal) }}" readonly>
                            </div>
                            <div class="col-12 col-sm-6 form-group">
                                <label for="roomID">Confirm Room <span class="text-danger">*</span></label>
                                <select id="roomID" name="roomID" class="form-control" required>
                                    <option value="">Select Room</option>
                                    @foreach($availableRooms as $room)
                                        <option value="{{ $room->roomID }}">Room #{{ $room->roomnumber }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 form-group">
                                <label for="bookingstatus">Confirm Booking <span class="text-danger">*</span></label>
                                <select id="bookingstatus" name="bookingstatus" class="form-control" required>
                                    <option value="">Select confirmation</option>
                                    <option value="confirm" selected>confirm</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-end pt-3 mt-2 border-top" style="gap: 0.6rem;">
                            <a href="{{ route('bookings.confirm.show', $booking) }}" class="btn btn-shl-secondary">
                                <i class="la la-exchange"></i> Change Rate
                            </a>
                            <a href="{{ route('bookings.index') }}" class="btn btn-shl-secondary">Back</a>
                            <button type="submit" class="btn btn-shl-primary">
                                <i class="la la-check-circle"></i> Confirm &amp; Proceed to Payment
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('cancelConfirmBtn')?.addEventListener('click', function () {
        Swal.fire({
            title: 'Cancel Booking?',
            text: 'Are you sure you want to cancel the booking for {{ $guest?->full_name }}?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#c81e2b',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Cancel Booking'
        }).then(function (result) {
            if (result.isConfirmed) {
                document.getElementById('cancel-booking-form').submit();
            }
        });
    });
</script>
@endpush
