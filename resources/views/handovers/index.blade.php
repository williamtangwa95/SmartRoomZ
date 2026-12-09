@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-exchange"></i>
                <span>Finance &amp; Cash Control</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'SmartRoomZ System' }}</span>
            </div>
            <h1 class="dash-hero-title">Daily Cash Handover</h1>
            <p class="dash-hero-sub">
                {{ $canViewAll
                    ? 'Review, verify, and approve daily cash handover submissions across all staff members.'
                    : 'Track your submitted daily cash handovers and approval status.' }}
            </p>
        </div>
        <div class="dash-hero-actions">
            <button type="button" class="btn btn-hero-primary" data-toggle="modal" data-target="#submitHandoverModal">
                <i class="la la-paper-plane"></i> Submit Daily Handover
            </button>
            @if($canViewAll)
                <a href="{{ route('reports.index', ['type' => 'handovers']) }}" class="btn btn-hero-ghost">
                    <i class="la la-file-text"></i> Handover Report
                </a>
            @endif
            <a href="{{ route('dashboard') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Dashboard
            </a>
        </div>
    </div>
</div>

<!-- 5 Clean Summary KPI Cards -->
<div class="row">
    <div class="col-12 col-sm-6 col-xl">
        <div class="kpi-card kpi-indigo">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Cash Collected Today</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($totalCashReceived) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-wallet"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ \Carbon\Carbon::now('Africa/Nairobi')->format('d M Y') }}</span>
                <span class="kpi-pill">To be submitted</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl">
        <div class="kpi-card kpi-crimson">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Total Handed Over</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($totalAmount) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-money"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $totalCount }} submission(s)</span>
                <span class="kpi-pill">All Time</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Approved Cash</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($approvedAmount) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-check-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $approvedRecords->count() }} approved record(s)</span>
                <span class="kpi-pill">Approved</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl">
        <div class="kpi-card kpi-amber">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Pending Approval</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($pendingAmount) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-clock-o"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $pendingRecords->count() }} awaiting review</span>
                <span class="kpi-pill">Pending</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl">
        <div class="kpi-card kpi-blue">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Submitted Today</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($todayAmount) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-calendar"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ \Carbon\Carbon::now('Africa/Nairobi')->format('d M Y') }}</span>
                <span class="kpi-pill">Today</span>
            </div>
        </div>
    </div>
</div>

