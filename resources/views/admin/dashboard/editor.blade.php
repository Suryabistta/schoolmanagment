{{-- A content editor's dashboard: greeting, website shortcuts, the website's numbers, newest inquiries and drafts. --}}
@php
    $newInquiries = $website ? $website['inquiries']->sum('count') : 0;
    $summary = [];
    if ($newInquiries > 0) {
        $summary[] = ['icon' => 'inbox-arrow-down', 'text' => trans_choice(':count new inquiry|:count new inquiries', $newInquiries)];
    }
    if ($website && $website['drafts']->isNotEmpty()) {
        $summary[] = ['icon' => 'pencil-square', 'text' => trans_choice(':count unfinished draft|:count unfinished drafts', $website['drafts']->count())];
    }
@endphp

@include('admin.dashboard.greeting', ['summary' => $summary])

<div class="mb-6">@include('admin.dashboard.actions')</div>

@if ($website)
    @include('admin.dashboard.website', ['compact' => false])
@endif
