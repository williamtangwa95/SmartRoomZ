@extends('layouts.app')

@section('title', 'SmartRoomZ System')

@section('content')
@php
    $exportParams = [
        'type' => $type,
        'period' => $periodMeta['period'],
        'day_date' => $periodMeta['inputs']['day_date'],
        'week_date' => $periodMeta['inputs']['week_date'],
        'month_value' => $periodMeta['inputs']['month_value'],
        'year_value' => $periodMeta['inputs']['year_value'],
        'start_date' => $periodMeta['inputs']['start_date'],
        'end_date' => $periodMeta['inputs']['end_date'],
        'booking_status' => $periodMeta['inputs']['booking_status'] ?? 'all',
        'payment_status' => $periodMeta['inputs']['payment_status'] ?? 'all',
    ];
    $pdfUrl = route('reports.export', array_merge($exportParams, ['format' => 'pdf']));
    $excelUrl = route('reports.export', array_merge($exportParams, ['format' => 'excel']));
    $printUrl = route('reports.export', array_merge($exportParams, ['format' => 'print']));
@endphp

<!-- Consistent Executive Hero Banner -->
<div class="dash-hero">
    <div class="dash-hero-inner">
        <div>
            <div class="dash-hero-kicker">
                <i class="la la-bar-chart-o"></i>
                <span>Executive Reports Center</span>
                <span>&bull;</span>
                <span>{{ $report['periodLabel'] }}</span>
            </div>
            <h1 class="dash-hero-title">{{ $report['title'] }}</h1>
            <p class="dash-hero-sub">
                Range: <strong>{{ $periodMeta['startDate'] }}</strong> to <strong>{{ $periodMeta['endDate'] }}</strong>
                &nbsp;&bull;&nbsp; {{ count($report['rows']) }} record(s) found
            </p>
        </div>
        <div class="dash-hero-actions">
            <a href="{{ $pdfUrl }}" class="btn btn-hero-primary">
                <i class="la la-file-pdf-o"></i> Download PDF
            </a>
            <a href="{{ $excelUrl }}" class="btn btn-hero-ghost">
                <i class="la la-file-excel-o"></i> Export Excel
            </a>
            <a href="{{ $printUrl }}" target="_blank" class="btn btn-hero-ghost">
                <i class="la la-print"></i> Print Report
            </a>
        </div>
    </div>
</div>

