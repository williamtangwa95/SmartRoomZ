@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-tasks"></i>
                <span>Room Inventory</span>
                <span>&bull;</span>
                <span>New Category</span>
            </div>
            <h1 class="dash-hero-title">Category Registration</h1>
            <p class="dash-hero-sub">
                Create a new room category with local (TZS) and international (USD) nightly pricing.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('categories.index') }}" class="btn btn-hero-ghost">
                <i class="la la-list"></i> Category List
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">Room Category Details</div>
                <span class="small text-muted">Fields marked <span class="text-danger">*</span> are required</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('categories.store') }}" class="shl-form">
                    @csrf
                    <div class="row">
                        <div class="col-12 col-md-6 form-group">
                            <label for="roomtype_name">Category Name <span class="text-danger">*</span></label>
                            <input id="roomtype_name" type="text" name="roomtype_name" value="{{ old('roomtype_name') }}" class="form-control" required placeholder="e.g. Executive, Junior, Deluxe">
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label for="capacity">Capacity <span class="text-danger">*</span></label>
                            <select id="capacity" name="capacity" class="form-control" required>
                                <option value="">Select category capacity</option>
                                @foreach([1, 2, 3, 4] as $cap)
                                    <option value="{{ $cap }}" {{ (string) old('capacity') === (string) $cap ? 'selected' : '' }}>{{ $cap }} {{ $cap === 1 ? 'Guest' : 'Guests' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 form-group">
                            <label for="description">Description <span class="text-danger">*</span></label>
                            <textarea id="description" class="form-control" name="description" rows="3" required placeholder="Category features and amenities...">{{ old('description') }}</textarea>
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label for="pricepernight">Local Price per Night (TZS) <span class="text-danger">*</span></label>
                            <input id="pricepernight" type="number" step="0.01" min="0" name="pricepernight" value="{{ old('pricepernight') }}" class="form-control" required placeholder="e.g. 30000">
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label for="pricepernightForeigner">Foreigner Price per Night (USD) <span class="text-danger">*</span></label>
                            <input id="pricepernightForeigner" type="number" step="0.01" min="0" name="pricepernightForeigner" value="{{ old('pricepernightForeigner') }}" class="form-control" required placeholder="e.g. 15">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 mt-2 border-top" style="gap: 0.6rem;">
                        <button class="btn btn-shl-secondary" type="reset">Clear</button>
                        <a href="{{ route('categories.index') }}" class="btn btn-shl-secondary">Cancel</a>
                        <button class="btn btn-shl-primary" type="submit">
                            <i class="la la-check-circle"></i> Create Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
