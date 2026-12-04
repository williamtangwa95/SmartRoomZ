@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
@php
    $booking = $payment->booking;
    $guest = $booking?->guest;
    $currency = $guest?->currency ?? 'TZS.';
    $totalAmount = (float) ($booking?->totalprice ?? $payment->amount);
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
                <i class="la la-check-circle"></i>
                <span>Booking #{{ $booking?->bookingID }}</span>
                <span>&bull;</span>
                <span>Room #{{ $booking?->room?->roomnumber }} ({{ $booking?->room?->roomType?->name }})</span>
            </div>
            <h1 class="dash-hero-title">Full Payment Confirmation</h1>
            <p class="dash-hero-sub">
                {{ $guest?->full_name }} &bull; Total Payable: <strong>{{ $currency }} {{ number_format($totalAmount) }}</strong>
            </p>
        </div>
        <div class="dash-hero-actions">
            @if($booking)
                <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" class="btn btn-hero-primary">
                    <i class="la la-print"></i> Print Invoice
                </a>
            @endif
            <a href="{{ route('payments.confirm') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="row">
    <!-- Left: Guest & Stay Summary -->
    <div class="col-12 col-lg-5 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title"><i class="la la-user text-primary mr-1"></i> Booking Summary</div>
                <span class="status-pill waiting">{{ $payment->paymentstatus }}</span>
            </div>
            <div class="card-body">
                <div class="guest-profile-head">
                    <div class="guest-avatar-lg">{{ $initials }}</div>
                    <div>
                        <h5 class="mb-1 font-weight-bold text-dark">{{ $guest?->full_name }}</h5>
                        <div class="small text-muted">{{ $guest?->phone }} &bull; {{ $guest?->country }}</div>
                    </div>
                </div>

                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-bed"></i> Room</div>
                        <div class="detail-value">#{{ $booking?->room?->roomnumber }} ({{ $booking?->room?->roomType?->name }})</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-moon-o"></i> Duration</div>
                        <div class="detail-value">{{ $booking?->bookingdays }} {{ ($booking?->bookingdays ?? 1) == 1 ? 'Night' : 'Nights' }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-calendar-check-o"></i> Check-In</div>
                        <div class="detail-value">{{ $booking?->checkindate }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-calendar-times-o"></i> Check-Out</div>
                        <div class="detail-value">{{ $booking?->checkoutdate }}</div>
                    </div>
                </div>

                <div class="booking-summary-total mt-3">
                    <div class="bst-label">Full Payment Amount</div>
                    <div class="bst-amount">{{ $currency }} {{ number_format($totalAmount) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right: Full Payment Form -->
    <div class="col-12 col-lg-7 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title"><i class="la la-credit-card text-danger mr-1"></i> Record Full Payment</div>
                <span class="status-pill confirm">Single Settlement</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('payments.full.store', $payment) }}" class="shl-form">
                    @csrf
                    <div class="row">
                        <div class="col-12 col-sm-6 form-group">
                            <label for="paymentMode">Payment Mode</label>
                            <select id="paymentMode" name="paymentMode" class="form-control" required>
                                <option value="Full" selected>Full Payment</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 form-group">
                            <label for="paymentMethod">Payment Method <span class="text-danger">*</span></label>
                            <select id="paymentMethod" name="paymentMethod" class="form-control" required>
                                <option value="">Select Payment Method</option>
                                @foreach($methods as $method)
                                    <option value="{{ $method }}" {{ old('paymentMethod') === $method ? 'selected' : '' }}>{{ $method }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 form-group">
                            <label for="paymentStatus">Confirm Payment Status <span class="text-danger">*</span></label>
                            <select id="paymentStatus" name="paymentStatus" class="form-control" required>
                                <option value="">Confirm Payment</option>
                                <option value="Paid" selected>Paid</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 mt-2 border-top" style="gap: 0.6rem;">
                        <a href="{{ route('payments.confirm') }}" class="btn btn-shl-secondary">Cancel</a>
                        <button type="submit" class="btn btn-shl-primary">
                            <i class="la la-check-circle"></i> Confirm Full Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