<!-- Report Generator / Filter Card -->
<div class="card mb-4">
    <div class="card-header card-header-flex">
        <div class="card-title"><i class="la la-sliders text-danger mr-1"></i> Configure &amp; Generate Report</div>
        <span class="status-pill advance">Owner &amp; Manager Access</span>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('reports.index') }}" id="reportFilterForm" class="shl-form" onsubmit="return validateReportDates();">
            <!-- Report Type Selector Pills -->
            <div class="form-group">
                <label class="d-block">1. Select Report Category</label>
                <div class="report-type-grid">
                    @php
                        $reportTypes = [
                            'bookings' => ['label' => 'Booking Report', 'desc' => 'Reservations, nights & statuses', 'icon' => 'la-calendar-check-o'],
                            'payments' => ['label' => 'Payment Report', 'desc' => 'Collections, advances & balances', 'icon' => 'la-money'],
                            'rooms' => ['label' => 'Rooms Report', 'desc' => 'Occupancy, usage & revenue', 'icon' => 'la-bed'],
                            'handovers' => ['label' => 'Daily Handover', 'desc' => 'Staff daily cash submissions', 'icon' => 'la-exchange'],
                            'expenses' => ['label' => 'Expenses Report', 'desc' => 'Operational costs & categories', 'icon' => 'la-calculator'],
                        ];
                    @endphp
                    @foreach($reportTypes as $key => $meta)
                        <label class="report-type-card {{ $type === $key ? 'is-active' : '' }}">
                            <input type="radio" name="type" value="{{ $key }}" {{ $type === $key ? 'checked' : '' }} class="report-type-radio">
                            <span class="rtc-icon"><i class="la {{ $meta['icon'] }}"></i></span>
                            <span class="rtc-text">
                                <span class="rtc-title">{{ $meta['label'] }}</span>
                                <span class="rtc-desc">{{ $meta['desc'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Period Selection & Dynamic Inputs -->
            <div class="row align-items-end pt-2 border-top">
                <div class="col-12 col-sm-6 col-lg-3 form-group mb-lg-0">
                    <label for="periodSelect">2. Report Period</label>
                    <select id="periodSelect" name="period" class="form-control">
                        <option value="day" {{ $periodMeta['period'] === 'day' ? 'selected' : '' }}>Day Report</option>
                        <option value="weekly" {{ $periodMeta['period'] === 'weekly' ? 'selected' : '' }}>Weekly Report</option>
                        <option value="this_month" {{ $periodMeta['period'] === 'this_month' ? 'selected' : '' }}>This Month Report</option>
                        <option value="monthly" {{ $periodMeta['period'] === 'monthly' ? 'selected' : '' }}>Monthly Report</option>
                        <option value="yearly" {{ $periodMeta['period'] === 'yearly' ? 'selected' : '' }}>Yearly Report</option>
                        <option value="custom" {{ $periodMeta['period'] === 'custom' ? 'selected' : '' }}>Customized (Start &amp; End Date)</option>
                    </select>
                </div>

                <!-- Day Picker -->
                <div class="col-12 col-sm-6 col-lg-4 form-group mb-lg-0 period-field {{ $periodMeta['period'] === 'day' ? '' : 'd-none' }}" data-period="day">
                    <label for="dayDateInput">Select Day</label>
                    <input id="dayDateInput" type="date" name="day_date" value="{{ $periodMeta['inputs']['day_date'] }}" class="form-control">
                </div>

                <!-- Week Picker -->
                <div class="col-12 col-sm-6 col-lg-4 form-group mb-lg-0 period-field {{ $periodMeta['period'] === 'weekly' ? '' : 'd-none' }}" data-period="weekly">
                    <label for="weekDateInput">Week Containing Date</label>
                    <input id="weekDateInput" type="date" name="week_date" value="{{ $periodMeta['inputs']['week_date'] }}" class="form-control">
                </div>

                <!-- This Month Info -->
                <div class="col-12 col-sm-6 col-lg-4 form-group mb-lg-0 period-field {{ $periodMeta['period'] === 'this_month' ? '' : 'd-none' }}" data-period="this_month">
                    <label>Active Month</label>
                    <input type="text" class="form-control" value="{{ \Carbon\Carbon::now('Africa/Nairobi')->format('F Y') }} (Current Month)" readonly>
                </div>

                <!-- Monthly Picker -->
                <div class="col-12 col-sm-6 col-lg-4 form-group mb-lg-0 period-field {{ $periodMeta['period'] === 'monthly' ? '' : 'd-none' }}" data-period="monthly">
                    <label for="monthValueInput">Select Month &amp; Year</label>
                    <input id="monthValueInput" type="month" name="month_value" value="{{ $periodMeta['inputs']['month_value'] }}" class="form-control">
                </div>

                <!-- Yearly Picker -->
                <div class="col-12 col-sm-6 col-lg-4 form-group mb-lg-0 period-field {{ $periodMeta['period'] === 'yearly' ? '' : 'd-none' }}" data-period="yearly">
                    <label for="yearValueSelect">Select Year</label>
                    <select id="yearValueSelect" name="year_value" class="form-control">
                        @foreach($years as $yr)
                            <option value="{{ $yr }}" {{ (string) $periodMeta['inputs']['year_value'] === (string) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Custom Start & End Date -->
                <div class="col-12 col-sm-6 col-lg-3 form-group mb-lg-0 period-field {{ $periodMeta['period'] === 'custom' ? '' : 'd-none' }}" data-period="custom">
                    <label for="customStartInput">Start Date</label>
                    <input id="customStartInput" type="date" name="start_date" value="{{ $periodMeta['inputs']['start_date'] }}" class="form-control">
                </div>
                <div class="col-12 col-sm-6 col-lg-3 form-group mb-lg-0 period-field {{ $periodMeta['period'] === 'custom' ? '' : 'd-none' }}" data-period="custom">
                    <label for="customEndInput">End Date</label>
                    <input id="customEndInput" type="date" name="end_date" value="{{ $periodMeta['inputs']['end_date'] }}" class="form-control">
                </div>

                <div class="col-12 col-lg-3 form-group mb-0 ml-lg-auto">
                    <button type="submit" class="btn btn-shl-primary btn-block">
                        <i class="la la-filter"></i> Generate Report
                    </button>
                </div>
            </div>

            @if($type === 'bookings')
                @php
                    $selBookingStatus = $periodMeta['inputs']['booking_status'] ?? 'all';
                    $selPaymentStatus = $periodMeta['inputs']['payment_status'] ?? 'all';
                @endphp
                <div class="row align-items-end pt-3 mt-3 border-top">
                    <div class="col-12 col-sm-6 col-lg-3 form-group mb-lg-0">
                        <label for="bookingStatusFilter">3. Booking Status</label>
                        <select id="bookingStatusFilter" name="booking_status" class="form-control">
                            <option value="all" {{ $selBookingStatus === 'all' ? 'selected' : '' }}>All Booking Statuses</option>
                            <option value="confirm" {{ $selBookingStatus === 'confirm' ? 'selected' : '' }}>Confirmed</option>
                            <option value="pending" {{ $selBookingStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="released" {{ $selBookingStatus === 'released' ? 'selected' : '' }}>Released</option>
                            <option value="cancel" {{ $selBookingStatus === 'cancel' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3 form-group mb-0">
                        <label for="paymentStatusFilter">Payment Status</label>
                        <select id="paymentStatusFilter" name="payment_status" class="form-control">
                            <option value="all" {{ $selPaymentStatus === 'all' ? 'selected' : '' }}>All Payment Statuses</option>
                            <option value="paid" {{ $selPaymentStatus === 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="advance" {{ $selPaymentStatus === 'advance' ? 'selected' : '' }}>Advance</option>
                            <option value="waiting" {{ $selPaymentStatus === 'waiting' ? 'selected' : '' }}>Waiting</option>
                            <option value="unpaid" {{ $selPaymentStatus === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                            <option value="cancelled" {{ $selPaymentStatus === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                </div>
            @endif
        </form>
    </div>
</div>

<!-- 4 Dynamic Summary KPI Cards (No top lines) -->
<div class="row">
    @foreach($report['kpis'] as $kpi)
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card {{ $kpi['theme'] }}">
                <div class="kpi-top">
                    <div>
                        <div class="kpi-label">{{ $kpi['label'] }}</div>
                        <h3 class="kpi-value {{ !empty($kpi['money']) ? 'kpi-money' : '' }}">{{ $kpi['value'] }}</h3>
                    </div>
                    <div class="kpi-icon"><i class="la {{ $kpi['icon'] }}"></i></div>
                </div>
                <div class="kpi-foot">
                    <span>{{ $kpi['sub'] }}</span>
                    <span class="kpi-pill">{{ $kpi['pill'] }}</span>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- Live Report Results Table Card -->
<div class="row">
    <div class="col-12 mb-4">
        <div class="card mb-0">
            <div class="card-header card-header-flex">
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <div class="card-title">{{ $report['title'] }} Preview</div>
                    <span class="status-pill confirm">{{ count($report['rows']) }} Records</span>
                </div>
                <div class="action-btn-group">
                    @if($type === 'expenses')
                        <a href="{{ route('expenses.create') }}" class="btn btn-xs btn-shl-primary">
                            <i class="la la-plus"></i> Add Expense
                        </a>
                    @endif
                    <a href="{{ $pdfUrl }}" class="btn btn-xs btn-danger">
                        <i class="la la-file-pdf-o"></i> PDF
                    </a>
                    <a href="{{ $excelUrl }}" class="btn btn-xs btn-success">
                        <i class="la la-file-excel-o"></i> Excel (.xlsx)
                    </a>
                    <a href="{{ $printUrl }}" target="_blank" class="btn btn-xs btn-primary">
                        <i class="la la-print"></i> Print
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if(empty($report['rows']))
                    <div class="text-center text-muted py-5">
                        <i class="la la-bar-chart-o" style="font-size: 2.6rem; opacity: 0.45;"></i>
                        <p class="mt-2 mb-1 font-weight-bold text-dark">No records found for {{ $report['periodLabel'] }}.</p>
                        <small>Try selecting another period (such as Monthly Report, Yearly Report, or Customized date range).</small>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover dash-table mt-1 mb-0" id="dataTables-example">
                            <thead>
                                <tr>
                                    @foreach($report['columns'] as $col)
                                        <th>{{ $col }}</th>
                                    @endforeach
                                    @if($type === 'handovers')
                                        <th class="text-right">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @if($type === 'bookings')
                                    @foreach($report['rows'] as $row)
                                        @php
                                            $bClass = match (strtolower($row['booking_status'])) {
                                                'confirm' => 'confirm',
                                                'released' => 'advance',
                                                'cancel' => 'cancel',
                                                default => 'pending',
                                            };
                                            $pClass = match (strtolower($row['payment_status'])) {
                                                'paid' => 'paid',
                                                'advance' => 'advance',
                                                'cancelled' => 'cancel',
                                                default => 'waiting',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="text-muted">{{ $row['sn'] }}</td>
                                            <td class="font-weight-bold">{{ $row['booking_id'] }}</td>
                                            <td class="font-weight-bold">{{ $row['guest'] }}</td>
                                            <td class="text-nowrap">{{ $row['phone'] }}</td>
                                            <td class="text-nowrap">{{ $row['room'] }}</td>
                                            <td class="text-nowrap">{{ $row['check_in'] }}</td>
                                            <td class="text-nowrap">{{ $row['check_out'] }}</td>
                                            <td class="text-center font-weight-bold">{{ $row['days'] }}</td>
                                            <td><span class="status-pill {{ $bClass }}">{{ $row['booking_status'] }}</span></td>
                                            <td><span class="status-pill {{ $pClass }}">{{ $row['payment_status'] }}</span></td>
                                            <td class="text-right font-weight-bold text-nowrap">{{ $row['currency'] }} {{ number_format($row['amount']) }}</td>
                                            <td class="text-right text-nowrap {{ $row['refund'] > 0 ? 'font-weight-bold text-danger' : 'text-muted' }}">
                                                @if($row['refund'] > 0)
                                                    {{ $row['currency'] }} {{ number_format($row['refund']) }}
                                                    @if(!empty($row['refund_method']))
                                                        <div class="small text-muted">{{ $row['refund_method'] }}</div>
                                                    @endif
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                @elseif($type === 'payments')
                                    @foreach($report['rows'] as $row)
                                        @php
                                            $pClass = match (strtolower($row['status'])) {
                                                'paid' => 'paid',
                                                'advance' => 'advance',
                                                'cancelled' => 'cancel',
                                                default => 'waiting',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="text-muted">{{ $row['sn'] }}</td>
                                            <td class="font-weight-bold">{{ $row['payment_id'] }}</td>
                                            <td>
                                                <div class="font-weight-bold">{{ $row['guest'] }}</div>
                                                <small class="text-muted">{{ $row['phone'] }}</small>
                                            </td>
                                            <td class="text-nowrap"><span class="status-pill confirm">{{ $row['room'] }}</span></td>
                                            <td class="text-nowrap">
                                                <div class="font-weight-semibold text-dark">{{ $row['stay_period'] }}</div>
                                                <small class="text-muted">{{ $row['days'] }} {{ $row['days'] === 1 ? 'Night' : 'Nights' }}</small>
                                            </td>
                                            <td class="text-nowrap text-muted">{{ $row['date'] }}</td>
                                            <td><span class="badge badge-light border">{{ $row['method'] }}</span></td>
                                            <td><span class="status-pill {{ $pClass }}">{{ $row['status'] }}</span></td>
                                            <td class="text-nowrap">{{ $row['staff'] }}</td>
                                            <td class="text-right text-nowrap">{{ $row['currency'] }} {{ number_format($row['bill']) }}</td>
                                            <td class="text-right font-weight-bold text-success text-nowrap">{{ $row['currency'] }} {{ number_format($row['paid']) }}</td>
                                            <td class="text-right font-weight-bold text-nowrap {{ $row['remain'] > 0 ? 'text-danger' : 'text-muted' }}">{{ $row['currency'] }} {{ number_format($row['remain']) }}</td>
                                        </tr>
                                    @endforeach
                                @elseif($type === 'handovers')
                                    @foreach($report['rows'] as $row)
                                        <tr>
                                            <td class="text-muted">{{ $row['sn'] }}</td>
                                            <td class="font-weight-bold">{{ $row['handover_no'] }}</td>
                                            <td class="font-weight-bold">{{ $row['staff'] }}</td>
                                            <td class="text-muted">{{ $row['position'] }}</td>
                                            <td class="text-nowrap text-muted">{{ $row['received_date'] }}</td>
                                            <td>{{ $row['comments'] }}</td>
                                            <td>
                                                <span class="status-pill {{ $row['is_approved'] ? 'approved' : 'not-approved' }}">{{ $row['status'] }}</span>
                                            </td>
                                            <td class="text-right font-weight-bold text-nowrap">Tsh. {{ number_format($row['amount']) }}</td>
                                            <td class="text-right text-nowrap">
                                                @if(! $row['is_approved'])
                                                    <form method="POST" action="{{ route('reports.handovers.approve', $row['r_id']) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-xs btn-outline-success">
                                                            <i class="la la-check"></i> Approve
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-success small font-weight-bold"><i class="la la-check-circle"></i> Verified</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                @elseif($type === 'expenses')
                                    @foreach($report['rows'] as $row)
                                        <tr>
                                            <td class="text-muted">{{ $row['sn'] }}</td>
                                            <td class="text-nowrap font-weight-bold">{{ $row['date'] }}</td>
                                            <td class="font-weight-bold text-dark">{{ $row['title'] }}</td>
                                            <td><span class="status-pill advance">{{ $row['category'] }}</span></td>
                                            <td><span class="badge badge-light border">{{ $row['method'] }}</span></td>
                                            <td class="text-muted text-nowrap">{{ $row['reference'] }}</td>
                                            <td class="text-nowrap">{{ $row['staff'] }}</td>
                                            <td class="text-muted small">{{ \Illuminate\Support\Str::limit($row['notes'], 50) }}</td>
                                            <td class="text-right font-weight-bold text-danger text-nowrap">Tsh. {{ number_format($row['amount']) }}</td>
                                        </tr>
                                    @endforeach
                                @else
                                    @foreach($report['rows'] as $row)
                                        <tr>
                                            <td class="text-muted">{{ $row['sn'] }}</td>
                                            <td class="text-nowrap"><span class="status-pill {{ $row['status'] === 'Active' ? 'confirm' : 'cancel' }}">{{ $row['roomnumber'] }}</span></td>
                                            <td class="font-weight-bold">{{ $row['category'] }}</td>
                                            <td><span class="status-pill {{ $row['status'] === 'Active' ? 'confirm' : 'cancel' }}">{{ $row['status'] }}</span></td>
                                            <td class="text-right text-nowrap">{{ number_format($row['local_rate']) }}</td>
                                            <td class="text-center font-weight-bold">{{ $row['bookings_count'] }}</td>
                                            <td class="text-center font-weight-bold">{{ $row['nights'] }}</td>
                                            <td class="text-center"><span class="status-pill {{ $row['utilization'] > 0 ? 'advance' : 'waiting' }}">{{ $row['utilization'] }}%</span></td>
                                            <td class="text-right font-weight-bold text-nowrap">TZS {{ number_format($row['revenue']) }}</td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>

                    @if($type === 'bookings')
                        <div class="d-flex justify-content-end mt-3">
                            <table class="table table-sm table-bordered mb-0" style="max-width: 380px;">
                                <thead>
                                    <tr>
                                        <th colspan="2" class="text-center text-white" style="background: #1e293b;">BOOKING CASH SUMMARY</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="text-right text-muted">Sum of Paid</td>
                                        <td class="text-right font-weight-bold">Tsh. {{ number_format((float) ($report['totals']['paid'] ?? 0)) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-right text-muted">Sum of Refund</td>
                                        <td class="text-right font-weight-bold">Tsh. {{ number_format((float) ($report['totals']['refund'] ?? 0)) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-right text-muted">Sum of Cancelled</td>
                                        <td class="text-right font-weight-bold">Tsh. {{ number_format((float) ($report['totals']['cancelled'] ?? 0)) }}</td>
                                    </tr>
                                    <tr style="background: #d1fae5; color: #065f46;">
                                        <td class="text-right font-weight-bold">Net Cash Amount Paid (Paid - Refund)</td>
                                        <td class="text-right font-weight-bold">Tsh. {{ number_format((float) ($report['totals']['net_cash_paid'] ?? 0)) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function togglePeriodFields() {
        const selected = document.getElementById('periodSelect').value;
        document.querySelectorAll('.period-field').forEach(function (el) {
            el.classList.toggle('d-none', el.dataset.period !== selected);
        });
    }

    function validateReportDates() {
        const selected = document.getElementById('periodSelect').value;
        if (selected === 'custom') {
            const s = document.getElementById('customStartInput').value;
            const e = document.getElementById('customEndInput').value;
            if (!s || !e) {
                Swal.fire({
                    title: 'Date Range Required',
                    text: 'Please choose both Start Date and End Date for a customized report.',
                    icon: 'info'
                });
                return false;
            }
            if (e < s) {
                Swal.fire({
                    title: 'Invalid Date Range',
                    text: 'End Date must be greater than or equal to Start Date.',
                    icon: 'warning'
                });
                return false;
            }
        }
        return true;
    }

    document.getElementById('periodSelect')?.addEventListener('change', togglePeriodFields);

    document.querySelectorAll('.report-type-radio').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.report-type-card').forEach(function (c) {
                c.classList.remove('is-active');
            });
            this.closest('.report-type-card')?.classList.add('is-active');
            document.getElementById('reportFilterForm').submit();
        });
    });

    togglePeriodFields();
</script>
@endpush
