@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-plus-circle"></i>
                <span>Platform Onboarding</span>
                <span>&bull;</span>
                <span>Super Admin</span>
            </div>
            <h1 class="dash-hero-title">Register New Property &amp; Owner</h1>
            <p class="dash-hero-sub">
                Create an isolated hotel, lodge, or guest house tenant and provision its Owner account to begin setup.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('super-admin.dashboard') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-12 col-xl-10 mb-4">
        <form method="POST" action="{{ route('super-admin.properties.store') }}" class="shl-form">
            @csrf

            <!-- Section 1: Property Details -->
            <div class="card mb-4">
                <div class="card-header card-header-flex">
                    <div class="card-title"><i class="la la-institution text-danger mr-1"></i> 1. Property Information</div>
                    <span class="status-pill advance">Hotel / Lodge / Guest House</span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-md-4 form-group">
                            <label for="propertyType">Property Type <span class="text-danger">*</span></label>
                            <select id="propertyType" name="property_type" class="form-control" required>
                                @foreach($propertyTypes as $ptype)
                                    <option value="{{ $ptype }}" {{ old('property_type', 'Lodge') === $ptype ? 'selected' : '' }}>{{ $ptype }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="propertyName">Property Name <span class="text-danger">*</span></label>
                            <input id="propertyName" type="text" name="name" class="form-control"
                                   value="{{ old('name') }}" placeholder="e.g. Serengeti Sunset Lodge" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="propertyRegNo">Registration Number <span class="text-danger">*</span></label>
                            <input id="propertyRegNo" type="text" name="hotelRegNo" class="form-control"
                                   value="{{ old('hotelRegNo') }}" placeholder="e.g. SSL/2026/001" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-4 form-group">
                            <label for="propertyPhone">Property Phone <span class="text-danger">*</span></label>
                            <input id="propertyPhone" type="text" name="phone" class="form-control"
                                   value="{{ old('phone') }}" placeholder="+2557..." required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="propertyEmail">Property Email <span class="text-danger">*</span></label>
                            <input id="propertyEmail" type="email" name="email" class="form-control"
                                   value="{{ old('email') }}" placeholder="info@property.co.tz" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="propertyAddress">Physical Address <span class="text-danger">*</span></label>
                            <input id="propertyAddress" type="text" name="address" class="form-control"
                                   value="{{ old('address') }}" placeholder="City, Street / Plot" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="propertyStars">Star Rating <span class="text-danger">*</span></label>
                            <select id="propertyStars" name="stars" class="form-control" required>
                                @for($s = 1; $s <= 7; $s++)
                                    <option value="{{ $s }}" {{ (string) old('stars', '3') === (string) $s ? 'selected' : '' }}>{{ $s }} Star{{ $s > 1 ? 's' : '' }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="checkInTime">Check-In Time <span class="text-danger">*</span></label>
                            <input id="checkInTime" type="time" name="checkintime" class="form-control"
                                   value="{{ old('checkintime', '11:00') }}" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="checkOutTime">Check-Out Time <span class="text-danger">*</span></label>
                            <input id="checkOutTime" type="time" name="checkouttime" class="form-control"
                                   value="{{ old('checkouttime', '10:00') }}" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="opHours">Operation Hours <span class="text-danger">*</span></label>
                            <input id="opHours" type="text" name="OperationHours" class="form-control"
                                   value="{{ old('OperationHours', '24/7') }}" required>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="propertyWebsite">Website <span class="text-muted small">(Optional)</span></label>
                        <input id="propertyWebsite" type="text" name="website" class="form-control"
                               value="{{ old('website') }}" placeholder="www.example.co.tz">
                    </div>
                </div>
            </div>

            <!-- Section 2: Initial Owner Account -->
            <div class="card mb-0">
                <div class="card-header card-header-flex">
                    <div class="card-title"><i class="la la-user-plus text-danger mr-1"></i> 2. Property Owner Account</div>
                    <span class="status-pill confirm">Owner Role (Full Tenant Control)</span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-md-4 form-group">
                            <label for="ownerFirst">Owner First Name <span class="text-danger">*</span></label>
                            <input id="ownerFirst" type="text" name="owner_firstname" class="form-control"
                                   value="{{ old('owner_firstname') }}" placeholder="First name" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="ownerLast">Owner Last Name <span class="text-danger">*</span></label>
                            <input id="ownerLast" type="text" name="owner_lastname" class="form-control"
                                   value="{{ old('owner_lastname') }}" placeholder="Last name" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="ownerGender">Gender <span class="text-danger">*</span></label>
                            <select id="ownerGender" name="owner_gender" class="form-control" required>
                                <option value="Male" {{ old('owner_gender', 'Male') === 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ old('owner_gender') === 'Female' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-4 form-group">
                            <label for="ownerPhone">Owner Login Phone Number <span class="text-danger">*</span></label>
                            <input id="ownerPhone" type="text" name="owner_phone" class="form-control"
                                   value="{{ old('owner_phone') }}" placeholder="Unique phone e.g. 0755112233" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="ownerEmail">Owner Email <span class="text-danger">*</span></label>
                            <input id="ownerEmail" type="email" name="owner_email" class="form-control"
                                   value="{{ old('owner_email') }}" placeholder="owner@property.co.tz" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="ownerPassword">Initial Password <span class="text-danger">*</span></label>
                            <div class="password-toggle-wrap">
                                <input id="ownerPassword" type="password" name="owner_password" class="form-control"
                                       value="{{ old('owner_password', 'password') }}" required>
                            </div>
                            <small class="form-text text-muted">Default is <code>password</code>; Owner can change it after signing in.</small>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 border-top" style="gap: 0.6rem;">
                        <a href="{{ route('super-admin.dashboard') }}" class="btn btn-shl-secondary">Cancel</a>
                        <button type="submit" class="btn btn-shl-primary">
                            <i class="la la-check-circle"></i> Create Property &amp; Owner
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
