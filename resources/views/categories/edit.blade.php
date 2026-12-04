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
                <span>{{ $category->name }}</span>
            </div>
            <h1 class="dash-hero-title">Edit Room Category</h1>
            <p class="dash-hero-sub">
                Update category name, guest capacity, description, or nightly TZS/USD pricing.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('categories.index') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Category List
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">Category Edit Form</div>
                <span class="status-pill advance">Category #{{ $category->roomtypeID }}</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('categories.update', $category) }}" class="shl-form">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-12 col-md-6 form-group">
                            <label for="roomtype_name">Room Category <span class="text-danger">*</span></label>
                            <input id="roomtype_name" type="text" name="roomtype_name" value="{{ old('roomtype_name', $category->name) }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label for="capacity">Room Capacity <span class="text-danger">*</span></label>
                            <input id="capacity" type="number" min="1" name="capacity" value="{{ old('capacity', $category->capacity) }}" class="form-control" required>
                        </div>
                        <div class="col-12 form-group">
                            <label for="description">Room Description <span class="text-danger">*</span></label>
                            <textarea id="description" class="form-control" name="description" rows="3" required>{{ old('description', $category->description) }}</textarea>
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label for="pricepernight">Price per Night (TZS) <span class="text-danger">*</span></label>
                            <input id="pricepernight" type="number" step="0.01" min="0" name="pricepernight" value="{{ old('pricepernight', $category->pricepernight) }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label for="Foreigner">Foreigner Price per Night (USD) <span class="text-danger">*</span></label>
                            <input id="Foreigner" type="number" step="0.01" min="0" name="Foreigner" value="{{ old('Foreigner', $category->pricepernightForeigner) }}" class="form-control" required>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 mt-2 border-top" style="gap: 0.6rem;">
                        <a href="{{ route('categories.index') }}" class="btn btn-shl-secondary">Cancel</a>
                        <button type="submit" class="btn btn-shl-primary">
                            <i class="la la-save"></i> Update Category
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
