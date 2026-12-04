@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-calculator"></i>
                <span>Finance &amp; Operations</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'SmartRoomZ System' }}</span>
            </div>
            <h1 class="dash-hero-title">Expenses Management</h1>
            <p class="dash-hero-sub">
                Register, track, and manage operational expenses across utilities, supplies, maintenance, and daily operations.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('expenses.create') }}" class="btn btn-hero-primary">
                <i class="la la-plus-circle"></i> Register Expense
            </a>
            @if(auth()->user()?->canAccessReports())
                <a href="{{ route('reports.index', ['type' => 'expenses']) }}" class="btn btn-hero-ghost">
                    <i class="la la-file-text"></i> Expenses Report
                </a>
            @endif
            <a href="{{ route('dashboard') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Dashboard
            </a>
        </div>
    </div>
</div>

<!-- 4 Clean Summary KPI Cards (No top lines) -->
<div class="row">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-crimson">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Total Expenses</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($totalExpenses) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-calculator"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $totalCount }} recorded entries</span>
                <span class="kpi-pill">All Time</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-blue">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">This Month</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($monthExpenses) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-calendar"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ \Carbon\Carbon::now('Africa/Nairobi')->format('F Y') }}</span>
                <span class="kpi-pill">Monthly</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-amber">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Today's Expenses</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($todayExpenses) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-clock-o"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ \Carbon\Carbon::now('Africa/Nairobi')->format('d M Y') }}</span>
                <span class="kpi-pill">Today</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Cash Expenses</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($cashExpenses) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-money"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Paid directly in cash</span>
                <span class="kpi-pill">Cash</span>
            </div>
        </div>
    </div>
</div>

<!-- Expenses Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <div class="card-title">{{ $canViewAll ? 'All Expense Records' : 'My Expense Records' }}</div>
                    <span class="status-pill cancel">{{ $totalCount }} Entries</span>
                </div>
                <div class="action-btn-group">
                    <a href="{{ route('expenses.create') }}" class="btn btn-xs btn-shl-primary">
                        <i class="la la-plus"></i> Add Expense
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if($expenses->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="la la-calculator" style="font-size: 2.6rem; opacity: 0.45;"></i>
                        <p class="mt-2 mb-2 font-weight-bold text-dark">No expenses registered yet.</p>
                        <a href="{{ route('expenses.create') }}" class="btn btn-sm btn-shl-primary">
                            <i class="la la-plus-circle"></i> Register First Expense
                        </a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover dash-table mt-1 mb-0" id="dataTables-example">
                            <thead>
                                <tr>
                                    <th>SN</th>
                                    <th>Date</th>
                                    <th>Expense Title</th>
                                    <th>Category</th>
                                    <th>Method</th>
                                    <th>Reference</th>
                                    <th>Recorded By</th>
                                    <th class="text-right">Amount</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($expenses as $index => $expense)
                                    <tr>
                                        <td class="text-muted">{{ $index + 1 }}</td>
                                        <td class="text-nowrap font-weight-bold">{{ $expense->expense_date?->format('Y-m-d') }}</td>
                                        <td>
                                            <div class="font-weight-bold text-dark">{{ $expense->title }}</div>
                                            @if($expense->description)
                                                <small class="text-muted">{{ \Illuminate\Support\Str::limit($expense->description, 60) }}</small>
                                            @endif
                                        </td>
                                        <td><span class="status-pill advance">{{ $expense->category }}</span></td>
                                        <td><span class="badge badge-light border">{{ $expense->payment_method }}</span></td>
                                        <td class="text-muted text-nowrap">{{ $expense->reference_no ?: '—' }}</td>
                                        <td class="text-nowrap">{{ $expense->staff?->full_name ?? 'System' }}</td>
                                        <td class="text-right font-weight-bold text-danger text-nowrap">Tsh. {{ number_format((float) $expense->amount) }}</td>
                                        <td class="text-right text-nowrap">
                                            <div class="action-btn-group justify-content-end">
                                                <a href="{{ route('expenses.edit', $expense) }}" class="btn btn-xs btn-outline-primary" title="Edit Expense">
                                                    <i class="la la-edit"></i> Edit
                                                </a>
                                                <form method="POST" action="{{ route('expenses.destroy', $expense) }}" class="d-inline delete-expense-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-xs btn-outline-danger delete-expense-btn" data-title="{{ $expense->title }}" title="Delete Expense">
                                                        <i class="la la-trash"></i> Delete
                                                    </button>
                                                </form>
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
@endsection

@push('scripts')
<script>
    $(document).on('click', '.delete-expense-btn', function () {
        const form = $(this).closest('form');
        const title = $(this).data('title') || 'this expense';
        Swal.fire({
            title: 'Delete Expense?',
            text: 'Are you sure you want to permanently remove "' + title + '"?',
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
