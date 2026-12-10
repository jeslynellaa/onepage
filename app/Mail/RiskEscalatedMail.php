<?php

namespace App\Mail;

use App\Models\RiskAssessment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RiskEscalatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RiskAssessment $assessment) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Risk Escalated to {$this->assessment->level} — {$this->assessment->risk->reference_no}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mails.risk-escalated',
            with: ['assessment' => $this->assessment],
        );
    }
}
