<?php

namespace App\Http\Controllers;

use App\Models\CashReceive;
use App\Models\Hotel;
use App\Models\Payment;
use App\Models\Staff;
use App\Services\LodgeQueryService;
use App\Services\ReportDataService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    public function __construct(
        private readonly LodgeQueryService $lodgeQuery,
        private readonly ReportDataService $reportData
    ) {}

    private function authorizeReportAccess(): ?RedirectResponse
    {
        /** @var Staff|null $user */
        $user = Auth::user();
        if (! $user || ! $user->canAccessReports()) {
            return redirect()->route('dashboard')->with('swal', [
                'title' => 'Access Denied',
                'text' => 'Reports are restricted to Owner (Boss) and Manager accounts only.',
                'icon' => 'error',
            ]);
        }

        return null;
    }

    public function index(Request $request): View|RedirectResponse
    {
        if ($denied = $this->authorizeReportAccess()) {
            return $denied;
        }

        $hotel = $this->currentHotel();
        $type = (string) $request->input('type', 'bookings');
        if (! in_array($type, ['bookings', 'payments', 'rooms', 'handovers', 'expenses'], true)) {
            $type = 'bookings';
        }

        $periodMeta = $this->reportData->resolvePeriod($request);
        $report = $this->reportData->buildReport($type, $periodMeta);

        $currentYear = (int) Carbon::now('Africa/Nairobi')->format('Y');
        $years = range($currentYear + 1, 2022);

        return view('reports.index', compact(
            'hotel',
            'type',
            'periodMeta',
            'report',
            'years'
        ));
    }

    public function export(Request $request): Response|View|RedirectResponse
    {
        if ($denied = $this->authorizeReportAccess()) {
            return $denied;
        }

        $hotel = $this->currentHotel();
        $now = Carbon::now('Africa/Nairobi');
        $staff = Auth::user();

        $type = (string) $request->input('type', 'bookings');
        if (! in_array($type, ['bookings', 'payments', 'rooms', 'handovers', 'expenses'], true)) {
            $type = 'bookings';
        }

        $format = (string) $request->input('format', 'pdf');
        $periodMeta = $this->reportData->resolvePeriod($request);
        $report = $this->reportData->buildReport($type, $periodMeta);

        $slug = ucfirst($type).'Report_'.$periodMeta['startDate'].'_to_'.$periodMeta['endDate'];

        if ($format === 'print') {
            return view('reports.print', [
                'hotel' => $hotel,
                'report' => $report,
                'periodMeta' => $periodMeta,
                'printedAt' => $now->format('Y-m-d H:i:s'),
                'staff' => $staff,
            ]);
        }

        if ($format === 'excel') {
            return $this->streamDynamicExcel($hotel, $report, $periodMeta, $staff, $now, $slug.'.xlsx');
        }

        // Default: PDF
        $pdf = Pdf::loadView('reports.export_pdf', [
            'hotel' => $hotel,
            'report' => $report,
            'periodMeta' => $periodMeta,
            'printedAt' => $now->format('Y-m-d H:i:s'),
            'staff' => $staff,
        ])->setPaper('a4', 'landscape');

        return $pdf->download($slug.'.pdf');
    }

    public function approveHandover(CashReceive $handover): RedirectResponse
    {
        if ($denied = $this->authorizeReportAccess()) {
            return $denied;
        }

        $handover->update(['status' => 'Approved']);

        return back()->with('swal', [
            'text' => 'Daily cash handover approved successfully.',
            'icon' => 'success',
        ]);
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $periodMeta
     */
    private function streamDynamicExcel(
        ?Hotel $hotel,
        array $report,
        array $periodMeta,
        ?Staff $staff,
        Carbon $now,
        string $filename
    ): Response {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator($hotel?->name ?? 'SmartRoomZ System')
            ->setTitle($report['title'].' - '.$periodMeta['periodLabel']);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($report['title'], 0, 31));

        $columns = $report['columns'];
        $colCount = count($columns);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        // Title Banner Row 1
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($hotel?->name ?? 'SmartRoomZ SYSTEM').' — '.strtoupper($report['title']));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '991B1B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Subtitle Banner Row 2
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', $report['periodLabel'].' ('.$periodMeta['startDate'].' to '.$periodMeta['endDate'].')');
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Column Headers Row 4
        $headerRow = 4;
        foreach ($columns as $i => $heading) {
            $colLetter = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $heading);
        }
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'B22222']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(22);

        $rowIdx = $headerRow + 1;
        $rows = $report['rows'];
        $type = $report['type'];

        if (empty($rows)) {
            $sheet->mergeCells("A{$rowIdx}:{$lastCol}{$rowIdx}");
            $sheet->setCellValue("A{$rowIdx}", 'No records found for the selected report period.');
            $sheet->getStyle("A{$rowIdx}:{$lastCol}{$rowIdx}")->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'font' => ['italic' => true, 'color' => ['rgb' => '64748B']],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
            ]);
            $rowIdx++;
        } else {
            foreach ($rows as $r) {
                if ($type === 'bookings') {
                    $sheet->setCellValue("A{$rowIdx}", $r['sn']);
                    $sheet->setCellValueExplicit("B{$rowIdx}", $r['booking_id'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("C{$rowIdx}", $r['guest'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("D{$rowIdx}", $r['phone'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("E{$rowIdx}", $r['room'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("F{$rowIdx}", $r['check_in'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("G{$rowIdx}", $r['check_out'], DataType::TYPE_STRING);
                    $sheet->setCellValue("H{$rowIdx}", $r['days']);
                    $sheet->setCellValueExplicit("I{$rowIdx}", $r['booking_status'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("J{$rowIdx}", $r['payment_status'], DataType::TYPE_STRING);
                    $sheet->setCellValue("K{$rowIdx}", $r['amount']);
                    $sheet->setCellValue("L{$rowIdx}", $r['refund']);
                    $sheet->getStyle("K{$rowIdx}:L{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
                    $sheet->getStyle("H{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                } elseif ($type === 'payments') {
                    $sheet->setCellValue("A{$rowIdx}", $r['sn']);
                    $sheet->setCellValueExplicit("B{$rowIdx}", $r['payment_id'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("C{$rowIdx}", $r['guest'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("D{$rowIdx}", $r['room'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("E{$rowIdx}", $r['stay_period'].' ('.$r['days'].' '.($r['days'] === 1 ? 'Night' : 'Nights').')', DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("F{$rowIdx}", $r['date'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("G{$rowIdx}", $r['method'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("H{$rowIdx}", $r['status'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("I{$rowIdx}", $r['staff'], DataType::TYPE_STRING);
                    $sheet->setCellValue("J{$rowIdx}", $r['bill']);
                    $sheet->setCellValue("K{$rowIdx}", $r['paid']);
                    $sheet->setCellValue("L{$rowIdx}", $r['remain']);
                    $sheet->getStyle("J{$rowIdx}:L{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
                } elseif ($type === 'handovers') {
                    $sheet->setCellValue("A{$rowIdx}", $r['sn']);
                    $sheet->setCellValueExplicit("B{$rowIdx}", $r['handover_no'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("C{$rowIdx}", $r['staff'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("D{$rowIdx}", $r['position'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("E{$rowIdx}", $r['received_date'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("F{$rowIdx}", $r['comments'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("G{$rowIdx}", $r['status'], DataType::TYPE_STRING);
                    $sheet->setCellValue("H{$rowIdx}", $r['amount']);
                    $sheet->getStyle("H{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
                } elseif ($type === 'expenses') {
                    $sheet->setCellValue("A{$rowIdx}", $r['sn']);
                    $sheet->setCellValueExplicit("B{$rowIdx}", $r['date'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("C{$rowIdx}", $r['title'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("D{$rowIdx}", $r['category'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("E{$rowIdx}", $r['method'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("F{$rowIdx}", $r['reference'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("G{$rowIdx}", $r['staff'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("H{$rowIdx}", $r['notes'], DataType::TYPE_STRING);
                    $sheet->setCellValue("I{$rowIdx}", $r['amount']);
                    $sheet->getStyle("I{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
                } else {
                    $sheet->setCellValue("A{$rowIdx}", $r['sn']);
                    $sheet->setCellValueExplicit("B{$rowIdx}", $r['roomnumber'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("C{$rowIdx}", $r['category'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit("D{$rowIdx}", $r['status'], DataType::TYPE_STRING);
                    $sheet->setCellValue("E{$rowIdx}", $r['local_rate']);
                    $sheet->setCellValue("F{$rowIdx}", $r['bookings_count']);
                    $sheet->setCellValue("G{$rowIdx}", $r['nights']);
                    $sheet->setCellValue("H{$rowIdx}", $r['utilization'].'%');
                    $sheet->setCellValue("I{$rowIdx}", $r['revenue']);
                    $sheet->getStyle("E{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
                    $sheet->getStyle("I{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
                    $sheet->getStyle("F{$rowIdx}:H{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $style = [
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ];
                if ($rowIdx % 2 === 0) {
                    $style['fill'] = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']];
                }
                $sheet->getStyle("A{$rowIdx}:{$lastCol}{$rowIdx}")->applyFromArray($style);
                $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getRowDimension($rowIdx)->setRowHeight(20);
                $rowIdx++;
            }

            // Totals Row
            if ($type === 'bookings') {
                $sheet->mergeCells("A{$rowIdx}:G{$rowIdx}");
                $sheet->setCellValue("A{$rowIdx}", 'TOTAL');
                $sheet->setCellValue("H{$rowIdx}", $report['totals']['days']);
                $sheet->setCellValue("K{$rowIdx}", $report['totals']['amount']);
                $sheet->setCellValue("L{$rowIdx}", $report['totals']['refund']);
                $sheet->getStyle("H{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("K{$rowIdx}:L{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            } elseif ($type === 'payments') {
                $sheet->mergeCells("A{$rowIdx}:I{$rowIdx}");
                $sheet->setCellValue("A{$rowIdx}", 'TOTAL');
                $sheet->setCellValue("J{$rowIdx}", $report['totals']['bill']);
                $sheet->setCellValue("K{$rowIdx}", $report['totals']['paid']);
                $sheet->setCellValue("L{$rowIdx}", $report['totals']['remain']);
                $sheet->getStyle("J{$rowIdx}:L{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            } elseif ($type === 'handovers') {
                $sheet->mergeCells("A{$rowIdx}:G{$rowIdx}");
                $sheet->setCellValue("A{$rowIdx}", 'TOTAL');
                $sheet->setCellValue("H{$rowIdx}", $report['totals']['amount']);
                $sheet->getStyle("H{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            } elseif ($type === 'expenses') {
                $sheet->mergeCells("A{$rowIdx}:H{$rowIdx}");
                $sheet->setCellValue("A{$rowIdx}", 'TOTAL');
                $sheet->setCellValue("I{$rowIdx}", $report['totals']['amount']);
                $sheet->getStyle("I{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            } else {
                $sheet->mergeCells("A{$rowIdx}:E{$rowIdx}");
                $sheet->setCellValue("A{$rowIdx}", 'TOTAL');
                $sheet->setCellValue("F{$rowIdx}", $report['totals']['bookings']);
                $sheet->setCellValue("G{$rowIdx}", $report['totals']['nights']);
                $sheet->setCellValue("I{$rowIdx}", $report['totals']['revenue']);
                $sheet->getStyle("F{$rowIdx}:G{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            }

            $sheet->getStyle("A{$rowIdx}:{$lastCol}{$rowIdx}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']],
                ],
            ]);
            $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getRowDimension($rowIdx)->setRowHeight(22);
            $rowIdx++;

            if ($type === 'bookings') {
                $rowIdx++;
                $sheet->mergeCells("I{$rowIdx}:L{$rowIdx}");
                $sheet->setCellValue("I{$rowIdx}", 'BOOKING CASH SUMMARY');
                $sheet->getStyle("I{$rowIdx}:L{$rowIdx}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension($rowIdx)->setRowHeight(22);
                $rowIdx++;

                $summaryItems = [
                    ['Sum of Paid', (float) ($report['totals']['paid'] ?? 0), false],
                    ['Sum of Refund', (float) ($report['totals']['refund'] ?? 0), false],
                    ['Sum of Cancelled', (float) ($report['totals']['cancelled'] ?? 0), false],
                    ['Net Cash Amount Paid (Paid - Refund)', (float) ($report['totals']['net_cash_paid'] ?? 0), true],
                ];

                foreach ($summaryItems as [$label, $val, $isHighlight]) {
                    $sheet->mergeCells("I{$rowIdx}:K{$rowIdx}");
                    $sheet->setCellValue("I{$rowIdx}", $label);
                    $sheet->setCellValue("L{$rowIdx}", $val);
                    $sheet->getStyle("L{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
                    $sheet->getStyle("I{$rowIdx}:L{$rowIdx}")->applyFromArray([
                        'font' => ['bold' => $isHighlight, 'size' => 10, 'color' => ['rgb' => $isHighlight ? '065F46' : '0F172A']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $isHighlight ? 'D1FAE5' : 'F8FAFC']],
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                        ],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("I{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getRowDimension($rowIdx)->setRowHeight(21);
                    $rowIdx++;
                }
            }
        }

        // Audit Footer
        $footerRow = $rowIdx + 1;
        $metaRows = [
            ['Generated On:', $now->format('Y-m-d H:i:s')],
            ['Generated By:', (string) ($staff?->full_name ?? 'Staff')],
            ['Role / Position:', (string) ($staff?->role?->rolename ?? $staff?->position ?? '')],
        ];
        foreach ($metaRows as [$label, $value]) {
            $sheet->setCellValue("A{$footerRow}", $label);
            $sheet->mergeCells("A{$footerRow}:B{$footerRow}");
            $sheet->setCellValue("C{$footerRow}", $value);
            $sheet->mergeCells("C{$footerRow}:E{$footerRow}");
            $sheet->getStyle("A{$footerRow}:B{$footerRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '991B1B']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            ]);
            $sheet->getStyle("C{$footerRow}:E{$footerRow}")->applyFromArray([
                'font' => ['bold' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            ]);
            $footerRow++;
        }

        for ($c = 1; $c <= $colCount; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $xlsxBinary = (string) ob_get_clean();

        return response($xlsxBinary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function downloadInhousePdf(): Response
    {
        $hotel = $this->currentHotel();
        $now = Carbon::now('Africa/Nairobi');
        $bookings = $this->lodgeQuery->getOccupiedBookings();
        $staffName = Auth::user()?->full_name ?? 'Staff';

        $pdf = Pdf::loadView('reports.inhouse_pdf', [
            'hotel' => $hotel,
            'bookings' => $bookings,
            'reportDate' => $now->toDateString(),
            'printedAt' => $now->format('Y-m-d H:i:s'),
            'staffName' => $staffName,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('inhouse_report_'.$now->format('Ymd_His').'.pdf');
    }

    public function downloadInhouseExcel(): Response
    {
        $hotel = $this->currentHotel();
        $now = Carbon::now('Africa/Nairobi');
        $bookings = $this->lodgeQuery->getOccupiedBookings()->load(['guest', 'room.roomType', 'payment.advances']);
        $staff = Auth::user();
        $filename = 'InhouseGuestReport_'.$now->format('Ymd_His').'.xlsx';

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator($hotel?->name ?? 'State Hood Lodge')
            ->setTitle('In-House Guests Report - '.$now->toDateString())
            ->setSubject('In-House Guests Report');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Inhouse Guests');

        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', strtoupper($hotel?->name ?? 'STATE HOOD LODGE'));
        $sheet->getStyle('A1:K1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '991B1B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells('A2:K2');
        $sheet->setCellValue('A2', 'TODAY IN-HOUSE GUESTS REPORT — '.$now->format('d M Y'));
        $sheet->getStyle('A2:K2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'B22222']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $headers = [
            'A' => 'SN', 'B' => 'Guest Name', 'C' => 'Country', 'D' => 'Phone',
            'E' => 'Room', 'F' => 'Check In', 'G' => 'Check Out', 'H' => 'Days',
            'I' => 'Total', 'J' => 'Advance Paid', 'K' => 'Remain',
        ];

        $headerRow = 4;
        foreach ($headers as $col => $title) {
            $sheet->setCellValue("{$col}{$headerRow}", $title);
        }

        $sheet->getStyle("A{$headerRow}:K{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(22);

        $rowIdx = $headerRow + 1;
        $sn = 1;
        $sumTotal = 0.0;
        $sumPaid = 0.0;
        $sumRemain = 0.0;

        foreach ($bookings as $booking) {
            $guest = $booking->guest;
            $payment = $booking->payment;
            $totalPrice = (float) $booking->totalprice;
            $advSum = $payment ? (float) $payment->advances->sum(fn ($a) => (float) $a->adv_Amount) : 0.0;
            $remain = max(0, $totalPrice - $advSum);

            $sumTotal += $totalPrice;
            $sumPaid += $advSum;
            $sumRemain += $remain;

            $sheet->setCellValue("A{$rowIdx}", $sn++);
            $sheet->setCellValueExplicit("B{$rowIdx}", (string) ($guest?->full_name ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowIdx}", (string) ($guest?->country ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$rowIdx}", (string) ($guest?->phone ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$rowIdx}", (string) ($booking->room?->roomnumber ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$rowIdx}", (string) $booking->date_in, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$rowIdx}", (string) $booking->date_out, DataType::TYPE_STRING);
            $sheet->setCellValue("H{$rowIdx}", (int) $booking->bookingdays);
            $sheet->setCellValue("I{$rowIdx}", $totalPrice);
            $sheet->setCellValue("J{$rowIdx}", $advSum);
            $sheet->setCellValue("K{$rowIdx}", $remain);

            $rowStyle = [
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ];
            if ($rowIdx % 2 === 0) {
                $rowStyle['fill'] = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']];
            }
            $sheet->getStyle("A{$rowIdx}:K{$rowIdx}")->applyFromArray($rowStyle);
            $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$rowIdx}:H{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I{$rowIdx}:K{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getRowDimension($rowIdx)->setRowHeight(20);

            $rowIdx++;
        }

        if ($bookings->isEmpty()) {
            $sheet->mergeCells("A{$rowIdx}:K{$rowIdx}");
            $sheet->setCellValue("A{$rowIdx}", 'No in-house guests found for today.');
            $sheet->getStyle("A{$rowIdx}:K{$rowIdx}")->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'font' => ['italic' => true, 'color' => ['rgb' => '64748B']],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
            ]);
            $rowIdx++;
        } else {
            $sheet->mergeCells("A{$rowIdx}:H{$rowIdx}");
            $sheet->setCellValue("A{$rowIdx}", 'TOTAL');
            $sheet->setCellValue("I{$rowIdx}", $sumTotal);
            $sheet->setCellValue("J{$rowIdx}", $sumPaid);
            $sheet->setCellValue("K{$rowIdx}", $sumRemain);
            $sheet->getStyle("A{$rowIdx}:K{$rowIdx}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']],
                ],
            ]);
            $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("I{$rowIdx}:K{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getRowDimension($rowIdx)->setRowHeight(22);
            $rowIdx++;
        }

        $footerRow = $rowIdx + 1;
        $metaRows = [
            ['Printed On:', $now->format('Y-m-d H:i:s')],
            ['Printed By:', (string) ($staff?->full_name ?? 'Staff')],
            ['Position:', (string) ($staff?->position ?? '')],
            ['Signature:', '______________________________'],
        ];
        foreach ($metaRows as [$label, $value]) {
            $sheet->setCellValue("A{$footerRow}", $label);
            $sheet->mergeCells("A{$footerRow}:B{$footerRow}");
            $sheet->setCellValue("C{$footerRow}", $value);
            $sheet->mergeCells("C{$footerRow}:E{$footerRow}");
            $sheet->getStyle("A{$footerRow}:B{$footerRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'B22222']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            ]);
            $sheet->getStyle("C{$footerRow}:E{$footerRow}")->applyFromArray([
                'font' => ['bold' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            ]);
            $footerRow++;
        }

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $xlsxBinary = (string) ob_get_clean();

        return response($xlsxBinary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function downloadPaymentPdf(): Response
    {
        $hotel = $this->currentHotel();
        $now = Carbon::now('Africa/Nairobi');
        $staffName = Auth::user()?->full_name ?? 'Staff';

        $payments = Payment::query()
            ->with(['booking.guest', 'booking.room.roomType', 'advances'])
            ->whereIn('paymentstatus', ['Paid', 'Advance'])
            ->whereHas('booking', fn ($q) => $q->where('bookingstatus', 'confirm'))
            ->whereHas('advances')
            ->orderByDesc('paymentDate')
            ->get();

        $pdf = Pdf::loadView('reports.payments_pdf', [
            'hotel' => $hotel,
            'payments' => $payments,
            'printedAt' => $now->format('Y-m-d H:i:s'),
            'staffName' => $staffName,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('payment_report_'.$now->format('Ymd_His').'.pdf');
    }
}
