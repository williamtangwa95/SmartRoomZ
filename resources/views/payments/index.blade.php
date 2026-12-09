@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-money"></i>
                <span>Financial Ledger</span>
                <span>&bull;</span>
                <span>{{ $hotel?->name ?? 'State Hood Lodge' }}</span>
            </div>
            <h1 class="dash-hero-title">Payment Records</h1>
            <p class="dash-hero-sub">
                Complete history of completed and advance guest payments, outstanding balances, and PDF reporting.
            </p>
        </div>
        <div class="dash-hero-actions">
            <form method="POST" action="{{ route('reports.payments.pdf') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-hero-primary">
                    <i class="la la-file-pdf-o"></i> Download PDF
                </button>
            </form>
            <a href="{{ route('payments.confirm') }}" class="btn btn-hero-ghost">
                <i class="la la-check-square-o"></i> Confirm Pay
                @if($waitingCount > 0)
                    <span class="badge badge-light ml-1">{{ $waitingCount }}</span>
                @endif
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
        <div class="kpi-card kpi-emerald">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Total Collected</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($totalCollected) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-money"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Across {{ $totalRecords }} records</span>
                <span class="kpi-pill">Received</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card {{ $totalRemaining > 0 ? 'kpi-crimson' : 'kpi-teal' }}">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Remaining Balance</div>
                    <h3 class="kpi-value kpi-money">Tsh. {{ number_format($totalRemaining) }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-clock-o"></i></div>
            </div>
            <div class="kpi-foot">
                <span>{{ $advanceCount }} open advance(s)</span>
                <span class="kpi-pill">{{ $totalRemaining > 0 ? 'Pending' : 'Cleared' }}</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-blue">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Full Paid</div>
                    <h3 class="kpi-value">{{ $paidCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-check-circle"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Completely settled stays</span>
                <span class="kpi-pill">Paid</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card kpi-amber">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label">Advance Payments</div>
                    <h3 class="kpi-value">{{ $advanceCount }}</h3>
                </div>
                <div class="kpi-icon"><i class="la la-pie-chart"></i></div>
            </div>
            <div class="kpi-foot">
                <span>Partial installment stays</span>
                <span class="kpi-pill">Advance</span>
            </div>
        </div>
    </div>
</div>

<!-- Payment Records Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <div class="card-title">Payment History</div>
                    <span class="status-pill confirm">{{ $totalRecords }} Records</span>
                </div>
                <div class="action-btn-group">
                    <button type="button" class="btn btn-xs btn-primary payment-filter-btn" data-filter="">All</button>
                    <button type="button" class="btn btn-xs btn-outline-success payment-filter-btn" data-filter="Full Paid">Full Paid</button>
                    <button type="button" class="btn btn-xs btn-outline-info payment-filter-btn" data-filter="Advance">Advance</button>
                </div>
            </div>
            <div class="card-body">
                @if($payments->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="la la-money" style="font-size: 2.5rem; opacity: 0.45;"></i>
                        <p class="mt-2 mb-0 font-weight-bold">No payment records found yet.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover dash-table mt-1 mb-0" id="dataTables-example">
                            <thead>
                                <tr>
                                    <th>SN</th>
                                    <th>Guest</th>
                                    <th>Room</th>
                                    <th>Stay Period</th>
                                    <th>Method</th>
                                    <th class="text-right">Total</th>
                                    <th class="text-right">Paid</th>
                                    <th class="text-right">Remain</th>
                                    <th>Status</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payments as $payment)
                                    @php
                                        $booking = $payment->booking;
                                        $guest = $booking?->guest;
                                        $currency = $guest && $guest->isTanzanian() ? 'TZS' : 'USD';
                                        $isPaid = $payment->paymentstatus === 'Paid';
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
                                            <span class="status-pill confirm">#{{ $booking?->room?->roomnumber }}</span>
                                            <div class="small text-muted mt-1">{{ $booking?->room?->roomType?->name }}</div>
                                        </td>
                                        <td class="text-nowrap">
                                            <div>{{ $booking?->date_in }} &rarr; {{ $booking?->date_out }}</div>
                                            <small class="text-muted">{{ $booking?->bookingdays }} {{ ($booking?->bookingdays ?? 1) == 1 ? 'Night' : 'Nights' }}</small>
                                        </td>
                                        <td>
                                            <span class="badge badge-light border">{{ $payment->paymentMethod }}</span>
                                        </td>
                                        <td class="text-right font-weight-bold text-nowrap">
                                            {{ $currency }} {{ number_format((float) $booking?->totalprice) }}
                                        </td>
                                        <td class="text-right font-weight-bold text-success text-nowrap">
                                            {{ $currency }} {{ number_format((float) $payment->total_advance) }}
                                        </td>
                                        <td class="text-right font-weight-bold text-nowrap {{ $payment->total_remain > 0 ? 'text-danger' : 'text-muted' }}">
                                            {{ $currency }} {{ number_format((float) $payment->total_remain) }}
                                        </td>
                                        <td>
                                            @if($isPaid)
                                                <span class="status-pill paid">Full Paid</span>
                                            @else
                                                <span class="status-pill advance">Advance</span>
                                            @endif
                                        </td>
                                        <td class="text-right text-nowrap">
                                            <div class="action-btn-group flex-nowrap justify-content-end" style="white-space: nowrap;">
                                                @if(! $isPaid)
                                                    <a href="{{ route('payments.advance.show', $payment) }}" class="btn btn-xs btn-info" title="Record Advance Payment">
                                                        <i class="la la-money"></i> Pay
                                                    </a>
                                                @endif
                                                <a href="{{ route('payments.details', $booking) }}" class="btn btn-xs btn-primary" title="View Payment Breakdown">
                                                    <i class="la la-eye"></i> View
                                                </a>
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
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        $('.payment-filter-btn').on('click', function () {
            var val = $(this).data('filter');
            $('.payment-filter-btn').removeClass('btn-primary btn-success btn-info')
                .addClass('btn-outline-secondary');

            if (val === 'Full Paid') {
                $(this).removeClass('btn-outline-secondary').addClass('btn-success');
            } else if (val === 'Advance') {
                $(this).removeClass('btn-outline-secondary').addClass('btn-info');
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
