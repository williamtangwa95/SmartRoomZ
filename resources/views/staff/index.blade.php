@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
@php
    $authUser = auth()->user();
@endphp

<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-users"></i>
                <span>Human Resources</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'State Hood Lodge' }}</span>
            </div>
            <h1 class="dash-hero-title">Staff Directory</h1>
            <p class="dash-hero-sub">
                Manage lodge staff members, system roles, account status, and monthly payroll records.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('staff.create') }}" class="btn btn-hero-primary">
                <i class="la la-user-plus"></i> Register Staff
            </a>
            <a href="{{ route('dashboard') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Dashboard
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
                    <div class="kpi-label">Total Staff</div>
                    <h3 class="kpi-value">{{ $totalStaff }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-users"></i></div>
            </div>
            <div class="kpi-foot">
                <span>All registered employees</span>
                <span class="kpi-pill">Team</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Active Accounts</div>
                    <h3 class="kpi-value">{{ $activeStaff }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-check-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Can sign in &amp; operate</span>
                <span class="kpi-pill">Active</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-slate">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Inactive Staff</div>
                    <h3 class="kpi-value">{{ $inactiveStaff }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-ban"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Access suspended</span>
                <span class="kpi-pill">Inactive</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-crimson">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Active Payroll</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($monthlyPayroll) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-money"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Monthly active salaries</span>
                <span class="kpi-pill">TZS</span>
            </div>
        </div>
    </div>
</div>

<!-- Staff Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <div class="card-title">Staff Members</div>
                    <span class="status-pill confirm">{{ $totalStaff }} Total</span>
                </div>
                <div class="action-btn-group">
                    <button type="button" class="btn btn-xs btn-primary staff-filter-btn" data-filter="">All</button>
                    <button type="button" class="btn btn-xs btn-outline-success staff-filter-btn" data-filter="Active">Active</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary staff-filter-btn" data-filter="Inactive">Inactive</button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover dash-table mt-1 mb-0" id="dataTables-example">
                        <thead>
                            <tr>
                                <th>SN</th>
                                <th>Staff Member</th>
                                <th>Position &amp; Role</th>
                                <th>Contact</th>
                                <th>Hire Date / DOB</th>
                                <th class="text-right">Salary (TZS)</th>
                                <th>Status</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($staffMembers as $member)
                                @php
                                    $cannotDelete = (int) $member->staffID === (int) $authUser->staffID
                                        || (int) $member->roleID === 1
                                        || ((int) $member->roleID === 2 && (int) $authUser->roleID === 2);
                                    $cannotEdit = (int) $member->roleID === 1 && (int) $authUser->roleID !== 1;
                                    $isActive = $member->status === 'Active';
                                @endphp
                                <tr>
                                    <td class="text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="d-flex align-items-center" style="gap: 0.65rem;">
                                            <img src="{{ $member->avatar_url }}" alt="{{ $member->full_name }}"
                                                 style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 1px solid #e2e8f0; flex-shrink: 0;">
                                            <div>
                                                <div class="font-weight-bold text-nowrap">{{ $member->full_name }}</div>
                                                <small class="text-muted">{{ $member->gender }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="font-weight-bold">{{ $member->position ?: '—' }}</div>
                                        <span class="badge badge-light border">{{ $member->role?->rolename }}</span>
                                    </td>
                                    <td>
                                        <div class="text-nowrap">{{ $member->phonenumber }}</div>
                                        <small class="text-muted">{{ $member->email }}</small>
                                    </td>
                                    <td class="text-nowrap">
                                        <div>Hired: {{ $member->hiredate ?: '—' }}</div>
                                        <small class="text-muted">DOB: {{ $member->dateofbirth ?: '—' }}</small>
                                    </td>
                                    <td class="text-right font-weight-bold text-nowrap">
                                        {{ number_format((float) $member->salary) }}
                                    </td>
                                    <td>
                                        <span class="status-pill {{ $isActive ? 'confirm' : 'cancel' }}">
                                            {{ $member->status }}
                                        </span>
                                    </td>
                                    <td class="text-right text-nowrap">
                                        <div class="action-btn-group justify-content-end">
                                            @if(! $cannotEdit)
                                                <a href="{{ route('staff.edit', $member) }}" class="btn btn-xs btn-success">
                                                    <i class="la la-edit"></i> Edit
                                                </a>
                                            @endif
                                            @if($authUser->isOwner() && (int) $member->staffID !== (int) $authUser->staffID)
                                                <button type="button" class="btn btn-xs btn-warning reset-password-btn"
                                                        data-action="{{ route('staff.reset-password', $member) }}"
                                                        data-name="{{ $member->full_name }}">
                                                    <i class="la la-key"></i> Reset Password
                                                </button>
                                            @endif
                                            @if(! $cannotDelete)
                                                <form method="POST" action="{{ route('staff.destroy', $member) }}" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-xs btn-danger delete-staff-btn"
                                                            data-name="{{ $member->full_name }}">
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

@if($authUser->isOwner())
<!-- Owner Staff Password Reset Modal -->
<div class="modal fade shl-modal" id="resetPasswordModal" tabindex="-1" role="dialog" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="shl-modal-head-info">
                    <div class="shl-modal-icon"><i class="la la-key"></i></div>
                    <div>
                        <h5 class="modal-title" id="resetPasswordModalLabel">Reset Staff Password</h5>
                        <p class="shl-modal-sub">Confirm identity before resetting to default password</p>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="" id="resetPasswordForm">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-warning mb-3" style="font-size: 0.85rem; border-radius: 9px;">
                        <i class="la la-exclamation-triangle mr-1"></i>
                        You are about to reset the password for <strong id="resetStaffName"></strong> to <code>password</code>.
                    </div>
                    <div class="form-group mb-0">
                        <label for="resetIdentifierInput" class="font-weight-bold">
                            Enter Staff Phone Number or Email to Confirm <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="identifier" id="resetIdentifierInput" class="form-control"
                               placeholder="Enter staff phone number or email address" autocomplete="off" required>
                        <small class="form-text text-muted">
                            Must match this staff member's registered phone number or email address.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-shl-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-shl-primary">
                        <i class="la la-key"></i> Confirm Reset
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        $('.staff-filter-btn').on('click', function () {
            var val = $(this).data('filter');
            $('.staff-filter-btn').removeClass('btn-primary btn-success btn-secondary')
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

        @if($authUser->isOwner())
        $(document).on('click', '.reset-password-btn', function () {
            var actionUrl = $(this).data('action');
            var staffName = $(this).data('name');
            $('#resetPasswordForm').attr('action', actionUrl);
            $('#resetStaffName').text(staffName);
            $('#resetIdentifierInput').val('');
            $('#resetPasswordModal').modal('show');
            setTimeout(function () {
                $('#resetIdentifierInput').trigger('focus');
            }, 300);
        });
        @endif

        $(document).on('click', '.delete-staff-btn', function () {
            var form = $(this).closest('form');
            var name = $(this).data('name');
            Swal.fire({
                title: 'Delete Staff Member?',
                text: 'Are you sure you want to delete ' + name + '?',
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
