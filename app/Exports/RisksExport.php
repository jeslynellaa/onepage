<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RisksExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private Collection $risks) {}

    public function collection(): Collection
    {
        return $this->risks;
    }

    public function headings(): array
    {
        return [
            'Reference No', 'Type', 'Process', 'Effect', 'Causal Factor', 'Context',
            'Status', 'Process Owner', 'Latest Level', 'Latest Rating',
            'Open Treatments', 'Raised At', 'Remarks',
        ];
    }

    public function map($risk): array
    {
        $latest = $risk->assessments->sortByDesc('assessed_at')->first();

        return [
            $risk->reference_no,
            ucfirst($risk->type),
            $risk->section->title ?? '',
            $risk->description,
            $risk->cause,
            $risk->context,
            $risk->status,
            trim(($risk->section?->processOwner?->first_name ?? '').' '.($risk->section?->processOwner?->last_name ?? '')),
            $latest->level ?? '',
            $latest->rating ?? '',
            $risk->treatments->where('status', '!=', 'Closed')->count(),
            optional($risk->raised_at)->format('Y-m-d'),
            $risk->remarks,
        ];
    }
}
