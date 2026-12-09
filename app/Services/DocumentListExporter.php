<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Document;
use App\Models\Form;
use App\Models\Section;
use App\Models\SupportDocument;
use App\Support\CompanyContext;
use App\Support\DocumentRevisions;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exports the master list of System Procedures, Support Documents or Forms, grouped by process
 * (section). Each document appears once, the same as in its list on screen: the revision in force,
 * or the newest one for a document never issued, and only documents the user may see there. A
 * revision in progress is noted in Remarks.
 */
class DocumentListExporter
{
    public const TYPES = [
        'system_procedures' => ['model' => Document::class, 'title' => 'System Procedures', 'file' => 'system-procedures'],
        'support_documents' => ['model' => SupportDocument::class, 'title' => 'Support Documents', 'file' => 'support-documents'],
        'forms' => ['model' => Form::class, 'title' => 'Forms', 'file' => 'forms'],
    ];

    public function pdf(string $type): Response
    {
        $config = self::TYPES[$type];
        $company = Company::find(CompanyContext::id());
        $color = $company?->hex_code ?: '#575df9';
        $font = $company?->pdf_font ?: 'Helvetica';

        $pdf = Pdf::loadView('pdf.document_list', [
            'title' => 'Master List of '.$config['title'],
            'company' => $company,
            'logo' => $this->storageFilePath($company?->logo_path),
            'color' => $color,
            'text_color' => $this->textColorFor($color),
            'font' => $font,
            'groups' => $this->groups($type),
            'generatedAt' => now(),
            'generatedBy' => auth()->user(),
        ])->setPaper($company?->paper_size ?: 'a4', 'landscape');

        $pdf->render();
        $canvas = $pdf->getDomPDF()->getCanvas();
        $canvas->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) use ($font) {
            $text = "Page {$pageNumber} of {$pageCount}";
            $face = $fontMetrics->getFont($font, 'normal');
            $width = $fontMetrics->getTextWidth($text, $face, 8);
            $canvas->text($canvas->get_width() - $width - 40, $canvas->get_height() - 28, $text, $face, 8, [0.4, 0.4, 0.4]);
        });

        return $pdf->stream($this->filename($type, 'pdf'));
    }

    public function csv(string $type): StreamedResponse
    {
        $groups = $this->groups($type);

        return response()->streamDownload(function () use ($groups) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads it as UTF-8

            fputcsv($out, ['Process No.', 'Process', 'Process Owner', 'Document Code', 'Title', 'Revision No.', 'Effective Date', 'Status', 'Remarks']);

            foreach ($groups as $group) {
                foreach ($group['rows'] as $row) {
                    fputcsv($out, array_map([$this, 'csvCell'], [
                        $group['number'],
                        $group['title'],
                        $group['owner'],
                        $row['code'],
                        $row['title'],
                        $row['revision'],
                        $row['effective_date'],
                        $row['status'],
                        $row['remarks'],
                    ]));
                }
            }

            fclose($out);
        }, $this->filename($type, 'csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * One group per process in section-number order, each with its document rows. Documents
     * filed under no current process are listed last under "Unassigned".
     *
     * @return Collection<int, array{number: ?string, title: string, owner: ?string, rows: array}>
     */
    public function groups(string $type): Collection
    {
        /** @var class-string<Model> $model */
        $model = self::TYPES[$type]['model'];

        $sections = Section::where('company_id', CompanyContext::id())
            ->with('processOwner')
            ->orderBy('section_number')
            ->get();

        $bySection = $model::with('section')->orderBy('code')->get()->groupBy('section_id');

        $groups = $sections->map(fn (Section $section) => [
            'number' => $section->section_number,
            'title' => $section->title,
            'owner' => $section->processOwner
                ? $section->processOwner->last_name.', '.$section->processOwner->first_name
                : null,
            'rows' => $this->rows($bySection->pull($section->id) ?? collect()),
        ]);

        $unassigned = $this->rows($bySection->flatten(1));
        if ($unassigned) {
            $groups->push(['number' => null, 'title' => 'Unassigned', 'owner' => null, 'rows' => $unassigned]);
        }

        return $groups->values();
    }

    /** The list rows for one process's revisions, with any revision in progress as a remark. */
    private function rows(Collection $revisions): array
    {
        $listRows = DocumentRevisions::listRows($revisions, fn (Model $doc) => [
            'code' => $doc->code,
            'title' => $doc->title,
            'revision' => $doc->revision_number,
            'effective_date' => $doc->effective_date ? Carbon::parse($doc->effective_date)->format('d M Y') : null,
            'status' => $doc->status,
        ]);

        $rows = [];
        foreach ($listRows as $row) {
            if ($row['kind'] === 'current') {
                $rows[] = [
                    'code' => $row['code'],
                    'title' => $row['title'],
                    'revision' => $row['revision'],
                    'effective_date' => $row['effective_date'],
                    'status' => $row['status'],
                    'remarks' => null,
                ];
            } elseif ($rows) {
                // A revision started after the one in force follows it in the list.
                $rows[array_key_last($rows)]['remarks'] = $row['revision_notice'];
            }
        }

        usort($rows, fn ($a, $b) => strnatcasecmp((string) $a['code'], (string) $b['code']));

        return $rows;
    }

    /** Stops a spreadsheet treating a title such as "=SUM(...)" as a formula. */
    private function csvCell($value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    private function filename(string $type, string $extension): string
    {
        return 'master-list-'.self::TYPES[$type]['file'].'-'.now()->format('Y-m-d').'.'.$extension;
    }

    private function storageFilePath(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $file = app()->environment('production')
            ? Storage::disk('public')->path($path)
            : public_path('storage/'.$path);

        return is_file($file) ? $file : null;
    }

    private function textColorFor(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (! ctype_xdigit($hex) || strlen($hex) !== 6) {
            return '#ffffff';
        }

        $brightness = (hexdec(substr($hex, 0, 2)) * 299 + hexdec(substr($hex, 2, 2)) * 587 + hexdec(substr($hex, 4, 2)) * 114) / 1000;

        return $brightness < 128 ? '#ffffff' : '#000000';
    }
}
