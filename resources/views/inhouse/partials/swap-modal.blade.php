<!-- Swap Room Modal -->
<div class="modal fade shl-modal" id="swapRoomModal" tabindex="-1" role="dialog" aria-labelledby="swapRoomModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="shl-modal-head-info">
                    <div class="shl-modal-icon"><i class="la la-exchange"></i></div>
                    <div>
                        <h5 class="modal-title" id="swapRoomModalLabel">Swap Room</h5>
                        <p class="shl-modal-sub">Move guest to an available room in the same category &amp; rate</p>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="" id="swapRoomForm" class="shl-form" onsubmit="return validateSwapRoomForm();">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ $redirectTo ?? 'inhouse' }}">
                <div class="modal-body">
                    <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted">Guest</span>
                            <strong class="text-dark" id="swapGuestName">—</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted">Current Room</span>
                            <strong class="text-danger" id="swapCurrentRoomLabel">—</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-1 border-top">
                            <span class="small text-muted">Swapped By</span>
                            <strong class="text-dark">{{ Auth::user()?->full_name }} ({{ Auth::user()?->role?->rolename ?? 'Staff' }})</strong>
                        </div>
                    </div>

                    <div id="swapLoadingNotice" class="small text-muted mb-2 d-none">
                        <i class="la la-spinner la-spin"></i> Checking available rooms in this category...
                    </div>
                    <div id="swapNoRoomNotice" class="alert alert-warning py-2 px-3 small mb-3 d-none">
                        <i class="la la-exclamation-triangle mr-1"></i>
                        No other rooms in this category are free for these dates (all others have current or coming guests).
                    </div>

                    <div class="form-group" id="swapRoomSelectGroup">
                        <label for="swapNewRoomSelect">Select Target Room <span class="text-danger">*</span></label>
                        <select id="swapNewRoomSelect" name="new_room_id" class="form-control" data-search-placeholder="Search room..." required></select>
                    </div>

                    <div class="form-group mb-0">
                        <label for="swapReasonInput">Reason for Room Swap <span class="text-danger">*</span></label>
                        <textarea id="swapReasonInput" name="swap_reason" class="form-control" rows="2" maxlength="255" placeholder="e.g. Guest prefers room #13, maintenance issue, quieter room..." required></textarea>
                        <small class="form-text text-muted">Your name, reason, and swap date/time will be recorded.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-shl-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" id="swapConfirmBtn" class="btn btn-sm btn-shl-primary">
                        <i class="la la-exchange"></i> Confirm Swap
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        window.validateSwapRoomForm = function () {
            const roomVal = $('#swapNewRoomSelect').val();
            const reason = ($('#swapReasonInput').val() || '').trim();
            if (!roomVal) {
                Swal.fire({ text: 'Please select an available room to swap to.', icon: 'warning' });
                return false;
            }
            if (reason.length < 3) {
                Swal.fire({ text: 'Please enter a reason for swapping the room (at least 3 characters).', icon: 'warning' });
                return false;
            }
            return true;
        };

        $(document).on('click', '.swap-room-btn', function () {
            const btn = $(this);
            const swapUrl = btn.data('swap-url');
            const roomsUrl = btn.data('swap-rooms-url');

            $('#swapRoomForm').attr('action', swapUrl);
            $('#swapGuestName').text(btn.data('guest') || '—');
            $('#swapCurrentRoomLabel').text(btn.data('room') || '—');
            $('#swapReasonInput').val('');
            $('#swapNoRoomNotice').addClass('d-none');
            $('#swapRoomSelectGroup').removeClass('d-none');
            $('#swapLoadingNotice').removeClass('d-none');
            $('#swapConfirmBtn').prop('disabled', true);

            const selectEl = $('#swapNewRoomSelect');
            selectEl.empty().append($('<option>').val('').text('Loading available rooms...')).prop('disabled', true);
            if (window.refreshSearchableSelect) {
                window.refreshSearchableSelect(selectEl[0]);
            }

            $('#swapRoomModal').modal('show');

            $.getJSON(roomsUrl)
                .done(function (res) {
                    $('#swapLoadingNotice').addClass('d-none');
                    const rooms = (res && res.ok && Array.isArray(res.availableRooms)) ? res.availableRooms : [];
                    selectEl.empty();

                    if (rooms.length === 0) {
                        $('#swapNoRoomNotice').removeClass('d-none');
                        $('#swapRoomSelectGroup').addClass('d-none');
                        selectEl.prop('disabled', true);
                        $('#swapConfirmBtn').prop('disabled', true);
                    } else {
                        rooms.forEach(function (r) {
                            selectEl.append($('<option>').val(r.roomID).text('Room #' + r.roomnumber));
                        });
                        selectEl.prop('disabled', false);
                        $('#swapRoomSelectGroup').removeClass('d-none');
                        $('#swapConfirmBtn').prop('disabled', false);
                    }

                    if (window.refreshSearchableSelect) {
                        window.refreshSearchableSelect(selectEl[0]);
                    }
                })
                .fail(function () {
                    $('#swapLoadingNotice').addClass('d-none');
                    $('#swapNoRoomNotice').removeClass('d-none').text('Could not load available rooms. Please try again.');
                    selectEl.empty().prop('disabled', true);
                    $('#swapConfirmBtn').prop('disabled', true);
                    if (window.refreshSearchableSelect) {
                        window.refreshSearchableSelect(selectEl[0]);
                    }
                });
        });
    })();
</script>
@endpush
