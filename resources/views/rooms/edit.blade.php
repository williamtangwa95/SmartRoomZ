@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-edit"></i>
                <span>Room Inventory</span>
                <span>&bull;</span>
                <span>Room #{{ $room->roomnumber }}</span>
            </div>
            <h1 class="dash-hero-title">Edit Room Information</h1>
            <p class="dash-hero-sub">
                Update room number, reassign room category, or toggle active/inactive availability.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('rooms.index') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Room List
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">Room #{{ $room->roomnumber }}</div>
                <span class="status-pill {{ $room->status === 'Active' ? 'confirm' : 'cancel' }}">{{ $room->status }}</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('rooms.update', $room) }}" class="shl-form">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-12 col-md-4 form-group">
                            <label for="room_number">Room Number <span class="text-danger">*</span></label>
                            <input id="room_number" type="text" name="room_number" value="{{ old('room_number', $room->roomnumber) }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="roomtype">Room Type <span class="text-danger">*</span></label>
                            <select id="roomtype" name="roomtype" class="form-control" required>
                                <option value="">Select Room Type</option>
                                @foreach($roomTypes as $rt)
                                    <option value="{{ $rt->roomtypeID }}" {{ (string) old('roomtype', $room->roomtypeID) === (string) $rt->roomtypeID ? 'selected' : '' }}>
                                        {{ $rt->name }} (TZS {{ number_format((float) $rt->pricepernight) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="roomstatus">Room Status <span class="text-danger">*</span></label>
                            <select id="roomstatus" name="roomstatus" class="form-control" required>
                                <option value="Active" {{ old('roomstatus', $room->status) === 'Active' ? 'selected' : '' }}>Active</option>
                                <option value="Inactive" {{ old('roomstatus', $room->status) === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 mt-2 border-top" style="gap: 0.6rem;">
                        <a href="{{ route('rooms.index') }}" class="btn btn-shl-secondary">Cancel</a>
                        <button type="submit" class="btn btn-shl-primary">
                            <i class="la la-save"></i> Update Room
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
