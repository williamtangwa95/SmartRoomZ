@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
@php
    $websiteUrl = $hotel->website
        ? (preg_match('/^https?:\/\//i', $hotel->website) ? $hotel->website : 'https://'.$hotel->website)
        : null;
    $starCount = max(0, min(7, (int) ($hotel->stars ?? 0)));
@endphp

<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div class="d-flex align-items-center" style="gap: 1rem;">
            <img src="{{ asset('images/logo.png') }}" alt="{{ $hotel->name }}" class="rounded"
                 style="width: 64px; height: 64px; object-fit: contain; background: #fff; padding: 4px; box-shadow: 0 4px 12px rgba(0,0,0,0.2); flex-shrink: 0;">
            <div>
                <div class="dash-hero-kicker">
                    <i class="la la-institution"></i>
                    <span>{{ $hotel->hotelRegNo }}</span>
                    @if($starCount > 0)
                        <span>&bull;</span>
                        <span>
                            @for($s = 0; $s < $starCount; $s++)
                                <i class="la la-star" style="color: #fbbf24;"></i>
                            @endfor
                        </span>
                    @endif
                </div>
                <h1 class="dash-hero-title">{{ $hotel->name }}</h1>
                <p class="dash-hero-sub">{{ $hotel->address }}</p>
            </div>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('lodge.edit', $hotel) }}" class="btn btn-hero-primary">
                <i class="la la-edit"></i> Edit Profile
            </a>
            <a href="{{ route('dashboard') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Dashboard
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
                    <div class="kpi-label">Property Rating</div>
                    <h3 class="kpi-value">{{ $starCount }} Star{{ $starCount === 1 ? '' : 's' }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-star"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Hospitality grade</span>
                <span class="kpi-pill">Verified</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Guest Arrival Time</div>
                    <h3 class="kpi-value">{{ substr((string) $hotel->checkintime, 0, 5) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-sign-in"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Standard check-in</span>
                <span class="kpi-pill">Check-In</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-crimson">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Guest Depart Time</div>
                    <h3 class="kpi-value">{{ substr((string) $hotel->checkouttime, 0, 5) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-sign-out"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Standard check-out</span>
                <span class="kpi-pill">Check-Out</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-blue">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Operation Hours</div>
                    <h3 class="kpi-value">{{ $hotel->OperationHours }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-clock-o"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Front desk availability</span>
                <span class="kpi-pill">Open</span>
            </div>
        </div>
    </div>
</div>

<!-- 2-Column Structured Profile Cards -->
<div class="row">
    <div class="col-12 col-lg-6 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title"><i class="la la-institution text-primary mr-1"></i> Property &amp; Registration</div>
                <span class="status-pill confirm">Active Property</span>
            </div>
            <div class="card-body">
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-certificate"></i> Registration No</div>
                        <div class="detail-value">{{ $hotel->hotelRegNo }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-building"></i> Lodge Name</div>
                        <div class="detail-value">{{ $hotel->name }}</div>
                    </div>
                    <div class="detail-item full-span">
                        <div class="detail-label"><i class="la la-map-marker"></i> Physical Address</div>
                        <div class="detail-value">{{ $hotel->address }}</div>
                    </div>
                    <div class="detail-item full-span">
                        <div class="detail-label"><i class="la la-globe"></i> Official Website</div>
                        <div class="detail-value">
                            @if($websiteUrl)
                                <a href="{{ $websiteUrl }}" target="_blank" rel="noopener noreferrer">{{ $hotel->website }}</a>
                            @else
                                &mdash;
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title"><i class="la la-phone text-danger mr-1"></i> Contact &amp; Operations</div>
                <a href="{{ route('lodge.edit', $hotel) }}" class="btn btn-xs btn-shl-primary">
                    <i class="la la-edit"></i> Edit Profile
                </a>
            </div>
            <div class="card-body">
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-phone"></i> Phone</div>
                        <div class="detail-value"><a href="tel:{{ $hotel->phone }}">{{ $hotel->phone }}</a></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-envelope"></i> Email</div>
                        <div class="detail-value"><a href="mailto:{{ $hotel->email }}">{{ $hotel->email }}</a></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-clock-o"></i> Guest Arrival Time</div>
                        <div class="detail-value">{{ $hotel->checkintime }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-clock-o"></i> Guest Depart Time</div>
                        <div class="detail-value">{{ $hotel->checkouttime }}</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-star"></i> Star Rating</div>
                        <div class="detail-value">{{ $hotel->stars }} Stars</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label"><i class="la la-calendar"></i> Operation Hours</div>
                        <div class="detail-value">{{ $hotel->OperationHours }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
