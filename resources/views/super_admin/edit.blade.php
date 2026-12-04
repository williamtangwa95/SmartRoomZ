@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-edit"></i>
                <span>Platform Administration</span>
                <span>&bull;</span>
                <span>Super Admin</span>
            </div>
            <h1 class="dash-hero-title">Edit Property: {{ $hotel->name }}</h1>
            <p class="dash-hero-sub">
                Update registration details, property classification, check-in/out schedule, or operational status.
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
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title"><i class="la la-institution text-danger mr-1"></i> Property #{{ $hotel->hotelID }}</div>
                <span class="status-pill {{ strtolower((string) $hotel->status) === 'active' ? 'confirm' : 'cancel' }}">{{ $hotel->status ?: 'Active' }}</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('super-admin.properties.update', $hotel) }}" class="shl-form">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-12 col-md-4 form-group">
                            <label for="propertyType">Property Type <span class="text-danger">*</span></label>
                            <select id="propertyType" name="property_type" class="form-control" required>
                                @foreach($propertyTypes as $ptype)
                                    <option value="{{ $ptype }}" {{ old('property_type', $hotel->property_type) === $ptype ? 'selected' : '' }}>{{ $ptype }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="propertyName">Property Name <span class="text-danger">*</span></label>
                            <input id="propertyName" type="text" name="name" class="form-control"
                                   value="{{ old('name', $hotel->name) }}" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="propertyRegNo">Registration Number <span class="text-danger">*</span></label>
                            <input id="propertyRegNo" type="text" name="hotelRegNo" class="form-control"
                                   value="{{ old('hotelRegNo', $hotel->hotelRegNo) }}" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-4 form-group">
                            <label for="propertyPhone">Property Phone <span class="text-danger">*</span></label>
                            <input id="propertyPhone" type="text" name="phone" class="form-control"
                                   value="{{ old('phone', $hotel->phone) }}" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="propertyEmail">Property Email <span class="text-danger">*</span></label>
                            <input id="propertyEmail" type="email" name="email" class="form-control"
                                   value="{{ old('email', $hotel->email) }}" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="propertyAddress">Physical Address <span class="text-danger">*</span></label>
                            <input id="propertyAddress" type="text" name="address" class="form-control"
                                   value="{{ old('address', $hotel->address) }}" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="propertyStars">Star Rating <span class="text-danger">*</span></label>
                            <select id="propertyStars" name="stars" class="form-control" required>
                                @for($s = 1; $s <= 7; $s++)
                                    <option value="{{ $s }}" {{ (string) old('stars', $hotel->stars) === (string) $s ? 'selected' : '' }}>{{ $s }} Star{{ $s > 1 ? 's' : '' }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="checkInTime">Check-In Time <span class="text-danger">*</span></label>
                            <input id="checkInTime" type="time" name="checkintime" class="form-control"
                                   value="{{ old('checkintime', substr((string) $hotel->checkintime, 0, 5)) }}" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="checkOutTime">Check-Out Time <span class="text-danger">*</span></label>
                            <input id="checkOutTime" type="time" name="checkouttime" class="form-control"
                                   value="{{ old('checkouttime', substr((string) $hotel->checkouttime, 0, 5)) }}" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="propertyStatus">Tenant Status <span class="text-danger">*</span></label>
                            <select id="propertyStatus" name="status" class="form-control" required>
                                <option value="Active" {{ old('status', $hotel->status) === 'Active' ? 'selected' : '' }}>Active</option>
                                <option value="Suspended" {{ old('status', $hotel->status) === 'Suspended' ? 'selected' : '' }}>Suspended</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-6 form-group">
                            <label for="opHours">Operation Hours <span class="text-danger">*</span></label>
                            <input id="opHours" type="text" name="OperationHours" class="form-control"
                                   value="{{ old('OperationHours', $hotel->OperationHours) }}" required>
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label for="propertyWebsite">Website <span class="text-muted small">(Optional)</span></label>
                            <input id="propertyWebsite" type="text" name="website" class="form-control"
                                   value="{{ old('website', $hotel->website) }}">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 border-top" style="gap: 0.6rem;">
                        <a href="{{ route('super-admin.dashboard') }}" class="btn btn-shl-secondary">Cancel</a>
                        <button type="submit" class="btn btn-shl-primary">
                            <i class="la la-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
