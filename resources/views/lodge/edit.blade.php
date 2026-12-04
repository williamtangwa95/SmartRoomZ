@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-institution"></i>
                <span>Property Settings</span>
                <span>&bull;</span>
                <span>{{ $hotel->name }}</span>
            </div>
            <h1 class="dash-hero-title">Edit Lodge Profile</h1>
            <p class="dash-hero-sub">
                Update business registration details, contact channels, and default check-in/out hours.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('lodge.show') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Back to Profile
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">Lodge Details</div>
                <span class="small text-muted">Used across invoices, PDF reports, and booking schedules</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('lodge.update', $hotel) }}" class="shl-form">
                    @csrf
                    @method('PUT')

                    <div class="form-section-head">
                        <span class="form-section-num">1</span>
                        <h6 class="form-section-title">Property Identity</h6>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-6 form-group">
                            <label for="hotelRegNo">Lodge Registration <span class="text-danger">*</span></label>
                            <input id="hotelRegNo" type="text" name="hotelRegNo" value="{{ old('hotelRegNo', $hotel->hotelRegNo) }}" placeholder="Enter Lodge registration number" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label for="name">Lodge Name <span class="text-danger">*</span></label>
                            <input id="name" type="text" name="name" value="{{ old('name', $hotel->name) }}" placeholder="Lodge name" class="form-control" required>
                        </div>
                        <div class="col-12 form-group">
                            <label for="address">Lodge Address <span class="text-danger">*</span></label>
                            <textarea id="address" name="address" class="form-control" placeholder="Lodge address" rows="2" required>{{ old('address', $hotel->address) }}</textarea>
                        </div>
                    </div>

                    <div class="form-section-head mt-2">
                        <span class="form-section-num">2</span>
                        <h6 class="form-section-title">Contact &amp; Operating Schedule</h6>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-4 form-group">
                            <label for="phone">Lodge Phone <span class="text-danger">*</span></label>
                            <input id="phone" type="text" name="phone" value="{{ old('phone', $hotel->phone) }}" placeholder="Enter phone number" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="email">Lodge Email <span class="text-danger">*</span></label>
                            <input id="email" type="email" name="email" value="{{ old('email', $hotel->email) }}" placeholder="Enter email" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="website">Lodge Website <span class="text-danger">*</span></label>
                            <input id="website" type="text" name="website" value="{{ old('website', $hotel->website) }}" placeholder="Enter website" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="stars">Lodge Stars <span class="text-danger">*</span></label>
                            <input id="stars" type="number" name="stars" min="1" max="7" value="{{ old('stars', $hotel->stars) }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="checkintime">Guest In Time <span class="text-danger">*</span></label>
                            <input id="checkintime" type="time" name="checkintime" value="{{ old('checkintime', substr((string) $hotel->checkintime, 0, 5)) }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="checkouttime">Guest Out Time <span class="text-danger">*</span></label>
                            <input id="checkouttime" type="time" name="checkouttime" value="{{ old('checkouttime', substr((string) $hotel->checkouttime, 0, 5)) }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="OperationHours">Operation Hours <span class="text-danger">*</span></label>
                            <input id="OperationHours" type="text" name="OperationHours" value="{{ old('OperationHours', $hotel->OperationHours) }}" placeholder="e.g. 24/7" class="form-control" required>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 mt-2 border-top" style="gap: 0.6rem;">
                        <a href="{{ route('lodge.show') }}" class="btn btn-shl-secondary">Cancel</a>
                        <button type="submit" class="btn btn-shl-primary">
                            <i class="la la-save"></i> Save Profile Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
