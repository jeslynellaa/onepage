{{-- A copy of the status pill shown on a document's page (same colours as components/document-actions). --}}
@props(['status'])

@php
    $tone = match (true) {
        $status === 'Active' => 'bg-[#3de3b1]/10 text-[#2db68e]',
        in_array($status, ['Review not Passed', 'Not Approved'], true) => 'bg-red-50 text-red-600',
        str_contains($status, 'Review') || str_contains($status, 'Approval') || $status === 'Pending Code' => 'bg-[#575df9]/10 text-[#575df9]',
        default => 'bg-gray-100 text-gray-500',
    };
@endphp

<span class="inline-block px-2.5 py-1 rounded-full font-bold text-[11px] uppercase tracking-wide whitespace-nowrap {{ $tone }}">{{ $status }}</span>
