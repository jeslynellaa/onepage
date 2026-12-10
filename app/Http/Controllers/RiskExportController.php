<?php

namespace App\Http\Controllers;

use App\Exports\RisksExport;
use App\Models\Risk;
use App\Services\RiskPdfService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class RiskExportController extends Controller
{
    public function pdfRegister(Request $request, RiskPdfService $pdfService)
    {
        $risks = $this->filteredRisks($request)->get();

        $pdf = $pdfService->generateRegister($risks);

        return $pdf->stream('risk-register.pdf');
    }

    public function pdfSingle(Risk $risk, RiskPdfService $pdfService)
    {
        abort_unless(auth()->user()->can('view', $risk), 403);

        $pdf = $pdfService->generateSingle($risk);

        return $pdf->stream("risk-{$risk->reference_no}.pdf");
    }

    public function csv(Request $request)
    {
        $risks = $this->filteredRisks($request)->get();

        return Excel::download(new RisksExport($risks), 'risk-register.csv', \Maatwebsite\Excel\Excel::CSV);
    }

    private function filteredRisks(Request $request)
    {
        $query = Risk::with(['section.processOwner', 'assessments', 'treatments']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('section')) {
            $query->where('section_id', $request->input('section'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('raised_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('raised_at', '<=', $request->input('date_to'));
        }

        return $query;
    }
}
