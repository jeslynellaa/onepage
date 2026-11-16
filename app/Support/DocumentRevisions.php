<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Revisions of a controlled document (System Procedure, Support Document or Form) share a code.
 * The Active revision is the one in force and anyone can open it. A newer revision being drafted,
 * reviewed or approved is open only to the people working on it; everyone else sees a notice
 * that a revision is in progress but never the draft itself.
 */
class DocumentRevisions
{
    /** Statuses of a revision that is still on its way to becoming Active. */
    public const IN_PROGRESS = ['Draft', 'For Revision', 'For Review', 'For Approval', 'Pending Code'];

    /**
     * Whether $user may open this revision. The Active one is open to all. Drafts and other
     * unissued revisions are open to the section's process owner, reviewer and approver, the
     * Admin and Document Controller, and an assigned consultant. Superseded revisions are kept
     * for the record, so only the Admin, Document Controller and consultant can open them.
     *
     * @param  Closure(): bool  $isAssignedConsultant  checked only when needed, since it queries
     */
    public static function canView(User $user, Model $doc, Closure $isAssignedConsultant): bool
    {
        if ($doc->status === 'Active') {
            return true;
        }

        if (in_array($user->role, ['Admin', 'Document Controller'], true) || $isAssignedConsultant()) {
            return true;
        }

        if ($doc->status === 'Superseded') {
            return false;
        }

        $section = $doc->section;

        return $section !== null
            && in_array($user->id, [$section->process_owner_id, $section->reviewer_id, $section->approver_id], true);
    }

    /**
     * For a view route: null when the user may open $doc. Otherwise a redirect to the Active
     * revision of the same document, whose page explains that a revision is in progress, or a
     * 403 when there is no Active revision to send them to.
     */
    public static function redirectIfHidden(Model $doc, string $routeName): ?RedirectResponse
    {
        if (Gate::allows('view', $doc)) {
            return null;
        }

        $active = static::activeRevision($doc);
        abort_unless($active && Gate::allows('view', $active), 403, 'This revision is not in force and is only available to the people working on it.');

        return redirect()->route($routeName, $active);
    }

    /** The revision of this document currently in force, which may be $doc itself. */
    public static function activeRevision(Model $doc): ?Model
    {
        if ($doc->status === 'Active') {
            return $doc;
        }

        if (! $doc->code) {
            return null;
        }

        return $doc::where('code', $doc->code)
            ->where('status', 'Active')
            ->latest('id')
            ->first();
    }

    /**
     * The newest revision started after this Active one and not yet issued, or null. It can be
     * in progress or have been turned down (Review not Passed / Not Approved).
     */
    public static function revisionAfter(Model $active): ?Model
    {
        if ($active->status !== 'Active' || ! $active->code) {
            return null;
        }

        return $active::where('code', $active->code)
            ->where('id', '>', $active->id)
            ->whereNotIn('status', ['Active', 'Superseded'])
            ->latest('id')
            ->first();
    }

    /**
     * Supersede the revision(s) in force under $code, now that $issued replaces them. This runs
     * when the new revision is issued (becomes Active), not at approval, so there is always an
     * Active revision in force while the new one waits for its code.
     *
     * @param  string  $documentType  the activity log's document_type, e.g. "support_document"
     * @param  string  $typeLabel  how the log names it, e.g. "Support Document"
     */
    public static function supersedePrevious(Model $issued, ?string $code, string $documentType, string $typeLabel): void
    {
        if (! $code) {
            return;
        }

        $previous = $issued::where('code', $code)
            ->where('status', 'Active')
            ->where('id', '!=', $issued->id)
            ->lockForUpdate()
            ->get();

        foreach ($previous as $old) {
            $old->update(['status' => 'Superseded']);

            ActivityLog::create([
                'action' => 'superseded',
                'description' => "{$typeLabel} ({$old->code}) revision {$old->revision_number} has been superseded by revision {$issued->revision_number}",
                'document_id' => $old->id,
                'document_type' => $documentType,
                'user_id' => auth()->id(),
                'status_from' => 'Active',
                'status_to' => 'Superseded',
            ]);
        }
    }

    public static function isInProgress(Model $doc): bool
    {
        return in_array($doc->status, self::IN_PROGRESS, true);
    }

    /** The end of "Revision 3 …", e.g. "is under review". */
    public static function stageLabel(string $status): string
    {
        return match ($status) {
            'Draft', 'For Revision' => 'is being drafted',
            'For Review' => 'is under review',
            'For Approval' => 'is awaiting approval',
            'Pending Code' => 'is approved and about to be issued',
            'Review not Passed' => 'did not pass review',
            'Not Approved' => 'was not approved',
            default => 'is '.strtolower($status),
        };
    }

    /** "Revision 3" when the Active revision is numbered, otherwise "A new revision". */
    public static function nextRevisionLabel(?Model $active): string
    {
        return $active && is_numeric($active->revision_number)
            ? 'Revision '.((int) $active->revision_number + 1)
            : 'A new revision';
    }

    /**
     * Rows for a section's document list: one per document, showing the Active revision (or,
     * for a document never issued, its newest revision). A revision started after the Active
     * one follows it as its own row with its workflow actions for the people working on it,
     * or as a notice with no link for everyone else.
     *
     * @param  Collection<int, Model>  $docs  every revision in the section
     * @param  Closure(Model): array  $toRow  the list's existing row data for one revision
     */
    public static function listRows(Collection $docs, Closure $toRow): array
    {
        $user = auth()->user();
        $rows = [];

        $byDocument = $docs->groupBy(fn (Model $doc) => $doc->code ?: "id:{$doc->id}");

        foreach ($byDocument as $revisions) {
            $revisions = $revisions->sortByDesc('id')->values();
            $current = $revisions->firstWhere('status', 'Active') ?? $revisions->first();

            // A document that has never been issued is only a draft, so only its people see it.
            if (! $user->can('view', $current)) {
                continue;
            }

            $next = $current->status === 'Active'
                ? $revisions->first(fn (Model $doc) => $doc->id > $current->id && $doc->status !== 'Superseded')
                : null;

            $row = $toRow($current);
            $row['kind'] = 'current';
            if ($next) {
                // One revision at a time: a new one can't be started while this one is open.
                $row['can']['edit'] = false;
            }
            $rows[] = $row;

            if (! $next) {
                continue;
            }

            $label = static::nextRevisionLabel($current);
            $stage = static::stageLabel($next->status);

            $notice = [
                'revision_notice' => "{$label} {$stage}",
                'updated' => $next->updated_at?->format('j M Y'),
            ];

            if ($user->can('view', $next)) {
                $rows[] = $toRow($next) + ['kind' => 'revision'] + $notice;
            } elseif (static::isInProgress($next)) {
                // Staff learn a change is coming, but get no link to the draft.
                $rows[] = ['kind' => 'notice', 'id' => "notice-{$next->id}"] + $notice;
            }
        }

        return $rows;
    }
}
