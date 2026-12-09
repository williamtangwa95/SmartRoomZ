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
                <i class="la la-bar-chart-o"></i> Vacancies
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

<!-- Row 2: Occupancy & Live Room Board -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title"><i class="la la-bed text-danger mr-1"></i> Room Occupancy &amp; Live Room Board</div>
                <a href="{{ route('lodge.status') }}" class="btn btn-xs btn-outline-primary">Vacancies</a>
            </div>
            <div class="card-body">
                <div class="row align-items-center">
                    <!-- Left: Donut & Compact Occupancy Metrics -->
                    <div class="col-12 col-lg-5 mb-4 mb-lg-0 pr-lg-4">
                        <div class="d-flex flex-wrap flex-sm-nowrap align-items-center justify-content-center justify-content-sm-start" style="gap: 1.5rem;">
                            <div class="donut-box flex-shrink-0">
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

                            <div class="flex-grow-1 w-100" style="min-width: 180px;">
                                <div class="d-flex justify-content-between align-items-center p-2 px-3 mb-2" style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px;">
                                    <span class="small font-weight-semibold text-dark"><span class="legend-dot" style="background:#059669;"></span>Available</span>
                                    <strong class="text-success" style="font-size: 1.05rem;">{{ $unbookedCount }}</strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center p-2 px-3 mb-2" style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px;">
                                    <span class="small font-weight-semibold text-dark"><span class="legend-dot" style="background:#c81e2b;"></span>Booked</span>
                                    <strong class="text-danger" style="font-size: 1.05rem;">{{ $bookedCount }}</strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center p-2 px-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                                    <span class="small font-weight-semibold text-muted"><span class="legend-dot" style="background:#64748b;"></span>Total Rooms</span>
                                    <strong class="text-dark" style="font-size: 1.05rem;">{{ $countRoom }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Live Room Board -->
                    <div class="col-12 col-lg-7 pl-lg-4" style="border-left: 1px solid #e2e8f0;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 0.5rem;">
                            <small class="text-uppercase font-weight-bold text-muted" style="letter-spacing: 0.04em;">Live Room Board</small>
                            <small class="text-muted">
                                <span class="legend-dot" style="background:#059669;"></span>Free &nbsp;&bull;&nbsp;
                                <span class="legend-dot" style="background:#c81e2b;"></span>Booked
                            </small>
                        </div>
                        <div class="room-chip-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(108px, 1fr)); gap: 0.55rem;">
                            @forelse($roomTiles as $tile)
                                <div class="room-chip {{ $tile['state'] }} m-0" style="width: 100%; text-align: center;" title="Room {{ $tile['roomnumber'] }} ({{ $tile['category'] }} - TZS {{ number_format($tile['price']) }}) - {{ ucfirst($tile['state']) }}">
                                    <span class="room-chip-num">#{{ $tile['roomnumber'] }}</span>
                                    <span class="room-chip-cat">{{ $tile['category'] }}</span>
                                    <span class="d-block font-weight-bold mt-1" style="font-size: 0.72rem; opacity: 0.9;">TZS {{ number_format($tile['price']) }}</span>
                                </div>
                            @empty
                                <p class="text-muted small mb-0">No rooms configured yet.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
