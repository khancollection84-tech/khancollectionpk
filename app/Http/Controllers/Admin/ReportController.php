<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRangeRequest;
use App\Services\ReportService;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportRangeRequest $request, ReportService $reports): View
    {
        [$from, $to] = $request->range();

        return view('admin.reports.index', ['r' => $reports->summary($from, $to), 'from' => $from, 'to' => $to]);
    }

    public function export(ReportRangeRequest $request, ReportService $reports): StreamedResponse
    {
        [$from, $to] = $request->range();

        return response()->streamDownload(function () use ($reports, $from, $to) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM so Excel reads names correctly

            foreach ($reports->csvRows($from, $to) as $row) {
                fputcsv($out, $row);
            }

            fclose($out);
        }, "khan-collection-orders-{$from}-to-{$to}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
