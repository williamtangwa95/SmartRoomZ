@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
@php
    $authUser = auth()->user();
    $isSameRole = (int) $staff->roleID === (int) $authUser->roleID;
@endphp

<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-edit"></i>
                <span>Human Resources</span>
                <span>&bull;</span>
                <span>{{ $staff->role?->rolename }}</span>
            </div>
            <h1 class="dash-hero-title">Edit Staff: {{ $staff->full_name }}</h1>
            <p class="dash-hero-sub">
                Update employee contact details, position, salary, account status, or assigned role.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('staff.index') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Staff List
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">Update Staff Information</div>
                <span class="status-pill {{ $staff->status === 'Active' ? 'confirm' : 'cancel' }}">{{ $staff->status }}</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('staff.update', $staff) }}" class="shl-form">
                    @csrf
                    @method('PUT')

                    <div class="form-section-head">
                        <span class="form-section-num">1</span>
                        <h6 class="form-section-title">Personal &amp; Contact Details</h6>
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="firstname">First Name <span class="text-danger">*</span></label>
                            <input id="firstname" type="text" name="firstname" value="{{ old('firstname', $staff->firstname) }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="lastname">Last Name <span class="text-danger">*</span></label>
                            <input id="lastname" type="text" name="lastname" value="{{ old('lastname', $staff->lastname) }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="gender">Gender <span class="text-danger">*</span></label>
                            <select id="gender" name="gender" class="form-control" required>
                                <option value="Male" {{ old('gender', $staff->gender) === 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ old('gender', $staff->gender) === 'Female' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="dob">Date of Birth <span class="text-danger">*</span></label>
                            <input id="dob" type="date" name="dob" value="{{ old('dob', $staff->dateofbirth) }}" max="{{ $maxDate }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="phonenumber">Phone Number <span class="text-danger">*</span></label>
                            <input id="phonenumber" type="text" name="phonenumber" value="{{ old('phonenumber', $staff->phonenumber) }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="email">Email Address <span class="text-danger">*</span></label>
                            <input id="email" type="email" name="email" value="{{ old('email', $staff->email) }}" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-section-head mt-2">
                        <span class="form-section-num">2</span>
                        <h6 class="form-section-title">Employment &amp; Access Role</h6>
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="position">Position</label>
                            <input id="position" type="text" name="position" value="{{ old('position', $staff->position) }}" class="form-control">
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="salary">Monthly Salary (TZS)</label>
                            <input id="salary" type="number" step="0.01" name="salary" value="{{ old('salary', $staff->salary) }}" class="form-control">
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="hiredate">Hire Date <span class="text-danger">*</span></label>
                            <input id="hiredate" type="date" name="hiredate" value="{{ old('hiredate', $staff->hiredate) }}" max="{{ $maxDate }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-6 form-group">
                            <label for="status">Account Status <span class="text-danger">*</span></label>
                            @if($staff->status === 'Active' && $isSameRole)
                                <select id="status" name="status" class="form-control" required>
                                    <option value="Active" selected>Active</option>
                                </select>
                            @else
                                <select id="status" name="status" class="form-control" required>
                                    <option value="Active" {{ old('status', $staff->status) === 'Active' ? 'selected' : '' }}>Active</option>
                                    <option value="Inactive" {{ old('status', $staff->status) === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                                </select>
                            @endif
                        </div>
                        <div class="col-12 col-sm-6 form-group">
                            <label for="roleID">User Role <span class="text-danger">*</span></label>
                            @if($isSameRole)
                                <select id="roleID" name="roleID" class="form-control" required>
                                    <option value="{{ $staff->roleID }}" selected>{{ $staff->role?->rolename }}</option>
                                </select>
                            @else
                                <select id="roleID" name="roleID" class="form-control" required>
                                    <option value="">Select user role</option>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->roleID }}" {{ (string) old('roleID', $staff->roleID) === (string) $role->roleID ? 'selected' : '' }}>
                                            {{ $role->rolename }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 mt-2 border-top" style="gap: 0.6rem;">
                        <a href="{{ route('staff.index') }}" class="btn btn-shl-secondary">Cancel</a>
                        <button type="submit" class="btn btn-shl-primary">
                            <i class="la la-save"></i> Update Staff
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
