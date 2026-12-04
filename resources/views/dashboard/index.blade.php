@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
@php
    $staff = auth()->user();
    $circumference = 2 * pi() * 48; // r=48
    $dashOffset = $circumference * (1 - ($occupancyRate / 100));
@endphp

<!-- Executive Welcome Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-calendar"></i>
                <span>{{ $formattedDate }}</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'State Hood Lodge' }}</span>
            </div>
            <h1 class="dash-hero-title">{{ $greeting }}, {{ $staff?->firstname }}</h1>
            <p class="dash-hero-sub">
                Live occupancy, bookings, and daily cash summary at a glance.
                @if($hotel)
                    <span class="d-none d-sm-inline">&nbsp;|&nbsp;Check-in {{ substr((string) $hotel->checkintime, 0, 5) }} &bull; Check-out {{ substr((string) $hotel->checkouttime, 0, 5) }}</span>
                @endif
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('guests.create') }}" class="btn btn-hero-primary">
                <i class="la la-user-plus"></i> Register Guest
            </a>
            <a href="{{ route('lodge.status') }}" class="btn btn-hero-ghost">
                <i class="la la-bar-chart-o"></i> Rooms Status
            </a>
            @if($countBookingGuest > 0)
                <a href="{{ route('bookings.index') }}" class="btn btn-hero-ghost">
                    <i class="la la-bell"></i> {{ $countBookingGuest }} Pending
                </a>
            @endif
        </div>
    </div>
</div>

