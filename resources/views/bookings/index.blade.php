@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-hotel"></i>
                <span>Reservations Queue</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'State Hood Lodge' }}</span>
            </div>
            <h1 class="dash-hero-title">Booking Confirmation</h1>
            <p class="dash-hero-sub">
                Review pending guest reservations, print proforma invoices, assign available rooms, or cancel expired requests.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('guests.create') }}" class="btn btn-hero-primary">
                <i class="la la-user-plus"></i> New Guest
            </a>
            <a href="{{ route('lodge.status') }}" class="btn btn-hero-ghost">
                <i class="la la-bar-chart-o"></i> Rooms Status
            </a>
            <a href="{{ route('payments.confirm') }}" class="btn btn-hero-ghost">
                <i class="la la-money"></i> Confirm Pay
            </a>
        </div>
    </div>
</div>

<!-- 4 Clean Summary KPI Cards (No top lines) -->
<div class="row">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-amber">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Pending Bookings</div>
                    <h3 class="kpi-value">{{ $totalPending }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-clock-o"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Awaiting room assignment</span>
                <span class="kpi-pill">Queue</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Ready to Confirm</div>
                    <h3 class="kpi-value">{{ $readyToConfirmCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-check-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Active check-in window</span>
                <span class="kpi-pill">Active</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-crimson">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Expired Requests</div>
                    <h3 class="kpi-value">{{ $expiredCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-times-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Past check-in time</span>
                <span class="kpi-pill">Cancelable</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-blue">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Pending Stay Nights</div>
                    <h3 class="kpi-value">{{ $totalPendingNights }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-calendar"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Total requested nights</span>
                <span class="kpi-pill">Nights</span>
            </div>
        </div>
    </div>
</div>

<!-- Pending Bookings Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <div class="card-title">Pending Guest Reservations</div>
                    <span class="status-pill pending">{{ $totalPending }} Pending</span>
                </div>
                <a href="{{ route('guests.create') }}" class="btn btn-xs btn-shl-primary">
                    <i class="la la-user-plus"></i> Register Guest
                </a>
            </div>
            <div class="card-body">
                @if($bookings->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="la la-check-circle text-success" style="font-size: 2.6rem; opacity: 0.6;"></i>
                        <p class="mt-2 mb-3 font-weight-bold text-dark">No pending bookings in the queue.</p>
                        <a href="{{ route('guests.create') }}" class="btn btn-sm btn-shl-primary">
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
                                    <th>Category &amp; Rate</th>
                                    <th>Stay Period</th>
                                    <th class="text-right">Total Amount</th>
                                    <th>Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($bookings as $booking)
                                    @php
                                        $guest = $booking->guest;
                                        $currency = $guest?->currency ?? 'TZS.';
                                        $isExpired = $nowDateTime > $booking->checkindate;
                                    @endphp
                                    <tr>
                                        <td class="text-muted">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="font-weight-bold">{{ $guest?->full_name }}</div>
                                            <small class="text-muted">
                                                {{ $guest?->phone }} &bull; {{ $guest?->gender }}
                                                @if($guest?->country)
                                                    &bull; {{ $guest->country }}
                                                @endif
                                            </small>
                                        </td>
                                        <td class="text-nowrap">
                                            <div class="font-weight-bold">{{ $booking->room?->roomType?->name ?? 'Standard' }}</div>
                                            <small class="text-muted">{{ $currency }} {{ number_format($booking->room_rate) }} / night</small>
                                        </td>
                                        <td class="text-nowrap">
                                            <div>{{ $booking->date_in }} &rarr; {{ $booking->date_out }}</div>
                                            <small class="text-muted">{{ $booking->bookingdays }} {{ $booking->bookingdays == 1 ? 'Night' : 'Nights' }}</small>
                                        </td>
                                        <td class="text-right font-weight-bold text-nowrap">
                                            {{ $currency }} {{ number_format((float) $booking->totalprice) }}
                                        </td>
                                        <td>
                                            @if($isExpired)
                                                <span class="status-pill cancel">Expired</span>
                                            @else
                                                <span class="status-pill pending">Ready</span>
                                            @endif
                                        </td>
                                        <td class="text-right text-nowrap">
                                            <div class="action-btn-group justify-content-end">
                                                <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" class="btn btn-xs btn-outline-secondary" title="Print Invoice">
                                                    <i class="la la-print"></i> Print
                                                </a>
                                                @if($isExpired)
                                                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="d-inline cancel-booking-form">
                                                        @csrf
                                                        <button class="btn btn-xs btn-danger cancel-booking-btn" type="button"
                                                                data-guest="{{ $guest?->full_name }}">
                                                            <i class="la la-close"></i> Cancel
                                                        </button>
                                                    </form>
                                                @else
                                                    <a href="{{ route('bookings.confirm.show', $booking) }}" class="btn btn-xs btn-primary">
                                                        <i class="la la-bed"></i> Confirm
                                                    </a>
                                                @endif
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
@endsection

@push('scripts')
<script>
    $(document).on('click', '.cancel-booking-btn', function () {
        const form = $(this).closest('form');
        const guestName = $(this).data('guest') || 'this guest';
        Swal.fire({
            title: 'Cancel Booking?',
            text: 'Are you sure you want to cancel the booking for ' + guestName + '?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#c81e2b',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Cancel Booking'
        }).then(function (result) {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
</script>
@endpush
