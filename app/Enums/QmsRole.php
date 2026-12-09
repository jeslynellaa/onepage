<?php

namespace App\Enums;

/**
 * The roles a person plays in the company's quality management system. A person can hold
 * several (e.g. QMR and Lead Auditor). These are separate from their job title (users.position),
 * which is only for display, and from their account access level (users.role).
 *
 * The values are stored in the database and checked in code, so add new cases rather than
 * renaming existing ones.
 */
enum QmsRole: string
{
    case DocumentController = 'document_controller';
    case Qmr = 'qmr';
    case TopManagement = 'top_management';
    case LeadAuditor = 'lead_auditor';
    case InternalAuditor = 'internal_auditor';

    public function label(): string
    {
        return match ($this) {
            self::DocumentController => 'Document Controller',
            self::Qmr => 'Quality Management Representative',
            self::TopManagement => 'Top Management',
            self::LeadAuditor => 'Lead Auditor',
            self::InternalAuditor => 'Internal Auditor',
        };
    }
}
