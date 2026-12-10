<?php

namespace App\Mail;

use App\Models\RiskTreatment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ActionAssignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RiskTreatment $treatment) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Risk Treatment Action Assigned — '.$this->treatment->risk->reference_no,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mails.risk-action-assigned',
            with: ['treatment' => $this->treatment],
        );
    }
}
