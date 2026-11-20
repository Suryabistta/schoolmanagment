@extends('layouts.admin')

@section('title', 'Admission FAQs')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Pages', 'url' => route('admin.pages.index')], ['label' => 'Admission FAQs']]" />@endsection

@section('content')
    <x-admin.page-header title="Admission FAQs" description="Questions and answers shown on the Admissions page, in this order.">
        <a href="{{ route('admin.faqs.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add a question</a>
    </x-admin.page-header>

    @if ($faqs->isEmpty())
        <x-admin.empty title="No questions yet" :action="route('admin.faqs.create')" action-label="Add a question" icon="question-mark-circle">
            Answer the questions families ask most, such as when admission opens or whether there is an entrance test.
        </x-admin.empty>
    @else
        <ul class="panel divide-y divide-line">
            @foreach ($faqs as $faq)
                <li class="flex flex-wrap items-start gap-4 px-5 py-4">
                    <x-admin.move-buttons :action="route('admin.faqs.move', $faq)" :first="$loop->first" :last="$loop->last" label="question" />
                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-ink">{{ $faq->question }}</p>
                        <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $faq->answer }}</p>
                        @unless ($faq->is_active)<span class="mt-1 inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-700">Hidden</span>@endunless
                    </div>
                    <div class="flex items-center gap-3 whitespace-nowrap">
                        <a href="{{ route('admin.faqs.edit', $faq) }}" class="text-sm font-medium text-link hover:underline">Edit</a>
                        <x-admin.delete-button :action="route('admin.faqs.destroy', $faq)" what="this question" />
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
