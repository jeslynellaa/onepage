{{--
    Says where a revision stands relative to the one in force. On the Active revision: whether a
    newer one is in progress (with a link only for the people working on it). On a draft or other
    unissued revision: that it isn't in force, with a link to the one that is. On a superseded
    revision: that it's no longer in force. $route is the document type's view route name.
--}}
@props(['doc', 'route'])
@use('App\Support\DocumentRevisions')

@php
    $user = auth()->user();
    $rev = fn ($d) => filled($d->revision_number) ? 'Rev '.$d->revision_number : 'this revision';
    $notice = null;

    if ($doc->status === 'Active') {
        $next = DocumentRevisions::revisionAfter($doc);
        $canOpenNext = $next && $user->can('view', $next);

        if ($next && ($canOpenNext || DocumentRevisions::isInProgress($next))) {
            $notice = [
                'tone' => 'amber',
                'icon' => 'fa-code-branch',
                'text' => DocumentRevisions::nextRevisionLabel($doc).' of this document '.DocumentRevisions::stageLabel($next->status)
                    .' (updated '.$next->updated_at?->format('j M Y').'). '
                    .ucfirst($rev($doc)).' stays in force until the new revision is issued.',
                'link' => $canOpenNext ? ['Open the revision in progress', route($route, $next)] : null,
            ];
        }
    } else {
        $active = DocumentRevisions::activeRevision($doc);
        $current = $active ? ['Go to the version in force ('.$rev($active).')', route($route, $active)] : null;

        $notice = $doc->status === 'Superseded'
            ? [
                'tone' => 'gray',
                'icon' => 'fa-box-archive',
                'text' => 'This revision has been superseded and is no longer in force. Kept for the record only.',
                'link' => $current,
            ]
            : [
                'tone' => 'sky',
                'icon' => 'fa-pen-ruler',
                'text' => 'This revision '.DocumentRevisions::stageLabel($doc->status).' and is not in force'
                    .($active ? '.' : ' yet. This document has not been issued.'),
                'link' => $current,
            ];
    }

    $tones = [
        'amber' => 'bg-amber-50 border-amber-200 text-amber-900',
        'gray' => 'bg-gray-100 border-gray-300 text-gray-800',
        'sky' => 'bg-sky-50 border-sky-200 text-sky-900',
    ];
@endphp

@if ($notice)
    <div {{ $attributes->merge(['class' => 'rounded-xl border px-4 py-3 text-sm flex flex-col sm:flex-row sm:items-center gap-2 '.$tones[$notice['tone']]]) }} role="status">
        <p class="flex-1">
            <i class="fa-solid {{ $notice['icon'] }} mr-1"></i>{{ $notice['text'] }}
        </p>
        @if ($notice['link'])
            <a href="{{ $notice['link'][1] }}" class="font-semibold underline underline-offset-2 whitespace-nowrap">
                {{ $notice['link'][0] }} <i class="fa-solid fa-arrow-right text-xs"></i>
            </a>
        @endif
    </div>
@endif
