<?php

namespace App\Services;

use App\Models\Risk;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class RiskPdfService
{
    public function generateSingle(Risk $risk)
    {
        $risk->load(['section.processOwner', 'assessments' => fn ($q) => $q->orderByDesc('assessed_at'), 'treatments.responsible', 'soarEntries']);

        [$logo, $color, $textColor, $font, $size] = $this->branding($risk->company);

        return Pdf::loadView('pdf.risk_single', compact('risk', 'logo', 'color', 'textColor', 'font'))
            ->setPaper($size, 'portrait');
    }

    public function generateRegister(Collection $risks)
    {
        $company = optional($risks->first())->company;

        [$logo, $color, $textColor, $font, $size] = $this->branding($company);

        return Pdf::loadView('pdf.risk_register', compact('risks', 'company', 'logo', 'color', 'textColor', 'font'))
            ->setPaper($size, 'landscape');
    }

    private function branding($company): array
    {
        $color = $company->hex_code ?? '#575df9';
        $textColor = $this->getTextColorForBackground($color);
        $font = $company->pdf_font ?? 'Helvetica';
        $size = $company->paper_size ?? 'a4';

        if (app()->environment('production')) {
            $logo = $company->logo_path ? Storage::disk('public')->path($company->logo_path) : null;
        } else {
            $logo = $company->logo_path ? public_path('storage/'.$company->logo_path) : null;
        }

        return [$logo, $color, $textColor, $font, $size];
    }

    private function getTextColorForBackground($hex)
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $brightness = ($r * 299 + $g * 587 + $b * 114) / 1000;

        return $brightness < 128 ? '#ffffff' : '#000000';
    }
}
