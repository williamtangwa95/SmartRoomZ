@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
@php
    $booking = $payment->booking;
    $guest = $booking?->guest;
    $currency = $guest?->currency ?? 'TZS.';
    $totalAmount = (float) ($booking?->totalprice ?? $payment->amount);
    $paidPct = $totalAmount > 0 ? min(100, (int) round(($totalPaid / $totalAmount) * 100)) : 0;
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
                <i class="la la-money"></i>
                <span>Booking #{{ $booking?->bookingID }}</span>
                <span>&bull;</span>
                <span>Room #{{ $booking?->room?->roomnumber }} ({{ $booking?->room?->roomType?->name }})</span>
            </div>
            <h1 class="dash-hero-title">Confirm Advance Payment</h1>
            <p class="dash-hero-sub">
                {{ $guest?->full_name }} &bull; Remaining Balance: <strong>{{ $currency }} {{ number_format($remainingAmount) }}</strong>
            </p>
        </div>
        <div class="dash-hero-actions">
            @if($booking)
                <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" class="btn btn-hero-primary">
                    <i class="la la-print"></i> Print Invoice
                </a>
            @endif
            <a href="{{ route('payments.index') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="row">
    <!-- Left: Guest & Balance Summary -->
    <div class="col-12 col-lg-5 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title"><i class="la la-user text-primary mr-1"></i> Balance Overview</div>
                <span class="status-pill {{ $payment->paymentstatus === 'Advance' ? 'advance' : 'waiting' }}">{{ $payment->paymentstatus }}</span>
            </div>
            <div class="card-body">
                <div class="guest-profile-head">
                    <div class="guest-avatar-lg">{{ $initials }}</div>
                    <div>
                        <h5 class="mb-1 font-weight-bold text-dark">{{ $guest?->full_name }}</h5>
                        <div class="small text-muted">{{ $guest?->phone }} &bull; Room #{{ $booking?->room?->roomnumber }}</div>
                    </div>
                </div>

                <div class="rev-strip">
                    <div class="rev-box">
                        <div class="rev-box-label">Total Bill</div>
                        <div class="rev-box-val">{{ $currency }} {{ number_format($totalAmount) }}</div>
                    </div>
                    <div class="rev-box">
                        <div class="rev-box-label">Already Paid</div>
                        <div class="rev-box-val text-success">{{ $currency }} {{ number_format($totalPaid) }}</div>
                    </div>
                </div>

                <div class="metric-bar-group mb-3">
                    <div class="metric-bar-head">
                        <span class="font-weight-bold text-dark">Paid Progress</span>
                        <span class="font-weight-bold text-primary">{{ $paidPct }}%</span>
                    </div>
                    <div class="progress metric-progress">
                        <div class="progress-bar bg-info" role="progressbar" style="width: {{ $paidPct }}%"></div>
                    </div>
                </div>

                <div class="booking-summary-total">
                    <div class="bst-label">Remaining Balance Due</div>
                    <div class="bst-amount">{{ $currency }} {{ number_format($remainingAmount) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right: Advance Installment Form -->
    <div class="col-12 col-lg-7 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title"><i class="la la-credit-card text-danger mr-1"></i> Record Installment</div>
                <span class="status-pill advance">Advance Payment</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('payments.advance.store', $payment) }}" class="shl-form">
                    @csrf
                    <div class="row">
                        <div class="col-12 col-sm-6 form-group">
                            <label for="paymentMode">Payment Mode</label>
                            <select id="paymentMode" name="paymentMode" class="form-control" required>
                                <option value="Advance" selected>Advance Payment</option>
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
                        <div class="col-12 col-sm-6 form-group">
                            <label for="advAmountInput">Advance Amount <span class="text-danger">*</span></label>
                            <input id="advAmountInput" type="text" inputmode="decimal" data-max-amount="{{ $remainingAmount }}"
                                   name="adv_amount" value="{{ old('adv_amount') }}"
                                   class="form-control shl-money-input" placeholder="Max {{ number_format($remainingAmount) }}" autocomplete="off" required>
                            <small id="afterPayPreview" class="form-text text-muted mt-1">
                                Enter up to {{ $currency }} {{ number_format($remainingAmount) }}
                                &bull; <a href="#" id="fillRemainingBtn" style="font-weight:700;">Pay full remaining</a>
                            </small>
                        </div>
                        <div class="col-12 col-sm-6 form-group">
                            <label for="paymentStatus">Confirm Status</label>
                            <select id="paymentStatus" name="paymentStatus" class="form-control" required>
                                <option value="Advance" selected>Advance</option>
                            </select>
                        </div>
                        <div class="col-12 form-group">
                            <label for="remarks">Advance Remarks <span class="text-danger">*</span></label>
                            <textarea id="remarks" name="remarks" class="form-control" rows="2" placeholder="e.g. First installment / Final settlement" required>{{ old('remarks') }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 mt-2 border-top" style="gap: 0.6rem;">
                        <a href="{{ route('payments.index') }}" class="btn btn-shl-secondary">Cancel</a>
                        <button type="submit" class="btn btn-shl-primary">
                            <i class="la la-check-circle"></i> Confirm Advance Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const remaining = {{ $remainingAmount }};
        const currency = @json($currency);
        const input = document.getElementById('advAmountInput');
        const preview = document.getElementById('afterPayPreview');
        const fillBtn = document.getElementById('fillRemainingBtn');

        function updatePreview() {
            const raw = String(input.value || '').replace(/,/g, '');
            const val = parseFloat(raw || '0');
            if (!raw || isNaN(val)) return;
            if (val > remaining) {
                preview.innerHTML = '<span class="text-danger font-weight-bold">Exceeds remaining balance (' + currency + ' ' + remaining.toLocaleString() + ')</span>';
            } else {
                const left = Math.max(0, remaining - val);
                if (left === 0) {
                    preview.innerHTML = '<span class="text-success font-weight-bold"><i class="la la-check-circle"></i> This payment will complete the full balance!</span>';
                } else {
                    preview.innerHTML = 'Balance after this payment: <strong>' + currency + ' ' + left.toLocaleString() + '</strong>';
                }
            }
        }

        input?.addEventListener('input', updatePreview);
        fillBtn?.addEventListener('click', function (e) {
            e.preventDefault();
            input.value = remaining;
            $(input).trigger('input');
            updatePreview();
        });
    })();
</script>
@endpush
