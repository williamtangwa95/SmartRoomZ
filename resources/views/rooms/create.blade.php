@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-bed"></i>
                <span>Room Inventory</span>
                <span>&bull;</span>
                <span>New Room</span>
            </div>
            <h1 class="dash-hero-title">Room Registration</h1>
            <p class="dash-hero-sub">
                Add a new physical room number, assign its category tier, and set its operational status.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('rooms.index') }}" class="btn btn-hero-ghost">
                <i class="la la-list"></i> Room List
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">Room Details</div>
                <span class="small text-muted">Fields marked <span class="text-danger">*</span> are required</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('rooms.store') }}" class="shl-form">
                    @csrf
                    <div class="row">
                        <div class="col-12 col-md-4 form-group">
                            <label for="room_number">Room Number <span class="text-danger">*</span></label>
                            <input id="room_number" type="text" name="room_number" value="{{ old('room_number') }}" class="form-control" required placeholder="e.g. 101">
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="roomtype">Room Type <span class="text-danger">*</span></label>
                            <select id="roomtype" name="roomtype" class="form-control" required>
                                <option value="">Select Room Type</option>
                                @foreach($roomTypes as $rt)
                                    <option value="{{ $rt->roomtypeID }}" {{ (string) old('roomtype') === (string) $rt->roomtypeID ? 'selected' : '' }}>
                                        {{ $rt->name }} (TZS {{ number_format((float) $rt->pricepernight) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="roomstatus">Room Status <span class="text-danger">*</span></label>
                            <select id="roomstatus" name="roomstatus" class="form-control" required>
                                <option value="">Select Room Status</option>
                                <option value="Active" {{ old('roomstatus', 'Active') === 'Active' ? 'selected' : '' }}>Active</option>
                                <option value="Inactive" {{ old('roomstatus') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 mt-2 border-top" style="gap: 0.6rem;">
                        <button class="btn btn-shl-secondary" type="reset">Clear</button>
                        <a href="{{ route('rooms.index') }}" class="btn btn-shl-secondary">Cancel</a>
                        <button class="btn btn-shl-primary" type="submit">
                            <i class="la la-check-circle"></i> Add Room
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
