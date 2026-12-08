@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Consistent Executive Page Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-calendar-check-o"></i>
                <span id="periodLabelText">{{ $periodLabel }}</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'State Hood Lodge' }}</span>
            </div>
            <h1 class="dash-hero-title">Lodge Room Status</h1>
            <p class="dash-hero-sub">
                Inspect real-time room availability, occupancy, and active guest stays for any date range.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('guests.create') }}" class="btn btn-hero-primary">
                <i class="la la-user-plus"></i> Register Guest
            </a>
            <a href="{{ route('dashboard') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Dashboard
            </a>
        </div>
    </div>
</div>

<!-- Date Range Filter Card (Auto-filters on change) -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form id="lodgeStatusFilterForm" method="GET" action="{{ route('lodge.status') }}" name="validity">
            <div class="row align-items-end">
                <div class="col-12 col-sm-6 col-lg-3 form-group mb-lg-0">
                    <label for="datein" class="font-weight-bold text-muted small text-uppercase">Check-In Date</label>
                    <input name="datein" type="date" id="datein" class="form-control form-control-sm"
                           value="{{ $selectedDateIn ?? $minDateIn }}" required>
                </div>
                <div class="col-12 col-sm-6 col-lg-3 form-group mb-lg-0">
                    <label for="dateout" class="font-weight-bold text-muted small text-uppercase">Check-Out Date</label>
                    <input name="dateout" type="date" id="dateout" class="form-control form-control-sm"
                           min="{{ $selectedDateIn ? \Carbon\Carbon::parse($selectedDateIn)->addDay()->toDateString() : $minDateOut }}"
                           value="{{ $selectedDateOut ?? $minDateOut }}" required>
                </div>
                <div class="col-12 col-sm-6 col-lg-3 form-group mb-lg-0">
                    <label for="roomtypeFilter" class="font-weight-bold text-muted small text-uppercase">Room Category</label>
                    <select name="roomtype_id" id="roomtypeFilter" class="form-control form-control-sm">
                        <option value="">All Categories</option>
                        @foreach($roomTypes as $rt)
                            <option value="{{ $rt->roomtypeID }}" {{ (string) $selectedRoomTypeId === (string) $rt->roomtypeID ? 'selected' : '' }}>
                                {{ $rt->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3 form-group mb-0">
                    <div class="d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
                        <button class="btn btn-sm btn-shl-primary flex-fill" type="submit" id="checkStatusBtn">
                            <i class="la la-search"></i> Check Status
                        </button>
                        <button type="button" id="resetTodayBtn" class="btn btn-sm btn-shl-secondary {{ $isFiltered ? '' : 'd-none' }}">
                            <i class="la la-refresh"></i> Today
                        </button>
                        <span id="statusLoadingBadge" class="small text-muted d-none">
                            <i class="la la-spinner la-spin"></i> Updating...
                        </span>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Live Filtered Results Container -->
<div id="lodgeStatusResults" style="transition: opacity 0.2s ease;">
    @include('dashboard.partials.lodge_status_results')
</div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('lodgeStatusFilterForm');
    const dateInInput = document.getElementById('datein');
    const dateOutInput = document.getElementById('dateout');
    const roomTypeSelect = document.getElementById('roomtypeFilter');
    const resultsContainer = document.getElementById('lodgeStatusResults');
    const periodLabelText = document.getElementById('periodLabelText');
    const resetTodayBtn = document.getElementById('resetTodayBtn');
    const loadingBadge = document.getElementById('statusLoadingBadge');
    const defaultDateIn = @json($minDateIn);
    const defaultDateOut = @json($minDateOut);
    const statusUrl = @json(route('lodge.status'));

    let currentRequest = null;

    function addOneDay(dateStr) {
        const parts = dateStr.split('-').map(Number);
        const dt = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2] + 1));
        return dt.toISOString().split('T')[0];
    }

    function applyGuestSearchFilter() {
        const input = document.getElementById('guestFilterInput');
        if (!input) return;
        const filter = input.value.toLowerCase().trim();
        const rows = document.querySelectorAll('#guestBookedTableBody tr.guest-row');
        let visibleCount = 0;
        rows.forEach(function (row) {
            const match = row.textContent.toLowerCase().includes(filter);
            row.style.display = match ? '' : 'none';
            if (match) visibleCount++;
        });
        const badge = document.getElementById('guestCountBadge');
        if (badge) {
            badge.textContent = visibleCount + (visibleCount === 1 ? ' Guest' : ' Guests');
        }
    }

    function bindGuestSearch() {
        const input = document.getElementById('guestFilterInput');
        if (input) {
            input.addEventListener('input', applyGuestSearchFilter);
        }
    }

    function fetchStatus(dateIn, dateOut, roomTypeId, isReset) {
        if (!isReset && (!dateIn || !dateOut)) return;

        if (!isReset && dateOut < dateIn) {
            Swal.fire({
                title: "Date validations",
                text: "Check-out date should be greater than Check-in date.",
                icon: "info"
            });
            dateOutInput.focus();
            return;
        }

        const previousSearch = document.getElementById('guestFilterInput')?.value || '';

        if (currentRequest) {
            currentRequest.abort();
        }

        resultsContainer.style.opacity = '0.5';
        loadingBadge.classList.remove('d-none');

        const queryParams = isReset ? {} : {
            datein: dateIn,
            dateout: dateOut,
            roomtype_id: roomTypeId || ''
        };

        currentRequest = $.ajax({
            url: statusUrl,
            type: 'GET',
            data: queryParams,
            dataType: 'json',
            success: function (res) {
                resultsContainer.innerHTML = res.html;
                if (periodLabelText && res.periodLabel) {
                    periodLabelText.textContent = res.periodLabel;
                }
                if (res.isFiltered) {
                    resetTodayBtn.classList.remove('d-none');
                    let url = statusUrl + '?datein=' + encodeURIComponent(dateIn) + '&dateout=' + encodeURIComponent(dateOut);
                    if (roomTypeId) {
                        url += '&roomtype_id=' + encodeURIComponent(roomTypeId);
                    }
                    window.history.replaceState(null, '', url);
                } else {
                    resetTodayBtn.classList.add('d-none');
                    window.history.replaceState(null, '', statusUrl);
                }

                bindGuestSearch();
                const newInput = document.getElementById('guestFilterInput');
                if (newInput && previousSearch) {
                    newInput.value = previousSearch;
                    applyGuestSearchFilter();
                }
            },
            error: function (xhr, status) {
                if (status === 'abort') return;
                Swal.fire({
                    text: 'Could not refresh lodge status. Please try again.',
                    icon: 'error'
                });
            },
            complete: function () {
                resultsContainer.style.opacity = '1';
                loadingBadge.classList.add('d-none');
                currentRequest = null;
            }
        });
    }

    dateInInput?.addEventListener('change', function () {
        if (!this.value) return;
        const minOut = addOneDay(this.value);
        dateOutInput.min = minOut;
        if (!dateOutInput.value || dateOutInput.value <= this.value) {
            dateOutInput.value = minOut;
        }
        fetchStatus(dateInInput.value, dateOutInput.value, roomTypeSelect?.value || '', false);
    });

    dateOutInput?.addEventListener('change', function () {
        if (!this.value || !dateInInput.value) return;
        fetchStatus(dateInInput.value, this.value, roomTypeSelect?.value || '', false);
    });

    roomTypeSelect?.addEventListener('change', function () {
        fetchStatus(dateInInput.value, dateOutInput.value, this.value, false);
    });

    form?.addEventListener('submit', function (e) {
        e.preventDefault();
        fetchStatus(dateInInput.value, dateOutInput.value, roomTypeSelect?.value || '', false);
    });

    resetTodayBtn?.addEventListener('click', function () {
        dateInInput.value = defaultDateIn;
        dateOutInput.min = defaultDateOut;
        dateOutInput.value = defaultDateOut;
        if (roomTypeSelect) roomTypeSelect.value = '';
        fetchStatus(null, null, '', true);
    });

    bindGuestSearch();
})();
</script>
@endpush
