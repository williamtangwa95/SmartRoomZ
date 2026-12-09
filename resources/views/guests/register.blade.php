@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
@php
    $selectedTitle = old('title', $foundGuest?->title ?? '');
    $selectedGender = old('gender', $foundGuest?->gender ?? 'Male');
    $selectedNation = old('nation', $foundGuest ? ($foundGuest->isTanzanian() ? 'Tanzanian' : 'Foreigner') : '');
    $selectedCountry = old('country', $foundGuest?->country ?? '');
@endphp

<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-user-plus"></i>
                <span>Front Desk</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'State Hood Lodge' }}</span>
            </div>
            <h1 class="dash-hero-title">Guest Registration &amp; Booking</h1>
            <p class="dash-hero-sub">
                Register a new guest or search returning guest records by phone or email to pre-fill details instantly.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('bookings.index') }}" class="btn btn-hero-primary">
                <i class="la la-hotel"></i> Pending Bookings
            </a>
            <a href="{{ route('lodge.status') }}" class="btn btn-hero-ghost">
                <i class="la la-bar-chart-o"></i> Vacancies
            </a>
        </div>
    </div>
</div>

<!-- Returning Guest Quick Search Card -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form id="returningGuestLookupForm" method="GET" action="{{ route('guests.create') }}">
            <div class="row align-items-center">
                <div class="col-12 col-lg-5 mb-2 mb-lg-0">
                    <div class="d-flex align-items-center" style="gap: 0.65rem;">
                        <div class="kpi-icon" style="width: 38px; height: 38px; font-size: 1.1rem; background: rgba(37, 99, 235, 0.1); color: #2563eb;">
                            <i class="la la-search"></i>
                        </div>
                        <div>
                            <div class="font-weight-bold text-dark" style="font-size: 0.92rem;">Returning Guest Lookup</div>
                            <div class="small text-muted">Live search by name, phone number, or email to auto-fill profile</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-7">
                    <div class="position-relative" id="guestLookupWrap">
                        <div class="d-flex flex-nowrap align-items-center" style="gap: 0.5rem;">
                            <input id="returningGuestSearchInput" type="text" name="search" class="form-control form-control-sm"
                                   style="flex: 1 1 0%; min-width: 0; width: auto; border-radius: 8px;"
                                   value="{{ $search }}" placeholder="Search by name, phone number, or email..." autocomplete="off" required>
                            <button class="btn btn-sm btn-shl-primary" type="submit" id="findGuestBtn" style="flex-shrink: 0; white-space: nowrap;">
                                <i class="la la-search"></i> Find Guest
                            </button>
                            <a href="{{ route('guests.create') }}" id="resetLookupBtn"
                               class="btn btn-sm btn-shl-secondary {{ $search === '' ? 'd-none' : '' }}"
                               style="flex-shrink: 0; white-space: nowrap;">
                                <i class="la la-times"></i> Reset
                            </a>
                        </div>
                        <div id="guestLookupDropdown" class="d-none"
                             style="position: absolute; top: calc(100% + 6px); left: 0; right: 0; z-index: 1050; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; box-shadow: 0 14px 32px rgba(15, 23, 42, 0.14); max-height: 290px; overflow-y: auto;">
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div id="loadedGuestBanner" class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between {{ $foundGuest ? '' : 'd-none' }}" style="gap: 0.5rem;">
            <span class="status-pill confirm" id="loadedGuestPill">
                <i class="la la-check-circle"></i>
                @if($foundGuest)
                    Returning guest loaded: {{ $foundGuest->full_name }} ({{ $foundGuest->phone }})
                @endif
            </span>
            <small class="text-muted">Verify details below, select room rate &amp; stay dates, then click Register.</small>
        </div>
    </div>
</div>

