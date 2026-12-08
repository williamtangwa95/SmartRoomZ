@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
@php
    $guest = $booking->guest;
    $payment = $booking->payment;
    $advances = $payment?->advances ?? collect();
    $currency = $guest?->currency ?? 'TZS.';
    $totalAmount = (float) ($payment?->amount ?? $booking->totalprice ?? 0);
    $totalPaid = (float) $advances->sum(fn ($a) => (float) $a->adv_Amount);
    $remaining = max(0, $totalAmount - $totalPaid);
    $paidPct = $totalAmount > 0 ? min(100, (int) round(($totalPaid / $totalAmount) * 100)) : 0;

    $initials = strtoupper(
        mb_substr((string) $guest?->firstname, 0, 1) .
        mb_substr((string) $guest?->lastname, 0, 1)
    ) ?: 'G';

    $payStatus = $payment?->paymentstatus ?? 'Waiting';
    $statusClass = match (strtolower($payStatus)) {
        'paid' => 'paid',
        'advance' => 'advance',
        'cancelled' => 'cancel',
        default => 'waiting',
    };
@endphp

<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-bed"></i>
                <span>Booking #{{ $booking->bookingID }}</span>
                <span>&bull;</span>
                <span>Room #{{ $booking->room?->roomnumber }} ({{ $booking->room?->roomType?->name }})</span>
            </div>
            <h1 class="dash-hero-title">{{ $guest?->full_name }}</h1>
            <p class="dash-hero-sub">
                Check-in {{ $booking->date_in }} &rarr; Check-out {{ $booking->date_out }}
                &nbsp;&bull;&nbsp; {{ $booking->bookingdays }} {{ $booking->bookingdays == 1 ? 'Night' : 'Nights' }}
                &nbsp;&bull;&nbsp; Payment: <strong>{{ $payStatus }}</strong>
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" class="btn btn-hero-primary">
                <i class="la la-print"></i> Print Invoice
            </a>
            @if($booking->bookingstatus === 'confirm')
                <button type="button" class="btn btn-hero-ghost" data-toggle="modal" data-target="#releaseRoomModal">
                    <i class="la la-sign-out"></i> Release Room
                </button>
            @endif
            @if($payment && $payment->paymentstatus === 'Advance')
                <a href="{{ route('payments.advance.show', $payment) }}" class="btn btn-hero-ghost">
                    <i class="la la-money"></i> Add Payment
                </a>
            @endif
            <a href="{{ route('inhouse.index') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Back to In-House
            </a>
        </div>
    </div>
</div>

@if($booking->bookingstatus === 'released')
    <div class="alert alert-info mb-4" style="border-radius: 12px; border-left: 4px solid #0284c7;">
        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 0.75rem;">
            <div>
                <strong class="text-dark"><i class="la la-check-circle text-info mr-1"></i> Room Released &amp; Available</strong>
                <div class="small text-muted mt-1">
                    <strong>Reason:</strong> {{ $booking->release_reason ?: '—' }}
                </div>
            </div>
            <div class="text-right small text-muted">
                <div><strong>Released By:</strong> {{ $booking->releasedByStaff?->full_name ?? 'System' }}</div>
                <div><strong>Released At:</strong> {{ $booking->released_at ?: '—' }}</div>
                @if((float) ($booking->refund_amount ?? 0) > 0)
                    <div class="text-danger"><strong>Refund Issued:</strong> {{ $currency }} {{ number_format((float) $booking->refund_amount) }} ({{ $booking->refund_method ?: 'Cash' }})</div>
                @endif
            </div>
        </div>
    </div>
@endif

