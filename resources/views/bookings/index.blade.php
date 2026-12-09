@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-hotel"></i>
                <span>Reservations Queue</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'State Hood Lodge' }}</span>
            </div>
            <h1 class="dash-hero-title">Booking Confirmation</h1>
            <p class="dash-hero-sub">
                Review pending guest reservations, print proforma invoices, assign available rooms, or cancel expired requests.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('guests.create') }}" class="btn btn-hero-primary">
                <i class="la la-user-plus"></i> New Guest
            </a>
            <a href="{{ route('lodge.status') }}" class="btn btn-hero-ghost">
                <i class="la la-bar-chart-o"></i> Vacancies
            </a>
            <a href="{{ route('payments.confirm') }}" class="btn btn-hero-ghost">
                <i class="la la-money"></i> Confirm Pay
            </a>
        </div>
    </div>
</div>

<!-- 4 Clean Summary KPI Cards (No top lines) -->
<div class="row">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-amber">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Pending Bookings</div>
                    <h3 class="kpi-value">{{ $totalPending }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-clock-o"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Awaiting room assignment</span>
                <span class="kpi-pill">Queue</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Ready to Confirm</div>
                    <h3 class="kpi-value">{{ $readyToConfirmCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-check-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Active check-in window</span>
                <span class="kpi-pill">Active</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-crimson">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Expired Requests</div>
                    <h3 class="kpi-value">{{ $expiredCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-times-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Past check-in time</span>
                <span class="kpi-pill">Cancelable</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-blue">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Pending Stay Nights</div>
                    <h3 class="kpi-value">{{ $totalPendingNights }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-calendar"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Total requested nights</span>
                <span class="kpi-pill">Nights</span>
            </div>
        </div>
    </div>
</div>

<!-- Pending Bookings Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <div class="card-title">Pending Guest Reservations</div>
                    <span class="status-pill pending">{{ $totalPending }} Pending</span>
                </div>
                <a href="{{ route('guests.create') }}" class="btn btn-xs btn-shl-primary">
                    <i class="la la-user-plus"></i> Register Guest
                </a>
            </div>
            <div class="card-body">
                @if($bookings->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="la la-check-circle text-success" style="font-size: 2.6rem; opacity: 0.6;"></i>
                        <p class="mt-2 mb-3 font-weight-bold text-dark">No pending bookings in the queue.</p>
                        <a href="{{ route('guests.create') }}" class="btn btn-sm btn-shl-primary">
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
                                    <th>Category &amp; Rate</th>
                                    <th>Stay Period</th>
                                    <th class="text-right">Total Amount</th>
                                    <th>Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($bookings as $booking)
                                    @php
                                        $guest = $booking->guest;
                                        $currency = $guest?->currency ?? 'TZS.';
                                        $isExpired = $nowDateTime > $booking->checkindate;
                                    @endphp
                                    <tr>
                                        <td class="text-muted">{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="font-weight-bold">{{ $guest?->full_name }}</div>
                                            <small class="text-muted">
                                                {{ $guest?->phone }} &bull; {{ $guest?->gender }}
                                                @if($guest?->country)
                                                    &bull; {{ $guest->country }}
                                                @endif
                                            </small>
                                        </td>
                                        <td class="text-nowrap">
                                            <div class="font-weight-bold">{{ $booking->room?->roomType?->name ?? 'Standard' }}</div>
                                            <small class="text-muted">{{ $currency }} {{ number_format($booking->room_rate) }} / night</small>
                                        </td>
                                        <td class="text-nowrap">
                                            <div>{{ $booking->date_in }} &rarr; {{ $booking->date_out }}</div>
                                            <small class="text-muted">{{ $booking->bookingdays }} {{ $booking->bookingdays == 1 ? 'Night' : 'Nights' }}</small>
                                        </td>
                                        <td class="text-right font-weight-bold text-nowrap">
                                            {{ $currency }} {{ number_format((float) $booking->totalprice) }}
                                        </td>
                                        <td>
                                            @if($isExpired)
                                                <span class="status-pill cancel">Expired</span>
                                            @else
                                                <span class="status-pill pending">Ready</span>
                                            @endif
                                        </td>
                                        <td class="text-right text-nowrap">
                                            <div class="action-btn-group flex-nowrap justify-content-end" style="white-space: nowrap;">
                                                <a href="{{ route('bookings.invoice', $booking) }}" target="_blank" class="btn btn-xs btn-outline-secondary" title="Print Invoice">
                                                    <i class="la la-print"></i> Print
                                                </a>
                                                @if($isExpired)
                                                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="d-inline cancel-booking-form">
                                                        @csrf
                                                        <button class="btn btn-xs btn-danger cancel-booking-btn" type="button"
                                                                data-guest="{{ $guest?->full_name }}">
                                                            <i class="la la-close"></i> Cancel
                                                        </button>
                                                    </form>
                                                @else
                                                    <button type="button" class="btn btn-xs btn-primary check-availability-btn"
                                                            data-availability-url="{{ route('bookings.availability', $booking) }}"
                                                            data-submit-url="{{ route('bookings.confirm-and-pay', $booking) }}">
                                                        <i class="la la-bed"></i> Check Room Availability
                                                    </button>
                                                @endif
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

<!-- Check Room Availability, Upgrade & Direct Payment Modal -->
<div class="modal fade shl-modal" id="availabilityModal" tabindex="-1" role="dialog" aria-labelledby="availabilityModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="shl-modal-head-info">
                    <div class="shl-modal-icon"><i class="la la-bed"></i></div>
                    <div>
                        <h5 class="modal-title" id="availabilityModalLabel">Check Room Availability &amp; Confirm</h5>
                        <p class="shl-modal-sub" id="availModalSubtitle">Loading guest &amp; stay details...</p>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="" id="availConfirmForm" class="shl-form">
                @csrf
                <div class="modal-body">
                    <div id="availLoading" class="text-center py-4">
                        <i class="la la-spinner la-spin text-danger" style="font-size: 2rem;"></i>
                        <div class="small text-muted mt-2">Checking available rooms for stay window...</div>
                    </div>

                    <div id="availContent" class="d-none">
                        <!-- Summary Strip -->
                        <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                            <div class="row align-items-center">
                                <div class="col-12 col-md-4 mb-2 mb-md-0">
                                    <div class="small text-muted">Guest</div>
                                    <div class="font-weight-bold text-dark" id="availGuestName">—</div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="small text-muted">Stay Window</div>
                                    <div class="font-weight-bold text-dark" id="availStayDates">—</div>
                                </div>
                                <div class="col-6 col-md-4 text-md-right">
                                    <div class="small text-muted">Calculated Total</div>
                                    <div class="font-weight-bold text-danger" style="font-size: 1.05rem;" id="availTotalAmount">—</div>
                                </div>
                            </div>
                        </div>

                        <!-- Step 1: Category / Upgrade & Available Rooms -->
                        <div class="row">
                            <div class="col-12 col-md-6 form-group">
                                <label for="availCategorySelect">1. Room Category (Confirm or Upgrade) <span class="text-danger">*</span></label>
                                <select id="availCategorySelect" name="newrate2" class="form-control" required></select>
                                <small class="form-text text-muted">Changing category recalculates total automatically and checks rooms.</small>
                            </div>
                            <div class="col-12 col-md-6 form-group">
                                <div class="d-flex justify-content-between align-items-center">
                                    <label for="availRoomSelect" class="mb-1">2. Select Available Room <span class="text-danger">*</span></label>
                                    <span class="status-pill confirm" id="availCountBadge">0 Available</span>
                                </div>
                                <select id="availRoomSelect" name="roomID" class="form-control" required></select>
                                <div id="availRoomChips" class="d-flex flex-wrap mt-2" style="gap: 0.35rem;"></div>
                            </div>
                        </div>

                        <div id="availNoRoomsAlert" class="alert alert-warning d-none mb-3" style="border-radius: 9px;">
                            <i class="la la-exclamation-triangle mr-1"></i>
                            No active rooms are available in this category for the selected dates. Please select or upgrade to another category.
                        </div>

                        <!-- Step 2: Confirm Only OR Confirm & Pay Directly -->
                        <div class="pt-3 border-top">
                            <label class="d-block font-weight-bold mb-2">3. Confirmation &amp; Payment Option</label>
                            <div class="row">
                                <div class="col-12 col-md-4 mb-2">
                                    <label class="report-type-card is-active" id="modeCardConfirm">
                                        <input type="radio" name="action_mode" value="confirm_only" class="avail-mode-radio" checked>
                                        <span class="rtc-icon"><i class="la la-check-circle"></i></span>
                                        <span class="rtc-text">
                                            <span class="rtc-title">Confirm Only</span>
                                            <span class="rtc-desc">Assign room, pay later</span>
                                        </span>
                                    </label>
                                </div>
                                <div class="col-12 col-md-4 mb-2">
                                    <label class="report-type-card" id="modeCardFull">
                                        <input type="radio" name="action_mode" value="full_pay" class="avail-mode-radio">
                                        <span class="rtc-icon"><i class="la la-money"></i></span>
                                        <span class="rtc-text">
                                            <span class="rtc-title">Confirm &amp; Full Pay</span>
                                            <span class="rtc-desc">Settle full bill now</span>
                                        </span>
                                    </label>
                                </div>
                                <div class="col-12 col-md-4 mb-2">
                                    <label class="report-type-card" id="modeCardAdvance">
                                        <input type="radio" name="action_mode" value="advance_pay" class="avail-mode-radio">
                                        <span class="rtc-icon"><i class="la la-credit-card"></i></span>
                                        <span class="rtc-text">
                                            <span class="rtc-title">Confirm &amp; Advance</span>
                                            <span class="rtc-desc">Record partial payment</span>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <div id="availPaymentFields" class="row mt-2 d-none">
                                <div id="availPayMethodCol" class="col-12 form-group mb-md-0">
                                    <label for="availPayMethod">Payment Method <span class="text-danger">*</span></label>
                                    <select id="availPayMethod" name="paymentMethod" class="form-control">
                                        <option value="">-- Select Method --</option>
                                        <option value="Cash">Cash</option>
                                        <option value="Bank">Bank</option>
                                        <option value="Mobile Money">Mobile Money</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-4 form-group mb-md-0 d-none avail-adv-only">
                                    <label for="availAdvAmount">Advance Amount <span class="text-danger">*</span></label>
                                    <input id="availAdvAmount" type="text" inputmode="decimal" name="adv_amount" class="form-control shl-money-input" placeholder="Enter amount" autocomplete="off">
                                </div>
                                <div class="col-12 col-md-4 form-group mb-0 d-none avail-adv-only">
                                    <label for="availRemarks">Remarks <span class="text-danger">*</span></label>
                                    <input id="availRemarks" type="text" name="remarks" class="form-control" placeholder="e.g. First installment">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-shl-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" id="availSubmitBtn" class="btn btn-sm btn-shl-primary">
                        <i class="la la-check-circle"></i> Confirm Room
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
        let currentAvailUrl = '';
        let currentBookingMeta = null;

        function formatMoney(num) {
            return Number(num || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
        }

        function syncActionModeUI() {
            const mode = $('input[name="action_mode"]:checked').val() || 'confirm_only';
            $('.avail-mode-radio').each(function () {
                $(this).closest('.report-type-card').toggleClass('is-active', $(this).is(':checked'));
            });

            const needsPay = (mode === 'full_pay' || mode === 'advance_pay');
            const isAdv = (mode === 'advance_pay');

            $('#availPaymentFields').toggleClass('d-none', !needsPay);
            $('#availPayMethodCol').toggleClass('col-md-4', isAdv);
            $('.avail-adv-only').toggleClass('d-none', !isAdv);

            $('#availPayMethod').prop('required', needsPay);
            $('#availAdvAmount').prop('required', isAdv);
            $('#availRemarks').prop('required', isAdv);

            if (mode === 'full_pay') {
                $('#availSubmitBtn').html('<i class="la la-check-circle"></i> Confirm &amp; Complete Payment');
            } else if (mode === 'advance_pay') {
                $('#availSubmitBtn').html('<i class="la la-credit-card"></i> Confirm &amp; Record Advance');
            } else {
                $('#availSubmitBtn').html('<i class="la la-check-circle"></i> Confirm Room');
            }
        }

        function renderAvailabilityData(data) {
            currentBookingMeta = data.booking;
            const b = data.booking;

            $('#availModalSubtitle').text(b.guestName + ' • ' + b.dateIn + ' to ' + b.dateOut + ' (' + b.days + ' Night' + (b.days === 1 ? '' : 's') + ')');
            $('#availGuestName').text(b.guestName + (b.phone ? ' (' + b.phone + ')' : ''));
            $('#availStayDates').text(b.dateIn + ' → ' + b.dateOut + ' (' + b.days + 'd)');
            $('#availTotalAmount').text(b.currency + ' ' + formatMoney(b.totalPrice));

            // Categories dropdown
            const catSelect = $('#availCategorySelect').empty();
            data.categories.forEach(function (cat) {
                const isOrig = cat.roomtypeID === b.currentRoomTypeID;
                const label = cat.name + ' — ' + b.currency + ' ' + formatMoney(cat.rate) + '/night (Total: ' + formatMoney(cat.total) + ')' + (isOrig ? ' [Booked]' : ' [Upgrade/Change]');
                const opt = $('<option>').val(cat.roomtypeID).text(label);
                if (cat.roomtypeID === b.selectedRoomTypeID) {
                    opt.prop('selected', true);
                }
                catSelect.append(opt);
            });

            // Available rooms dropdown + clickable chips
            const roomSelect = $('#availRoomSelect').empty();
            const chips = $('#availRoomChips').empty();
            const rooms = data.availableRooms || [];

            $('#availCountBadge')
                .text(rooms.length + ' Available')
                .toggleClass('confirm', rooms.length > 0)
                .toggleClass('cancel', rooms.length === 0);

            if (rooms.length === 0) {
                roomSelect.append($('<option>').val('').text('No rooms available in this category'));
                $('#availNoRoomsAlert').removeClass('d-none');
                $('#availSubmitBtn').prop('disabled', true);
            } else {
                $('#availNoRoomsAlert').addClass('d-none');
                $('#availSubmitBtn').prop('disabled', false);
                rooms.forEach(function (r, idx) {
                    roomSelect.append($('<option>').val(r.roomID).text('Room #' + r.roomnumber));
                    const chip = $('<button type="button" class="btn btn-xs ' + (idx === 0 ? 'btn-primary' : 'btn-outline-secondary') + ' avail-room-chip">')
                        .attr('data-room-id', r.roomID)
                        .text('#' + r.roomnumber);
                    chips.append(chip);
                });
                roomSelect.val(rooms[0].roomID);
            }

            if (b.totalPrice > 0) {
                $('#availAdvAmount').attr('max', b.totalPrice);
            }
        }

        function loadAvailability(roomTypeId) {
            $('#availLoading').removeClass('d-none');
            $('#availContent').addClass('d-none');

            const reqUrl = roomTypeId
                ? currentAvailUrl + '?roomtype_id=' + encodeURIComponent(roomTypeId)
                : currentAvailUrl;

            $.getJSON(reqUrl)
                .done(function (res) {
                    if (!res.ok) {
                        $('#availabilityModal').modal('hide');
                        Swal.fire({ text: res.message || 'Could not load availability.', icon: 'info' });
                        return;
                    }
                    renderAvailabilityData(res);
                    $('#availLoading').addClass('d-none');
                    $('#availContent').removeClass('d-none');
                })
                .fail(function () {
                    $('#availabilityModal').modal('hide');
                    Swal.fire({ text: 'Failed to check room availability. Please try again.', icon: 'error' });
                });
        }

        $(document).on('click', '.check-availability-btn', function () {
            currentAvailUrl = $(this).data('availability-url');
            $('#availConfirmForm').attr('action', $(this).data('submit-url'));
            $('input[name="action_mode"][value="confirm_only"]').prop('checked', true);
            $('#availPayMethod').val('');
            $('#availAdvAmount').val('');
            $('#availRemarks').val('');
            syncActionModeUI();

            $('#availabilityModal').modal('show');
            loadAvailability(null);
        });

        $('#availCategorySelect').on('change', function () {
            loadAvailability($(this).val());
        });

        $(document).on('click', '.avail-room-chip', function () {
            const roomId = $(this).attr('data-room-id');
            $('#availRoomSelect').val(roomId);
            $('.avail-room-chip').removeClass('btn-primary').addClass('btn-outline-secondary');
            $(this).removeClass('btn-outline-secondary').addClass('btn-primary');
        });

        $('#availRoomSelect').on('change', function () {
            const roomId = String($(this).val());
            $('.avail-room-chip').each(function () {
                const match = String($(this).attr('data-room-id')) === roomId;
                $(this).toggleClass('btn-primary', match).toggleClass('btn-outline-secondary', !match);
            });
        });

        $(document).on('change', '.avail-mode-radio', syncActionModeUI);
    })();

    $(document).on('click', '.cancel-booking-btn', function () {
        const form = $(this).closest('form');
        const guestName = $(this).data('guest') || 'this guest';
        Swal.fire({
            title: 'Cancel Booking?',
            text: 'Are you sure you want to cancel the booking for ' + guestName + '?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#c81e2b',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Cancel Booking'
        }).then(function (result) {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
</script>
@endpush
