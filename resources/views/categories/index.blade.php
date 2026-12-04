@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-tasks"></i>
                <span>Room Inventory</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'State Hood Lodge' }}</span>
            </div>
            <h1 class="dash-hero-title">Room Categories &amp; Rates</h1>
            <p class="dash-hero-sub">
                Configure room tiers, occupancy capacities, and nightly local (TZS) &amp; international (USD) pricing.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('categories.create') }}" class="btn btn-hero-primary">
                <i class="la la-plus"></i> Add Category
            </a>
            <a href="{{ route('rooms.index') }}" class="btn btn-hero-ghost">
                <i class="la la-hotel"></i> Manage Rooms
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
                    <div class="kpi-label">Room Categories</div>
                    <h3 class="kpi-value">{{ $totalCategories }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-tasks"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Active rate tiers</span>
                <span class="kpi-pill">Tiers</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-indigo">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Physical Rooms</div>
                    <h3 class="kpi-value">{{ $physicalRoomsCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-hotel"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Assigned across categories</span>
                <span class="kpi-pill">Rooms</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Lowest Local Rate</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($minLocalRate) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-tag"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Entry nightly rate</span>
                <span class="kpi-pill">TZS</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-crimson">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Highest Local Rate</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($maxLocalRate) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-star"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Premium nightly rate</span>
                <span class="kpi-pill">TZS</span>
            </div>
        </div>
    </div>
</div>

<!-- Room Categories Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <div class="card-title">Room Category List</div>
                    <span class="status-pill confirm">{{ $totalCategories }} Categories</span>
                </div>
                <a href="{{ route('categories.create') }}" class="btn btn-xs btn-shl-primary">
                    <i class="la la-plus"></i> Add Category
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover dash-table mt-1 mb-0" id="dataTables-example">
                        <thead>
                            <tr>
                                <th>SN</th>
                                <th>Room Category</th>
                                <th class="text-center">Capacity</th>
                                <th class="text-center">Rooms</th>
                                <th class="text-right">Local Rate (TZS)</th>
                                <th class="text-right">Foreigner Rate (USD)</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($categories as $category)
                                @php
                                    $physicalRooms = max(0, (int) $category->rooms_count - 1);
                                @endphp
                                <tr>
                                    <td class="text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="font-weight-bold">{{ $category->name }}</div>
                                        <small class="text-muted">{{ $category->description }}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-light border">{{ $category->capacity }} {{ $category->capacity == 1 ? 'Guest' : 'Guests' }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="status-pill advance">{{ $physicalRooms }} Room{{ $physicalRooms === 1 ? '' : 's' }}</span>
                                    </td>
                                    <td class="text-right font-weight-bold text-nowrap">
                                        TZS {{ number_format((float) $category->pricepernight) }}
                                    </td>
                                    <td class="text-right font-weight-bold text-primary text-nowrap">
                                        USD {{ number_format((float) $category->pricepernightForeigner) }}
                                    </td>
                                    <td class="text-right text-nowrap">
                                        <div class="action-btn-group justify-content-end">
                                            <a href="{{ route('categories.edit', $category) }}" class="btn btn-xs btn-success">
                                                <i class="la la-edit"></i> Edit
                                            </a>
                                            @if($category->rooms_count >= 2)
                                                <button type="button" class="btn btn-xs btn-danger" disabled title="Remove assigned rooms first">
                                                    <i class="la la-trash"></i> Delete
                                                </button>
                                            @else
                                                <form method="POST" action="{{ route('categories.destroy', $category) }}" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-xs btn-danger delete-category-btn"
                                                            data-name="{{ $category->name }}">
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
    $(document).on('click', '.delete-category-btn', function () {
        var form = $(this).closest('form');
        var name = $(this).data('name');
        Swal.fire({
            title: 'Delete Room Category?',
            text: 'Are you sure you want to delete room category "' + name + '"?',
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
</script>
@endpush