<!-- Main 2-Column Registration Workspace -->
<div class="row">
    <!-- Left: Registration Form -->
    <div class="col-12 col-xl-8 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title">Guest &amp; Reservation Form</div>
                <span class="small text-muted">Fields marked <span class="text-danger">*</span> are required</span>
            </div>
            <div class="card-body">
                <form id="guestRegistrationForm" action="{{ route('guests.store') }}" method="POST" name="validity" class="shl-form" onsubmit="return checkGuestDate();">
                    @csrf

                    <!-- Section 1: Personal Details -->
                    <div class="form-section-head">
                        <span class="form-section-num">1</span>
                        <h6 class="form-section-title">Personal Information</h6>
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="title">Personal Title <span class="text-danger">*</span></label>
                            <select id="title" name="title" class="form-control" data-searchable="true" data-search-placeholder="Search title..." required>
                                <option value="">Select Title</option>
                                @foreach(['Dr.' => 'Dr.', 'Miss.' => 'Miss.', 'Mr.' => 'Mr.', 'Mrs.' => 'Mrs.', 'pas.' => 'Pastor', 'Prof.' => 'Prof.', 'Rev .' => 'Rev .', 'Rev . Fr' => 'Rev . Fr .'] as $val => $label)
                                    <option value="{{ $val }}" {{ $selectedTitle === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="fname">First Name <span class="text-danger">*</span></label>
                            <input id="fname" name="fname" class="form-control" placeholder="Enter first name" required pattern="[a-zA-Z' ]{2,}" value="{{ old('fname', $foundGuest?->firstname) }}">
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="lname">Last Name <span class="text-danger">*</span></label>
                            <input id="lname" name="lname" class="form-control" placeholder="Enter last name" required pattern="[a-zA-Z' ]{2,}" value="{{ old('lname', $foundGuest?->lastname) }}">
                        </div>
                   </div>

                   <div class="row">
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label class="d-block">Gender <span class="text-danger">*</span></label>
                            <div class="gender-toggle-group">
                                <label class="gender-option">
                                    <input type="radio" name="gender" value="Male" {{ $selectedGender === 'Male' ? 'checked' : '' }}>
                                    <span><i class="la la-male"></i> Male</span>
                                </label>
                                <label class="gender-option">
                                    <input type="radio" name="gender" value="Female" {{ $selectedGender === 'Female' ? 'checked' : '' }}>
                                    <span><i class="la la-female"></i> Female</span>
                                </label>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="adult">Adults <span class="text-danger">*</span></label>
                            <select id="adult" class="form-control" name="adult" required>
                                <option value="">Select adults</option>
                                @foreach([1, 2] as $num)
                                    <option value="{{ $num }}" {{ (string) old('adult', $foundGuest?->adult_count) === (string) $num ? 'selected' : '' }}>{{ $num }} {{ $num === 1 ? 'Adult' : 'Adults' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="children">Children <span class="text-danger">*</span></label>
                            <select id="children" class="form-control" name="children" required>
                                <option value="">Select children</option>
                                @foreach([0, 1, 2, 3, 4, 5] as $num)
                                    <option value="{{ $num }}" {{ (string) old('children', $foundGuest?->children_count ?? '0') === (string) $num ? 'selected' : '' }}>{{ $num }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="phone">Phone Number <span class="text-danger">*</span></label>
                            <input id="phone" name="phone" type="text" class="form-control" pattern="[0-9,+]{10,14}" placeholder="e.g. 0712345678" required value="{{ old('phone', $foundGuest?->phone) }}">
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="email">Email Address <span class="text-muted font-weight-normal text-lowercase">(optional)</span></label>
                            <input id="email" name="email" type="email" class="form-control" placeholder="guest@example.com" value="{{ old('email', $foundGuest?->email) }}">
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="dob">Date of Birth <span class="text-muted font-weight-normal text-lowercase">(optional)</span></label>
                            <input id="dob" name="dob" type="date" max="{{ $maxDob }}" class="form-control" value="{{ old('dob', $foundGuest?->dateofbirth) }}">
                        </div>
                    </div>

                        <div class="row">
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="tribe">Tribe <span class="text-danger">*</span></label>
                            <input id="tribe" name="tribe" type="text" class="form-control" value="{{ old('tribe', $foundGuest?->tribe) }}" placeholder="e.g. Chagga" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="occupation">Occupation <span class="text-danger">*</span></label>
                            <input id="occupation" name="occupation" type="text" class="form-control" value="{{ old('occupation', $foundGuest?->occupation) }}" placeholder="e.g. Engineer" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="travel_from">From <span class="text-danger">*</span></label>
                            <input id="travel_from" name="travel_from" type="text" class="form-control" value="{{ old('travel_from', $foundGuest?->travel_from) }}" placeholder="Origin city / place" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 form-group">
                            <label for="travel_to">To <span class="text-danger">*</span></label>
                            <input id="travel_to" name="travel_to" type="text" class="form-control" value="{{ old('travel_to', $foundGuest?->travel_to) }}" placeholder="Destination" required>
                        </div>
                    </div>

                    <!-- Section 2: Nationality & Address -->
                    <div class="form-section-head mt-2">
                        <span class="form-section-num">2</span>
                        <h6 class="form-section-title">Nationality &amp; Contact Address</h6>
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-6 form-group">
                            <label for="nation">Nationality <span class="text-danger">*</span></label>
                            <select id="nation" name="nation" class="form-control nationality" required>
                                <option value="">Select nationality</option>
                                <option value="Tanzanian" {{ $selectedNation === 'Tanzanian' ? 'selected' : '' }}>Tanzanian</option>
                                <option value="Foreigner" {{ $selectedNation === 'Foreigner' ? 'selected' : '' }}>Foreigner</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 form-group">
                            <label for="country">Country / Nation <span class="text-danger">*</span></label>
                            <select id="country" name="country" class="form-control nation" data-searchable="true" data-search-placeholder="Search country..." required>
                                @if($selectedNation === 'Tanzanian')
                                    <option value="Tanzania, United Republic of" selected>Tanzania, United Republic of</option>
                                @elseif($selectedNation === 'Foreigner')
                                    <option value="">Select your nation</option>
                                    @foreach($countries as $c)
                                        <option value="{{ $c }}" {{ $selectedCountry === $c ? 'selected' : '' }}>{{ $c }}</option>
                                    @endforeach
                                @else
                                    <option value="">Select nationality first</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-12 form-group">
                            <label for="address">Physical Address <span class="text-muted font-weight-normal text-lowercase">(optional)</span></label>
                            <textarea id="address" class="form-control" name="address" rows="2" placeholder="e.g. Kihonda, Morogoro, Tanzania">{{ old('address', $foundGuest?->address) }}</textarea>
                        </div>
                    </div>

                    <!-- Section 3: Room Booking Information -->
                    <div class="form-section-head mt-2">
                        <span class="form-section-num">3</span>
                        <h6 class="form-section-title">Room Booking Information</h6>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-4 form-group">
                            <label for="roomtype">Special Rate <span class="text-danger">*</span></label>
                            <select id="roomtype" name="roomtype" class="roomtype form-control" required>
                                <option value="">Select Room Rate</option>
                                @if($selectedNation)
                                    @foreach($roomTypes as $rt)
                                        <option value="{{ $rt->roomtypeID }}" {{ (string) old('roomtype') === (string) $rt->roomtypeID ? 'selected' : '' }}>
                                            {{ $rt->name }} - TZS. {{ number_format((float) $rt->pricepernight) }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="d-none">
                            <select name="roomnumber" class="form-control room">
                                <option value="">Select Room</option>
                            </select>
                        </div>

                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="datein">Check-In Date <span class="text-danger">*</span></label>
                            <input name="datein" id="datein" type="date" min="{{ $minDateIn }}" value="{{ old('datein', $minDateIn) }}" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="dateout">Check-Out Date <span class="text-danger">*</span></label>
                            <input name="dateout" id="dateout" type="date" min="{{ $minDateOut }}" value="{{ old('dateout', $minDateOut) }}" class="form-control" required>
                        </div>
                    </div>

                    <!-- Live Room Availability Check Panel -->
                    <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                        <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.6rem;">
                            <div>
                                <div class="font-weight-bold text-dark" style="font-size: 0.88rem;">
                                    <i class="la la-bed text-danger mr-1"></i> Room Availability Check
                                </div>
                                <div class="small text-muted">Verify open rooms for the selected Special Rate and stay dates before submitting.</div>
                            </div>
                            <button type="button" id="checkRoomBeforeSubmitBtn" class="btn btn-sm btn-outline-primary">
                                <i class="la la-search"></i> Check Room Availability
                            </button>
                        </div>
                        <div id="roomCheckResultBox" class="mt-2 pt-2 border-top d-none"></div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 mt-2 border-top" style="gap: 0.6rem;">
                        @if($foundGuest)
                            <a href="{{ route('guests.create') }}" class="btn btn-shl-secondary">Reset Search</a>
                        @else
                            <button class="btn btn-shl-secondary" type="reset" id="resetRegFormBtn">Clear Form</button>
                        @endif
                        <button class="btn btn-primary" type="submit">
                            <i class="la la-check-circle"></i> Register &amp; Create Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Right: Live Booking Summary Card -->
    <div class="col-12 col-xl-4 mb-4">
        <div class="summary-sticky">
            <div class="card mb-3">
                <div class="card-header card-header-flex">
                    <div class="card-title"><i class="la la-file-text-o text-danger mr-1"></i> Live Booking Summary</div>
                    <span class="status-pill pending">Preview</span>
                </div>
                <div class="card-body">
                    <div class="summary-kv">
                        <span class="sk">Guest</span>
                        <span class="sv" id="sumGuest">-</span>
                    </div>
                    <div class="summary-kv">
                        <span class="sk">Phone</span>
                        <span class="sv" id="sumPhone">-</span>
                    </div>
                    <div class="summary-kv">
                        <span class="sk">Occupancy</span>
                        <span class="sv" id="sumOccupancy">-</span>
                    </div>
                    <div class="summary-kv">
                        <span class="sk">Nationality</span>
                        <span class="sv" id="sumNation">-</span>
                    </div>
                    <div class="summary-kv">
                        <span class="sk">Room Rate</span>
                        <span class="sv" id="sumRate">Not selected</span>
                    </div>
                    <div class="summary-kv">
                        <span class="sk">Stay Dates</span>
                        <span class="sv" id="sumDates">-</span>
                    </div>
                    <div class="summary-kv">
                        <span class="sk">Duration</span>
                        <span class="sv" id="sumNights">1 Night</span>
                    </div>

                    <div class="booking-summary-total">
                        <div class="bst-label">Estimated Total</div>
                        <div class="bst-amount" id="sumTotal">Select room rate</div>
                    </div>
                </div>
            </div>

            <div class="card mb-0">
                <div class="card-body py-3">
                    <div class="d-flex align-items-start" style="gap: 0.65rem;">
                        <i class="la la-info-circle text-primary" style="font-size: 1.3rem; margin-top: 2px;"></i>
                        <div class="small text-muted">
                            <strong class="text-dark d-block mb-1">Front Desk Policy</strong>
                            Standard check-in is <strong>{{ substr((string) ($hotel?->checkintime ?? '11:00'), 0, 5) }}</strong>
                            and check-out is <strong>{{ substr((string) ($hotel?->checkouttime ?? '10:00'), 0, 5) }}</strong>.
                            After registration, assign the room number on the <strong>Booking Confirmation</strong> page.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@php
    $roomRatesMap = $roomTypes->keyBy('roomtypeID')->map(function ($rt) {
        return [
            'name' => $rt->name,
            'rate' => (float) $rt->pricepernight,
        ];
    });
@endphp
<script>
    const roomRatesMap = @json($roomRatesMap);

    function addOneDay(dateStr) {
        const parts = dateStr.split('-').map(Number);
        const dt = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2] + 1));
        return dt.toISOString().split('T')[0];
    }

    let lastCheckedAvailability = null;
    let bypassNoRoomConfirm = false;

    function runRoomAvailabilityCheck(showAlertOnMissing) {
        const roomtypeId = $('#roomtype').val();
        const dateIn = $('#datein').val();
        const dateOut = $('#dateout').val();
        const box = $('#roomCheckResultBox');

        if (!roomtypeId || !dateIn || !dateOut) {
            lastCheckedAvailability = null;
            box.addClass('d-none').empty();
            if (showAlertOnMissing) {
                Swal.fire({
                    text: 'Please select Nationality, Special Rate, Check-In Date, and Check-Out Date first.',
                    icon: 'info'
                });
            }
            return;
        }

        if (dateOut <= dateIn) {
            lastCheckedAvailability = null;
            box.addClass('d-none').empty();
            return;
        }

        box.removeClass('d-none').html('<div class="small text-muted"><i class="la la-spinner la-spin"></i> Checking available rooms...</div>');

        $.post("{{ route('ajax.checkRooms') }}", {
            roomtype_id: roomtypeId,
            datein: dateIn,
            dateout: dateOut
        }).done(function (res) {
            lastCheckedAvailability = res.availableCount;
            if (res.availableCount > 0) {
                const chips = (res.rooms || []).map(function (r) {
                    return '<span class="status-pill confirm">#' + $('<div>').text(r.roomnumber).html() + '</span>';
                }).join(' ');

                box.html(
                    '<div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap:0.5rem;">' +
                        '<span class="status-pill paid"><i class="la la-check-circle"></i> ' + res.availableCount + ' Room(s) Available in ' + $('<div>').text(res.categoryName).html() + '</span>' +
                        '<span class="small text-success font-weight-bold">Ready to submit booking</span>' +
                    '</div>' +
                    '<div class="d-flex flex-wrap" style="gap:0.35rem;">' + chips + '</div>'
                );
            } else {
                box.html(
                    '<div class="alert alert-warning mb-0 py-2 px-3" style="border-radius:8px; font-size:0.84rem;">' +
                        '<i class="la la-exclamation-triangle mr-1"></i> ' +
                        '<strong>No rooms available</strong> in ' + $('<div>').text(res.categoryName).html() + ' for ' + dateIn + ' to ' + dateOut + '. ' +
                        'You can select a different rate/dates or click <strong>Cancel Booking</strong>.' +
                    '</div>'
                );
            }
        }).fail(function () {
            lastCheckedAvailability = null;
            box.addClass('d-none').empty();
        });
    }

    function checkGuestDate() {
        const d1 = new Date(document.getElementById('datein').value);
        const d2 = new Date(document.getElementById('dateout').value);
        if (d2 <= d1) {
            Swal.fire({
                title: "Date validations",
                text: "Please check the date range correctly, Check-out date should be greater than Check-in date.",
                icon: "info"
            });
            document.getElementById('dateout').focus();
            return false;
        }

        if (lastCheckedAvailability === 0 && !bypassNoRoomConfirm) {
            Swal.fire({
                title: 'No Rooms Available',
                text: 'No active rooms are currently available for the selected rate and dates. Do you still want to submit this booking or cancel?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#c81e2b',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, Submit Anyway',
                cancelButtonText: 'Cancel'
            }).then(function (result) {
                if (result.isConfirmed) {
                    bypassNoRoomConfirm = true;
                    document.getElementById('guestRegistrationForm').submit();
                }
            });
            return false;
        }

        return true;
    }

    function updateBookingSummary() {
        const title = $('#title').val() || '';
        const fname = $('#fname').val().trim();
        const lname = $('#lname').val().trim();
        const fullName = [title, fname, lname].filter(Boolean).join(' ');
        $('#sumGuest').text(fullName || '-');

        $('#sumPhone').text($('#phone').val().trim() || '-');

        const adults = $('#adult').val();
        const children = $('#children').val();
        $('#sumOccupancy').text(adults ? (adults + ' Adult(s), ' + (children || 0) + ' Child(ren)') : '-');

        const nation = $('#nation').val();
        const country = $('#country').val();
        $('#sumNation').text(nation ? (country || nation) : '-');

        const dateIn = $('#datein').val();
        const dateOut = $('#dateout').val();
        let nights = 0;
        if (dateIn && dateOut) {
            const diffMs = new Date(dateOut) - new Date(dateIn);
            nights = Math.max(0, Math.round(diffMs / 86400000));
            $('#sumDates').text(dateIn + ' To ' + dateOut);
            $('#sumNights').text(nights + (nights === 1 ? ' Night' : ' Nights'));
        } else {
            $('#sumDates').text('-');
            $('#sumNights').text('-');
        }

        const rtId = $('#roomtype').val();
        const rt = roomRatesMap[rtId];
        if (rt && nation) {
            const currency = 'TZS.';
            const rate = rt.rate;
            $('#sumRate').text(rt.name + ' (' + currency + ' ' + rate.toLocaleString() + '/night)');
            if (nights > 0) {
                $('#sumTotal').text(currency + ' ' + (rate * nights).toLocaleString());
            } else {
                $('#sumTotal').text('Invalid dates');
            }
        } else {
            $('#sumRate').text('Not selected');
            $('#sumTotal').text('Select room rate');
        }
    }

    $(document).ready(function () {
        $(".nationality").change(function () {
            const nationality = $(this).val();
            lastCheckedAvailability = null;
            $('#roomCheckResultBox').addClass('d-none').empty();
            $.post("{{ route('ajax.countries') }}", { nationality: nationality }, function (html) {
                $(".nation").html(html);
                window.refreshSearchableSelect(document.getElementById('country'));
                updateBookingSummary();
            });
            $.post("{{ route('ajax.roomRates') }}", { nationality: nationality }, function (html) {
                $(".roomtype").html(html);
                $(".room").html('<option value="">Select Room</option>');
                updateBookingSummary();
            });
        });

        $(".roomtype").change(function () {
            const roomtype_id = $(this).val();
            $.post("{{ route('ajax.defaultRoom') }}", { roomtype_id: roomtype_id }, function (html) {
                $(".room").html(html);
            });
            updateBookingSummary();
            runRoomAvailabilityCheck(false);
        });

        $('#datein').on('change', function () {
            if (!this.value) return;
            const minOut = addOneDay(this.value);
            $('#dateout').attr('min', minOut);
            if (!$('#dateout').val() || $('#dateout').val() <= this.value) {
                $('#dateout').val(minOut);
            }
            updateBookingSummary();
            runRoomAvailabilityCheck(false);
        });

        $('#dateout').on('change', function () {
            updateBookingSummary();
            runRoomAvailabilityCheck(false);
        });

        $('#checkRoomBeforeSubmitBtn').on('click', function () {
            runRoomAvailabilityCheck(true);
        });

        $('#cancelBookingActionBtn').on('click', function () {
            Swal.fire({
                title: 'Cancel Booking?',
                text: 'Discard this guest booking form and clear all entered details?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#c81e2b',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, Cancel Booking'
            }).then(function (result) {
                if (result.isConfirmed) {
                    window.location.href = "{{ route('guests.create') }}";
                }
            });
        });

        $('#title, #fname, #lname, #phone, #adult, #children, #country').on('input change', updateBookingSummary);

        $('#resetRegFormBtn').on('click', function () {
            setTimeout(function () {
                lastCheckedAvailability = null;
                $('#roomCheckResultBox').addClass('d-none').empty();
                window.refreshSearchableSelect(document.getElementById('title'));
                window.refreshSearchableSelect(document.getElementById('country'));
                updateBookingSummary();
            }, 50);
        });

        updateBookingSummary();
        if ($('#roomtype').val()) {
            runRoomAvailabilityCheck(false);
        }

        // Live Returning Guest Lookup (by name, phone, or email) with multi-result selection
        let guestSearchTimer = null;
        let guestSearchRequest = null;
        let lastSearchResults = [];

        function escHtml(str) {
            return $('<div>').text(str || '').html();
        }

        function fillGuestProfileForm(guest) {
            if (!guest) return;

            $('#title').val(guest.title || '');
            $('#fname').val(guest.fname || '');
            $('#lname').val(guest.lname || '');
            $('input[name="gender"][value="' + (guest.gender === 'Female' ? 'Female' : 'Male') + '"]').prop('checked', true);
            $('#adult').val(guest.adult_count || '1');
            $('#children').val(guest.children_count !== '' ? guest.children_count : '0');
            $('#phone').val(guest.phone || '');
            $('#email').val(guest.email || '');
            $('#dob').val(guest.dob || '');
            $('#tribe').val(guest.tribe || '');
            $('#occupation').val(guest.occupation || '');
            $('#travel_from').val(guest.travel_from || '');
            $('#travel_to').val(guest.travel_to || '');
            $('textarea[name="address"]').val(guest.address || '');

            if (window.refreshSearchableSelect) {
                window.refreshSearchableSelect(document.getElementById('title'));
                window.refreshSearchableSelect(document.getElementById('adult'));
                window.refreshSearchableSelect(document.getElementById('children'));
            }

            const targetNation = guest.nation || 'Tanzanian';
            $('#nation').val(targetNation);
            if (window.refreshSearchableSelect) {
                window.refreshSearchableSelect(document.getElementById('nation'));
            }

            lastCheckedAvailability = null;
            $('#roomCheckResultBox').addClass('d-none').empty();

            $.post("{{ route('ajax.countries') }}", { nationality: targetNation }, function (html) {
                $(".nation").html(html);
                if (guest.country) {
                    $('#country').val(guest.country);
                }
                if (window.refreshSearchableSelect) {
                    window.refreshSearchableSelect(document.getElementById('country'));
                }
                updateBookingSummary();
            });

            $.post("{{ route('ajax.roomRates') }}", { nationality: targetNation }, function (html) {
                $(".roomtype").html(html);
                $(".room").html('<option value="">Select Room</option>');
                if (window.refreshSearchableSelect) {
                    window.refreshSearchableSelect(document.getElementById('roomtype'));
                    window.refreshSearchableSelect($('.room')[0]);
                }
                updateBookingSummary();
            });

            $('#returningGuestSearchInput').val(guest.full_name);
            $('#resetLookupBtn').removeClass('d-none');
            $('#loadedGuestPill').html('<i class="la la-check-circle"></i> Returning guest loaded: ' + escHtml(guest.full_name) + ' (' + escHtml(guest.phone) + ')');
            $('#loadedGuestBanner').removeClass('d-none');
            $('#guestLookupDropdown').addClass('d-none').empty();
            updateBookingSummary();

            Swal.mixin({
                toast: true,
                position: 'top-right',
                showConfirmButton: false,
                timer: 2200,
                timerProgressBar: true
            }).fire({
                icon: 'success',
                title: 'Guest loaded: ' + (guest.full_name || 'Guest')
            });
        }

        function renderGuestSuggestions(guests) {
            const box = $('#guestLookupDropdown');
            lastSearchResults = guests || [];
            box.empty();

            if (!guests || guests.length === 0) {
                box.html('<div class="px-3 py-2 small text-muted"><i class="la la-info-circle mr-1"></i> No matching returning guest found.</div>');
                box.removeClass('d-none');
                return;
            }

            const header = $('<div class="px-3 py-2 small font-weight-semibold text-muted border-bottom" style="background:#f8fafc;">')
                .text(guests.length + (guests.length === 1 ? ' matching guest found — click to load' : ' matching guests found — select one to load'));
            box.append(header);

            guests.forEach(function (g, idx) {
                const subParts = [];
                if (g.phone) subParts.push('<i class="la la-phone"></i> ' + escHtml(g.phone));
                if (g.email) subParts.push('<i class="la la-envelope"></i> ' + escHtml(g.email));
                if (g.country) subParts.push(escHtml(g.country));
                if (g.tribe || g.occupation) {
                    subParts.push(escHtml([g.tribe, g.occupation].filter(Boolean).join(' • ')));
                }

                const item = $('<button type="button" class="btn btn-link text-left w-100 px-3 py-2 border-bottom guest-suggest-item" style="text-decoration:none; border-radius:0; display:block;">')
                    .attr('data-idx', idx)
                    .html(
                        '<div class="d-flex justify-content-between align-items-center">' +
                            '<strong class="text-dark" style="font-size:0.9rem;">' + escHtml(g.full_name) + '</strong>' +
                            '<span class="badge badge-light text-primary" style="font-size:0.72rem;">Load Profile</span>' +
                        '</div>' +
                        '<div class="small text-muted mt-1" style="font-size:0.78rem;">' + subParts.join(' &nbsp;&bull;&nbsp; ') + '</div>'
                    );
                item.on('mouseenter', function () { $(this).css('background', '#f8fafc'); });
                item.on('mouseleave', function () { $(this).css('background', '#ffffff'); });
                box.append(item);
            });

            box.removeClass('d-none');
        }

        function fetchGuestSuggestions(query, autoSelectIfSingle) {
            const q = (query || '').trim();
            if (q.length < 2) {
                $('#guestLookupDropdown').addClass('d-none').empty();
                return;
            }

            if (guestSearchRequest) {
                guestSearchRequest.abort();
            }

            guestSearchRequest = $.getJSON("{{ route('guests.search') }}", { q: q })
                .done(function (res) {
                    const guests = (res && res.ok && Array.isArray(res.guests)) ? res.guests : [];
                    if (autoSelectIfSingle && guests.length === 1) {
                        fillGuestProfileForm(guests[0]);
                    } else {
                        renderGuestSuggestions(guests);
                    }
                });
        }

        $('#returningGuestSearchInput').on('input', function () {
            const val = $(this).val();
            if (val.trim().length > 0) {
                $('#resetLookupBtn').removeClass('d-none');
            }
            clearTimeout(guestSearchTimer);
            guestSearchTimer = setTimeout(function () {
                fetchGuestSuggestions(val, false);
            }, 220);
        });

        $('#returningGuestLookupForm').on('submit', function (e) {
            e.preventDefault();
            const q = ($('#returningGuestSearchInput').val() || '').trim();
            if (q.length < 2) {
                Swal.fire({ text: 'Please enter at least 2 characters (name, phone, or email).', icon: 'info' });
                return;
            }
            fetchGuestSuggestions(q, true);
        });

        $(document).on('click', '.guest-suggest-item', function () {
            const idx = parseInt($(this).attr('data-idx'), 10);
            if (!isNaN(idx) && lastSearchResults[idx]) {
                fillGuestProfileForm(lastSearchResults[idx]);
            }
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('#guestLookupWrap').length) {
                $('#guestLookupDropdown').addClass('d-none');
            }
        });
    });

    @if($searchToast)
    const SearchToast = Swal.mixin({
        toast: true,
        position: "top-right",
        showConfirmButton: false,
        timer: 2300,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.onmouseenter = Swal.stopTimer;
            toast.onmouseleave = Swal.resumeTimer;
        }
    });
    SearchToast.fire(@json($searchToast));
    @endif
</script>
@endpush
