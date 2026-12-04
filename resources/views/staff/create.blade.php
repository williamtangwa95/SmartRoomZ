@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-user-plus"></i>
                <span>Human Resources</span>
                <span>&bull;</span>
                <span>New Account</span>
            </div>
            <h1 class="dash-hero-title">Staff Registration</h1>
            <p class="dash-hero-sub">
                Add a new employee to the lodge system. Initial password defaults to the staff member's last name.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('staff.index') }}" class="btn btn-hero-ghost">
                <i class="la la-list"></i> Staff List
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">Employee Details</div>
                <span class="small text-muted">Fields marked <span class="text-danger">*</span> are required</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('staff.store') }}" class="shl-form">
                    @csrf

                    <div class="form-section-head">
                        <span class="form-section-num">1</span>
                        <h6 class="form-section-title">Personal Information</h6>
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="firstname">First Name <span class="text-danger">*</span></label>
                            <input id="firstname" type="text" name="firstname" value="{{ old('firstname') }}" class="form-control" required placeholder="Enter first name">
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="lastname">Last Name <span class="text-danger">*</span></label>
                            <input id="lastname" type="text" name="lastname" value="{{ old('lastname') }}" class="form-control" required placeholder="Enter last name">
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label class="d-block">Gender <span class="text-danger">*</span></label>
                            <div class="gender-toggle-group">
                                <label class="gender-option">
                                    <input type="radio" name="gender" value="Male" {{ old('gender', 'Male') === 'Male' ? 'checked' : '' }}>
                                    <span><i class="la la-male"></i> Male</span>
                                </label>
                                <label class="gender-option">
                                    <input type="radio" name="gender" value="Female" {{ old('gender') === 'Female' ? 'checked' : '' }}>
                                    <span><i class="la la-female"></i> Female</span>
                                </label>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="dob">Date of Birth <span class="text-danger">*</span></label>
                            <input id="dob" type="date" name="dob" value="{{ old('dob') }}" class="form-control" required max="{{ $maxDate }}">
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="phonenumber">Phone Number (Login Username) <span class="text-danger">*</span></label>
                            <input id="phonenumber" type="text" name="phonenumber" value="{{ old('phonenumber') }}" class="form-control" required placeholder="e.g. 0712345678">
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="email">Email Address <span class="text-danger">*</span></label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required placeholder="staff@example.com">
                        </div>
                    </div>

                    <div class="form-section-head mt-2">
                        <span class="form-section-num">2</span>
                        <h6 class="form-section-title">Employment &amp; Access Role</h6>
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="position">Position</label>
                            <input id="position" type="text" name="position" value="{{ old('position') }}" class="form-control" placeholder="e.g. Receptionist, Manager">
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="salary">Monthly Salary (TZS)</label>
                            <input id="salary" type="number" step="0.01" name="salary" value="{{ old('salary') }}" class="form-control" placeholder="Enter salary">
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="hiredate">Hire Date <span class="text-danger">*</span></label>
                            <input id="hiredate" type="date" name="hiredate" value="{{ old('hiredate') }}" class="form-control" required max="{{ $maxDate }}">
                        </div>
                        <div class="col-12 col-sm-6 form-group">
                            <label for="roleID">System Role <span class="text-danger">*</span></label>
                            <select id="roleID" name="roleID" class="form-control" required>
                                <option value="">Select staff role</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->roleID }}" {{ (string) old('roleID') === (string) $role->roleID ? 'selected' : '' }}>
                                        {{ $role->rolename }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 form-group">
                            <label for="status">Account Status <span class="text-danger">*</span></label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="">Select status</option>
                                <option value="Active" {{ old('status', 'Active') === 'Active' ? 'selected' : '' }}>Active</option>
                                <option value="Inactive" {{ old('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 mt-2 border-top" style="gap: 0.6rem;">
                        <button class="btn btn-shl-secondary" type="reset">Clear</button>
                        <a href="{{ route('staff.index') }}" class="btn btn-shl-secondary">Cancel</a>
                        <button class="btn btn-shl-primary" type="submit">
                            <i class="la la-check-circle"></i> Register Staff
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
