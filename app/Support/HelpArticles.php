<?php

namespace App\Support;

/**
 * The in-app help articles, grouped by category in the order they're listed on /help.
 *
 * To add an article, add a row here and write its body in
 * resources/views/help/articles/{slug}.blade.php.
 */
class HelpArticles
{
    public const CATEGORIES = [
        'Getting started' => [
            'upload-e-signature' => [
                'title' => 'Upload your e-signature',
                'summary' => 'Add your signature once so it appears on the PDFs you prepare, review or approve.',
                'icon' => 'fa-signature',
            ],
            'change-password' => [
                'title' => 'Change your password',
                'summary' => 'Set a new password from your profile, or reset it if you\'ve forgotten it.',
                'icon' => 'fa-lock',
            ],
        ],
        'Working with documents' => [
            'document-workflow' => [
                'title' => 'How a document moves through review and approval',
                'summary' => 'What each status means, who acts on it, and what happens next.',
                'icon' => 'fa-route',
            ],
            'create-system-procedure' => [
                'title' => 'Create a System Procedure',
                'summary' => 'For process owners: fill in the details, add the steps, and save it as a draft.',
                'icon' => 'fa-file-circle-plus',
            ],
            'send-for-review' => [
                'title' => 'Send a System Procedure for review',
                'summary' => 'For process owners: submit a draft, and revise it if it\'s sent back.',
                'icon' => 'fa-paper-plane',
            ],
            'review-or-approve' => [
                'title' => 'Review or approve a System Procedure',
                'summary' => 'For reviewers and approvers: pass it, send it back with comments, or reject it.',
                'icon' => 'fa-check-double',
            ],
            'confirm-receipt' => [
                'title' => 'Confirm receipt of a new revision',
                'summary' => 'Sign off that you\'ve received a new revision and removed the old copies.',
                'icon' => 'fa-file-signature',
            ],
        ],
    ];

    /**
     * @return array{slug: string, category: string, title: string, summary: string, icon: string}|null
     */
    public static function find(string $slug): ?array
    {
        foreach (self::CATEGORIES as $category => $articles) {
            if (isset($articles[$slug])) {
                return ['slug' => $slug, 'category' => $category] + $articles[$slug];
            }
        }

        return null;
    }
}
