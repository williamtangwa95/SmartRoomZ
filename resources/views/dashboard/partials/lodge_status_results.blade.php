<!-- 4 Consistent Summary KPI Cards (No top lines) -->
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
                <span>Selected period capacity</span>
                <span class="kpi-pill">{{ $occupancyRate }}% Used</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Available Rooms</div>
                    <h3 class="kpi-value">{{ $availableRooms->count() }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-check-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Open for booking</span>
                <span class="kpi-pill">{{ 100 - $occupancyRate }}% Free</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-crimson">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Booked Rooms</div>
                    <h3 class="kpi-value">{{ $bookedRooms->count() }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-bed"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Occupied in range</span>
                <span class="kpi-pill">{{ $occupancyRate }}%</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-indigo">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Active Guests</div>
                    <h3 class="kpi-value">{{ $bookedGuests->count() }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-users"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Confirmed stays</span>
                <span class="kpi-pill">Paid / Adv</span>
            </div>
        </div>
    </div>
</div>

<!-- Side-by-Side Rooms Available & Booked Rooms (Grouped by Category) -->
@php
    $groupedAvailable = $availableRooms
        ->groupBy('roomtypeID')
        ->sortBy(fn ($rooms) => (float) ($rooms->first()?->roomType?->pricepernight ?? 0))
        ->values();

    $groupedBooked = $bookedRooms
        ->groupBy('roomtypeID')
        ->sortBy(fn ($rooms) => (float) ($rooms->first()?->roomType?->pricepernight ?? 0))
        ->values();

    $availCountsByType = $availableRooms->groupBy('roomtypeID')->map->count();
    $bookedCountsByType = $bookedRooms->groupBy('roomtypeID')->map->count();
@endphp
<div class="row">
    <div class="col-12 col-lg-6 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">
                    <i class="la la-check-circle text-success mr-1"></i> Rooms Available
                </div>
                <span class="status-pill confirm">{{ $availableRooms->count() }} Available</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover dash-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 52px;">SN</th>
                                <th>Category</th>
                                <th class="text-right text-nowrap">Rates (TZS)</th>
                                <th>Room List</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($groupedAvailable as $categoryRooms)
                                @php
                                    $rt = $categoryRooms->first()?->roomType;
                                    $rtId = $categoryRooms->first()?->roomtypeID;
                                    $availCnt = $categoryRooms->count();
                                    $totalInCat = $availCnt + (int) ($bookedCountsByType[$rtId] ?? 0);
                                    $sortedRooms = $categoryRooms->sortBy('roomnumber', SORT_NATURAL);
                                @endphp
                                <tr>
                                    <td class="text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $rt?->name ?? 'Uncategorized' }}</div>
                                        <small class="text-muted">{{ $availCnt }} / {{ $totalInCat }} {{ $totalInCat === 1 ? 'room' : 'rooms' }}</small>
                                    </td>
                                    <td class="text-right font-weight-bold text-nowrap">
                                        {{ number_format((float) ($rt?->pricepernight ?? 0)) }}
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap align-items-center" style="gap: 0.35rem;">
                                            @foreach($sortedRooms as $room)
                                                <span class="status-pill confirm" style="font-size: 0.76rem; padding: 0.22rem 0.55rem;">#{{ $room->roomnumber }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="la la-info-circle"></i> No available rooms for this date range.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">
                    <i class="la la-bed text-danger mr-1"></i> Booked Rooms
                </div>
                <span class="status-pill cancel">{{ $bookedRooms->count() }} Booked</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover dash-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 52px;">SN</th>
                                <th>Category</th>
                                <th class="text-right text-nowrap">Rates (TZS)</th>
                                <th>Room List</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($groupedBooked as $categoryRooms)
                                @php
                                    $rt = $categoryRooms->first()?->roomType;
                                    $rtId = $categoryRooms->first()?->roomtypeID;
                                    $bookedCnt = $categoryRooms->count();
                                    $totalInCat = $bookedCnt + (int) ($availCountsByType[$rtId] ?? 0);
                                    $sortedRooms = $categoryRooms->sortBy('roomnumber', SORT_NATURAL);
                                @endphp
                                <tr>
                                    <td class="text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $rt?->name ?? 'Uncategorized' }}</div>
                                        <small class="text-muted">{{ $bookedCnt }} / {{ $totalInCat }} {{ $totalInCat === 1 ? 'room' : 'rooms' }}</small>
                                    </td>
                                    <td class="text-right font-weight-bold text-nowrap">
                                        {{ number_format((float) ($rt?->pricepernight ?? 0)) }}
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap align-items-center" style="gap: 0.35rem;">
                                            @foreach($sortedRooms as $room)
                                                <span class="status-pill cancel" style="font-size: 0.76rem; padding: 0.22rem 0.55rem;">#{{ $room->roomnumber }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="la la-check-circle text-success"></i> No rooms booked in this date range.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Guest Booked List Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <div class="card-title">Guest Booked List</div>
                    <span class="status-pill advance" id="guestCountBadge">{{ $bookedGuests->count() }} {{ $bookedGuests->count() === 1 ? 'Guest' : 'Guests' }}</span>
                </div>
                <div class="status-search-wrap">
                    <i class="la la-search status-search-icon"></i>
                    <input type="text" id="guestFilterInput" class="form-control form-control-sm status-search-input" placeholder="Search guest, room, country...">
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover dash-table mb-0">
                        <thead>
                            <tr>
                                <th>SN</th>
                                <th>Guest</th>
                                <th>Gender</th>
                                <th>Country</th>
                                <th>Check-In</th>
                                <th>Check-Out</th>
                                <th>Room</th>
                                <th class="text-right">Unit Rate</th>
                                <th class="text-center">Days</th>
                                <th class="text-right">Amount</th>
                                <th class="text-right">Details</th>
                            </tr>
                        </thead>
                        <tbody id="guestBookedTableBody">
                            @forelse($bookedGuests as $booking)
                                @php
                                    $guest = $booking->guest;
                                    $currency = $guest?->currency ?? 'TZS.';
                                @endphp
                                <tr class="guest-row">
                                    <td class="text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="font-weight-bold">{{ $guest?->full_name }}</div>
                                        <small class="text-muted">{{ $guest?->phone }}</small>
                                    </td>
                                    <td>{{ $guest?->gender }}</td>
                                    <td>{{ $guest?->country }}</td>
                                    <td class="text-nowrap">{{ $booking->date_in }}</td>
                                    <td class="text-nowrap">{{ $booking->date_out }}</td>
                                    <td>
                                        <span class="status-pill cancel">#{{ $booking->room?->roomnumber }}</span>
                                    </td>
                                    <td class="text-right text-nowrap">{{ $currency }} {{ number_format($booking->room_rate) }}</td>
                                    <td class="text-center font-weight-bold">{{ $booking->bookingdays }}</td>
                                    <td class="text-right font-weight-bold text-nowrap">{{ $currency }} {{ number_format((float) $booking->totalprice) }}</td>
                                    <td class="text-right text-nowrap">
                                        <a href="{{ route('inhouse.show', $booking) }}" class="btn btn-xs btn-outline-primary">
                                            <i class="la la-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center text-muted py-4">
                                        <i class="la la-users"></i> No booked guests found for this period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
