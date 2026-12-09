<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Registering a document a client already has in force when they move to OnePage. It was
 * prepared, reviewed and approved in their previous system, so it goes straight to Active
 * with its own revision number and effective date instead of through the workflow.
 *
 * Each of those past steps is logged under the person who did it, dated when it happened,
 * with recorded_by_user_id naming who entered it. The signatory block then shows the real
 * names and dates, and "(signed prior to OnePage)" in place of an e-signature, since the
 * signatories never signed it in the app.
 */
class ExistingDocuments
{
    /** Form field prefix => [the workflow log action it stands in for, how the log words it]. */
    public const STAGES = [
        'prepared' => ['submitted for review', 'prepared and submitted for review'],
        'reviewed' => ['review passed', 'reviewed'],
        'approved' => ['approved', 'approved'],
    ];

    /** Request fields that belong to the registration, not the document's own columns. */
    public const FIELDS = [
        'register_existing', 'revision_number', 'effective_date',
        'prepared_at', 'reviewed_at', 'approved_at',
        'prepared_by', 'reviewed_by', 'approved_by',
        'prepared_name', 'reviewed_name', 'approved_name',
        'prepared_position', 'reviewed_position', 'approved_position',
    ];

    public const SIGNED_NOTE = '(signed prior to OnePage)';

    /**
     * The "*_by" pick for a signatory with no OnePage account, typically someone who left before
     * the client moved over. Their name and position are typed in instead.
     */
    public const NO_ACCOUNT = 'none';

    /**
     * The people who set up a company's documents: its Admin and Document Controller, and an
     * FCU consultant working inside the client's space.
     */
    public static function canRegister(?User $user = null): bool
    {
        $user ??= auth()->user();

        return $user !== null
            && (in_array($user->role, ['Admin', 'Document Controller'], true) || CompanyContext::isConsultantMode());
    }

    public static function requested(Request $request): bool
    {
        return $request->boolean('register_existing');
    }

