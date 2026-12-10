<?php

namespace App\Mail;

use App\Models\RiskTreatment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TargetDateReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RiskTreatment $treatment, public bool $isOverdue) {}

    public function envelope(): Envelope
    {
        $status = $this->isOverdue ? 'Overdue' : 'Due Soon';

        return new Envelope(
            subject: "Risk Treatment {$status} — {$this->treatment->risk->reference_no}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mails.risk-target-date-reminder',
            with: [
                'treatment' => $this->treatment,
                'isOverdue' => $this->isOverdue,
            ],
        );
    }
}
