@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-hotel"></i>
                <span>Room Inventory</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'State Hood Lodge' }}</span>
            </div>
            <h1 class="dash-hero-title">Room Management</h1>
            <p class="dash-hero-sub">
                View all physical lodge rooms, assigned categories, operational status, and nightly rates.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('rooms.create') }}" class="btn btn-hero-primary">
                <i class="la la-bed"></i> Add Room
            </a>
            <a href="{{ route('categories.index') }}" class="btn btn-hero-ghost">
                <i class="la la-tasks"></i> Categories
            </a>
            <a href="{{ route('lodge.status') }}" class="btn btn-hero-ghost">
                <i class="la la-bar-chart-o"></i> Rooms Status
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
                    <div class="kpi-label">Total Rooms</div>
                    <h3 class="kpi-value">{{ $totalRooms }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-hotel"></i></div>
            </div>
            <div class="kpi-foot">
                <span>All physical units</span>
                <span class="kpi-pill">Inventory</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Active Rooms</div>
                    <h3 class="kpi-value">{{ $activeRooms }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-check-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Available for allocation</span>
                <span class="kpi-pill">Active</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-slate">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Inactive Rooms</div>
                    <h3 class="kpi-value">{{ $inactiveRooms }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-wrench"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Out of service / hold</span>
                <span class="kpi-pill">Inactive</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-indigo">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Room Categories</div>
                    <h3 class="kpi-value">{{ $categoriesCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-tasks"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Configured rate classes</span>
                <span class="kpi-pill">Tiers</span>
            </div>
        </div>
    </div>
</div>

<!-- Room List Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <div class="card-title">Room List</div>
                    <span class="status-pill confirm">{{ $totalRooms }} Rooms</span>
                </div>
                <div class="action-btn-group">
                    <button type="button" class="btn btn-xs btn-primary room-filter-btn" data-filter="">All</button>
                    <button type="button" class="btn btn-xs btn-outline-success room-filter-btn" data-filter="Active">Active</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary room-filter-btn" data-filter="Inactive">Inactive</button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover dash-table mt-1 mb-0" id="dataTables-example">
                        <thead>
                            <tr>
                                <th>SN</th>
                                <th>Room</th>
                                <th>Category &amp; Description</th>
                                <th class="text-center">Capacity</th>
                                <th class="text-right">Local (TZS)</th>
                                <th class="text-right">Foreigner (USD)</th>
                                <th>Status</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rooms as $room)
                                @php
                                    $isActive = $room->status === 'Active';
                                @endphp
                                <tr>
                                    <td class="text-muted">{{ $loop->iteration }}</td>
                                    <td class="text-nowrap">
                                        <span class="status-pill {{ $isActive ? 'confirm' : 'cancel' }}">#{{ $room->roomnumber }}</span>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold">{{ $room->roomType?->name }}</div>
                                        <small class="text-muted">{{ $room->roomType?->description }}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-light border">{{ $room->roomType?->capacity }}</span>
                                    </td>
                                    <td class="text-right font-weight-bold text-nowrap">
                                        TZS {{ number_format((float) $room->roomType?->pricepernight) }}
                                    </td>
                                    <td class="text-right font-weight-bold text-primary text-nowrap">
                                        USD {{ number_format((float) $room->roomType?->pricepernightForeigner) }}
                                    </td>
                                    <td>
                                        <span class="status-pill {{ $isActive ? 'confirm' : 'cancel' }}">{{ $room->status }}</span>
                                    </td>
                                    <td class="text-right text-nowrap">
                                        <div class="action-btn-group justify-content-end">
                                            <a href="{{ route('rooms.edit', $room) }}" class="btn btn-xs btn-success">
                                                <i class="la la-edit"></i> Edit
                                            </a>
                                            @if($room->bookings_count >= 1)
                                                <button type="button" class="btn btn-xs btn-danger" disabled title="Room has booking history">
                                                    <i class="la la-trash"></i> Delete
                                                </button>
                                            @else
                                                <form method="POST" action="{{ route('rooms.destroy', $room) }}" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-xs btn-danger delete-room-btn"
                                                            data-label="Room #{{ $room->roomnumber }} ({{ $room->roomType?->name }})">
                                                        <i class="la la-trash"></i> Delete
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        $('.room-filter-btn').on('click', function () {
            var val = $(this).data('filter');
            $('.room-filter-btn').removeClass('btn-primary btn-success btn-secondary')
                .addClass('btn-outline-secondary');

            if (val === 'Active') {
                $(this).removeClass('btn-outline-secondary').addClass('btn-success');
            } else if (val === 'Inactive') {
                $(this).removeClass('btn-outline-secondary').addClass('btn-secondary');
            } else {
                $(this).removeClass('btn-outline-secondary').addClass('btn-primary');
            }

            if ($.fn.dataTable.isDataTable('#dataTables-example')) {
                var oTable = $('#dataTables-example').dataTable();
                oTable.fnFilter(val);
            }
        });

        $(document).on('click', '.delete-room-btn', function () {
            var form = $(this).closest('form');
            var label = $(this).data('label');
            Swal.fire({
                title: 'Delete Room?',
                text: 'Are you sure you want to delete ' + label + '?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#c81e2b',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, Delete'
            }).then(function (result) {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>
@endpush