@if(!empty($booking->rescheduled_at))
    <div class="alert alert-warning mb-4" style="border-radius: 12px; border-left: 4px solid #d97706;">
        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 0.75rem;">
            <div>
                <strong class="text-dark"><i class="la la-calendar text-warning mr-1"></i> Booking Rescheduled</strong>
                <div class="small text-muted mt-1">
                    <strong>Reason:</strong> {{ $booking->reschedule_reason ?: '—' }}
                </div>
            </div>
            <div class="text-right small text-muted">
                <div><strong>Rescheduled By:</strong> {{ $booking->rescheduledByStaff?->full_name ?? 'System' }}</div>
                <div><strong>Rescheduled At:</strong> {{ $booking->rescheduled_at }}</div>
                @if($booking->bookingstatus !== 'released' && (float) ($booking->refund_amount ?? 0) > 0)
                    <div class="text-danger"><strong>Refund Issued:</strong> {{ $currency }} {{ number_format((float) $booking->refund_amount) }} ({{ $booking->refund_method ?: 'Cash' }})</div>
                @endif
            </div>
        </div>
    </div>
@endif

@if(!empty($booking->swapped_at))
    <div class="alert alert-info mb-4" style="border-radius: 12px; border-left: 4px solid #0284c7;">
        <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 0.75rem;">
            <div>
                <strong class="text-dark"><i class="la la-exchange text-info mr-1"></i> Room Swapped (#{{ $booking->swappedFromRoom?->roomnumber ?? $booking->swapped_from_room_id }} → #{{ $booking->room?->roomnumber }})</strong>
                <div class="small text-muted mt-1">
                    <strong>Reason:</strong> {{ $booking->swap_reason ?: '—' }}
                </div>
            </div>
            <div class="text-right small text-muted">
                <div><strong>Swapped By:</strong> {{ $booking->swappedByStaff?->full_name ?? 'System' }}</div>
                <div><strong>Swapped At:</strong> {{ $booking->swapped_at }}</div>
            </div>
        </div>
    </div>
@endif

<!-- 4 Clean Summary KPI Cards (No top lines) -->
<div class="row">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-blue">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Assigned Room</div>
                    <h3 class="kpi-value">#{{ $booking->room?->roomnumber }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-hotel"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $booking->room?->roomType?->name }}</span>
                <span class="kpi-pill">{{ $currency }} {{ number_format($booking->room_rate) }}/night</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-indigo">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Stay Duration</div>
                    <h3 class="kpi-value">{{ $booking->bookingdays }} {{ $booking->bookingdays == 1 ? 'Day' : 'Days' }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-calendar"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $guest?->adult_count ?? 1 }} Adult(s), {{ $guest?->children_count ?? 0 }} Child(ren)</span>
                <span class="kpi-pill">In-House</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Amount Paid</div>
                    <h3 class="kpi-value kpi-money">{{ $currency }} {{ number_format($totalPaid) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-check-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Of {{ $currency }} {{ number_format($totalAmount) }}</span>
                <span class="kpi-pill">{{ $paidPct }}% Paid</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card {{ $remaining > 0 ? 'kpi-crimson' : 'kpi-teal' }}">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Balance Remaining</div>
                    <h3 class="kpi-value kpi-money">{{ $currency }} {{ number_format($remaining) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-money"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Status: {{ $payStatus }}</span>
                <span class="kpi-pill">{{ $remaining > 0 ? 'Due' : 'Settled' }}</span>
            </div>
        </div>
    </div>
</div>

<!-- Guest Information & Stay/Billing Details Side-by-Side -->
<div class="row">
    <div class="col-12 col-lg-6 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title"><i class="la la-user text-primary mr-1"></i> Guest Information</div>
                <span class="status-pill advance">{{ $guest?->gender ?? 'Guest' }}</span>
            </div>
            <div class="card-body">
                <div class="guest-profile-head">
                    <div class="guest-avatar-lg">{{ $initials }}</div>
                    <div>
                        <h5 class="mb-1 font-weight-bold text-dark">{{ $guest?->full_name }}</h5>
                        <div class="small text-muted">
                            <i class="la la-globe"></i> {{ $guest?->country }}
                            &bull; {{ $guest && $guest->isTanzanian() ? 'Local Guest' : 'Foreigner' }}
                        </div>
                    </div>
                </div>

                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-phone"></i> Phone</div>
                        <div class="detail-value">
                            <a href="tel:{{ $guest?->phone }}">{{ $guest?->phone ?: '-' }}</a>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-envelope"></i> Email</div>
                        <div class="detail-value">
                            <a href="mailto:{{ $guest?->email }}">{{ $guest?->email ?: '-' }}</a>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-birthday-cake"></i> Date of Birth</div>
                        <div class="detail-value">{{ $guest?->dateofbirth ?: 'Not provided' }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-users"></i> Occupancy</div>
                        <div class="detail-value">{{ $guest?->adult_count ?? 1 }} Adult(s), {{ $guest?->children_count ?? 0 }} Child(ren)</div>
                    </div>
                    <div class="detail-item full-span">
                        <div class="detail-label"><i class="la la-map-marker"></i> Physical Address</div>
                        <div class="detail-value">{{ $guest?->address ?: '-' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title"><i class="la la-suitcase text-danger mr-1"></i> Stay &amp; Billing Overview</div>
                <span class="status-pill {{ $statusClass }}">{{ $payStatus }}</span>
            </div>
            <div class="card-body">
                <div class="detail-grid mb-3">
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-calendar-check-o"></i> Check-In</div>
                        <div class="detail-value">{{ $booking->checkindate }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-calendar-times-o"></i> Check-Out</div>
                        <div class="detail-value">{{ $booking->checkoutdate }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-bed"></i> Room &amp; Category</div>
                        <div class="detail-value">Room #{{ $booking->room?->roomnumber }} ({{ $booking->room?->roomType?->name }})</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-tag"></i> Nightly Rate</div>
                        <div class="detail-value">{{ $currency }} {{ number_format($booking->room_rate) }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-credit-card"></i> Payment Method</div>
                        <div class="detail-value">{{ $payment?->paymentMethod ?: 'Pending' }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-money"></i> Total Bill</div>
                        <div class="detail-value font-weight-bold">{{ $currency }} {{ number_format($totalAmount) }}</div>
                    </div>
                </div>

                <hr class="my-3">
                <div class="metric-bar-group mb-0">
                    <div class="metric-bar-head">
                        <span class="font-weight-bold text-dark">Payment Progress</span>
                        <span class="font-weight-bold {{ $paidPct >= 100 ? 'text-success' : 'text-primary' }}">{{ $paidPct }}%</span>
                    </div>
                    <div class="progress metric-progress">
                        <div class="progress-bar {{ $paidPct >= 100 ? 'bg-success' : 'bg-info' }}"
                             role="progressbar"
                             style="width: {{ $paidPct }}%"
                             aria-valuenow="{{ $paidPct }}"
                             aria-valuemin="0"
                             aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-2 small text-muted">
                        <span>Paid: <strong>{{ $currency }} {{ number_format($totalPaid) }}</strong></span>
                        <span>Remain: <strong>{{ $currency }} {{ number_format($remaining) }}</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Summary / Installments Table -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <div class="card-title">Payment Summary</div>
                    <span class="status-pill advance">{{ $advances->count() }} {{ $advances->count() == 1 ? 'Transaction' : 'Transactions' }}</span>
                </div>
                <div class="action-btn-group">
                    @if($payment && $payment->paymentstatus === 'Advance')
                        <a href="{{ route('payments.advance.show', $payment) }}" class="btn btn-xs btn-primary">
                            <i class="la la-plus"></i> Record Advance
                        </a>
                    @endif
                    <a href="{{ route('inhouse.index') }}" class="btn btn-xs btn-outline-secondary">
                        <i class="la la-arrow-left"></i> Back
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover dash-table mb-0">
                        <thead>
                            <tr>
                                <th>SN</th>
                                <th class="text-right">Amount Paid</th>
                                <th class="text-right">Remain</th>
                                <th>Date</th>
                                <th>Pay Method</th>
                                <th>Remarks</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($advances as $adv)
                                @php
                                    $advClass = strtolower((string) $adv->Adv_Status) === 'full' ? 'paid' : 'advance';
                                @endphp
                                <tr>
                                    <td class="text-muted">{{ $loop->iteration }}</td>
                                    <td class="text-right font-weight-bold text-nowrap">{{ $currency }} {{ number_format((float) $adv->adv_Amount) }}</td>
                                    <td class="text-right text-nowrap">{{ $currency }} {{ number_format((float) $adv->Adv_Remain) }}</td>
                                    <td class="text-nowrap text-muted">{{ $adv->Adv_Date }}</td>
                                    <td><span class="badge badge-light border">{{ $adv->Adv_PayMethod }}</span></td>
                                    <td>{{ $adv->Adv_Remarks }}</td>
                                    <td><span class="status-pill {{ $advClass }}">{{ $adv->Adv_Status }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="la la-info-circle"></i> No payment records available.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($advances->isNotEmpty())
                            <tfoot>
                                <tr style="background: #f8fafc;">
                                    <th class="text-uppercase small text-muted">Total</th>
                                    <th class="text-right text-success text-nowrap">{{ $currency }} {{ number_format($totalPaid) }}</th>
                                    <th class="text-right {{ $remaining > 0 ? 'text-danger' : 'text-muted' }} text-nowrap">{{ $currency }} {{ number_format($remaining) }}</th>
                                    <th colspan="4"></th>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@if($booking->bookingstatus === 'confirm')
<!-- Release Room Modal -->
<div class="modal fade shl-modal" id="releaseRoomModal" tabindex="-1" role="dialog" aria-labelledby="releaseRoomShowModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="shl-modal-head-info">
                    <div class="shl-modal-icon"><i class="la la-sign-out"></i></div>
                    <div>
                        <h5 class="modal-title" id="releaseRoomShowModalLabel">Release Room #{{ $booking->room?->roomnumber }}</h5>
                        <p class="shl-modal-sub">Make this room immediately available for new bookings</p>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('inhouse.release', $booking) }}" class="shl-form">
                @csrf
                <div class="modal-body">
                    <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted">Guest</span>
                            <strong class="text-dark">{{ $guest?->full_name }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted">Room</span>
                            <strong class="text-danger">#{{ $booking->room?->roomnumber }} ({{ $booking->room?->roomType?->name }})</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted">Amount Paid</span>
                            <strong class="text-success">{{ $currency }} {{ number_format($totalPaid) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-1 border-top">
                            <span class="small text-muted">Released By</span>
                            <strong class="text-dark">{{ auth()->user()?->full_name }} ({{ auth()->user()?->role?->rolename ?? auth()->user()?->position }})</strong>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 form-group">
                            <label for="releaseShowRefundInput">Refund Amount <span class="text-muted font-weight-normal text-lowercase">(optional)</span></label>
                            <input id="releaseShowRefundInput" type="text" inputmode="decimal" data-max-paid="{{ $totalPaid }}" name="refund_amount" class="form-control w-100 shl-money-input"
                                   value="0" placeholder="0 if no refund" autocomplete="off">
                            <small class="form-text text-muted">Max refundable: {{ $currency }} {{ number_format($totalPaid) }}</small>
                        </div>
                        <div class="col-12 form-group d-none" id="releaseShowRefundMethodGroup">
                            <label for="releaseShowRefundMethod">Refund Method <span class="text-danger">*</span></label>
                            <select id="releaseShowRefundMethod" name="refund_method" class="form-control w-100">
                                <option value="Cash">Cash</option>
                                <option value="Bank">Bank</option>
                                <option value="Mobile Money">Mobile Money</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="releaseShowReasonInput">Reason for Releasing Room <span class="text-danger">*</span></label>
                        <textarea id="releaseShowReasonInput" name="release_reason" rows="3" class="form-control"
                                  placeholder="e.g. Early check-out, guest changed room, stay completed..." required></textarea>
                        <small class="form-text text-muted">
                            Your name and reason will be recorded on this booking for audit tracking.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-shl-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-shl-primary">
                        <i class="la la-check-circle"></i> Confirm Release
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    $(document).on('input change', '#releaseShowRefundInput', function () {
        const val = parseFloat(String($(this).val() || '0').replace(/,/g, ''));
        const hasRefund = !isNaN(val) && val > 0;
        $('#releaseShowRefundMethodGroup').toggleClass('d-none', !hasRefund);
        $('#releaseShowRefundMethod').prop('required', hasRefund);
    });
</script>
@endpush