<!-- Row 1: 8 Actionable KPI Cards (1-col Small, 2-col Medium, 4-col Large) -->
<div class="row">
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ $staff?->canAccessManagement() ? route('rooms.index') : route('lodge.status') }}" class="kpi-card kpi-blue">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Total Rooms</div>
                    <h3 class="kpi-value">{{ $countRoom }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-hotel"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $countCategories }} Room Categories</span>
                <span class="kpi-pill">{{ $staff?->canAccessManagement() ? 'Manage →' : 'Status →' }}</span>
            </div>
        </a>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('lodge.status') }}" class="kpi-card kpi-crimson">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Booked Rooms</div>
                    <h3 class="kpi-value">{{ $bookedCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-bed"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Current Occupancy</span>
                <span class="kpi-pill">{{ $occupancyRate }}%</span>
            </div>
        </a>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('lodge.status') }}" class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Available Rooms</div>
                    <h3 class="kpi-value">{{ $unbookedCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-check-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Ready for check-in</span>
                <span class="kpi-pill">{{ 100 - $occupancyRate }}% Free</span>
            </div>
        </a>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('bookings.index') }}" class="kpi-card kpi-amber">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">New Bookings</div>
                    <h3 class="kpi-value">{{ $countBookingGuest }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-calendar-plus-o"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Awaiting room confirmation</span>
                <span class="kpi-pill">Review &rarr;</span>
            </div>
        </a>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('inhouse.index') }}" class="kpi-card kpi-indigo">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">In-House Guests</div>
                    <h3 class="kpi-value">{{ $countInhouse }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-users"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Currently checked in</span>
                <span class="kpi-pill">View list &rarr;</span>
            </div>
        </a>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('payments.index') }}" class="kpi-card kpi-teal">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Cash Advance (Today)</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($totalAdvPay) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-money"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Installments by you today</span>
                <span class="kpi-pill">Today</span>
            </div>
        </a>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <a href="{{ route('payments.index') }}" class="kpi-card kpi-rose">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Cash Full Pay (Today)</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($totalFullPay) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-credit-card"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Full cash payments today</span>
                <span class="kpi-pill">Today</span>
            </div>
        </a>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        @if($staff?->canAccessManagement())
            <a href="{{ route('staff.index') }}" class="kpi-card kpi-slate">
        @else
            <div class="kpi-card kpi-slate">
        @endif
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Staff Members</div>
                    <h3 class="kpi-value">{{ $countStaff }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-user"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $activeStaffCount }} Active &bull; {{ $countSubscribers }} Subscribers</span>
                <span class="kpi-pill">{{ $staff?->canAccessManagement() ? 'Team →' : 'Team' }}</span>
            </div>
        @if($staff?->canAccessManagement())
            </a>
        @else
            </div>
        @endif
    </div>
</div>

<!-- Row 2: Occupancy & Room Map + Booking/Revenue Health -->
<div class="row">
    <!-- Occupancy & Live Room Grid -->
    <div class="col-12 col-md-6 col-xl-6 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">Room Occupancy</div>
                <a href="{{ route('lodge.status') }}" class="btn btn-xs btn-outline-primary">Full Status</a>
            </div>
            <div class="card-body">
                <div class="occupancy-wrap">
                    <div class="donut-box">
                        <svg class="donut-svg" viewBox="0 0 118 118" aria-label="Occupancy rate {{ $occupancyRate }}%">
                            <circle cx="59" cy="59" r="48" fill="none" stroke="#e2e8f0" stroke-width="11"/>
                            <circle cx="59" cy="59" r="48" fill="none" stroke="#c81e2b" stroke-width="11"
                                    stroke-linecap="round"
                                    stroke-dasharray="{{ number_format($circumference, 2, '.', '') }}"
                                    stroke-dashoffset="{{ number_format($dashOffset, 2, '.', '') }}"/>
                        </svg>
                        <div class="donut-center">
                            <span class="donut-pct">{{ $occupancyRate }}%</span>
                            <span class="donut-caption">Occupied</span>
                        </div>
                    </div>

                    <div class="occupancy-legend">
                        <div class="legend-row">
                            <span><span class="legend-dot" style="background:#059669;"></span>Available</span>
                            <strong>{{ $unbookedCount }}</strong>
                        </div>
                        <div class="legend-row">
                            <span><span class="legend-dot" style="background:#c81e2b;"></span>Booked</span>
                            <strong>{{ $bookedCount }}</strong>
                        </div>
                        <div class="legend-row">
                            <span><span class="legend-dot" style="background:#d97706;"></span>Waiting Pay</span>
                            <strong>{{ $attemptingCount }}</strong>
                        </div>
                        <div class="legend-row">
                            <span><span class="legend-dot" style="background:#64748b;"></span>Total Rooms</span>
                            <strong>{{ $countRoom }}</strong>
                        </div>
                    </div>
                </div>

                <hr class="my-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <small class="text-uppercase font-weight-bold text-muted">Live Room Board</small>
                    <small class="text-muted">Green: Free &bull; Red: Booked</small>
                </div>
                <div class="room-chip-grid">
                    @forelse($roomTiles as $tile)
                        <div class="room-chip {{ $tile['state'] }}" title="Room {{ $tile['roomnumber'] }} ({{ $tile['category'] }}) - {{ ucfirst($tile['state']) }}">
                            <span class="room-chip-num">#{{ $tile['roomnumber'] }}</span>
                            <span class="room-chip-cat">{{ $tile['category'] }}</span>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No rooms configured yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue & Payment Breakdown -->
    <div class="col-12 col-md-6 col-xl-6 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">Booking &amp; Payment Health</div>
                <a href="{{ route('payments.index') }}" class="btn btn-xs btn-outline-primary">All Payments</a>
            </div>
            <div class="card-body">
                <div class="rev-strip">
                    <div class="rev-box">
                        <div class="rev-box-label">Total Collected</div>
                        <div class="rev-box-val text-success">Tsh. {{ number_format($totalCollectedRevenue) }}</div>
                    </div>
                    <div class="rev-box">
                        <div class="rev-box-label">Pending Balance</div>
                        <div class="rev-box-val text-danger">Tsh. {{ number_format($totalOutstanding) }}</div>
                    </div>
                </div>

                <div class="metric-bar-group">
                    <div class="metric-bar-head">
                        <span class="font-weight-bold text-dark">Complete Payments</span>
                        <span class="text-muted font-weight-bold">{{ $completePaymentsCount }} ({{ $completePct }}%)</span>
                    </div>
                    <div class="progress metric-progress">
                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $completePct }}%" aria-valuenow="{{ $completePct }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>

                <div class="metric-bar-group">
                    <div class="metric-bar-head">
                        <span class="font-weight-bold text-dark">Advance Payments</span>
                        <span class="text-muted font-weight-bold">{{ $advancePaymentsCount }} ({{ $advancePct }}%)</span>
                    </div>
                    <div class="progress metric-progress">
                        <div class="progress-bar bg-info" role="progressbar" style="width: {{ $advancePct }}%" aria-valuenow="{{ $advancePct }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>

                <div class="metric-bar-group">
                    <div class="metric-bar-head">
                        <span class="font-weight-bold text-dark">Awaiting Confirmation</span>
                        <span class="text-muted font-weight-bold">{{ $attemptingCount }} ({{ $waitingPct }}%)</span>
                    </div>
                    <div class="progress metric-progress">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: {{ $waitingPct }}%" aria-valuenow="{{ $waitingPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>

                <div class="metric-bar-group">
                    <div class="metric-bar-head">
                        <span class="font-weight-bold text-dark">Cancelled Bookings</span>
                        <span class="text-muted font-weight-bold">{{ $cancelledBookingsCount }} ({{ $cancelledPct }}%)</span>
                    </div>
                    <div class="progress metric-progress">
                        <div class="progress-bar bg-danger" role="progressbar" style="width: {{ $cancelledPct }}%" aria-valuenow="{{ $cancelledPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
