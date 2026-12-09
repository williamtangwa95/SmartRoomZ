@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-calendar"></i>
                <span>{{ $todayLabel }}</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'SmartRoomZ System' }}</span>
            </div>
            <h1 class="dash-hero-title">Coming In-House Guests</h1>
            <p class="dash-hero-sub">
                Upcoming confirmed and paid reservations scheduled to check in on future dates.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('inhouse.index') }}" class="btn btn-hero-primary">
                <i class="la la-users"></i> In-House Now
            </a>
            <a href="{{ route('lodge.status') }}" class="btn btn-hero-ghost">
                <i class="la la-bar-chart-o"></i> Vacancies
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
                    <div class="kpi-label">Upcoming Stays</div>
                    <h3 class="kpi-value">{{ $totalComing }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-calendar"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Confirmed future arrivals</span>
                <span class="kpi-pill">Upcoming</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-indigo">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Expected Guests</div>
                    <h3 class="kpi-value">{{ $totalOccupants }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-users"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $totalAdults }} Adult(s), {{ $totalChildren }} Child(ren)</span>
                <span class="kpi-pill">Guests</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Fully Paid</div>
                    <h3 class="kpi-value">{{ $paidCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-check-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Settled upcoming stays</span>
                <span class="kpi-pill">Paid</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-amber">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Advance Payment</div>
                    <h3 class="kpi-value">{{ $advanceCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-money"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Balance due on arrival</span>
                <span class="kpi-pill">Advance</span>
            </div>
        </div>
    </div>
</div>

<!-- Coming In-House Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <div class="card-title">Upcoming Confirmed &amp; Paid Reservations</div>
                    <span class="status-pill advance">{{ $totalComing }} Scheduled</span>
                </div>
                <div class="action-btn-group">
                    <a href="{{ route('guests.create') }}" class="btn btn-xs btn-primary">
                        <i class="la la-user-plus"></i> Register Guest
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if($bookings->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="la la-calendar" style="font-size: 2.5rem; opacity: 0.45;"></i>
                        <p class="mt-2 mb-3 font-weight-bold">No upcoming confirmed &amp; paid bookings scheduled.</p>
                        <a href="{{ route('guests.create') }}" class="btn btn-xs btn-primary">
                            <i class="la la-user-plus"></i> Register New Guest
                        </a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover dash-table mt-1 mb-0" id="dataTables-example">
                            <thead>
                                <tr>
                                    <th>SN</th>
                                    <th>Guest</th>
                                    <th>Country</th>
                                    <th>Room</th>
                                    <th>Arrival &amp; Stay Period</th>
                                    <th class="text-right">Rate</th>
                                    <th class="text-right">Total</th>
                                    <th>Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($bookings as $booking)
                                    @php
                                        $guest = $booking->guest;
                                        $payment = $booking->payment;
                                        $currency = $guest?->currency ?? 'TZS.';
                                        $payStatus = $payment?->paymentstatus ?? 'Paid';
                                        $isPaid = strtolower($payStatus) === 'paid';
                                        $daysUntil = $booking->date_in
                                            ? (int) $today->diffInDays(\Carbon\Carbon::parse($booking->date_in, 'Africa/Nairobi')->startOfDay(), false)
                                            : 0;
                                    @endphp
                                    <tr>
                                        <td class="text-muted">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="font-weight-bold">{{ $guest?->full_name }}</div>
                                            <small class="text-muted">{{ $guest?->phone }} &bull; {{ $guest?->gender }}</small>
                                        </td>
                                        <td>{{ $guest?->country }}</td>
                                        <td class="text-nowrap">
                                            <span class="status-pill confirm">#{{ $booking->room?->roomnumber }}</span>
                                            <div class="small text-muted mt-1">{{ $booking->room?->roomType?->name }}</div>
                                        </td>
                                        <td class="text-nowrap">
                                            <div>{{ $booking->date_in }} &rarr; {{ $booking->date_out }}</div>
                                            <small class="text-muted">
                                                {{ $booking->bookingdays }} {{ $booking->bookingdays == 1 ? 'Night' : 'Nights' }}
                                                @if($daysUntil === 0)
                                                    &bull; <span class="text-warning font-weight-bold">Today</span>
                                                @else
                                                    &bull; <span class="text-primary font-weight-bold">In {{ $daysUntil }} {{ $daysUntil === 1 ? 'day' : 'days' }}</span>
                                                @endif
                                            </small>
                                        </td>
                                        <td class="text-right text-nowrap">{{ $currency }} {{ number_format($booking->room_rate) }}</td>
                                        <td class="text-right font-weight-bold text-nowrap">{{ $currency }} {{ number_format((float) $booking->totalprice) }}</td>
                                        <td>
                                            <span class="status-pill {{ $isPaid ? 'paid' : 'advance' }}">{{ $payStatus }}</span>
                                        </td>
                                        <td class="text-right text-nowrap">
                                            <div class="action-btn-group flex-nowrap justify-content-end" style="white-space: nowrap;">
                                                <a href="{{ route('inhouse.show', $booking) }}" class="btn btn-xs btn-primary" title="View Guest Details">
                                                    <i class="la la-user"></i> View
                                                </a>
                                                <button type="button" class="btn btn-xs btn-info swap-room-btn"
                                                        data-swap-url="{{ route('inhouse.swap', $booking) }}"
                                                        data-swap-rooms-url="{{ route('inhouse.swap-rooms', $booking) }}"
                                                        data-guest="{{ $guest?->full_name }}"
                                                        data-room="#{{ $booking->room?->roomnumber }} ({{ $booking->room?->roomType?->name }})"
                                                        title="Swap Room">
                                                    <i class="la la-exchange"></i> Swap
                                                </button>
                                                <button type="button" class="btn btn-xs btn-warning reschedule-btn"
                                                        data-action="{{ route('inhouse.reschedule', $booking) }}"
                                                        data-availability-url="{{ route('inhouse.reschedule-availability', $booking) }}"
                                                        data-guest="{{ $guest?->full_name }}"
                                                        data-room="#{{ $booking->room?->roomnumber }} ({{ $booking->room?->roomType?->name }})"
                                                        data-room-id="{{ $booking->roomID }}"
                                                        data-datein="{{ $booking->date_in }}"
                                                        data-dateout="{{ $booking->date_out }}"
                                                        data-rate="{{ $booking->room_rate }}"
                                                        data-currency="{{ $currency }}"
                                                        title="Reschedule Stay Dates">
                                                    <i class="la la-calendar"></i> Reschedule
                                                </button>
                                                <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" class="btn btn-xs btn-outline-secondary" title="Print Invoice">
                                                    <i class="la la-print"></i>
                                                </a>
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

<!-- Reschedule Stay & Rate Modal -->
<div class="modal fade shl-modal" id="rescheduleModal" tabindex="-1" role="dialog" aria-labelledby="rescheduleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" style="max-width: 860px;" role="document">
        <div class="modal-content">
            <div class="modal-header py-3">
                <div class="shl-modal-head-info">
                    <div class="shl-modal-icon"><i class="la la-calendar"></i></div>
                    <div>
                        <h5 class="modal-title" id="rescheduleModalLabel">Reschedule Stay &amp; Room Rate</h5>
                        <p class="shl-modal-sub">Update stay dates, room category/rate, and record reschedule reason</p>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="" id="rescheduleForm" class="shl-form" onsubmit="return validateRescheduleDates();">
                @csrf
                <div class="modal-body py-3">
                    <!-- Compact Horizontal Booking Summary -->
                    <div class="p-2 px-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                        <div class="row align-items-center text-left">
                            <div class="col-12 col-md-4 mb-2 mb-md-0">
                                <div class="small text-muted" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;">Guest</div>
                                <strong class="text-dark" id="reschedGuestName">—</strong>
                            </div>
                            <div class="col-6 col-md-4 border-md-left">
                                <div class="small text-muted" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;">Current Room</div>
                                <strong class="text-danger" id="reschedRoomLabel">—</strong>
                            </div>
                            <div class="col-6 col-md-4 border-md-left">
                                <div class="small text-muted" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;">Current Rate</div>
                                <strong class="text-dark" id="reschedRateLabel">—</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Two-column Form Layout -->
                    <div class="row">
                        <!-- Left Column: Category, Dates, Availability & Room -->
                        <div class="col-12 col-md-7 pr-md-3">
                            <div class="form-group mb-2">
                                <label for="reschedCategorySelect" class="mb-1">Room Category / Rate</label>
                                <select id="reschedCategorySelect" name="roomtype_id" class="form-control">
                                    <option value="">Loading categories...</option>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-12 col-sm-6 form-group mb-2">
                                    <label for="reschedDateIn" class="mb-1">New Check-In Date <span class="text-danger">*</span></label>
                                    <input id="reschedDateIn" type="date" name="datein" class="form-control" required>
                                </div>
                                <div class="col-12 col-sm-6 form-group mb-2">
                                    <label for="reschedDateOut" class="mb-1">New Check-Out Date <span class="text-danger">*</span></label>
                                    <input id="reschedDateOut" type="date" name="dateout" class="form-control" required>
                                </div>
                            </div>

                            <div class="p-2 px-3 mb-2" style="background: #f1f5f9; border-radius: 8px;">
                                <div class="d-flex justify-content-between align-items-center small">
                                    <span class="text-muted">Updated Stay: <strong class="text-dark" id="reschedNightsPreview">—</strong></span>
                                    <span class="text-muted">Updated Total: <strong class="text-danger" id="reschedTotalPreview">—</strong></span>
                                </div>
                            </div>

                            <!-- Live Room Availability Check Result -->
                            <div id="reschedAvailabilityBox" class="d-none mb-2"></div>

                            <div id="reschedSwitchRoomGroup" class="form-group mb-2 mb-md-0 d-none">
                                <label for="reschedRoomSelect" class="mb-1">Select Available Room <span class="text-danger">*</span></label>
                                <select id="reschedRoomSelect" name="roomID" class="form-control"></select>
                            </div>
                        </div>

                        <!-- Right Column: Financial Adjustment & Reason -->
                        <div class="col-12 col-md-5 pl-md-3 border-md-left">
                            <!-- Financial Adjustment Box (Upgrade / Downgrade / Extension) -->
                            <div id="reschedAdjustmentBox" class="p-3 mb-2 d-none" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                                <div class="d-flex justify-content-between align-items-center small mb-1">
                                    <span class="text-muted">Net Paid So Far</span>
                                    <strong class="text-dark" id="reschedNetPaidText">—</strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center small pb-2 border-bottom">
                                    <span class="text-muted">New Booking Total</span>
                                    <strong class="text-dark" id="reschedNewTotalText">—</strong>
                                </div>
                                <div id="reschedDiffStatus" class="mt-2"></div>

                                <div id="reschedTopUpOptions" class="mt-2 d-none">
                                    <input type="hidden" name="additional_pay_now" value="0">
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" id="reschedPayNowCheck" name="additional_pay_now" value="1">
                                        <label class="custom-control-label small font-weight-semibold text-dark" for="reschedPayNowCheck">
                                            Collect additional payment now
                                        </label>
                                    </div>
                                    <div id="reschedAdditionalMethodGroup" class="d-none">
                                        <label for="reschedAdditionalMethod" class="small mb-1">Payment Method</label>
                                        <select id="reschedAdditionalMethod" name="additional_payment_method" class="form-control">
                                            <option value="Cash">Cash</option>
                                            <option value="Mobile Money">Mobile Money</option>
                                            <option value="Bank">Bank</option>
                                        </select>
                                    </div>
                                </div>

                                <div id="reschedRefundOptions" class="mt-2 d-none">
                                    <label for="reschedRefundMethod" class="small mb-1">Refund Method <span class="text-danger">*</span></label>
                                    <select id="reschedRefundMethod" name="refund_method" class="form-control">
                                        <option value="Cash">Cash</option>
                                        <option value="Mobile Money">Mobile Money</option>
                                        <option value="Bank">Bank</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group mb-0">
                                <label for="reschedReasonInput" class="mb-1">Reason for Reschedule <span class="text-danger">*</span></label>
                                <textarea id="reschedReasonInput" name="reschedule_reason" class="form-control" rows="3" maxlength="255" placeholder="e.g. Guest requested room upgrade, date shift, early stay adjustment..." required></textarea>
                                <small class="form-text text-muted" style="font-size: 0.74rem;">Reason, staff name, and reschedule date/time will be recorded.</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-shl-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" id="reschedSaveBtn" class="btn btn-sm btn-shl-primary">
                        <i class="la la-check-circle"></i> Confirm Reschedule
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        let activeRate = 0;
        let activeCurrency = 'TZS.';
        let activeAvailabilityUrl = '';
        let categoriesLoaded = false;
        let selectedRoomTypeId = null;
        let checkRequest = null;

        function fmtMoney(amount) {
            return activeCurrency + ' ' + Number(amount || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
        }

        function addOneDay(dateStr) {
            const parts = dateStr.split('-').map(Number);
            const dt = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2] + 1));
            return dt.toISOString().split('T')[0];
        }

        function updateReschedulePreview() {
            const dIn = $('#reschedDateIn').val();
            const dOut = $('#reschedDateOut').val();
            if (!dIn || !dOut) {
                $('#reschedNightsPreview').text('—');
                $('#reschedTotalPreview').text('—');
                return;
            }
            const nights = Math.round((new Date(dOut) - new Date(dIn)) / 86400000);
            if (nights > 0) {
                $('#reschedNightsPreview').text(nights + (nights === 1 ? ' Night' : ' Nights'));
                $('#reschedTotalPreview').text(fmtMoney(nights * activeRate));
            } else {
                $('#reschedNightsPreview').text('Invalid dates');
                $('#reschedTotalPreview').text('—');
            }
        }

        function renderAdjustmentBox(res) {
            const adjBox = $('#reschedAdjustmentBox');
            const diffStatus = $('#reschedDiffStatus');
            const topUpOpts = $('#reschedTopUpOptions');
            const refundOpts = $('#reschedRefundOptions');

            $('#reschedNetPaidText').text(fmtMoney(res.netPaid));
            $('#reschedNewTotalText').text(fmtMoney(res.newTotal));

            const diff = Math.round(Number(res.difference || 0));
            topUpOpts.addClass('d-none');
            refundOpts.addClass('d-none');
            $('#reschedRefundMethod').prop('disabled', true);
            $('#reschedPayNowCheck').prop('disabled', true);
            $('#reschedAdditionalMethod').prop('disabled', true);

            if (diff > 0) {
                diffStatus.html(
                    '<div class="d-flex justify-content-between align-items-center text-warning font-weight-semibold small">' +
                        '<span><i class="la la-arrow-up"></i> Additional Amount Due</span>' +
                        '<span>+' + fmtMoney(diff) + '</span>' +
                    '</div>'
                );
                topUpOpts.removeClass('d-none');
                $('#reschedPayNowCheck').prop('disabled', false);
                $('#reschedAdditionalMethod').prop('disabled', !$('#reschedPayNowCheck').is(':checked'));
                $('#reschedAdditionalMethodGroup').toggleClass('d-none', !$('#reschedPayNowCheck').is(':checked'));
            } else if (diff < 0) {
                diffStatus.html(
                    '<div class="d-flex justify-content-between align-items-center text-danger font-weight-semibold small">' +
                        '<span><i class="la la-arrow-down"></i> Refund Due to Guest</span>' +
                        '<span>' + fmtMoney(Math.abs(diff)) + '</span>' +
                    '</div>'
                );
                refundOpts.removeClass('d-none');
                $('#reschedRefundMethod').prop('disabled', false);
            } else {
                diffStatus.html(
                    '<div class="small text-success"><i class="la la-check"></i> No price difference (fully balanced).</div>'
                );
            }

            adjBox.removeClass('d-none');
        }

        function checkRescheduleAvailability() {
            const dIn = $('#reschedDateIn').val();
            const dOut = $('#reschedDateOut').val();
            const box = $('#reschedAvailabilityBox');
            const switchGroup = $('#reschedSwitchRoomGroup');
            const roomSelect = $('#reschedRoomSelect');
            const saveBtn = $('#reschedSaveBtn');
            const catSelect = $('#reschedCategorySelect');

            if (!activeAvailabilityUrl || !dIn || !dOut || dOut <= dIn) {
                box.addClass('d-none').empty();
                switchGroup.addClass('d-none');
                $('#reschedAdjustmentBox').addClass('d-none');
                roomSelect.empty().prop('disabled', true);
                saveBtn.prop('disabled', true);
                return;
            }

            if (checkRequest) {
                checkRequest.abort();
            }

            box.removeClass('d-none').html(
                '<div class="small text-muted py-1"><i class="la la-spinner la-spin"></i> Checking room availability &amp; rate...</div>'
            );
            switchGroup.addClass('d-none');
            roomSelect.empty().prop('disabled', true);
            saveBtn.prop('disabled', true);

            const params = { datein: dIn, dateout: dOut };
            if (selectedRoomTypeId) {
                params.roomtype_id = selectedRoomTypeId;
            }

            checkRequest = $.getJSON(activeAvailabilityUrl, params)
                .done(function (res) {
                    if (!res.ok) {
                        box.html('<div class="alert alert-danger mb-0 py-2 px-3 small">' + $('<div>').text(res.message || 'Unavailable').html() + '</div>');
                        return;
                    }

                    if (!categoriesLoaded && Array.isArray(res.categories)) {
                        catSelect.empty();
                        res.categories.forEach(function (cat) {
                            const label = cat.name + ' (' + fmtMoney(cat.rate) + ' / night)';
                            const opt = $('<option>')
                                .val(cat.roomtypeID)
                                .text(label)
                                .attr('data-rate', cat.rate);
                            if (Number(cat.roomtypeID) === Number(res.selectedRoomTypeID)) {
                                opt.prop('selected', true);
                                selectedRoomTypeId = cat.roomtypeID;
                            }
                            catSelect.append(opt);
                        });
                        categoriesLoaded = true;
                    }

                    activeRate = Number(res.selectedRate || activeRate);
                    updateReschedulePreview();
                    renderAdjustmentBox(res);

                    const rooms = res.availableRooms || [];
                    if (res.isSameCategory && res.roomAvailable) {
                        box.html(
                            '<div class="alert alert-success mb-0 py-2 px-3" style="border-radius:8px; font-size:0.84rem;">' +
                                '<i class="la la-check-circle mr-1"></i> ' +
                                '<strong>Room #' + $('<div>').text(res.currentRoomNumber).html() + '</strong> is available for ' + dIn + ' to ' + dOut + '.' +
                            '</div>'
                        );
                        switchGroup.addClass('d-none');
                        roomSelect.empty().prop('disabled', true);
                        saveBtn.prop('disabled', false);
                    } else if (rooms.length > 0) {
                        const msg = res.isSameCategory
                            ? ($('<div>').text(res.conflictMessage || 'Assigned room is occupied on these dates.').html() + ' Choose another available room below to proceed.')
                            : ('Select an available room in the new category below (' + rooms.length + ' available).');
                        const alertClass = res.isSameCategory ? 'alert-warning' : 'alert-info';
                        const iconClass = res.isSameCategory ? 'la-exclamation-triangle' : 'la-exchange-alt';

                        box.html(
                            '<div class="alert ' + alertClass + ' mb-0 py-2 px-3" style="border-radius:8px; font-size:0.84rem;">' +
                                '<i class="la ' + iconClass + ' mr-1"></i> ' + msg +
                            '</div>'
                        );
                        roomSelect.empty().prop('disabled', false);
                        rooms.forEach(function (r) {
                            roomSelect.append($('<option>').val(r.roomID).text('Room #' + r.roomnumber));
                        });
                        switchGroup.removeClass('d-none');
                        saveBtn.prop('disabled', false);
                    } else {
                        box.html(
                            '<div class="alert alert-danger mb-0 py-2 px-3" style="border-radius:8px; font-size:0.84rem;">' +
                                '<i class="la la-times-circle mr-1"></i> ' +
                                $('<div>').text(res.conflictMessage || 'No rooms are available in this category for the selected dates.').html() +
                            '</div>'
                        );
                        switchGroup.addClass('d-none');
                        roomSelect.empty().prop('disabled', true);
                        saveBtn.prop('disabled', true);
                    }
                })
                .fail(function (xhr, status) {
                    if (status === 'abort') return;
                    box.html('<div class="alert alert-warning mb-0 py-2 px-3 small">Could not verify availability. Server check will validate on save.</div>');
                    saveBtn.prop('disabled', false);
                });
        }

        window.validateRescheduleDates = function () {
            const dIn = $('#reschedDateIn').val();
            const dOut = $('#reschedDateOut').val();
            const reason = ($('#reschedReasonInput').val() || '').trim();
            if (!dIn || !dOut || dOut <= dIn) {
                Swal.fire({
                    text: 'Check-out date must be after Check-in date.',
                    icon: 'warning'
                });
                return false;
            }
            if (reason.length < 3) {
                Swal.fire({
                    text: 'Please provide a reason for rescheduling (at least 3 characters).',
                    icon: 'warning'
                });
                return false;
            }
            return true;
        };

        $(document).on('click', '.reschedule-btn', function () {
            activeRate = parseFloat($(this).data('rate') || '0');
            activeCurrency = $(this).data('currency') || 'TZS.';
            activeAvailabilityUrl = $(this).data('availability-url') || '';
            categoriesLoaded = false;
            selectedRoomTypeId = null;

            const dIn = $(this).data('datein');
            const dOut = $(this).data('dateout');

            $('#rescheduleForm').attr('action', $(this).data('action'));
            $('#reschedGuestName').text($(this).data('guest'));
            $('#reschedRoomLabel').text($(this).data('room'));
            $('#reschedRateLabel').text(fmtMoney(activeRate) + ' / night');
            $('#reschedReasonInput').val('');
            $('#reschedPayNowCheck').prop('checked', false);
            $('#reschedAdditionalMethodGroup').addClass('d-none');
            $('#reschedCategorySelect').html('<option value="">Loading categories...</option>');

            $('#reschedDateIn').val(dIn);
            $('#reschedDateOut').attr('min', addOneDay(dIn)).val(dOut);
            updateReschedulePreview();
            $('#rescheduleModal').modal('show');
            checkRescheduleAvailability();
        });

        $('#reschedCategorySelect').on('change', function () {
            selectedRoomTypeId = $(this).val();
            const optRate = Number($(this).find(':selected').attr('data-rate') || activeRate);
            activeRate = optRate;
            updateReschedulePreview();
            checkRescheduleAvailability();
        });

        $('#reschedPayNowCheck').on('change', function () {
            const checked = $(this).is(':checked');
            $('#reschedAdditionalMethodGroup').toggleClass('d-none', !checked);
            $('#reschedAdditionalMethod').prop('disabled', !checked);
        });

        $('#reschedDateIn').on('change', function () {
            if (!this.value) return;
            const minOut = addOneDay(this.value);
            $('#reschedDateOut').attr('min', minOut);
            if (!$('#reschedDateOut').val() || $('#reschedDateOut').val() <= this.value) {
                $('#reschedDateOut').val(minOut);
            }
            updateReschedulePreview();
            checkRescheduleAvailability();
        });

        $('#reschedDateOut').on('change', function () {
            updateReschedulePreview();
            checkRescheduleAvailability();
        });
    })();
</script>
@endpush

@include('inhouse.partials.swap-modal', ['redirectTo' => 'coming'])
