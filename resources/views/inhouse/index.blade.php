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
        <div class="dash-hero-actions">
            <form method="POST" action="{{ route('reports.inhouse.pdf') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-hero-primary">
                    <i class="la la-file-pdf-o"></i> Download PDF
                </button>
            </form>
            <a href="{{ route('reports.inhouse.excel') }}" class="btn btn-hero-ghost">
                <i class="la la-file-excel-o"></i> Export Excel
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
                                        <td class="text-right text-nowrap">
                                            <div class="action-btn-group justify-content-end">
                                                <a href="{{ route('inhouse.show', $booking) }}" class="btn btn-xs btn-primary" title="View Guest Details">
                                                    <i class="la la-user"></i> View
                                                </a>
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
@endsection
