@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Executive Super Admin Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-shield"></i>
                <span>Platform Administration</span>
                <span>&bull;</span>
                <span>Multi-Tenant Control Center</span>
            </div>
            <h1 class="dash-hero-title">Super Admin Dashboard</h1>
            <p class="dash-hero-sub">
                Register hotels, lodges, and guest houses, provision Owner accounts, and monitor platform tenants.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('super-admin.properties.create') }}" class="btn btn-hero-primary">
                <i class="la la-plus-circle"></i> Register Property &amp; Owner
            </a>
        </div>
    </div>
</div>

<!-- 4 Clean Summary KPI Cards (No top lines) -->
<div class="row">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-blue">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Registered Properties</div>
                    <h3 class="kpi-value">{{ $totalProperties }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-institution"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $hotelsCount }} Hotels &bull; {{ $lodgesCount }} Lodges &bull; {{ $guestHousesCount }} Guest Houses</span>
                <span class="kpi-pill">Tenants</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Active Properties</div>
                    <h3 class="kpi-value">{{ $activeProperties }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-check-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $suspendedProperties }} suspended property</span>
                <span class="kpi-pill">Live</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-indigo">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Platform Users</div>
                    <h3 class="kpi-value">{{ $totalStaff }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-users"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Owners, managers &amp; staff</span>
                <span class="kpi-pill">Accounts</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-crimson">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Total Rooms &amp; Bookings</div>
                    <h3 class="kpi-value">{{ $totalRooms }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-bed"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $totalBookings }} total reservations</span>
                <span class="kpi-pill">Inventory</span>
            </div>
        </div>
    </div>
</div>

<!-- Properties Directory Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <div class="card-title">Registered Hotels, Lodges &amp; Guest Houses</div>
                    <span class="status-pill confirm">{{ $totalProperties }} Properties</span>
                </div>
                <div class="action-btn-group">
                    <a href="{{ route('super-admin.properties.create') }}" class="btn btn-xs btn-shl-primary">
                        <i class="la la-plus"></i> New Property
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if($properties->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="la la-institution" style="font-size: 2.6rem; opacity: 0.45;"></i>
                        <p class="mt-2 mb-2 font-weight-bold text-dark">No properties registered yet.</p>
                        <a href="{{ route('super-admin.properties.create') }}" class="btn btn-sm btn-shl-primary">
                            <i class="la la-plus-circle"></i> Register First Property
                        </a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover dash-table mt-1 mb-0" id="dataTables-example">
                            <thead>
                                <tr>
                                    <th>SN</th>
                                    <th>Property Name &amp; Reg No</th>
                                    <th>Type</th>
                                    <th>Owner (Login Phone)</th>
                                    <th>Contact &amp; Location</th>
                                    <th class="text-center">Categories</th>
                                    <th class="text-center">Rooms</th>
                                    <th class="text-center">Staff</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($properties as $index => $property)
                                    @php
                                        $owner = $property->staff->first();
                                        $isActive = strtolower((string) $property->status) === 'active';
                                    @endphp
                                    <tr>
                                        <td class="text-muted">{{ $index + 1 }}</td>
                                        <td>
                                            <div class="font-weight-bold text-dark">{{ $property->name }}</div>
                                            <small class="text-muted">{{ $property->hotelRegNo ?: 'No Reg #' }} &bull; {{ $property->stars ?? 0 }}★</small>
                                        </td>
                                        <td>
                                            <span class="status-pill advance">{{ $property->property_type ?: 'Lodge' }}</span>
                                        </td>
                                        <td>
                                            @if($owner)
                                                <div class="font-weight-bold text-dark">{{ $owner->full_name }}</div>
                                                <small class="text-muted"><i class="la la-phone"></i> {{ $owner->phonenumber }}</small>
                                            @else
                                                <span class="text-muted small">No Owner assigned</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="text-nowrap">{{ $property->phone }}</div>
                                            <small class="text-muted">{{ $property->address }}</small>
                                        </td>
                                        <td class="text-center font-weight-bold">{{ $property->room_types_count }}</td>
                                        <td class="text-center font-weight-bold">{{ $property->rooms_count }}</td>
                                        <td class="text-center font-weight-bold">{{ $property->staff_count }}</td>
                                        <td>
                                            <span class="status-pill {{ $isActive ? 'confirm' : 'cancel' }}">
                                                {{ $property->status ?: 'Active' }}
                                            </span>
                                        </td>
                                        <td class="text-right text-nowrap">
                                            <div class="action-btn-group justify-content-end">
                                                <a href="{{ route('super-admin.properties.edit', $property) }}" class="btn btn-xs btn-outline-primary" title="Edit Property">
                                                    <i class="la la-edit"></i> Edit
                                                </a>
                                                @if($owner)
                                                    <form method="POST" action="{{ route('super-admin.properties.reset-owner-password', $property) }}" class="d-inline">
                                                        @csrf
                                                        <button type="button" class="btn btn-xs btn-outline-warning sa-reset-owner-btn"
                                                                data-name="{{ $owner->full_name }}"
                                                                data-property="{{ $property->name }}"
                                                                title="Reset Owner Password to 'password'">
                                                            <i class="la la-key"></i> Reset Owner
                                                        </button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('super-admin.properties.toggle-status', $property) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-xs {{ $isActive ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                                        <i class="la {{ $isActive ? 'la-ban' : 'la-check' }}"></i> {{ $isActive ? 'Suspend' : 'Activate' }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).on('click', '.sa-reset-owner-btn', function () {
        const form = $(this).closest('form');
        const ownerName = $(this).data('name');
        const propertyName = $(this).data('property');
        Swal.fire({
            title: 'Reset Owner Password?',
            text: 'Reset password for ' + ownerName + ' (' + propertyName + ') to "password"?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#c81e2b',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Reset'
        }).then(function (result) {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
</script>
@endpush