<!-- Daily Handover Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <div class="card-title">{{ $canViewAll ? 'All Staff Daily Handovers' : 'My Daily Cash Submissions' }}</div>
                    <span class="status-pill confirm">{{ $totalCount }} Records</span>
                </div>
                <div class="action-btn-group">
                    <button type="button" class="btn btn-xs btn-primary handover-filter-btn" data-filter="">All</button>
                    <button type="button" class="btn btn-xs btn-outline-success handover-filter-btn" data-filter="Approved">Approved</button>
                    <button type="button" class="btn btn-xs btn-outline-warning handover-filter-btn" data-filter="Not approved">Pending</button>
                </div>
            </div>
            <div class="card-body">
                @if($handovers->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="la la-exchange" style="font-size: 2.6rem; opacity: 0.45;"></i>
                        <p class="mt-2 mb-2 font-weight-bold text-dark">No daily cash handovers submitted yet.</p>
                        <button type="button" class="btn btn-sm btn-shl-primary" data-toggle="modal" data-target="#submitHandoverModal">
                            <i class="la la-paper-plane"></i> Submit Daily Handover
                        </button>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover dash-table mt-1 mb-0" id="dataTables-example">
                            <thead>
                                <tr>
                                    <th>SN</th>
                                    <th>Handover #</th>
                                    <th>Staff Member</th>
                                    <th>Position / Role</th>
                                    <th>Date &amp; Time</th>
                                    <th>Comments</th>
                                    <th>Status</th>
                                    <th class="text-right">Amount (TZS)</th>
                                    @if($canViewAll)
                                        <th class="text-right">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($handovers as $index => $handover)
                                    @php
                                        $isApproved = strtolower((string) $handover->status) === 'approved';
                                        $commentText = trim((string) $handover->comments);
                                        $displayComment = ($commentText === '' || strcasecmp($commentText, 'Null') === 0) ? '—' : $commentText;
                                    @endphp
                                    <tr>
                                        <td class="text-muted">{{ $index + 1 }}</td>
                                        <td class="font-weight-bold">#{{ $handover->r_id }}</td>
                                        <td class="font-weight-bold text-dark text-nowrap">{{ $handover->staff?->full_name ?? 'Staff #'.$handover->staff_ID }}</td>
                                        <td class="text-muted text-nowrap">{{ $handover->staff?->position ?: ($handover->staff?->role?->rolename ?? 'Staff') }}</td>
                                        <td class="text-nowrap text-muted">{{ $handover->received_date ? substr((string) $handover->received_date, 0, 16) : '—' }}</td>
                                        <td>{{ $displayComment }}</td>
                                        <td>
                                            <span class="status-pill {{ $isApproved ? 'approved' : 'not-approved' }}">
                                                {{ ucfirst((string) $handover->status) }}
                                            </span>
                                        </td>
                                        <td class="text-right font-weight-bold text-nowrap">Tsh. {{ number_format((float) $handover->amount) }}</td>
                                        @if($canViewAll)
                                            <td class="text-right text-nowrap">
                                                @if(! $isApproved)
                                                    <form method="POST" action="{{ route('handovers.approve', $handover) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-xs btn-outline-success">
                                                            <i class="la la-check"></i> Approve
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-success small font-weight-bold">
                                                        <i class="la la-check-circle"></i> Verified
                                                    </span>
                                                @endif
                                            </td>
                                        @endif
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

<!-- Submit Daily Handover Modal -->
<div class="modal fade shl-modal" id="submitHandoverModal" tabindex="-1" role="dialog" aria-labelledby="submitHandoverModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="shl-modal-head-info">
                    <div class="shl-modal-icon"><i class="la la-paper-plane"></i></div>
                    <div>
                        <h5 class="modal-title" id="submitHandoverModalLabel">Submit Daily Handover</h5>
                        <p class="shl-modal-sub">Record today's cash handover for manager verification</p>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('handovers.store') }}" class="shl-form">
                @csrf
                <div class="modal-body">
                    <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted">Your Cash Full Pay Today</span>
                            <strong class="text-dark">Tsh. {{ number_format($totalFullPay) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small text-muted">Your Cash Advance Today</span>
                            <strong class="text-dark">Tsh. {{ number_format($totalAdvPay) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <span class="small font-weight-bold text-dark">Total Cash Collected Today</span>
                            <strong class="text-danger">Tsh. {{ number_format($totalCashReceived) }}</strong>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="handoverAmountInput">Handover Amount (TZS) <span class="text-danger">*</span></label>
                        <input id="handoverAmountInput" type="text" inputmode="decimal" name="amount" class="form-control shl-money-input"
                               value="{{ old('amount', $totalCashReceived) }}" autocomplete="off" required>
                    </div>

                    <div class="form-group mb-0">
                        <label for="handoverCommentsInput">Comments / Shift Notes <span class="text-muted small">(Optional)</span></label>
                        <textarea id="handoverCommentsInput" name="comments" rows="2" class="form-control"
                                  placeholder="e.g. Morning shift cash handover, verified drawer count...">{{ old('comments') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-shl-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-shl-primary">
                        <i class="la la-paper-plane"></i> Submit Handover
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        $('.handover-filter-btn').on('click', function () {
            var val = $(this).data('filter');
            $('.handover-filter-btn')
                .removeClass('btn-primary btn-success btn-warning')
                .addClass('btn-outline-secondary');

            if (val === 'Approved') {
                $(this).removeClass('btn-outline-secondary').addClass('btn-success');
            } else if (val === 'Not approved') {
                $(this).removeClass('btn-outline-secondary').addClass('btn-warning');
            } else {
                $(this).removeClass('btn-outline-secondary').addClass('btn-primary');
            }

            if ($.fn.dataTable.isDataTable('#dataTables-example')) {
                var oTable = $('#dataTables-example').dataTable();
                oTable.fnFilter(val);
            }
        });
    });
</script>
@endpush