    /** Everyone in the acting company, including people who have since left, for the signatory picks. */
    public static function signatoryOptions(): Collection
    {
        return User::where('company_id', CompanyContext::id())
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    /**
     * @param  bool  $withSignatories  false for MS Manuals, which have no section roles to sign them
     */
    public static function rules(bool $withSignatories = true): array
    {
        $rules = [
            // The next revision is numbered from this one + 1, so it has to be a number.
            'revision_number' => ['required', 'regex:/^\d{1,4}$/'],
            'approved_at' => ['required', 'date', 'before_or_equal:effective_date'],
            'effective_date' => ['required', 'date', 'before_or_equal:today'],
        ];

        if ($withSignatories) {
            $rules += [
                'prepared_at' => ['required', 'date', 'before_or_equal:reviewed_at'],
                'reviewed_at' => ['required', 'date', 'before_or_equal:approved_at'],
            ];

            foreach (array_keys(self::STAGES) as $stage) {
                // Someone in this company, or NO_ACCOUNT with their name typed in.
                $rules["{$stage}_by"] = ['required', function (string $attribute, mixed $value, Closure $fail) {
                    if ($value === self::NO_ACCOUNT) {
                        return;
                    }

                    $inCompany = ctype_digit((string) $value)
                        && User::where('company_id', CompanyContext::id())->whereKey((int) $value)->exists();

                    if (! $inCompany) {
                        $fail('Choose someone from this company, or "No OnePage account" and type their name.');
                    }
                }];
                $rules["{$stage}_name"] = ["required_if:{$stage}_by,".self::NO_ACCOUNT, 'nullable', 'string', 'max:255'];
                $rules["{$stage}_position"] = ['nullable', 'string', 'max:255'];
            }
        }

        return $rules;
    }

    public static function messages(): array
    {
        return [
            'revision_number.regex' => 'The revision number must be a whole number, e.g. 0, 3 or 12.',
            'prepared_at.before_or_equal' => 'The date prepared can\'t be after the date reviewed.',
            'reviewed_at.before_or_equal' => 'The date reviewed can\'t be after the date approved.',
            'approved_at.before_or_equal' => 'The date approved can\'t be after the effective date.',
            'effective_date.before_or_equal' => 'The effective date can\'t be in the future. Only documents already in force can be registered.',
            'prepared_name.required_if' => 'Type the name of the person who prepared it.',
            'reviewed_name.required_if' => 'Type the name of the person who reviewed it.',
            'approved_name.required_if' => 'Type the name of the person who approved it.',
        ];
    }

    public static function attributes(): array
    {
        return [
            'revision_number' => 'revision number',
            'effective_date' => 'effective date',
            'prepared_at' => 'date prepared',
            'reviewed_at' => 'date reviewed',
            'approved_at' => 'date approved',
            'prepared_by' => 'prepared by',
            'reviewed_by' => 'reviewed by',
            'approved_by' => 'approved by',
            'prepared_name' => 'preparer\'s name',
            'reviewed_name' => 'reviewer\'s name',
            'approved_name' => 'approver\'s name',
            'prepared_position' => 'preparer\'s position',
            'reviewed_position' => 'reviewer\'s position',
            'approved_position' => 'approver\'s position',
        ];
    }

    /** The registered document's own columns: in force, on its existing revision. */
    public static function documentAttributes(array $data): array
    {
        return [
            'status' => 'Active',
            'revision_number' => $data['revision_number'],
            'effective_date' => Carbon::parse($data['effective_date'])->toDateString(),
        ];
    }

    /**
     * A code already in OnePage is changed by revising that document through the workflow,
     * not by registering another copy of it.
     *
     * @param  class-string<Model>  $model
     */
    public static function codeInUse(string $model, string $code): bool
    {
        return $model::where('code', $code)->exists();
    }

    /**
     * Logs the steps that happened before OnePage, then the registration itself.
     *
     * @param  string  $reference  how the log names the document, e.g. "System Procedure (SP-01)"
     */
    public static function record(Model $doc, string $documentType, string $reference, array $data, bool $withSignatories = true): void
    {
        $recorder = auth()->user();

        if ($withSignatories) {
            foreach (self::STAGES as $stage => [$action, $wording]) {
                $on = Carbon::parse($data["{$stage}_at"])->startOfDay();
                $noAccount = $data["{$stage}_by"] === self::NO_ACCOUNT;
                $name = $noAccount ? trim($data["{$stage}_name"]) : null;
                $position = $noAccount ? (trim($data["{$stage}_position"] ?? '') ?: null) : null;

                ActivityLog::create([
                    'action' => $action,
                    'description' => $noAccount
                        ? "{$reference} was {$wording} by {$name} (no OnePage account) on {$on->format('j M Y')}, before it was brought into OnePage."
                        : "{$reference} was {$wording} on {$on->format('j M Y')}, before it was brought into OnePage.",
                    'document_id' => $doc->id,
                    'document_type' => $documentType,
                    // A log row needs a user; with no account to point at, it's whoever entered it.
                    'user_id' => $noAccount ? $recorder->id : (int) $data["{$stage}_by"],
                    'recorded_by_user_id' => $recorder->id,
                    'signatory_name' => $name,
                    'signatory_position' => $position,
                    'performed_at' => $on,
                ]);
            }
        }

        $approved = Carbon::parse($data['approved_at'])->format('j M Y');
        $effective = Carbon::parse($data['effective_date'])->format('j M Y');

        ActivityLog::create([
            'action' => 'registered existing document',
            'description' => "{$reference} revision {$doc->revision_number} was registered as already in force: approved {$approved}, effective {$effective}, before it was brought into OnePage.",
            'document_id' => $doc->id,
            'document_type' => $documentType,
            'user_id' => $recorder->id,
            'status_to' => 'Active',
        ]);
    }
}
