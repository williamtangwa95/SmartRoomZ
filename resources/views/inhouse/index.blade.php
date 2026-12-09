@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-users"></i>
                <span>{{ $todayLabel }}</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'State Hood Lodge' }}</span>
            </div>
            <h1 class="dash-hero-title">In-House Guests</h1>
            <p class="dash-hero-sub">
                Currently checked-in guests, assigned rooms, payment status, and instant PDF or Excel reports.
            </p>
        </div>
        <div class="dash-hero-actions d-flex align-items-center" style="gap: 0.5rem;">
            <form method="POST" action="{{ route('reports.inhouse.pdf') }}" class="d-inline-flex m-0 align-items-center">
                @csrf
                <button type="submit" class="btn btn-hero-primary">
                    <i class="la la-file-pdf-o"></i> Download PDF
                </button>
            </form>
            <a href="{{ route('reports.inhouse.excel') }}" class="btn btn-hero-ghost">
                <i class="la la-file-excel-o"></i> Export Excel
            </a>
            <a href="{{ route('lodge.status') }}" class="btn btn-hero-ghost">
                <i class="la la-bar-chart-o"></i> Vacancies
            </a>
        </div>
    </div>
</div>

<!-- 4 Clean Summary KPI Cards (No top lines) -->
<div class="row">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-blue">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Active Stays</div>
                    <h3 class="kpi-value">{{ $totalInhouse }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-bed"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Occupied rooms today</span>
                <span class="kpi-pill">In-House</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-indigo">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Total Occupants</div>
                    <h3 class="kpi-value">{{ $totalOccupants }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-users"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $totalAdults }} Adult(s), {{ $totalChildren }} Child(ren)</span>
                <span class="kpi-pill">Guests</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Fully Paid</div>
                    <h3 class="kpi-value">{{ $paidCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-check-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Settled in-house stays</span>
                <span class="kpi-pill">Paid</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-amber">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Advance Payment</div>
                    <h3 class="kpi-value">{{ $advanceCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-money"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Remaining balance open</span>
                <span class="kpi-pill">Advance</span>
            </div>
        </div>
    </div>
</div>

<!-- In-House Directory Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <div class="card-title">Current In-House Guests</div>
                    <span class="status-pill confirm">{{ $totalInhouse }} Active</span>
                </div>
                <div class="action-btn-group">
                    <a href="{{ route('guests.create') }}" class="btn btn-xs btn-primary">
                        <i class="la la-user-plus"></i> Register Guest
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if($bookings->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="la la-users" style="font-size: 2.5rem; opacity: 0.45;"></i>
                        <p class="mt-2 mb-3 font-weight-bold">No guests are currently checked in today.</p>
                        <a href="{{ route('guests.create') }}" class="btn btn-xs btn-primary">
                            <i class="la la-user-plus"></i> Register New Guest
                        </a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover dash-table mt-1 mb-0" id="dataTables-example">
                            <thead>
                                <tr>
                                    <th>SN</th>
                                    <th>Guest</th>
                                    <th>Country</th>
                                    <th>Room</th>
                                    <th>Stay Period</th>
                                    <th class="text-right">Rate</th>
                                    <th class="text-right">Total</th>
                                    <th>Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($bookings as $booking)
                                    @php
                                        $guest = $booking->guest;
                                        $payment = $booking->payment;
                                        $currency = $guest?->currency ?? 'TZS.';
                                        $payStatus = $payment?->paymentstatus ?? 'Paid';
                                        $isPaid = strtolower($payStatus) === 'paid';
                                    @endphp
                                    <tr>
                                        <td class="text-muted">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="font-weight-bold">{{ $guest?->full_name }}</div>
                                            <small class="text-muted">{{ $guest?->phone }} &bull; {{ $guest?->gender }}</small>
                                        </td>
                                        <td>{{ $guest?->country }}</td>
                                        <td class="text-nowrap">
                                            <span class="status-pill confirm">#{{ $booking->room?->roomnumber }}</span>
                                            <div class="small text-muted mt-1">{{ $booking->room?->roomType?->name }}</div>
                                        </td>
                                        <td class="text-nowrap">
                                            <div>{{ $booking->date_in }} &rarr; {{ $booking->date_out }}</div>
                                            <small class="text-muted">{{ $booking->bookingdays }} {{ $booking->bookingdays == 1 ? 'Night' : 'Nights' }}</small>
                                        </td>
                                        <td class="text-right text-nowrap">{{ $currency }} {{ number_format($booking->room_rate) }}</td>
                                        <td class="text-right font-weight-bold text-nowrap">{{ $currency }} {{ number_format((float) $booking->totalprice) }}</td>
                                        <td>
                                            <span class="status-pill {{ $isPaid ? 'paid' : 'advance' }}">{{ $payStatus }}</span>
                                        </td>
                                        @php
                                            $totalPaidRow = (float) ($payment?->advances->sum(fn ($a) => (float) $a->adv_Amount) ?? 0);
                                        @endphp
                                        <td class="text-right text-nowrap">
                                            <div class="action-btn-group flex-nowrap justify-content-end" style="white-space: nowrap;">
                                                <a href="{{ route('inhouse.show', $booking) }}" class="btn btn-xs btn-primary" title="View Guest Details">
                                                    <i class="la la-user"></i> View
                                                </a>
                                                <button type="button" class="btn btn-xs btn-info swap-room-btn"
                                                        data-swap-url="{{ route('inhouse.swap', $booking) }}"
                                                        data-swap-rooms-url="{{ route('inhouse.swap-rooms', $booking) }}"
                                                        data-guest="{{ $guest?->full_name }}"
                                                        data-room="#{{ $booking->room?->roomnumber }} ({{ $booking->room?->roomType?->name }})"
                                                        title="Swap Room">
                                                    <i class="la la-exchange"></i> Swap
                                                </button>
                                                <button type="button" class="btn btn-xs btn-warning release-room-btn"
                                                        data-action="{{ route('inhouse.release', $booking) }}"
                                                        data-guest="{{ $guest?->full_name }}"
                                                        data-room="#{{ $booking->room?->roomnumber }} ({{ $booking->room?->roomType?->name }})"
                                                        data-paid="{{ $totalPaidRow }}"
                                                        data-currency="{{ $currency }}"
                                                        title="Release Room">
                                                    <i class="la la-sign-out"></i> Release
                                                </button>
                                                <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" class="btn btn-xs btn-outline-secondary" title="Print Invoice">
                                                    <i class="la la-print"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Release Room Modal -->
<div class="modal fade shl-modal" id="releaseRoomModal" tabindex="-1" role="dialog" aria-labelledby="releaseRoomModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="shl-modal-head-info">
                    <div class="shl-modal-icon"><i class="la la-sign-out"></i></div>
                    <div>
                        <h5 class="modal-title" id="releaseRoomModalLabel">Release Room</h5>
                        <p class="shl-modal-sub">Make room immediately available for new bookings</p>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="" id="releaseRoomForm" class="shl-form">
                @csrf
                <div class="modal-body">
                    <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted">Guest</span>
                            <strong class="text-dark" id="releaseGuestName">—</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted">Room</span>
                            <strong class="text-danger" id="releaseRoomLabel">—</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted">Amount Paid</span>
                            <strong class="text-success" id="releasePaidLabel">—</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-1 border-top">
                            <span class="small text-muted">Released By</span>
                            <strong class="text-dark">{{ auth()->user()?->full_name }} ({{ auth()->user()?->role?->rolename ?? auth()->user()?->position }})</strong>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 form-group">
                            <label for="releaseRefundInput">Refund Amount <span class="text-muted font-weight-normal text-lowercase">(optional)</span></label>
                            <input id="releaseRefundInput" type="text" inputmode="decimal" name="refund_amount" class="form-control w-100 shl-money-input"
                                   value="0" placeholder="0 if no refund" autocomplete="off">
                            <small class="form-text text-muted" id="releaseRefundHint">Enter 0 or leave blank if no refund.</small>
                        </div>
                        <div class="col-12 form-group d-none" id="releaseRefundMethodGroup">
                            <label for="releaseRefundMethod">Refund Method <span class="text-danger">*</span></label>
                            <select id="releaseRefundMethod" name="refund_method" class="form-control w-100">
                                <option value="Cash">Cash</option>
                                <option value="Bank">Bank</option>
                                <option value="Mobile Money">Mobile Money</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="releaseReasonInput">Reason for Releasing Room <span class="text-danger">*</span></label>
                        <textarea id="releaseReasonInput" name="release_reason" rows="3" class="form-control"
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
@endsection

@push('scripts')
<script>
    function syncReleaseRefundMethod() {
        const val = parseFloat(String($('#releaseRefundInput').val() || '0').replace(/,/g, ''));
        const hasRefund = !isNaN(val) && val > 0;
        $('#releaseRefundMethodGroup').toggleClass('d-none', !hasRefund);
        $('#releaseRefundMethod').prop('required', hasRefund);
    }

    $(document).on('input change', '#releaseRefundInput', syncReleaseRefundMethod);

    $(document).on('click', '.release-room-btn', function () {
        const paid = parseFloat($(this).data('paid') || '0');
        const currency = $(this).data('currency') || 'TZS.';
        $('#releaseRoomForm').attr('action', $(this).data('action'));
        $('#releaseGuestName').text($(this).data('guest'));
        $('#releaseRoomLabel').text($(this).data('room'));
        $('#releasePaidLabel').text(currency + ' ' + paid.toLocaleString('en-US', { maximumFractionDigits: 0 }));
        $('#releaseRefundInput').val('0').attr('data-max-paid', paid);
        $('#releaseRefundHint').text('Max refundable: ' + currency + ' ' + paid.toLocaleString('en-US', { maximumFractionDigits: 0 }));
        syncReleaseRefundMethod();
        $('#releaseReasonInput').val('');
        $('#releaseRoomModal').modal('show');
        setTimeout(function () {
            $('#releaseReasonInput').trigger('focus');
        }, 300);
    });
</script>
@endpush

@include('inhouse.partials.swap-modal', ['redirectTo' => 'inhouse'])
