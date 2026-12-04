@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-money"></i>
                <span>Cashier Desk</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'State Hood Lodge' }}</span>
            </div>
            <h1 class="dash-hero-title">Confirm Payment List</h1>
            <p class="dash-hero-sub">
                Confirmed guest reservations awaiting full settlement or initial advance payment recording.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('payments.index') }}" class="btn btn-hero-primary">
                <i class="la la-list-alt"></i> Payment Records
            </a>
            <a href="{{ route('bookings.index') }}" class="btn btn-hero-ghost">
                <i class="la la-hotel"></i> Pending Bookings
            </a>
            <a href="{{ route('lodge.status') }}" class="btn btn-hero-ghost">
                <i class="la la-bar-chart-o"></i> Rooms Status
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
                    <div class="kpi-label">Awaiting Payment</div>
                    <h3 class="kpi-value">{{ $waitingCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-clock-o"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Confirmed stays unpaid</span>
                <span class="kpi-pill">Waiting</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-crimson">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Expected Collection</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($totalWaitingAmount) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-money"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Total pending settlement</span>
                <span class="kpi-pill">Due</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-blue">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Rooms Assigned</div>
                    <h3 class="kpi-value">{{ $roomsHeldCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-bed"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Confirmed room allocations</span>
                <span class="kpi-pill">Allocated</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-indigo">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Total Nights</div>
                    <h3 class="kpi-value">{{ $totalWaitingNights }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-calendar"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Across waiting payments</span>
                <span class="kpi-pill">Nights</span>
            </div>
        </div>
    </div>
</div>

<!-- Waiting Payments Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <div class="card-title">Confirmed Bookings Awaiting Payment</div>
                    <span class="status-pill waiting">{{ $waitingCount }} Waiting</span>
                </div>
                <a href="{{ route('payments.index') }}" class="btn btn-xs btn-outline-primary">
                    <i class="la la-history"></i> View All Payments
                </a>
            </div>
            <div class="card-body">
                @if($payments->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="la la-check-circle text-success" style="font-size: 2.6rem; opacity: 0.6;"></i>
                        <p class="mt-2 mb-3 font-weight-bold text-dark">All confirmed bookings have been processed no waiting payments.</p>
                        <div class="d-flex flex-wrap justify-content-center" style="gap: 0.5rem;">
                            <a href="{{ route('bookings.index') }}" class="btn btn-sm btn-shl-primary">
                                <i class="la la-hotel"></i> Review Pending Bookings
                            </a>
                            <a href="{{ route('payments.index') }}" class="btn btn-sm btn-shl-secondary">
                                <i class="la la-money"></i> Payment Records
                            </a>
                        </div>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover dash-table mt-1 mb-0" id="dataTables-example">
                            <thead>
                                <tr>
                                    <th>SN</th>
                                    <th>Guest</th>
                                    <th>Room</th>
                                    <th>Stay Period</th>
                                    <th class="text-right">Amount Due</th>
                                    <th>Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payments as $payment)
                                    @php
                                        $booking = $payment->booking;
                                        $guest = $booking?->guest;
                                        $currency = $guest && $guest->isTanzanian() ? 'TZS' : 'USD';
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
                                            <span class="status-pill confirm">#{{ $booking?->room?->roomnumber }}</span>
                                            <div class="small text-muted mt-1">{{ $booking?->room?->roomType?->name }}</div>
                                        </td>
                                        <td class="text-nowrap">
                                            <div>{{ $booking?->date_in }} &rarr; {{ $booking?->date_out }}</div>
                                            <small class="text-muted">{{ $booking?->bookingdays }} {{ ($booking?->bookingdays ?? 1) == 1 ? 'Night' : 'Nights' }}</small>
                                        </td>
                                        <td class="text-right font-weight-bold text-nowrap">
                                            {{ $currency }} {{ number_format((float) $booking?->totalprice) }}
                                        </td>
                                        <td>
                                            <span class="status-pill waiting">{{ $payment->paymentstatus }}</span>
                                        </td>
                                        <td class="text-right text-nowrap">
                                            @if($payment->paymentstatus === 'Paid')
                                                <span class="status-pill paid">Full Paid</span>
                                            @elseif($payment->paymentstatus === 'Advance')
                                                <a href="{{ route('payments.advance.show', $payment) }}" class="btn btn-xs btn-info">
                                                    <i class="la la-money"></i> Advance
                                                </a>
                                            @else
                                                <div class="action-btn-group justify-content-end">
                                                    <a href="{{ route('payments.full.show', $payment) }}" class="btn btn-xs btn-primary">
                                                        <i class="la la-check-circle"></i> Full Pay
                                                    </a>
                                                    <a href="{{ route('payments.advance.show', $payment) }}" class="btn btn-xs btn-info">
                                                        <i class="la la-money"></i> Advance
                                                    </a>
                                                    @if($booking)
                                                        <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" class="btn btn-xs btn-outline-secondary" title="Print Invoice">
                                                            <i class="la la-print"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            @endif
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
