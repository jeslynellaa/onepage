<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Section;
use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SectionsController extends Controller
{
    private const ROLE_LABELS = [
        'process_owner_id' => 'Process owner',
        'reviewer_id' => 'Reviewer',
        'approver_id' => 'Approver',
    ];

    public function update(Request $request, $id)
    {
        abort_unless($request->user()->canManageSections(), 403, 'Only the Admin or Document Controller can change a section\'s roles.');

        // User has no CompanyScope, so only accept people from the acting company.
        $companyUser = Rule::exists('users', 'id')->where('company_id', CompanyContext::id());

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'process_owner_id' => ['nullable', $companyUser],
            'reviewer_id' => ['nullable', $companyUser],
            'approver_id' => ['nullable', $companyUser],
        ]);

        $section = Section::findOrFail($id);

        DB::transaction(function () use ($section, $validated) {
            $oldTitle = $section->title;
            $before = $section->only(array_keys(self::ROLE_LABELS));

            $section->title = $validated['title'];
            foreach (array_keys(self::ROLE_LABELS) as $field) {
                $section->{$field} = $validated[$field] ?? null;
            }
            $section->save();

            // Who holds these roles decides who may submit, review and approve, so each change
            // is logged with the person it went from and to.
            if ($oldTitle !== $section->title) {
                $this->log($section, 'renamed section', "Section {$section->section_number} renamed from \"{$oldTitle}\" to \"{$section->title}\".");
            }

            foreach (self::ROLE_LABELS as $field => $label) {
                if ((int) $before[$field] === (int) $section->{$field}) {
                    continue;
                }

                $from = $this->userName($before[$field]);
                $to = $this->userName($section->{$field});
                $this->log($section, 'changed section role', "Section {$section->section_number} ({$section->title}): {$label} changed from {$from} to {$to}.");
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Section updated successfully.',
        ]);
    }

    private function userName($userId): string
    {
        return $userId ? (User::find($userId)?->fullname() ?? "user #{$userId}") : 'Not set';
    }

    private function log(Section $section, string $action, string $description): void
    {
        ActivityLog::create([
            'action' => $action,
            'description' => Str::limit($description, 252), // the column is 255 and limit() adds "..."
            'remarks' => $description,
            'document_id' => $section->id,
            'document_type' => 'section',
            'user_id' => auth()->id(),
        ]);
    }
}
