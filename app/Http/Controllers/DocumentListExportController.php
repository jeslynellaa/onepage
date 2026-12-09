<?php

namespace App\Http\Controllers;

use App\Services\DocumentListExporter;
use Illuminate\Http\Request;

/**
 * Downloads the master list of a document type, grouped by process, as a PDF or a CSV that opens
 * in Excel. The list holds what the user can already see in that type's list page.
 */
class DocumentListExportController extends Controller
{
    public function systemProcedures(Request $request, DocumentListExporter $exporter)
    {
        return $this->export($request, $exporter, 'system_procedures');
    }

    public function supportDocuments(Request $request, DocumentListExporter $exporter)
    {
        return $this->export($request, $exporter, 'support_documents');
    }

    public function forms(Request $request, DocumentListExporter $exporter)
    {
        return $this->export($request, $exporter, 'forms');
    }

    private function export(Request $request, DocumentListExporter $exporter, string $type)
    {
        $format = $request->validate(['format' => 'nullable|in:pdf,csv'])['format'] ?? 'pdf';

        return $format === 'csv' ? $exporter->csv($type) : $exporter->pdf($type);
    }
}
