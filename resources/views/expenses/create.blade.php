@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-plus-circle"></i>
                <span>Finance &amp; Operations</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'SmartRoomZ System' }}</span>
            </div>
            <h1 class="dash-hero-title">Register New Expense</h1>
            <p class="dash-hero-sub">
                Record an operational expenditure with category, payment method, and date so it appears immediately in reports.
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ route('expenses.index') }}" class="btn btn-hero-ghost">
                <i class="la la-arrow-left"></i> Back to Expenses
            </a>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-12 col-xl-9 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="card-title"><i class="la la-calculator text-danger mr-1"></i> Expense Details</div>
                <span class="status-pill pending">New Record</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('expenses.store') }}" class="shl-form">
                    @csrf
                    <div class="row">
                        <div class="col-12 col-md-7 form-group">
                            <label for="expenseTitle">Expense Title <span class="text-danger">*</span></label>
                            <input id="expenseTitle" type="text" name="title" class="form-control"
                                   value="{{ old('title') }}" placeholder="e.g. Electricity Bill, Cleaning Detergents, Plumbing Repair" required>
                        </div>
                        <div class="col-12 col-md-5 form-group">
                            <label for="expenseCategory">Category <span class="text-danger">*</span></label>
                            <select id="expenseCategory" name="category" class="form-control" required>
                                <option value="">-- Select Category --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="expenseAmount">Amount (TZS) <span class="text-danger">*</span></label>
                            <input id="expenseAmount" type="text" inputmode="decimal" name="amount" class="form-control shl-money-input"
                                   value="{{ old('amount') }}" placeholder="e.g. 50,000" autocomplete="off" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4 form-group">
                            <label for="expenseMethod">Payment Method <span class="text-danger">*</span></label>
                            <select id="expenseMethod" name="payment_method" class="form-control" required>
                                @foreach($methods as $method)
                                    <option value="{{ $method }}" {{ old('payment_method', 'Cash') === $method ? 'selected' : '' }}>{{ $method }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4 form-group">
                            <label for="expenseDate">Expense Date <span class="text-danger">*</span></label>
                            <input id="expenseDate" type="date" name="expense_date" class="form-control"
                                   value="{{ old('expense_date', $today) }}" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-5 form-group">
                            <label for="expenseRef">Receipt / Voucher No. <span class="text-muted small">(Optional)</span></label>
                            <input id="expenseRef" type="text" name="reference_no" class="form-control"
                                   value="{{ old('reference_no') }}" placeholder="e.g. RCP-2026-001">
                        </div>
                        <div class="col-12 col-md-7 form-group">
                            <label for="expenseDesc">Description / Remarks <span class="text-muted small">(Optional)</span></label>
                            <textarea id="expenseDesc" name="description" rows="2" class="form-control"
                                      placeholder="Additional details about this expense...">{{ old('description') }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end pt-3 border-top" style="gap: 0.6rem;">
                        <a href="{{ route('expenses.index') }}" class="btn btn-shl-secondary">Cancel</a>
                        <button type="submit" class="btn btn-shl-primary">
                            <i class="la la-save"></i> Save Expense
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
